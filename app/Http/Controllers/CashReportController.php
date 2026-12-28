<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderPayment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CashReportController extends Controller
{
    public function index(Request $request): View
    {
        $today = now('Asia/Jakarta')->toDateString();
        $start = (string) $request->query('start', $today);
        $end = (string) $request->query('end', $today);

        $startAt = preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)
            ? Carbon::createFromFormat('Y-m-d', $start, 'Asia/Jakarta')->startOfDay()
            : now('Asia/Jakarta')->startOfDay();
        $endAt = preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)
            ? Carbon::createFromFormat('Y-m-d', $end, 'Asia/Jakarta')->endOfDay()
            : now('Asia/Jakarta')->endOfDay();

        $paymentBase = OrderPayment::query()
            ->whereHas('order', fn ($q) => $q->where('status', '!=', 'batal'))
            ->where('paid_at', '>=', $startAt)
            ->where('paid_at', '<=', $endAt);

        $byMethod = (clone $paymentBase)
            ->selectRaw('method, COUNT(*) as cnt, COALESCE(SUM(amount), 0) as total')
            ->groupBy('method')
            ->get()
            ->keyBy('method');

        $dpTotal = (int) ($byMethod->get('dp')?->total ?? 0);
        $tunaiTotal = (int) ($byMethod->get('tunai')?->total ?? 0);
        $nonTunaiTotal = (int) ($byMethod->get('non_tunai')?->total ?? 0);
        $paymentCount = (int) $byMethod->sum('cnt');

        $orderStats = Order::query()
            ->where('status', '!=', 'batal')
            ->where('order_date', '>=', $startAt)
            ->where('order_date', '<=', $endAt)
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(total), 0) as total_val')
            ->first();

        $payments = (clone $paymentBase)
            ->with(['order.customer'])
            ->latest('paid_at')
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        return view('cashbook.index', [
            'payments' => $payments,
            'start' => $start,
            'end' => $end,
            'summary' => [
                'total_in' => $dpTotal + $tunaiTotal + $nonTunaiTotal,
                'dp' => $dpTotal,
                'tunai' => $tunaiTotal,
                'non_tunai' => $nonTunaiTotal,
                'payment_count' => $paymentCount,
                'order_count' => (int) ($orderStats?->cnt ?? 0),
                'order_value' => (int) ($orderStats?->total_val ?? 0),
            ],
        ]);
    }
}
