<?php

namespace Tests\Feature\Api;

use App\Models\Order;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderPaymentApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Laundry',
            'email' => 'admin@laundry.test',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $this->customer = User::create([
            'name' => 'Pelanggan Contoh',
            'email' => 'customer@laundry.test',
            'password' => 'password',
            'role' => 'customer',
        ]);
    }

    public function test_admin_can_create_orders_with_all_pricing_types_and_snapshot_price(): void
    {
        $perKg = Package::create(['name' => 'Kiloan Reguler', 'pricing_type' => 'per_kg', 'price' => 7000, 'duration_hours' => 48]);
        $perItem = Package::create(['name' => 'Cuci Jas', 'pricing_type' => 'per_item', 'price' => 15000, 'duration_hours' => 72]);
        $flat = Package::create(['name' => 'Express Flat', 'pricing_type' => 'flat', 'price' => 25000, 'duration_hours' => 12]);

        Sanctum::actingAs($this->admin);

        $r1 = $this->postJson('/api/admin/orders', [
            'customer_id' => $this->customer->id,
            'package_id' => $perKg->id,
            'quantity' => 4.5,
            'notes' => 'Pisahkan pakaian putih',
        ]);

        $r1->assertCreated()
            ->assertJsonPath('data.unit_price', 7000)
            ->assertJsonPath('data.total_price', 31500)
            ->assertJsonPath('data.status', 'menunggu')
            ->assertJsonPath('data.payment_status', 'belum_bayar');

        $r2 = $this->postJson('/api/admin/orders', [
            'customer_id' => $this->customer->id,
            'package_id' => $perItem->id,
            'quantity' => 2,
        ]);

        $r2->assertCreated()->assertJsonPath('data.total_price', 30000);

        $r3 = $this->postJson('/api/admin/orders', [
            'customer_id' => $this->customer->id,
            'package_id' => $flat->id,
            'quantity' => 5,
        ]);

        $r3->assertCreated()
            ->assertJsonPath('data.quantity', 1)
            ->assertJsonPath('data.total_price', 25000);

        // Changing package price does not mutate existing order snapshot
        $perKg->update(['price' => 10000]);
        $this->assertSame(7000, Order::find($r1->json('data.id'))->unit_price);

        // Initial status log recorded
        $this->assertDatabaseHas('order_status_logs', [
            'order_id' => $r1->json('data.id'),
            'status' => 'menunggu',
            'changed_by' => $this->admin->id,
        ]);
    }

    public function test_create_order_fails_when_quantity_missing(): void
    {
        $package = Package::create(['name' => 'Kiloan', 'pricing_type' => 'per_kg', 'price' => 7000, 'duration_hours' => 48]);

        Sanctum::actingAs($this->admin);

        $this->postJson('/api/admin/orders', [
            'customer_id' => $this->customer->id,
            'package_id' => $package->id,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity']);
    }

    public function test_admin_can_advance_status_sequentially_and_cannot_advance_after_selesai(): void
    {
        $package = Package::create(['name' => 'Kiloan', 'pricing_type' => 'per_kg', 'price' => 7000, 'duration_hours' => 48]);

        Sanctum::actingAs($this->admin);

        $orderId = $this->postJson('/api/admin/orders', [
            'customer_id' => $this->customer->id,
            'package_id' => $package->id,
            'quantity' => 3,
        ])->json('data.id');

        foreach (['dicuci', 'dikeringkan', 'disetrika', 'selesai'] as $expected) {
            $this->patchJson("/api/admin/orders/{$orderId}/status")
                ->assertOk()
                ->assertJsonPath('data.status', $expected);
        }

        // Cannot advance past selesai
        $this->patchJson("/api/admin/orders/{$orderId}/status")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        // 5 status logs total (menunggu -> selesai)
        $this->getJson("/api/admin/orders/{$orderId}")
            ->assertOk()
            ->assertJsonCount(5, 'data.status_logs');
    }

    public function test_admin_can_record_partial_and_full_payment_and_rejects_overpayment(): void
    {
        $package = Package::create(['name' => 'Kiloan', 'pricing_type' => 'per_kg', 'price' => 7000, 'duration_hours' => 48]);

        Sanctum::actingAs($this->admin);

        $orderId = $this->postJson('/api/admin/orders', [
            'customer_id' => $this->customer->id,
            'package_id' => $package->id,
            'quantity' => 4.5, // total 31500
        ])->json('data.id');

        // Partial payment -> sebagian
        $this->postJson("/api/admin/orders/{$orderId}/payments", [
            'amount' => 15000,
            'method' => 'tunai',
        ])->assertCreated()
            ->assertJsonPath('data.amount', 15000)
            ->assertJsonPath('data.payment_status', 'sebagian');

        // Overpayment rejected with 422
        $this->postJson("/api/admin/orders/{$orderId}/payments", [
            'amount' => 20000,
            'method' => 'qris',
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'Jumlah pembayaran melebihi sisa tagihan.')
            ->assertJsonValidationErrors(['amount']);

        // Pay remaining exact amount -> lunas
        $this->postJson("/api/admin/orders/{$orderId}/payments", [
            'amount' => 16500,
            'method' => 'transfer',
        ])->assertCreated()
            ->assertJsonPath('data.payment_status', 'lunas');

        // Paying again after lunas rejected with 422
        $this->postJson("/api/admin/orders/{$orderId}/payments", [
            'amount' => 1000,
            'method' => 'tunai',
        ])->assertUnprocessable();

        // Order detail shows payments, paid_amount, remaining_amount
        $this->getJson("/api/admin/orders/{$orderId}")
            ->assertOk()
            ->assertJsonPath('data.paid_amount', 31500)
            ->assertJsonPath('data.remaining_amount', 0)
            ->assertJsonCount(2, 'data.payments');
    }
}
