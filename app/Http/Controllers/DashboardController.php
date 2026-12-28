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
        $isAdmin = request()->user()?->isAdmin() ?? false;

        $rawCounts = Order::query()
            ->selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status');

        $counts = [
            'order' => (int) ($rawCounts['order'] ?? 0),
            'desain' => (int) ($rawCounts['desain'] ?? 0),
            'produksi' => (int) ($rawCounts['produksi'] ?? 0),
            'finishing' => (int) ($rawCounts['finishing'] ?? 0),
            'selesai' => (int) ($rawCounts['selesai'] ?? 0),
            'batal' => (int) ($rawCounts['batal'] ?? 0),
        ];

        $monthRevenue = 0;
        $monthHpp = 0;
        if ($isAdmin) {
            $monthStats = Order::query()
                ->where('status', '!=', 'batal')
                ->where('order_date', '>=', $monthStart)
                ->selectRaw('COALESCE(SUM(total), 0) as rev, COALESCE(SUM(total_hpp), 0) as hpp')
                ->first();
            $monthRevenue = (int) ($monthStats?->rev ?? 0);
            $monthHpp = (int) ($monthStats?->hpp ?? 0);
        }

        $totalReceivable = (int) (Order::query()
            ->where('status', '!=', 'batal')
            ->whereRaw('total > (down_payment + cash_paid + noncash_paid)')
            ->selectRaw('COALESCE(SUM(total - (down_payment + cash_paid + noncash_paid)), 0) as total_due')
            ->value('total_due') ?? 0);

        $dueSoonCount = Order::query()
            ->whereNotIn('status', ['selesai', 'batal'])
            ->whereNotNull('due_at')
            ->where('due_at', '<=', $now->copy()->endOfDay())
            ->count();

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

        $todayStart = $now->copy()->startOfDay();
        $todayEnd = $now->copy()->endOfDay();

        $todayCashIn = (int) OrderPayment::query()
            ->whereHas('order', fn ($q) => $q->where('status', '!=', 'batal'))
            ->where('paid_at', '>=', $todayStart)
            ->where('paid_at', '<=', $todayEnd)
            ->sum('amount');

        $todayOrderCount = Order::query()
            ->where('status', '!=', 'batal')
            ->where('order_date', '>=', $todayStart)
            ->where('order_date', '<=', $todayEnd)
            ->count();

        $chartStart = $now->copy()->startOfMonth()->subMonths(5);
        $chartEnd = $now->copy()->endOfMonth();
        $chartOrders = Order::query()
            ->toBase()
            ->select(['order_date', 'total', 'total_hpp'])
            ->where('status', '!=', 'batal')
            ->where('order_date', '>=', $chartStart)
            ->where('order_date', '<=', $chartEnd)
            ->get()
            ->groupBy(fn (object $o) => substr((string) $o->order_date, 0, 7));

        $bulanPendek = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $monthlyChartData = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = $now->copy()->startOfMonth()->subMonths($i);
            $key = $m->format('Y-m');
            $group = $chartOrders->get($key);
            $rev = $group ? (int) $group->sum('total') : 0;
            $hpp = $group ? (int) $group->sum('total_hpp') : 0;
            $monthlyChartData[] = [
                'key' => $key,
                'label' => ($bulanPendek[(int) $m->month] ?? $m->format('M')).' '.$m->format('y'),
                'omzet' => $isAdmin ? $rev : 0,
                'profit' => $isAdmin ? ($rev - $hpp) : 0,
                'count' => $group ? $group->count() : 0,
            ];
        }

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
            'monthlyChartData' => $monthlyChartData,
        ]);
    }
}
