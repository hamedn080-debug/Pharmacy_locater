<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Services\AlertService;
use App\Support\DailySeries;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PharmacyController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(['pharmacies' => $request->user()->pharmacies()->with('hours')->orderBy('id')->get()]);
    }

    /** A new pharmacy starts as "pending" and is invisible until the administration approves it. */
    public function store(Request $request): JsonResponse
    {
        $pharmacy = $request->user()->pharmacies()->make($request->validate($this->rules() + [
            'license_number' => ['required', 'string', 'max:60', 'unique:pharmacies'],
        ]));
        $pharmacy->save();

        return response()->json(['id' => $pharmacy->id], 201);
    }

    public function update(Request $request, Pharmacy $pharmacy): JsonResponse
    {
        Gate::authorize('manage', $pharmacy);
        $pharmacy->update($request->validate($this->rules()));

        return response()->json(['ok' => true]);
    }

    public function updateHours(Request $request, Pharmacy $pharmacy): JsonResponse
    {
        Gate::authorize('manage', $pharmacy);
        $data = $request->validate([
            'is_24h' => ['required', 'boolean'],
            'hours' => ['present', 'array', 'max:21'],
            'hours.*.day_of_week' => ['required', 'integer', 'between:0,6'],
            'hours.*.opens_at' => ['required', 'date_format:H:i'],
            'hours.*.closes_at' => ['required', 'date_format:H:i', 'different:hours.*.opens_at'],
        ]);

        DB::transaction(function () use ($pharmacy, $data): void {
            $pharmacy->update(['is_24h' => $data['is_24h']]);
            $pharmacy->hours()->delete();
            foreach (collect($data['hours'])->unique(fn ($h) => $h['day_of_week'].'-'.$h['opens_at']) as $hour) {
                $pharmacy->hours()->create($hour);
            }
        });

        return response()->json(['ok' => true]);
    }

    public function dashboard(Pharmacy $pharmacy, AlertService $alerts): JsonResponse
    {
        Gate::authorize('manage', $pharmacy);

        return response()->json([
            'low_stock' => $alerts->lowStock($pharmacy->id),
            'expiring' => $alerts->expiring($pharmacy->id),
            'active_reservations' => DB::table('reservations AS r')->join('pharmacy_medicine AS pm', 'pm.id', '=', 'r.pharmacy_medicine_id')
                ->where('pm.pharmacy_id', $pharmacy->id)->where('r.status', 'active')->where('r.expires_at', '>', now())->count(),
            'open_messages' => DB::table('customer_interactions')->where('pharmacy_id', $pharmacy->id)->where('status', 'open')->count(),
            'daily' => DailySeries::fill(DB::select(
                "SELECT DATE(l.created_at) AS day, -SUM(l.quantity_change) AS units
                   FROM inventory_logs l JOIN pharmacy_medicine pm ON pm.id = l.pharmacy_medicine_id
                  WHERE pm.pharmacy_id = ? AND l.type = 'dispense' AND l.created_at >= ? GROUP BY DATE(l.created_at)",
                [$pharmacy->id, now()->subDays(DailySeries::DAYS - 1)->toDateString()]
            ), ['units'], now()),
            // What people in this city asked to be told about: a hint for the next order.
            'waiting' => DB::table('availability_requests AS a')->join('medicines AS m', 'm.id', '=', 'a.medicine_id')
                ->where('a.city_id', $pharmacy->city_id)->where('a.status', 'open')
                ->groupBy('m.id', 'm.name_ar', 'm.name_en')->orderByDesc('people')->limit(5)
                ->get([DB::raw(Medicine::LABEL), DB::raw('COUNT(*) AS people')]),
        ]);
    }

    /** @return array<string, array<int, mixed>> */
    private function rules(): array
    {
        return [
            'name_ar' => ['required', 'string', 'max:150'],
            'city_id' => ['required', 'exists:cities,id'],
            'phone' => ['required', 'regex:/^\+?[0-9]{9,15}$/'],
            'whatsapp' => ['nullable', 'regex:/^\+?[0-9]{9,15}$/'],
            'address_ar' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:3,23'],          // Sudan and its borders
            'longitude' => ['required', 'numeric', 'between:21,39'],
            'operational_status' => ['sometimes', Rule::in(['operating', 'temporarily_closed'])],
        ];
    }
}
