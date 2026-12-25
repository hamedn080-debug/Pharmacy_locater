<?php

namespace Tests\Feature;

use App\Models\StockBatch;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->user('owner1'));
    }

    public function test_a_sale_takes_the_batch_that_expires_first(): void
    {
        $offer = $this->offer('Panadol 500', 1);          // 12 expire next month, 30 later, 8 already expired
        $today = fn () => $this->getJson('/api/v1/owner/pharmacies/1/dashboard')->assertOk()->json('daily')[13]['units'];
        $before = $today();
        $this->postJson("/api/v1/owner/inventory/{$offer}/dispense", ['quantity' => 15])->assertOk();
        $this->assertSame($before + 15, $today());                // the chart reads the same log

        $left = fn (string $batch) => (int) StockBatch::where('batch_number', $batch)->value('quantity');
        $this->assertSame([0, 27, 8], [$left('PN-101'), $left('PN-102'), $left('PN-090')]);
    }

    public function test_expired_boxes_cannot_be_sold_but_can_be_disposed(): void
    {
        $offer = $this->offer('Brufen 400', 1);
        $batch = StockBatch::where('batch_number', 'BR-1')->value('id');

        $this->postJson("/api/v1/owner/inventory/{$offer}/dispense", ['quantity' => 1])->assertStatus(422);
        $this->postJson("/api/v1/owner/batches/{$batch}/dispose")->assertOk();
        $this->assertSame(0, $this->shelf($offer));
    }

    public function test_same_batch_with_another_expiry_date_is_refused(): void
    {
        $offer = $this->offer('Augmentin 625', 1);
        $this->postJson("/api/v1/owner/inventory/{$offer}/batches", [
            'batch_number' => 'AG-7', 'expiry_date' => now()->addDays(400)->toDateString(), 'quantity' => 5,
        ])->assertStatus(422)->assertJsonPath('rule', 'batch_expiry_mismatch');
    }

    public function test_every_change_is_in_the_log_with_the_person(): void
    {
        $batch = StockBatch::where('batch_number', 'AX-11')->value('id');
        $this->postJson("/api/v1/owner/batches/{$batch}/adjust", ['quantity' => 2])->assertStatus(422);      // a reason is required
        $this->postJson("/api/v1/owner/batches/{$batch}/adjust", ['quantity' => 2, 'reason' => 'علبة تالفة'])->assertOk();

        $log = $this->getJson('/api/v1/owner/pharmacies/1/logs')->assertOk()->json('logs')[0];
        $this->assertSame(['adjustment', -1, 'علبة تالفة'], [$log['type'], $log['quantity_change'], $log['reason']]);
        $this->assertSame($this->user('owner1')->name, $log['user']);
    }

    public function test_new_stock_tells_the_people_who_wait(): void
    {
        // customer2 waits for this medicine. Pharmacy 1 has it on the list, but every box has expired.
        $id = $this->offer('Brufen 400', 1);
        $batch = ['batch_number' => 'T-1', 'expiry_date' => now()->addDays(300)->toDateString(), 'quantity' => 10];

        $this->postJson("/api/v1/owner/inventory/{$id}/batches", $batch)->assertCreated()->assertJsonPath('notified', 1);
        $this->postJson("/api/v1/owner/inventory/{$id}/batches", $batch)->assertCreated()->assertJsonPath('notified', 0);
        $this->actingAs($this->user('customer2'))->getJson('/api/v1/notifications')->assertJsonPath('unread', 1);
    }

    public function test_an_owner_cannot_touch_another_pharmacy(): void
    {
        $offer = $this->offer('Coartem 20/120', 3);
        $batch = StockBatch::where('batch_number', 'CO-2')->value('id');

        $this->getJson('/api/v1/owner/pharmacies/3/inventory')->assertForbidden();
        $this->getJson('/api/v1/owner/pharmacies/3/dashboard')->assertForbidden();
        $this->putJson("/api/v1/owner/inventory/{$offer}", ['price' => 1, 'reorder_level' => 1])->assertForbidden();
        $this->postJson("/api/v1/owner/inventory/{$offer}/dispense", ['quantity' => 1])->assertForbidden();
        $this->postJson("/api/v1/owner/batches/{$batch}/adjust", ['quantity' => 0, 'reason' => 'test'])->assertForbidden();
    }

    public function test_opening_hours_after_midnight_are_saved(): void
    {
        $this->putJson('/api/v1/owner/pharmacies/1/hours', ['is_24h' => false, 'hours' => [
            ['day_of_week' => 4, 'opens_at' => '16:00', 'closes_at' => '02:00'],
        ]])->assertOk();
        $this->getJson('/api/v1/owner/pharmacies')->assertJsonPath('pharmacies.0.hours.0.closes_at', '02:00:00');

        $this->putJson('/api/v1/owner/pharmacies/1/hours', ['is_24h' => false, 'hours' => [
            ['day_of_week' => 4, 'opens_at' => '08:00', 'closes_at' => '08:00'],
        ]])->assertStatus(422);
    }
}
