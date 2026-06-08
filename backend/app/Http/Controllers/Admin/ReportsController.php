<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class ReportsController extends Controller
{
    public function dashboard(): JsonResponse
    {
        $today = now()->startOfDay();
        $ordersToday = Order::query()->where('created_at', '>=', $today)->count();
        $revenueToday = Order::query()
            ->where('payment_status', 'paid')
            ->where('created_at', '>=', $today)
            ->sum('total_cents');

        $productsCount = Product::query()->count();

        $revenueSeries = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = now()->subDays($i)->startOfDay();
            $next = $day->copy()->addDay();
            $sum = Order::query()
                ->where('payment_status', 'paid')
                ->whereBetween('created_at', [$day, $next])
                ->sum('total_cents');
            $revenueSeries[] = ['date' => $day->toDateString(), 'cents' => (int) $sum];
        }

        return response()->json([
            'orders_today' => $ordersToday,
            'revenue_today_cents' => (int) $revenueToday,
            'products_count' => $productsCount,
            'page_views' => 0,
            'revenue_series' => $revenueSeries,
        ]);
    }
}
