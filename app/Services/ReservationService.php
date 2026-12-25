<?php

namespace App\Services;

use App\Exceptions\RuleViolation;
use Illuminate\Support\Facades\DB;

/**
 * Soft reservations. A hold is a promise, not a stock movement: the box stays on
 * the shelf and in stock_batches until the customer collects it.
 *
 * Locks are always taken in the same order: customer, medicine in pharmacy, reservation.
 *
 * MySQL note: inside a transaction, the first plain SELECT freezes what the
 * transaction can see. So the locks come first and the availability is read after
 * them; otherwise a request that waited would still read the old numbers.
 */
class ReservationService
{
    public function __construct(
        private readonly Availability $availability,
        private readonly InventoryService $inventory,
    ) {}

    /** @return object{id: int, code: string, expires_at: string} */
    public function create(int $customerId, int $offerId, int $quantity): object
    {
        $limit = (int) config('pharmaconnect.max_active_holds');
        $maxUnits = (int) config('pharmaconnect.max_units_per_hold');

        if ($quantity < 1 || $quantity > $maxUnits) {
            throw new RuleViolation('too_many_units', ['max' => $maxUnits]);
        }

        return DB::transaction(function () use ($customerId, $offerId, $quantity, $limit): object {
            DB::selectOne('SELECT id FROM users WHERE id = ? FOR UPDATE', [$customerId]);
            $this->inventory->lock($offerId);

            $now = now();
            $active = (int) DB::selectOne(
                "SELECT COUNT(*) AS c FROM reservations WHERE customer_id = ? AND status = 'active' AND expires_at > ?",
                [$customerId, $now->toDateTimeString()]
            )->c;
            if ($active >= $limit) {
                throw new RuleViolation('too_many_holds', ['max' => $limit]);
            }

            $offer = $this->availability->find($offerId);
            if ($offer->dispensing_type === 'controlled') {
                throw new RuleViolation('controlled_medicine');
            }
            if (in_array($offer->hidden_because, ['medicine_inactive', 'pharmacy_not_approved', 'pharmacy_closed'], true)) {
                throw new RuleViolation('offer_not_found');
            }
            if ($quantity > $offer->available) {
                throw new RuleViolation('not_enough_stock', ['available' => $offer->available]);
            }

            $expires = $now->copy()->addMinutes((int) config('pharmaconnect.hold_minutes'));
            $code = $this->newCode();
            $id = DB::table('reservations')->insertGetId([
                'code' => $code, 'customer_id' => $customerId, 'pharmacy_medicine_id' => $offerId,
                'quantity' => $quantity, 'unit_price' => $offer->price, 'status' => 'active',
                'expires_at' => $expires, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $this->log($offerId, (int) $id, $customerId, 'hold', $quantity);

            return (object) ['id' => (int) $id, 'code' => $code, 'expires_at' => $expires->toDateTimeString()];
        }, 3);
    }

    /** The customer is at the counter: the hold ends and the boxes really leave the shelf. */
    public function pickUp(int $reservationId, int $userId): void
    {
        DB::transaction(function () use ($reservationId, $userId): void {
            $r = $this->lockActive($reservationId);

            if ($r->expires_at <= now()->toDateTimeString()) {
                throw new RuleViolation('reservation_expired');
            }
            $this->inventory->takeOldestFirst((int) $r->pharmacy_medicine_id, (int) $r->quantity, $userId, 'reservation', $reservationId);
            $this->close($r, 'picked_up', $userId);
        }, 3);
    }

    public function cancel(int $reservationId, int $userId, ?string $reason = null): void
    {
        DB::transaction(function () use ($reservationId, $userId, $reason): void {
            $this->close($this->lockActive($reservationId), 'cancelled', $userId, $reason);
        }, 3);
    }

    /**
     * Housekeeping for the scheduler. Availability is already correct without it;
     * this closes the rows, writes the audit log and tells the caller whom to notify.
     *
     * @return array<int, object{id: int, customer_id: int, code: string}>
     */
    public function expireDue(): array
    {
        $due = DB::select(
            "SELECT id, customer_id, code FROM reservations WHERE status = 'active' AND expires_at <= ? ORDER BY id LIMIT 500",
            [now()->toDateTimeString()]
        );
        $expired = [];

        foreach ($due as $row) {
            try {
                DB::transaction(fn () => $this->close($this->lockActive((int) $row->id), 'expired', null), 3);
                $expired[] = $row;
            } catch (RuleViolation) {
                // Collected or cancelled a moment ago by someone else.
            }
        }

        return $expired;
    }

    private function lockActive(int $reservationId): object
    {
        $offer = DB::selectOne('SELECT pm.id FROM pharmacy_medicine pm
            WHERE pm.id = (SELECT r.pharmacy_medicine_id FROM reservations r WHERE r.id = ?) FOR UPDATE', [$reservationId]);
        $r = $offer === null ? null : DB::selectOne('SELECT * FROM reservations WHERE id = ? FOR UPDATE', [$reservationId]);

        if ($r === null || $r->status !== 'active') {
            throw new RuleViolation('reservation_not_active');
        }

        return $r;
    }

    private function close(object $r, string $status, ?int $userId, ?string $reason = null): void
    {
        $now = now()->toDateTimeString();
        DB::update(
            'UPDATE reservations SET status = ?, closed_at = ?, closed_by = ?, cancel_reason = ?, updated_at = ? WHERE id = ?',
            [$status, $now, $userId, $reason, $now, $r->id]
        );
        $this->log((int) $r->pharmacy_medicine_id, (int) $r->id, $userId, 'release', -(int) $r->quantity, $reason);
    }

    private function log(int $offerId, int $reservationId, ?int $userId, string $type, int $change, ?string $reason = null): void
    {
        DB::table('inventory_logs')->insert([
            'pharmacy_medicine_id' => $offerId, 'reservation_id' => $reservationId, 'user_id' => $userId,
            'type' => $type, 'source' => $userId === null ? 'system' : 'reservation',
            'held_change' => $change, 'reason' => $reason, 'created_at' => now(),
        ]);
    }

    /** Read aloud at a counter, so no letters or digits that sound or look alike. */
    private function newCode(): string
    {
        $alphabet = 'ACDEFGHJKMNPQRTUVWXY34679';
        do {
            $code = '';
            for ($i = 0; $i < 8; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (DB::selectOne('SELECT id FROM reservations WHERE code = ?', [$code]) !== null);

        return $code;
    }
}
