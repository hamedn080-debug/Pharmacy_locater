<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class AccessTest extends TestCase
{
    public function test_guests_can_search_but_not_reserve(): void
    {
        $this->get('/')->assertOk();
        $this->getJson('/api/v1/search?q=Panadol')->assertOk();
        $this->postJson('/api/v1/reservations', ['offer_id' => 1, 'quantity' => 1])->assertUnauthorized();
        $this->get('/account')->assertRedirect('/login');
    }

    public function test_each_role_stays_in_its_own_area(): void
    {
        $this->actingAs($this->user('customer1'));
        $this->get('/owner')->assertForbidden();
        $this->get('/admin')->assertForbidden();
        $this->getJson('/api/v1/admin/pharmacies')->assertForbidden();

        $this->actingAs($this->user('owner1'));
        $this->get('/owner')->assertOk();
        $this->getJson('/api/v1/admin/users')->assertForbidden();
        $this->postJson('/api/v1/reservations', ['offer_id' => 1, 'quantity' => 1])->assertForbidden();

        $this->actingAs($this->user('admin'));
        $this->get('/admin')->assertOk();
        $this->getJson('/api/v1/admin/overview')->assertOk();
        $this->getJson('/api/v1/owner/pharmacies')->assertForbidden();
    }

    public function test_nobody_can_register_as_administrator(): void
    {
        $form = ['name' => 'Test', 'email' => 'new@example.com', 'phone' => '0911111111', 'city_id' => 1,
            'password' => 'long-enough', 'password_confirmation' => 'long-enough'];

        $this->post('/register', $form + ['account' => 'admin'])->assertRedirect();
        $this->assertSame(0, User::where('email', 'new@example.com')->count());

        // Extra fields are ignored, not trusted.
        $this->post('/register', $form + ['account' => 'customer', 'role_id' => 1, 'status' => 'suspended'])->assertRedirect('/');
        $user = $this->user('new');
        $this->assertSame(['customer', 'active'], [$user->role->name, $user->status]);
    }

    public function test_a_suspended_user_is_out_immediately(): void
    {
        $customer = $this->user('customer1');
        $this->actingAs($this->user('admin'))->postJson("/api/v1/admin/users/{$customer->id}/status", ['status' => 'suspended'])->assertOk();

        $this->actingAs($this->user('customer1'))->getJson('/api/v1/reservations')->assertForbidden();
    }

    public function test_the_administrator_decides_with_a_reason(): void
    {
        $this->actingAs($this->user('admin'));
        $this->postJson('/api/v1/admin/pharmacies/8/decision', ['decision' => 'rejected'])->assertStatus(422);
        $this->postJson('/api/v1/admin/pharmacies/8/decision', ['decision' => 'suspended', 'reason' => 'test'])->assertStatus(422);
        $this->postJson('/api/v1/admin/pharmacies/8/decision', ['decision' => 'approved'])->assertOk();
        $this->getJson('/api/v1/pharmacies/8')->assertOk();
        $this->actingAs($this->user('owner2'))->getJson('/api/v1/notifications')->assertJsonPath('unread', 1);
    }

    public function test_a_medicine_can_be_stopped_everywhere(): void
    {
        $this->actingAs($this->user('admin'));
        $id = $this->getJson('/api/v1/admin/medicines?q=claritine')->json('medicines')[0]['id'];
        $this->postJson("/api/v1/admin/medicines/{$id}/toggle", ['is_active' => false])->assertStatus(422);
        $this->postJson("/api/v1/admin/medicines/{$id}/toggle", ['is_active' => false, 'reason' => 'سحب تشغيلة'])->assertOk();

        $this->assertSame([], $this->getJson('/api/v1/search?q=Claritine')->json('offers'));
    }

    public function test_a_new_medicine_is_an_alternative_of_the_same_composition(): void
    {
        $this->actingAs($this->user('admin'));
        $ingredient = collect($this->getJson('/api/v1/admin/medicines')->json('ingredients'))->firstWhere('name_en', 'Paracetamol')['id'];
        $this->postJson('/api/v1/admin/medicines', [
            'name_ar' => 'اختبار', 'name_en' => 'Testamol', 'dosage_form' => 'tablet', 'dispensing_type' => 'otc',
            'ingredients' => [['ingredient_id' => $ingredient, 'value' => '0.5', 'unit' => 'g']],
        ])->assertCreated();

        $this->assertContains('Testamol', array_column($this->getJson('/api/v1/search?q=Panadol 500')->json('alternatives'), 'name_en'));
    }
}
