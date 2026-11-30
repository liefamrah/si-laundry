<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Order;
use App\Services\OrderService;

class PaymentController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function store(StorePaymentRequest $request, Order $order)
    {
        $payment = $this->orders->recordPayment($order, $request->validated(), $request->user());

        return (new PaymentResource($payment))
            ->response()
            ->setStatusCode(201);
    }
}
