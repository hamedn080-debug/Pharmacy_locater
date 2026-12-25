<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\User;
use App\Notifications\PharmaNotification;
use App\Support\ArabicNormalizer;
use App\Support\CompositionKey;
use App\Support\DailySeries;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    /** Which decisions make sense from each state. */
    private const DECISIONS = [
        'pending' => ['approved', 'rejected'],
        'approved' => ['suspended'],
        'rejected' => ['approved'],
        'suspended' => ['approved'],
    ];

    public function overview(): JsonResponse
    {
        return response()->json([
            'counts' => [
                'pending' => Pharmacy::where('review_status', 'pending')->count(),
                'approved' => Pharmacy::where('review_status', 'approved')->count(),
                'medicines' => Medicine::where('is_active', true)->count(),
                'customers' => User::whereRelation('role', 'name', 'customer')->count(),
            ],
            'daily' => DailySeries::fill(DB::select(
                'SELECT DATE(created_at) AS day, COUNT(*) AS searches, SUM(CASE WHEN results_count = 0 THEN 1 ELSE 0 END) AS not_found
                   FROM search_logs WHERE created_at >= ? GROUP BY DATE(created_at)',
                [now()->subDays(DailySeries::DAYS - 1)->toDateString()]
            ), ['searches', 'not_found'], now()),
            // What people look for and do not find: the seed of the demand gap report.
            'missing' => DB::table('search_logs')->where('results_count', 0)->where('created_at', '>=', now()->subDays(30))
                ->groupBy('normalized_term')->orderByDesc('searches')->limit(10)
                ->get(['normalized_term AS term', DB::raw('COUNT(*) AS searches')]),
        ]);
    }

    public function pharmacies(Request $request): JsonResponse
    {
        $status = $request->validate(['status' => ['nullable', Rule::in(array_keys(self::DECISIONS))]])['status'] ?? 'pending';

        return response()->json([
            'decisions' => self::DECISIONS[$status],
            'pharmacies' => DB::table('pharmacies AS p')->join('users AS u', 'u.id', '=', 'p.owner_id')
                ->join('cities AS c', 'c.id', '=', 'p.city_id')->where('p.review_status', $status)->orderBy('p.id')
                ->get(['p.id', 'p.name_ar', 'p.license_number', 'p.phone', 'p.address_ar', 'p.latitude', 'p.longitude',
                    'p.review_status AS status', 'c.name_ar AS city', 'u.name AS owner']),
        ]);
    }

    public function decide(Request $request, Pharmacy $pharmacy): JsonResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(self::DECISIONS[$pharmacy->review_status])],
            'reason' => ['nullable', 'required_unless:decision,approved', 'string', 'min:3', 'max:500'],
        ]);

        DB::transaction(function () use ($request, $pharmacy, $data): void {
            DB::table('pharmacy_reviews')->insert([
                'pharmacy_id' => $pharmacy->id, 'admin_id' => $request->user()->id,
                'from_status' => $pharmacy->review_status, 'to_status' => $data['decision'],
                'reason' => $data['reason'] ?? null, 'created_at' => now(),
            ]);
            $pharmacy->forceFill(['review_status' => $data['decision']])->save();
        });
        User::find($pharmacy->owner_id)?->notify(new PharmaNotification(
            'review', __('notify.review_'.$data['decision'], ['pharmacy' => $pharmacy->name_ar]), $data['reason'] ?? '', '/owner'
        ));

        return response()->json(['ok' => true]);
    }

    public function medicines(Request $request): JsonResponse
    {
        $term = ArabicNormalizer::normalize($request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? '');

        return response()->json([
            'ingredients' => DB::table('active_ingredients')->orderBy('name_en')->get(['id', 'name_ar', 'name_en']),
            'medicines' => DB::table('medicines')
                ->when($term !== '', fn ($q) => $q->where('search_text', 'like', '%'.addcslashes($term, '%_\\').'%'))
                ->orderBy('name_en')->limit(100)
                ->get(['id', 'name_ar', 'name_en', 'dosage_form', 'dispensing_type', 'barcode', 'is_active', 'deactivation_reason']),
        ]);
    }

    public function storeMedicine(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'dosage_form' => ['required', Rule::in(['tablet', 'capsule', 'syrup', 'suspension', 'injection', 'inhaler', 'cream', 'drops', 'suppository', 'powder'])],
            'pack_size' => ['nullable', 'string', 'max:60'],
            'barcode' => ['nullable', 'digits_between:8,20', 'unique:medicines'],
            'dispensing_type' => ['required', Rule::in(['otc', 'prescription', 'controlled'])],
            'ingredients' => ['required', 'array', 'between:1,6'],
            'ingredients.*.ingredient_id' => ['required', 'integer', 'distinct', 'exists:active_ingredients,id'],
            'ingredients.*.value' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'ingredients.*.unit' => ['required', Rule::in(['mg', 'mcg', 'g', 'iu', 'percent'])],
            'ingredients.*.per_ml' => ['nullable', 'numeric', 'gt:0', 'max:99999'],
        ]);

        $parts = array_map(static fn ($i) => [
            'ingredient_id' => (int) $i['ingredient_id'], 'value' => $i['value'], 'unit' => $i['unit'], 'per_ml' => $i['per_ml'] ?? null,
        ], array_values($data['ingredients']));
        $names = DB::table('active_ingredients')->whereIn('id', array_column($parts, 'ingredient_id'))->get()
            ->flatMap(static fn ($i) => [$i->name_en, $i->name_ar])->all();

        $id = DB::transaction(function () use ($data, $parts, $names): int {
            $medicine = Medicine::create([
                ...array_diff_key($data, ['ingredients' => true]),
                'search_text' => ArabicNormalizer::normalize(implode(' ', [$data['name_ar'], $data['name_en'], ...$names])),
                'composition_key' => CompositionKey::make($data['dosage_form'], $parts),
            ]);
            foreach ($parts as $p) {
                DB::table('medicine_ingredient')->insert([
                    'medicine_id' => $medicine->id, 'active_ingredient_id' => $p['ingredient_id'],
                    'strength_value' => $p['value'], 'strength_unit' => $p['unit'], 'per_volume_ml' => $p['per_ml'],
                ]);
            }

            return $medicine->id;
        });

        return response()->json(['id' => $id], 201);
    }

    public function toggleMedicine(Request $request, Medicine $medicine): JsonResponse
    {
        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
            'reason' => ['nullable', 'required_if_declined:is_active', 'string', 'min:3', 'max:255'],
        ]);
        $active = $request->boolean('is_active');
        $medicine->update(['is_active' => $active, 'deactivation_reason' => $active ? null : $data['reason']]);

        return response()->json(['ok' => true]);
    }

    public function users(Request $request): JsonResponse
    {
        $term = $request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? '';

        return response()->json(['users' => DB::table('users AS u')->join('roles AS r', 'r.id', '=', 'u.role_id')
            ->when($term !== '', fn ($q) => $q->whereAny(['u.name', 'u.email', 'u.phone'], 'like', '%'.addcslashes($term, '%_\\').'%'))
            ->orderBy('u.name')->limit(100)
            ->get(['u.id', 'u.name', 'u.email', 'u.phone', 'u.status', 'r.name AS role'])]);
    }

    public function setUserStatus(Request $request, User $user): JsonResponse
    {
        abort_if($user->is($request->user()), 422, __('rules.not_yourself'));
        $user->forceFill(['status' => $request->validate(['status' => ['required', 'in:active,suspended']])['status']])->save();

        return response()->json(['ok' => true]);
    }
}
