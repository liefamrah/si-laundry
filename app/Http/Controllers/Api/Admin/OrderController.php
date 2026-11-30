<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function index(Request $request)
    {
        $query = Order::with(['customer', 'package'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->string('payment_status')->toString());
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%"));
            });
        }

        return OrderResource::collection($query->paginate(15));
    }

    public function store(StoreOrderRequest $request)
    {
        $order = $this->orders->create($request->validated(), $request->user());

        return (new OrderResource($order))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Order $order)
    {
        $order->load(['customer', 'package', 'payments.receiver', 'statusLogs.changer']);

        return new OrderResource($order);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $updated = $this->orders->advanceStatus($order, $request->user());

        return new OrderResource($updated);
    }
}
