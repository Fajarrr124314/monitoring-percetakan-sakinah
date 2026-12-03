<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\Product;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $now = now('Asia/Jakarta');
        $monthStart = $now->copy()->startOfMonth();

        $activeOrders = Order::query()->where('status', '!=', 'batal')->get();

        $counts = [
            'order' => 0,
            'desain' => 0,
            'produksi' => 0,
            'finishing' => 0,
            'selesai' => 0,
            'batal' => Order::where('status', 'batal')->count(),
        ];

        $monthRevenue = 0;
        $monthHpp = 0;
        $totalReceivable = 0;
        $dueSoonCount = 0;

        foreach ($activeOrders as $o) {
            if (isset($counts[$o->status])) {
                $counts[$o->status]++;
            }
            if ($o->order_date && $o->order_date->gte($monthStart)) {
                $monthRevenue += (int) $o->total;
                $monthHpp += (int) $o->total_hpp;
            }
            $totalReceivable += $o->due;

            if ($o->status !== 'selesai' && $o->due_at && $o->due_at->lte($now->copy()->endOfDay())) {
                $dueSoonCount++;
            }
        }

        $recentOrders = Order::with('customer')
            ->latest('order_date')
            ->latest('id')
            ->limit(10)
            ->get();

        $urgentOrders = Order::with('customer')
            ->whereNotIn('status', ['selesai', 'batal'])
            ->whereNotNull('due_at')
            ->orderBy('due_at')
            ->limit(6)
            ->get();

        $lowStockProducts = Product::query()
            ->where('is_active', true)
            ->where('track_stock', true)
            ->whereColumn('stock', '<=', 'min_stock')
            ->orderBy('stock')
            ->limit(6)
            ->get();

        $lowStockCount = Product::query()
            ->where('is_active', true)
            ->where('track_stock', true)
            ->whereColumn('stock', '<=', 'min_stock')
            ->count();

        $todayCashIn = (int) OrderPayment::query()
            ->whereDate('paid_at', $now->toDateString())
            ->sum('amount');

        $isAdmin = request()->user()?->isAdmin() ?? false;
        $todayOrderCount = Order::query()
            ->where('status', '!=', 'batal')
            ->whereDate('order_date', $now->toDateString())
            ->count();

        return view('dashboard', [
            'counts' => $counts,
            'monthRevenue' => $isAdmin ? $monthRevenue : 0,
            'monthHpp' => $isAdmin ? $monthHpp : 0,
            'monthProfit' => $isAdmin ? ($monthRevenue - $monthHpp) : 0,
            'todayOrderCount' => $todayOrderCount,
            'totalReceivable' => $totalReceivable,
            'dueSoonCount' => $dueSoonCount,
            'totalCustomers' => Customer::count(),
            'totalProducts' => Product::where('is_active', true)->count(),
            'recentOrders' => $recentOrders,
            'urgentOrders' => $urgentOrders,
            'lowStockProducts' => $lowStockProducts,
            'lowStockCount' => $lowStockCount,
            'todayCashIn' => $todayCashIn,
        ]);
    }
}
