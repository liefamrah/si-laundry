<?php

namespace App\Http\Controllers\Api\Owner;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = $validated['from'] ?? now()->startOfMonth()->toDateString();
        $to = $validated['to'] ?? now()->toDateString();

        $paymentsQuery = Payment::whereDate('paid_at', '>=', $from)
            ->whereDate('paid_at', '<=', $to);

        $revenueByMethod = (clone $paymentsQuery)
            ->select('method', DB::raw('SUM(amount) as total'))
            ->groupBy('method')
            ->pluck('total', 'method')
            ->map(fn ($total) => (int) $total)
            ->all();

        $ordersQuery = Order::whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to);

        $statusCounts = (clone $ordersQuery)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $ordersByStatus = [];
        foreach (Order::STATUSES as $status) {
            $ordersByStatus[$status] = (int) ($statusCounts[$status] ?? 0);
        }

        $orders = (clone $ordersQuery)
            ->with(['customer', 'package', 'payments'])
            ->latest()
            ->get();

        return response()->json([
            'data' => [
                'period' => [
                    'from' => $from,
                    'to' => $to,
                ],
                'total_revenue' => (int) (clone $paymentsQuery)->sum('amount'),
                'payment_count' => (clone $paymentsQuery)->count(),
                'revenue_by_method' => $revenueByMethod,
                'total_orders' => $orders->count(),
                'total_billed' => (int) $orders->sum('total_price'),
                'orders_by_status' => $ordersByStatus,
                'orders' => OrderResource::collection($orders),
            ],
        ]);
    }
}
