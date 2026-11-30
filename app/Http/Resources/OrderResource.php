<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $paidAmount = $this->relationLoaded('payments')
            ? (int) $this->payments->sum('amount')
            : null;

        return [
            'id' => $this->id,
            'invoice_number' => $this->invoice_number,
            'customer' => $this->whenLoaded('customer', fn () => [
                'id' => $this->customer->id,
                'name' => $this->customer->name,
            ]),
            'package' => $this->whenLoaded('package', fn () => [
                'id' => $this->package->id,
                'name' => $this->package->name,
                'pricing_type' => $this->package->pricing_type,
            ]),
            'quantity' => (float) $this->quantity,
            'unit_price' => $this->unit_price,
            'total_price' => $this->total_price,
            'paid_amount' => $this->when($paidAmount !== null, $paidAmount),
            'remaining_amount' => $this->when($paidAmount !== null, fn () => max(0, $this->total_price - $paidAmount)),
            'status' => $this->status,
            'payment_status' => $this->payment_status,
            'estimated_done_at' => $this->estimated_done_at?->toIso8601String(),
            'notes' => $this->notes,
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
            'status_logs' => $this->whenLoaded('statusLogs', fn () => $this->statusLogs->map(fn ($log) => [
                'id' => $log->id,
                'status' => $log->status,
                'changed_by' => $log->relationLoaded('changer') && $log->changer
                    ? ['id' => $log->changer->id, 'name' => $log->changer->name]
                    : $log->changed_by,
                'created_at' => $log->created_at?->toIso8601String(),
            ])->values()),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
