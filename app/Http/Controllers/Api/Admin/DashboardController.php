<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $statusCounts = Order::select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $queueByStatus = [];
        foreach (Order::STATUSES as $status) {
            $queueByStatus[$status] = (int) ($statusCounts[$status] ?? 0);
        }

        $unpaidOrders = Order::with(['customer', 'package', 'payments'])
            ->whereIn('payment_status', ['belum_bayar', 'sebagian'])
            ->latest()
            ->get();

        return response()->json([
            'data' => [
                'queue_by_status' => $queueByStatus,
                'unpaid_orders_count' => $unpaidOrders->count(),
                'unpaid_orders' => OrderResource::collection($unpaidOrders),
            ],
        ]);
    }
}
