<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\PharmacyMedicine;
use App\Models\StockBatch;
use App\Services\Availability;
use App\Services\AvailabilityWatcher;
use App\Services\InventoryService;
use App\Services\MedicineSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class InventoryController extends Controller
{
    public function __construct(private readonly InventoryService $inventory) {}

    public function index(Pharmacy $pharmacy, Availability $availability): JsonResponse
    {
        Gate::authorize('manage', $pharmacy);
        $items = $availability->where('pm.pharmacy_id = ?', [$pharmacy->id]);
        $batches = DB::table('stock_batches AS b')->join('pharmacy_medicine AS pm', 'pm.id', '=', 'b.pharmacy_medicine_id')
            ->where('pm.pharmacy_id', $pharmacy->id)->where('b.quantity', '>', 0)->orderBy('b.expiry_date')
            ->get(['b.id', 'b.pharmacy_medicine_id', 'b.batch_number', 'b.expiry_date', 'b.quantity'])
            ->groupBy('pharmacy_medicine_id');

        foreach ($items as $item) {
            $item->batches = $batches[$item->offer_id] ?? [];
        }

        return response()->json(['items' => $items]);
    }

    /** Medicines the owner may add to a pharmacy. */
    public function catalogue(Request $request, MedicineSearch $search): JsonResponse
    {
        $term = $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']])['q'];

        return response()->json(['medicines' => array_map(
            static fn ($m) => ['id' => (int) $m->id, 'name' => $m->name_ar.' - '.$m->name_en, 'pack' => $m->pack_size],
            $search->find($term)
        )]);
    }

    public function store(Request $request, Pharmacy $pharmacy): JsonResponse
    {
        Gate::authorize('manage', $pharmacy);
        $data = $request->validate([
            'medicine_id' => ['required', Rule::exists('medicines', 'id')->where('is_active', true),
                Rule::unique('pharmacy_medicine')->where('pharmacy_id', $pharmacy->id)],
        ] + $this->priceRules());
        $item = PharmacyMedicine::create($data + ['pharmacy_id' => $pharmacy->id]);

        return response()->json(['id' => $item->id], 201);
    }

    public function update(Request $request, PharmacyMedicine $item): JsonResponse
    {
        Gate::authorize('manage', $item->pharmacy);
        $item->update($request->validate($this->priceRules()));

        return response()->json(['ok' => true]);
    }

    public function addBatch(Request $request, PharmacyMedicine $item, AvailabilityWatcher $watcher): JsonResponse
    {
        Gate::authorize('manage', $item->pharmacy);
        $data = $request->validate([
            'batch_number' => ['required', 'string', 'max:50'],
            'expiry_date' => ['required', 'date_format:Y-m-d', 'after:today'],
            'quantity' => ['required', 'integer', 'between:1,100000'],
        ]);
        $this->inventory->addBatch($item->id, trim($data['batch_number']), $data['expiry_date'], (int) $data['quantity'], $request->user()->id);

        return response()->json(['notified' => $watcher->stockArrived($item->id)], 201);
    }

    public function dispense(Request $request, PharmacyMedicine $item): JsonResponse
    {
        Gate::authorize('manage', $item->pharmacy);
        $data = $request->validate(['quantity' => ['required', 'integer', 'between:1,100000']]);
        $this->inventory->dispense($item->id, (int) $data['quantity'], $request->user()->id);

        return response()->json(['ok' => true]);
    }

    public function adjust(Request $request, StockBatch $batch): JsonResponse
    {
        Gate::authorize('manage', $batch->item->pharmacy);
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'between:0,100000'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);
        $this->inventory->adjust($batch->id, (int) $data['quantity'], $data['reason'], $request->user()->id);

        return response()->json(['ok' => true]);
    }

    public function dispose(Request $request, StockBatch $batch): JsonResponse
    {
        Gate::authorize('manage', $batch->item->pharmacy);
        $this->inventory->disposeExpired($batch->id, $request->user()->id);

        return response()->json(['ok' => true]);
    }

    public function logs(Pharmacy $pharmacy): JsonResponse
    {
        Gate::authorize('manage', $pharmacy);

        return response()->json(['logs' => DB::table('inventory_logs AS l')
            ->join('pharmacy_medicine AS pm', 'pm.id', '=', 'l.pharmacy_medicine_id')
            ->join('medicines AS m', 'm.id', '=', 'pm.medicine_id')
            ->leftJoin('users AS u', 'u.id', '=', 'l.user_id')
            ->leftJoin('stock_batches AS b', 'b.id', '=', 'l.stock_batch_id')
            ->where('pm.pharmacy_id', $pharmacy->id)->orderByDesc('l.id')->limit(100)
            ->get(['l.id', 'l.created_at', 'l.type', 'l.quantity_change', 'l.quantity_before', 'l.quantity_after',
                'l.held_change', 'l.reason', DB::raw(Medicine::LABEL), 'b.batch_number', 'u.name AS user'])]);
    }

    /** @return array<string, array<int, string>> */
    private function priceRules(): array
    {
        return [
            'price' => ['required', 'numeric', 'between:1,99999999'],
            'reorder_level' => ['required', 'integer', 'between:0,10000'],
        ];
    }
}
