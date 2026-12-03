<?php

namespace Tests\Feature\Api;

use App\Models\Order;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CustomerApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_view_own_orders_and_timeline_and_gets_404_for_others(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@laundry.test', 'password' => 'password', 'role' => 'admin']);
        $customerA = User::create(['name' => 'Pelanggan A', 'email' => 'a@laundry.test', 'password' => 'password', 'role' => 'customer']);
        $customerB = User::create(['name' => 'Pelanggan B', 'email' => 'b@laundry.test', 'password' => 'password', 'role' => 'customer']);
        $package = Package::create(['name' => 'Kiloan', 'pricing_type' => 'per_kg', 'price' => 7000, 'duration_hours' => 48]);

        $orderA = Order::create([
            'invoice_number' => 'LDR-20261201-001',
            'customer_id' => $customerA->id,
            'package_id' => $package->id,
            'created_by' => $admin->id,
            'quantity' => 3,
            'unit_price' => 7000,
            'total_price' => 21000,
            'status' => 'dicuci',
            'payment_status' => 'belum_bayar',
        ]);
        $orderA->statusLogs()->create(['status' => 'menunggu', 'changed_by' => $admin->id]);
        $orderA->statusLogs()->create(['status' => 'dicuci', 'changed_by' => $admin->id]);

        $orderB = Order::create([
            'invoice_number' => 'LDR-20261201-002',
            'customer_id' => $customerB->id,
            'package_id' => $package->id,
            'created_by' => $admin->id,
            'quantity' => 2,
            'unit_price' => 7000,
            'total_price' => 14000,
            'status' => 'selesai',
            'payment_status' => 'lunas',
        ]);

        Sanctum::actingAs($customerA);

        $this->getJson('/api/customer/orders')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.invoice_number', 'LDR-20261201-001');

        $this->getJson("/api/customer/orders/{$orderA->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data.status_logs');

        // Accessing another customer's order returns 404
        $this->getJson("/api/customer/orders/{$orderB->id}")
            ->assertNotFound();
    }

    public function test_customer_can_view_and_update_profile(): void
    {
        $customer = User::create([
            'name' => 'Pelanggan Lama',
            'email' => 'pelanggan@laundry.test',
            'password' => 'password',
            'role' => 'customer',
            'phone' => '08120000000',
        ]);

        Sanctum::actingAs($customer);

        $this->getJson('/api/customer/profile')
            ->assertOk()
            ->assertJsonPath('data.name', 'Pelanggan Lama');

        $this->putJson('/api/customer/profile', [
            'name' => 'Pelanggan Baru',
            'phone' => '08129999999',
            'address' => 'Jl. Pettarani No. 10',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Pelanggan Baru')
            ->assertJsonPath('data.phone', '08129999999');
    }

    public function test_customer_dashboard_shows_only_active_orders(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@laundry.test', 'password' => 'password', 'role' => 'admin']);
        $customer = User::create(['name' => 'Cust', 'email' => 'cust@laundry.test', 'password' => 'password', 'role' => 'customer']);
        $package = Package::create(['name' => 'Kiloan', 'pricing_type' => 'per_kg', 'price' => 7000, 'duration_hours' => 48]);

        Order::create([
            'invoice_number' => 'LDR-20261201-001',
            'customer_id' => $customer->id,
            'package_id' => $package->id,
            'created_by' => $admin->id,
            'quantity' => 2,
            'unit_price' => 7000,
            'total_price' => 14000,
            'status' => 'dicuci',
            'payment_status' => 'belum_bayar',
        ]);

        Order::create([
            'invoice_number' => 'LDR-20261201-002',
            'customer_id' => $customer->id,
            'package_id' => $package->id,
            'created_by' => $admin->id,
            'quantity' => 1,
            'unit_price' => 7000,
            'total_price' => 7000,
            'status' => 'selesai',
            'payment_status' => 'lunas',
        ]);

        Sanctum::actingAs($customer);

        $this->getJson('/api/customer/dashboard')
            ->assertOk()
            ->assertJsonPath('data.active_orders_count', 1)
            ->assertJsonPath('data.total_orders_count', 2)
            ->assertJsonCount(1, 'data.active_orders');
    }
}
