<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/** The two alerts of a pharmacy: stock that runs out and stock that runs out of time. */
class AlertService
{
    public function __construct(private readonly Availability $availability) {}

    /** @return array<int, object> items whose available quantity is below their own reorder level */
    public function lowStock(int $pharmacyId): array
    {
        return array_values(array_filter(
            $this->availability->where('pm.pharmacy_id = ? AND m.is_active = true', [$pharmacyId]),
            static fn ($row) => $row->available < $row->reorder_level
        ));
    }

    /**
     * @return array<int, object> batches on the shelf, soonest first, with ->days_left
     *                            (negative = already expired) and ->stage (expired, 30, 60)
     */
    public function expiring(int $pharmacyId): array
    {
        $stages = config('pharmaconnect.expiry_alert_days');
        sort($stages);
        $today = now()->toDateString();

        $rows = DB::select(
            "SELECT b.id AS batch_id, b.batch_number, b.expiry_date, b.quantity, pm.id AS offer_id, CONCAT(m.name_ar, ' (', m.name_en, ')') AS label
               FROM stock_batches b
               JOIN pharmacy_medicine pm ON pm.id = b.pharmacy_medicine_id
               JOIN medicines m ON m.id = pm.medicine_id
              WHERE pm.pharmacy_id = ? AND b.quantity > 0 AND b.expiry_date <= ?
              ORDER BY b.expiry_date, b.id",
            [$pharmacyId, now()->addDays(max($stages))->toDateString()]
        );

        foreach ($rows as $row) {
            $row->expiry_date = substr((string) $row->expiry_date, 0, 10);
            $row->days_left = (int) round((strtotime($row->expiry_date) - strtotime($today)) / 86400);
            $row->stage = 'expired';
            if ($row->days_left >= 0) {
                foreach ($stages as $days) {
                    if ($row->days_left <= $days) {
                        $row->stage = (string) $days;
                        break;
                    }
                }
            }
        }

        return $rows;
    }
}
