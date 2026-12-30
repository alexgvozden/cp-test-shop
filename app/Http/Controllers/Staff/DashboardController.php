<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\SentMail;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $threshold = (int) config('shop.low_stock_threshold', 5);

        $pendingCount = Order::where('status', Order::STATUS_PENDING)->count();
        $toShipCount = Order::where('status', Order::STATUS_PAID)->count();
        $monthOrders = Order::where('placed_at', '>=', now()->startOfMonth())->count();
        $monthTakings = (int) Order::whereIn('status', [Order::STATUS_PAID, Order::STATUS_SHIPPED, Order::STATUS_DELIVERED])
            ->where('placed_at', '>=', now()->startOfMonth())
            ->sum('total_cents');

        $lowStockQuery = ProductVariant::query()
            ->whereHas('product', fn ($query) => $query->where('is_active', true))
            ->where('stock', '<=', $threshold);

        $lowStockCount = (clone $lowStockQuery)->count();

        $lowStock = $lowStockQuery->with('product')
            ->orderBy('stock')
            ->orderBy('id')
            ->limit(10)
            ->get();

        $recentOrders = Order::withCount('items')
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $recentMails = SentMail::orderByDesc('sent_at')->limit(5)->get();

        return view('staff.dashboard', compact(
            'pendingCount',
            'toShipCount',
            'monthOrders',
            'monthTakings',
            'lowStock',
            'lowStockCount',
            'recentOrders',
            'recentMails',
            'threshold',
        ));
    }
}
