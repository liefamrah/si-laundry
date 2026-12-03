<?php

namespace App\Http\Controllers\Api\Owner;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $statusCounts = Order::select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $ordersByStatus = [];
        foreach (Order::STATUSES as $status) {
            $ordersByStatus[$status] = (int) ($statusCounts[$status] ?? 0);
        }

        return response()->json([
            'data' => [
                'today_revenue' => (int) Payment::whereDate('paid_at', today())->sum('amount'),
                'month_revenue' => (int) Payment::whereBetween('paid_at', [
                    now()->startOfMonth(),
                    now()->endOfMonth(),
                ])->sum('amount'),
                'total_revenue' => (int) Payment::sum('amount'),
                'total_orders' => Order::count(),
                'unpaid_orders' => Order::whereIn('payment_status', ['belum_bayar', 'sebagian'])->count(),
                'orders_by_status' => $ordersByStatus,
            ],
        ]);
    }
}
