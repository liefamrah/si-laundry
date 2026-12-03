<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $activeOrders = $user->orders()
            ->with(['package', 'payments', 'statusLogs.changer'])
            ->where('status', '!=', 'selesai')
            ->latest()
            ->get();

        return response()->json([
            'data' => [
                'active_orders_count' => $activeOrders->count(),
                'total_orders_count' => $user->orders()->count(),
                'active_orders' => OrderResource::collection($activeOrders),
            ],
        ]);
    }
}
