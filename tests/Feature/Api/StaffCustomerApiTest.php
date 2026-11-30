<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StaffCustomerApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_manage_admin_staff_accounts(): void
    {
        $owner = User::create(['name' => 'Owner', 'email' => 'owner@laundry.test', 'password' => 'password', 'role' => 'owner']);
        $customer = User::create(['name' => 'Cust', 'email' => 'cust@laundry.test', 'password' => 'password', 'role' => 'customer']);

        Sanctum::actingAs($owner);

        $create = $this->postJson('/api/owner/staff', [
            'name' => 'Admin Baru',
            'email' => 'admin2@laundry.test',
            'password' => 'password123',
            'phone' => '08111111111',
        ]);

        $create->assertCreated()
            ->assertJsonPath('data.role', 'admin');

        $staffId = $create->json('data.id');

        $this->getJson('/api/owner/staff')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->putJson("/api/owner/staff/{$staffId}", [
            'name' => 'Admin Diubah',
            'email' => 'admin2@laundry.test',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Admin Diubah');

        // Cannot modify a customer via staff endpoint
        $this->putJson("/api/owner/staff/{$customer->id}", [
            'name' => 'Hack',
        ])->assertNotFound();

        $this->deleteJson("/api/owner/staff/{$staffId}")
            ->assertOk();
    }

    public function test_admin_can_manage_customers_and_cannot_access_owner_accounts(): void
    {
        $owner = User::create(['name' => 'Owner', 'email' => 'owner@laundry.test', 'password' => 'password', 'role' => 'owner']);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@laundry.test', 'password' => 'password', 'role' => 'admin']);

        Sanctum::actingAs($admin);

        $create = $this->postJson('/api/admin/customers', [
            'name' => 'Siti Aminah',
            'email' => 'siti@laundry.test',
            'phone' => '08222222222',
            'address' => 'Makassar',
        ]);

        $create->assertCreated()
            ->assertJsonPath('data.role', 'customer');

        $customerId = $create->json('data.id');

        $this->getJson('/api/admin/customers?search=Siti')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson("/api/admin/customers/{$customerId}")
            ->assertOk()
            ->assertJsonPath('data.email', 'siti@laundry.test');

        $this->putJson("/api/admin/customers/{$customerId}", [
            'name' => 'Siti Aminah Updated',
            'phone' => '08333333333',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Siti Aminah Updated');

        // Admin cannot view owner via customer endpoint
        $this->getJson("/api/admin/customers/{$owner->id}")->assertNotFound();

        // Admin cannot access owner staff endpoint
        $this->getJson('/api/owner/staff')->assertForbidden();
    }
}
