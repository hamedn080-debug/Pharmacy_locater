<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * The only place that knows what "available" means:
 *
 *     units in batches that have not expired - units in holds that have not expired
 *
 * Search, reservations, alerts and dashboards all read it from here.
 */
class Availability
{
    /** Conditions a patient's query must add to its WHERE clause. */
    public const VISIBLE = "m.is_active = true AND p.review_status = 'approved' AND p.operational_status = 'operating'";

    private const SQL = "
        SELECT pm.id AS offer_id, pm.pharmacy_id, pm.medicine_id, pm.price, pm.reorder_level,
               m.name_ar, m.name_en, m.dosage_form, m.pack_size, m.dispensing_type, m.is_active,
               p.owner_id, p.city_id, p.review_status, p.operational_status,
               (SELECT COALESCE(SUM(b.quantity), 0) FROM stock_batches b
                 WHERE b.pharmacy_medicine_id = pm.id) AS shelf,
               (SELECT COALESCE(SUM(b.quantity), 0) FROM stock_batches b
                 WHERE b.pharmacy_medicine_id = pm.id AND b.expiry_date >= ?) AS valid_units,
               (SELECT COALESCE(SUM(r.quantity), 0) FROM reservations r
                 WHERE r.pharmacy_medicine_id = pm.id AND r.status = 'active' AND r.expires_at > ?) AS held
        FROM pharmacy_medicine pm
        JOIN medicines m ON m.id = pm.medicine_id
        JOIN pharmacies p ON p.id = pm.pharmacy_id
        WHERE ";

    /**
     * @param  array<int, mixed>  $bindings
     * @return array<int, object>
     */
    public function where(string $condition, array $bindings = []): array
    {
        $now = now();
        $rows = DB::select(self::SQL.$condition.' ORDER BY pm.id', [
            $now->toDateString(), $now->toDateTimeString(), ...$bindings,
        ]);

        foreach ($rows as $row) {
            foreach (['shelf', 'valid_units', 'held', 'reorder_level'] as $column) {
                $row->$column = (int) $row->$column;
            }
            $row->price = (float) $row->price;
            $row->label = $row->name_ar.' ('.$row->name_en.')';
            $row->available = max(0, $row->valid_units - $row->held);
            $row->hidden_because = $this->hiddenBecause($row);
        }

        return $rows;
    }

    public function find(int $offerId): ?object
    {
        return $this->where('pm.id = ?', [$offerId])[0] ?? null;
    }

    /** Why a patient does not see this item, or null when it is visible. */
    private function hiddenBecause(object $row): ?string
    {
        return match (true) {
            ! $row->is_active => 'medicine_inactive',
            $row->review_status !== 'approved' => 'pharmacy_not_approved',
            $row->operational_status !== 'operating' => 'pharmacy_closed',
            $row->valid_units === 0 && $row->shelf > 0 => 'expired',
            $row->available === 0 => 'out_of_stock',
            default => null,
        };
    }
}
