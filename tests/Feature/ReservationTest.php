<?php

namespace Tests\Feature;

use App\Services\ReservationService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReservationTest extends TestCase
{
    private function reserve(int $offer, int $quantity = 1)
    {
        return $this->postJson('/api/v1/reservations', ['offer_id' => $offer, 'quantity' => $quantity]);
    }

    public function test_reserve_then_collect_with_the_code(): void
    {
        $offer = $this->offer('Panadol 500', 1);
        $shelf = $this->shelf($offer);
        $hold = $this->actingAs($this->user('customer2'))->reserve($offer, 2)->assertCreated()->json();
        $this->assertSame($shelf, $this->shelf($offer));                    // a hold is a promise only

        $this->actingAs($this->user('owner1'));
        $this->postJson("/api/v1/owner/reservations/{$hold['id']}/pick-up", ['code' => 'WRONG123'])->assertStatus(422);
        $this->postJson("/api/v1/owner/reservations/{$hold['id']}/pick-up", ['code' => strtolower($hold['code'])])->assertOk();
        $this->assertSame($shelf - 2, $this->shelf($offer));

        $this->postJson("/api/v1/owner/reservations/{$hold['id']}/pick-up", ['code' => $hold['code']])
            ->assertStatus(422)->assertJsonPath('rule', 'reservation_not_active');
    }

    public function test_the_last_box_is_already_promised(): void
    {
        $this->actingAs($this->user('customer2'))->reserve($this->offer('Coartem 20/120', 3))
            ->assertStatus(422)->assertJsonPath('rule', 'not_enough_stock');
    }

    public function test_limits_per_customer(): void
    {
        $offer = $this->offer('Paracetamol 500 (generic)', 2);
        DB::table('reservations')->where('status', 'active')->update(['expires_at' => now()->subMinutes(1)]);
        $this->actingAs($this->user('customer2'));

        $this->reserve($offer, 6)->assertStatus(422)->assertJsonPath('rule', 'too_many_units');
        for ($i = 0; $i < 3; $i++) {
            $this->reserve($offer)->assertCreated();
        }
        $this->reserve($offer)->assertStatus(422)->assertJsonPath('rule', 'too_many_holds');
    }

    public function test_a_controlled_medicine_cannot_be_reserved(): void
    {
        $this->actingAs($this->user('customer2'))->reserve($this->offer('Diazepam 5', 1))
            ->assertStatus(422)->assertJsonPath('rule', 'controlled_medicine');
    }

    public function test_only_my_own_reservation_can_be_cancelled(): void
    {
        $id = $this->actingAs($this->user('customer2'))->reserve($this->offer('Panadol 500', 5))->json('id');

        $this->actingAs($this->user('customer1'))->deleteJson("/api/v1/reservations/{$id}")->assertForbidden();
        $this->actingAs($this->user('customer2'))->deleteJson("/api/v1/reservations/{$id}")->assertOk();
    }

    public function test_another_owner_cannot_collect_or_cancel(): void
    {
        $hold = $this->actingAs($this->user('customer2'))->reserve($this->offer('Panadol 500', 1))->json();

        $this->actingAs($this->user('owner2'));
        $this->postJson("/api/v1/owner/reservations/{$hold['id']}/pick-up", ['code' => $hold['code']])->assertForbidden();
        $this->postJson("/api/v1/owner/reservations/{$hold['id']}/cancel", ['reason' => 'test'])->assertForbidden();
    }

    public function test_an_expired_hold_gives_the_boxes_back(): void
    {
        $offer = $this->offer('Coartem 20/120', 3);                         // one box, held by customer1
        DB::table('reservations')->where('pharmacy_medicine_id', $offer)->update(['expires_at' => now()->subMinutes(1)]);

        $this->actingAs($this->user('customer2'))->reserve($offer)->assertCreated();
        app(ReservationService::class)->expireDue();
        $this->assertSame('expired', DB::table('reservations')->where('code', 'DEMO0001')->value('status'));
    }
}
