<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = $request->user()
            ->orders()
            ->with(['package', 'payments'])
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return OrderResource::collection($query->paginate(15));
    }

    public function show(Request $request, int $order)
    {
        $found = $request->user()
            ->orders()
            ->with(['package', 'payments.receiver', 'statusLogs.changer'])
            ->findOrFail($order);

        return new OrderResource($found);
    }
}
