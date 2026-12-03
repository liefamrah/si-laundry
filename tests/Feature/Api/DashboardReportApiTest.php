<?php

namespace Tests\Feature\Api;

use App\Models\Order;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardReportApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_dashboard_orders_and_report_compute_revenue_from_payments(): void
    {
        $owner = User::create(['name' => 'Owner', 'email' => 'owner@laundry.test', 'password' => 'password', 'role' => 'owner']);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@laundry.test', 'password' => 'password', 'role' => 'admin']);
        $customer = User::create(['name' => 'Budi', 'email' => 'budi@laundry.test', 'password' => 'password', 'role' => 'customer']);
        $package = Package::create(['name' => 'Kiloan', 'pricing_type' => 'per_kg', 'price' => 7000, 'duration_hours' => 48]);

        // Order total 35000, paid only 15000 -> revenue MUST be 15000 (from payments), not 35000
        $order = Order::create([
            'invoice_number' => 'LDR-20261201-001',
            'customer_id' => $customer->id,
            'package_id' => $package->id,
            'created_by' => $admin->id,
            'quantity' => 5,
            'unit_price' => 7000,
            'total_price' => 35000,
            'status' => 'dicuci',
            'payment_status' => 'sebagian',
        ]);

        Payment::create([
            'order_id' => $order->id,
            'received_by' => $admin->id,
            'amount' => 15000,
            'method' => 'qris',
            'paid_at' => now(),
        ]);

        Sanctum::actingAs($owner);

        $this->getJson('/api/owner/dashboard')
            ->assertOk()
            ->assertJsonPath('data.today_revenue', 15000)
            ->assertJsonPath('data.total_revenue', 15000)
            ->assertJsonPath('data.total_orders', 1)
            ->assertJsonPath('data.unpaid_orders', 1)
            ->assertJsonPath('data.orders_by_status.dicuci', 1);

        $this->getJson('/api/owner/orders?status=dicuci&search=Budi')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $today = now()->toDateString();
        $this->getJson("/api/owner/reports?from={$today}&to={$today}")
            ->assertOk()
            ->assertJsonPath('data.total_revenue', 15000)
            ->assertJsonPath('data.total_billed', 35000)
            ->assertJsonPath('data.revenue_by_method.qris', 15000)
            ->assertJsonPath('data.total_orders', 1);
    }

    public function test_admin_dashboard_returns_queue_and_unpaid_orders(): void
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
            'status' => 'menunggu',
            'payment_status' => 'belum_bayar',
        ]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('data.queue_by_status.menunggu', 1)
            ->assertJsonPath('data.unpaid_orders_count', 1)
            ->assertJsonCount(1, 'data.unpaid_orders');

        // Admin cannot access owner dashboard/reports
        $this->getJson('/api/owner/dashboard')->assertForbidden();
        $this->getJson('/api/owner/reports')->assertForbidden();
    }
}
