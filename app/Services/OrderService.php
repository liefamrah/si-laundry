<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use App\Services\Pricing\FlatCalculator;
use App\Services\Pricing\PerItemCalculator;
use App\Services\Pricing\PerKgCalculator;
use App\Services\Pricing\PriceCalculator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function create(array $data, User $admin): Order
    {
        $package = Package::where('is_active', true)->findOrFail($data['package_id']);
        $quantity = $package->pricing_type === 'flat' ? 1.0 : (float) $data['quantity'];

        return DB::transaction(function () use ($data, $admin, $package, $quantity) {
            $order = Order::create([
                'invoice_number' => $this->generateInvoiceNumber(),
                'customer_id' => $data['customer_id'],
                'package_id' => $package->id,
                'created_by' => $admin->id,
                'quantity' => $quantity,
                'unit_price' => $package->price,
                'total_price' => $this->calculatorFor($package)->calculate($package->price, $quantity),
                'status' => 'menunggu',
                'payment_status' => 'belum_bayar',
                'estimated_done_at' => now()->addHours($package->duration_hours),
                'notes' => $data['notes'] ?? null,
            ]);

            $order->statusLogs()->create([
                'status' => 'menunggu',
                'changed_by' => $admin->id,
            ]);

            return $order->load(['customer', 'package']);
        });
    }

    public function advanceStatus(Order $order, User $admin): Order
    {
        return DB::transaction(function () use ($order, $admin) {
            $lockedOrder = Order::lockForUpdate()->findOrFail($order->id);
            $nextStatus = $lockedOrder->nextStatus();

            if ($nextStatus === null) {
                throw ValidationException::withMessages([
                    'status' => ['Pesanan sudah selesai dan status tidak dapat diubah lagi.'],
                ]);
            }

            $lockedOrder->update(['status' => $nextStatus]);
            $lockedOrder->statusLogs()->create([
                'status' => $nextStatus,
                'changed_by' => $admin->id,
            ]);

            return $lockedOrder->load(['customer', 'package', 'statusLogs.changer', 'payments.receiver']);
        });
    }

    public function recordPayment(Order $order, array $data, User $admin): Payment
    {
        return DB::transaction(function () use ($order, $data, $admin) {
            $lockedOrder = Order::lockForUpdate()->findOrFail($order->id);
            $paidSoFar = (int) $lockedOrder->payments()->sum('amount');
            $remaining = $lockedOrder->total_price - $paidSoFar;
            $amount = (int) $data['amount'];

            if ($remaining <= 0 || $amount > $remaining) {
                throw ValidationException::withMessages([
                    'amount' => ['Jumlah pembayaran melebihi sisa tagihan.'],
                ]);
            }

            $payment = $lockedOrder->payments()->create([
                'received_by' => $admin->id,
                'amount' => $amount,
                'method' => $data['method'],
                'paid_at' => now(),
            ]);

            $newTotalPaid = $paidSoFar + $amount;
            $lockedOrder->update([
                'payment_status' => $newTotalPaid >= $lockedOrder->total_price ? 'lunas' : 'sebagian',
            ]);

            return $payment->load(['order', 'receiver']);
        });
    }

    private function calculatorFor(Package $package): PriceCalculator
    {
        return match ($package->pricing_type) {
            'flat' => new FlatCalculator,
            'per_item' => new PerItemCalculator,
            default => new PerKgCalculator,
        };
    }

    private function generateInvoiceNumber(): string
    {
        $prefix = 'LDR-'.now()->format('Ymd').'-';

        $lastInvoice = Order::where('invoice_number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('invoice_number')
            ->value('invoice_number');

        $nextSequence = $lastInvoice
            ? ((int) substr($lastInvoice, strlen($prefix))) + 1
            : 1;

        return $prefix.str_pad((string) $nextSequence, 3, '0', STR_PAD_LEFT);
    }
}
