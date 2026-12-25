<?php

namespace App\Services;

use App\Exceptions\RuleViolation;
use Illuminate\Support\Facades\DB;

/**
 * Every change of a physical quantity goes through this class, and every change
 * writes one line per batch in inventory_logs inside the same transaction.
 */
class InventoryService
{
    public function __construct(private readonly Availability $availability) {}

    /** New stock. Repeating a batch number adds to the same batch. */
    public function addBatch(int $offerId, string $batchNumber, string $expiryDate, int $quantity, int $userId, string $source = 'manual'): int
    {
        return DB::transaction(function () use ($offerId, $batchNumber, $expiryDate, $quantity, $userId, $source): int {
            $this->lock($offerId);
            $batch = DB::selectOne(
                'SELECT id, quantity, expiry_date FROM stock_batches WHERE pharmacy_medicine_id = ? AND batch_number = ? FOR UPDATE',
                [$offerId, $batchNumber]
            );

            if ($batch !== null && substr((string) $batch->expiry_date, 0, 10) !== $expiryDate) {
                // One batch has one expiry date. A different date means a typing mistake.
                throw new RuleViolation('batch_expiry_mismatch', ['date' => substr((string) $batch->expiry_date, 0, 10)]);
            }

            $before = (int) ($batch->quantity ?? 0);
            $batchId = $batch->id ?? DB::table('stock_batches')->insertGetId([
                'pharmacy_medicine_id' => $offerId, 'batch_number' => $batchNumber,
                'expiry_date' => $expiryDate, 'quantity' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->setQuantity($offerId, (int) $batchId, $before, $before + $quantity, 'stock_in', $userId, $source);

            return (int) $batchId;
        }, 3);
    }

    /** A sale at the counter. Units on hold for a customer cannot be sold. */
    public function dispense(int $offerId, int $quantity, int $userId): void
    {
        DB::transaction(function () use ($offerId, $quantity, $userId): void {
            $this->lock($offerId);
            $available = $this->availability->find($offerId)->available;

            if ($quantity > $available) {
                throw new RuleViolation('not_enough_stock', ['available' => $available]);
            }
            $this->takeOldestFirst($offerId, $quantity, $userId, 'manual');
        }, 3);
    }

    /** Stock count: the shelf says something else than the system. */
    public function adjust(int $batchId, int $countedQuantity, string $reason, int $userId): void
    {
        DB::transaction(function () use ($batchId, $countedQuantity, $reason, $userId): void {
            $batch = $this->lockBatch($batchId);

            if ((int) $batch->quantity !== $countedQuantity) {
                $this->setQuantity((int) $batch->pharmacy_medicine_id, $batchId, (int) $batch->quantity, $countedQuantity, 'adjustment', $userId, 'manual', $reason);
            }
        }, 3);
    }

    public function disposeExpired(int $batchId, int $userId): void
    {
        DB::transaction(function () use ($batchId, $userId): void {
            $batch = $this->lockBatch($batchId);

            if (substr((string) $batch->expiry_date, 0, 10) >= now()->toDateString()) {
                throw new RuleViolation('batch_not_expired');
            }
            if ((int) $batch->quantity > 0) {
                $this->setQuantity((int) $batch->pharmacy_medicine_id, $batchId, (int) $batch->quantity, 0, 'expired_disposal', $userId, 'manual');
            }
        }, 3);
    }

    /**
     * FEFO: first expired, first out. May need several batches for one sale.
     * The caller must already hold the lock from lock().
     */
    public function takeOldestFirst(int $offerId, int $quantity, int $userId, string $source, ?int $reservationId = null): void
    {
        $batches = DB::select(
            'SELECT id, quantity FROM stock_batches
              WHERE pharmacy_medicine_id = ? AND expiry_date >= ? AND quantity > 0
              ORDER BY expiry_date, id FOR UPDATE',
            [$offerId, now()->toDateString()]
        );

        foreach ($batches as $batch) {
            if ($quantity === 0) {
                break;
            }
            $take = min($quantity, (int) $batch->quantity);
            $this->setQuantity($offerId, (int) $batch->id, (int) $batch->quantity, (int) $batch->quantity - $take, 'dispense', $userId, $source, null, $reservationId);
            $quantity -= $take;
        }

        if ($quantity > 0) {
            throw new RuleViolation('not_enough_stock', ['available' => 0]);     // rolls everything back
        }
    }

    /**
     * Locks one medicine in one pharmacy until the transaction ends. Everyone who
     * changes or promises its stock takes this lock first, so they queue up.
     */
    public function lock(int $offerId): object
    {
        return DB::selectOne('SELECT id, pharmacy_id, price FROM pharmacy_medicine WHERE id = ? FOR UPDATE', [$offerId])
            ?? throw new RuleViolation('offer_not_found');
    }

    private function lockBatch(int $batchId): object
    {
        // Same order as everywhere else (item, then batch) so two requests never wait for each other.
        $offer = DB::selectOne('SELECT pm.id FROM pharmacy_medicine pm
            WHERE pm.id = (SELECT b.pharmacy_medicine_id FROM stock_batches b WHERE b.id = ?) FOR UPDATE', [$batchId]);

        return ($offer === null ? null : DB::selectOne('SELECT * FROM stock_batches WHERE id = ? FOR UPDATE', [$batchId]))
            ?? throw new RuleViolation('batch_not_found');
    }

    private function setQuantity(int $offerId, int $batchId, int $before, int $after, string $type, int $userId, string $source, ?string $reason = null, ?int $reservationId = null): void
    {
        $now = now();
        DB::update('UPDATE stock_batches SET quantity = ?, updated_at = ? WHERE id = ?', [$after, $now->toDateTimeString(), $batchId]);
        DB::table('inventory_logs')->insert([
            'pharmacy_medicine_id' => $offerId, 'stock_batch_id' => $batchId, 'reservation_id' => $reservationId,
            'user_id' => $userId, 'type' => $type, 'source' => $source, 'reason' => $reason,
            'quantity_before' => $before, 'quantity_after' => $after, 'quantity_change' => $after - $before,
            'created_at' => $now,
        ]);
        DB::update('UPDATE pharmacies SET stock_updated_at = ? WHERE id = (SELECT pharmacy_id FROM pharmacy_medicine WHERE id = ?)', [$now->toDateTimeString(), $offerId]);
    }
}
