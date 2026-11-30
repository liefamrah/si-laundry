<?php

namespace Tests\Feature\Api;

use App\Models\Order;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PackageApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_crud_packages(): void
    {
        $owner = User::create([
            'name' => 'Pemilik',
            'email' => 'owner@laundry.test',
            'password' => 'password',
            'role' => 'owner',
        ]);
        Sanctum::actingAs($owner);

        $create = $this->postJson('/api/owner/packages', [
            'name' => 'Kiloan Reguler',
            'description' => 'Cuci kering setrika 2 hari',
            'pricing_type' => 'per_kg',
            'price' => 7000,
            'duration_hours' => 48,
        ]);

        $create->assertCreated()
            ->assertJsonPath('data.name', 'Kiloan Reguler')
            ->assertJsonPath('data.price', 7000);

        $id = $create->json('data.id');

        $this->getJson('/api/owner/packages')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson("/api/owner/packages/{$id}")
            ->assertOk()
            ->assertJsonPath('data.pricing_type', 'per_kg');

        $this->putJson("/api/owner/packages/{$id}", [
            'name' => 'Kiloan Reguler Plus',
            'price' => 8000,
        ])->assertOk()
            ->assertJsonPath('data.name', 'Kiloan Reguler Plus')
            ->assertJsonPath('data.price', 8000);

        $this->deleteJson("/api/owner/packages/{$id}")
            ->assertOk();

        $this->assertDatabaseMissing('packages', ['id' => $id]);
    }

    public function test_cannot_delete_package_already_used_in_orders(): void
    {
        $owner = User::create(['name' => 'Owner', 'email' => 'owner@laundry.test', 'password' => 'password', 'role' => 'owner']);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@laundry.test', 'password' => 'password', 'role' => 'admin']);
        $customer = User::create(['name' => 'Customer', 'email' => 'cust@laundry.test', 'password' => 'password', 'role' => 'customer']);

        $package = Package::create([
            'name' => 'Kiloan Reguler',
            'pricing_type' => 'per_kg',
            'price' => 7000,
            'duration_hours' => 48,
            'is_active' => true,
        ]);

        Order::create([
            'invoice_number' => 'LDR-20261130-001',
            'customer_id' => $customer->id,
            'package_id' => $package->id,
            'created_by' => $admin->id,
            'quantity' => 2,
            'unit_price' => 7000,
            'total_price' => 14000,
            'status' => 'menunggu',
            'payment_status' => 'belum_bayar',
        ]);

        Sanctum::actingAs($owner);

        $this->deleteJson("/api/owner/packages/{$package->id}")
            ->assertUnprocessable();

        $this->assertDatabaseHas('packages', ['id' => $package->id]);
    }

    public function test_customer_is_forbidden_from_owner_packages_but_can_view_active_packages(): void
    {
        $customer = User::create(['name' => 'Customer', 'email' => 'cust@laundry.test', 'password' => 'password', 'role' => 'customer']);

        Package::create(['name' => 'Aktif', 'pricing_type' => 'per_kg', 'price' => 7000, 'duration_hours' => 48, 'is_active' => true]);
        Package::create(['name' => 'Nonaktif', 'pricing_type' => 'flat', 'price' => 20000, 'duration_hours' => 24, 'is_active' => false]);

        Sanctum::actingAs($customer);

        $this->getJson('/api/owner/packages')->assertForbidden();

        $this->getJson('/api/packages')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Aktif');
    }
}
