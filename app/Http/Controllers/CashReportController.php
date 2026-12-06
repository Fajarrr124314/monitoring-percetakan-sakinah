<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderPayment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CashReportController extends Controller
{
    public function index(Request $request): View
    {
        $today = now('Asia/Jakarta')->toDateString();
        $start = (string) $request->query('start', $today);
        $end = (string) $request->query('end', $today);

        $payments = OrderPayment::with(['order.customer'])
            ->whereHas('order', fn ($q) => $q->where('status', '!=', 'batal'))
            ->whereDate('paid_at', '>=', $start)
            ->whereDate('paid_at', '<=', $end)
            ->latest('paid_at')
            ->latest('id')
            ->get();

        $ordersInPeriod = Order::with('customer')
            ->where('status', '!=', 'batal')
            ->whereDate('order_date', '>=', $start)
            ->whereDate('order_date', '<=', $end)
            ->get();

        $dpTotal = $payments->where('method', 'dp')->sum('amount');
        $tunaiTotal = $payments->where('method', 'tunai')->sum('amount');
        $nonTunaiTotal = $payments->where('method', 'non_tunai')->sum('amount');

        return view('cashbook.index', [
            'payments' => $payments,
            'start' => $start,
            'end' => $end,
            'summary' => [
                'total_in' => $dpTotal + $tunaiTotal + $nonTunaiTotal,
                'dp' => $dpTotal,
                'tunai' => $tunaiTotal,
                'non_tunai' => $nonTunaiTotal,
                'payment_count' => $payments->count(),
                'order_count' => $ordersInPeriod->count(),
                'order_value' => $ordersInPeriod->sum('total'),
            ],
        ]);
    }
}
