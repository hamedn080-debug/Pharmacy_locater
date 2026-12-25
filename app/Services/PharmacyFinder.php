<?php

namespace App\Services;

use App\Support\DataTrust;
use App\Support\Geo;
use App\Support\OpeningHours;
use Illuminate\Support\Facades\DB;

/**
 * Turns "this medicine, near me, open now" into a sorted list of offers, and
 * lists pharmacies for the map. The patient's position is used here and never stored.
 */
class PharmacyFinder
{
    public function __construct(private readonly Availability $availability) {}

    /**
     * @param  array{city_id?: ?int, lat?: ?float, lng?: ?float, radius_km?: ?float, open_now?: bool}  $filters
     * @return array<int, array<string, mixed>> keyed by pharmacy id
     */
    public function pharmacies(array $filters = []): array
    {
        $where = ["review_status = 'approved'", "operational_status = 'operating'"];
        $bindings = [];
        $hasPoint = isset($filters['lat'], $filters['lng']);

        if (! empty($filters['city_id'])) {
            $where[] = 'city_id = ?';
            $bindings[] = (int) $filters['city_id'];
        }
        if ($hasPoint && ! empty($filters['radius_km'])) {
            $where[] = 'latitude BETWEEN ? AND ? AND longitude BETWEEN ? AND ?';
            array_push($bindings, ...Geo::boundingBox((float) $filters['lat'], (float) $filters['lng'], (float) $filters['radius_km']));
        }

        $rows = DB::select('SELECT * FROM pharmacies WHERE '.implode(' AND ', $where).' ORDER BY id', $bindings);
        $hours = $this->hours(array_map(static fn ($p) => $p->id, $rows));
        $now = now();
        $trust = config('pharmaconnect.trust_hours');
        $result = [];

        foreach ($rows as $p) {
            $distance = $hasPoint
                ? Geo::distanceKm((float) $filters['lat'], (float) $filters['lng'], (float) $p->latitude, (float) $p->longitude)
                : null;
            $open = OpeningHours::isOpen((bool) $p->is_24h, $hours[$p->id] ?? [], $now);

            if (! empty($filters['open_now']) && ! $open) {
                continue;
            }
            if ($distance !== null && ! empty($filters['radius_km']) && $distance > (float) $filters['radius_km']) {
                continue;                                // inside the square but outside the circle
            }

            $result[$p->id] = [
                'id' => (int) $p->id,
                'name' => $p->name_ar,
                'phone' => $p->phone,
                'whatsapp' => $p->whatsapp,
                'address' => $p->address_ar,
                'city_id' => (int) $p->city_id,
                'lat' => (float) $p->latitude,
                'lng' => (float) $p->longitude,
                'is_open' => $open,
                'distance_km' => $distance === null ? null : round($distance, 2),
                'stock_updated_at' => $p->stock_updated_at,
                'trust' => DataTrust::level($p->stock_updated_at, $now, $trust['fresh'], $trust['aging']),
            ];
        }

        return $result;
    }

    /**
     * What the first screen shows before anybody searched: one ordinary medicine from
     * each of the nearest pharmacies. Never a prescription or a controlled medicine.
     *
     * @param  array<int, array<string, mixed>>  $pharmacies
     * @return array<int, object> rows of Availability, one per pharmacy, nearest first
     */
    public function showcase(array $pharmacies, int $limit = 10): array
    {
        uasort($pharmacies, static fn ($a, $b) => [! $a['is_open'], $a['distance_km'] ?? INF, $a['id']] <=> [! $b['is_open'], $b['distance_km'] ?? INF, $b['id']]);
        $ids = array_slice(array_keys($pharmacies), 0, $limit);
        if ($ids === []) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $best = [];
        foreach ($this->availability->where("pm.pharmacy_id IN ($marks) AND m.dispensing_type = 'otc' AND ".Availability::VISIBLE, $ids) as $row) {
            if ($row->available > ($best[$row->pharmacy_id]->available ?? 0)) {
                $best[$row->pharmacy_id] = $row;
            }
        }

        return array_values(array_filter(array_map(static fn ($id) => $best[$id] ?? null, $ids)));
    }

    /**
     * @param  array<int, int>  $medicineIds
     * @param  array<int, array<string, mixed>>  $pharmacies  result of pharmacies()
     * @param  'distance'|'price'|'availability'  $sort
     * @return array<int, array<string, mixed>>
     */
    public function offers(array $medicineIds, array $pharmacies, string $sort = 'distance', bool $availableOnly = true): array
    {
        if ($medicineIds === [] || $pharmacies === []) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($medicineIds), '?'));
        $offers = [];

        foreach ($this->availability->where('pm.medicine_id IN ('.$marks.') AND '.Availability::VISIBLE, $medicineIds) as $row) {
            if (! isset($pharmacies[$row->pharmacy_id])) {
                continue;
            }
            // The quantity of a controlled medicine is never published, so ask by phone.
            $controlled = $row->dispensing_type === 'controlled';
            $level = $controlled ? 'ask' : $this->level($row->available);

            if ($availableOnly && $level === 'none') {
                continue;
            }
            $offers[] = [
                'offer_id' => (int) $row->offer_id,
                'medicine_id' => (int) $row->medicine_id,
                'pharmacy_id' => (int) $row->pharmacy_id,
                'price' => $row->price,
                'level' => $level,
                'available' => $controlled ? null : $row->available,
                'can_reserve' => ! $controlled && $row->available > 0,
                'needs_prescription' => $row->dispensing_type === 'prescription',
            ];
        }

        usort($offers, function (array $a, array $b) use ($pharmacies, $sort): int {
            $key = fn (array $o): array => match ($sort) {
                'price' => [$o['price'], $pharmacies[$o['pharmacy_id']]['distance_km'] ?? INF],
                'availability' => [-($o['available'] ?? 0), $o['price']],
                default => [$pharmacies[$o['pharmacy_id']]['distance_km'] ?? INF, $o['price']],
            };

            return $key($a) <=> $key($b) ?: $a['offer_id'] <=> $b['offer_id'];
        });

        return $offers;
    }

    private function level(int $available): string
    {
        return match (true) {
            $available === 0 => 'none',
            $available < (int) config('pharmaconnect.limited_stock') => 'limited',
            default => 'available',
        };
    }

    /** @return array<int, array<int, object>> */
    private function hours(array $pharmacyIds): array
    {
        if ($pharmacyIds === []) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($pharmacyIds), '?'));
        $grouped = [];
        foreach (DB::select("SELECT * FROM pharmacy_hours WHERE pharmacy_id IN ($marks)", $pharmacyIds) as $row) {
            $grouped[$row->pharmacy_id][] = $row;
        }

        return $grouped;
    }
}
