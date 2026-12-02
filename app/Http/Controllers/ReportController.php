<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $start = (string) $request->query('start', now('Asia/Jakarta')->startOfMonth()->toDateString());
        $end = (string) $request->query('end', now('Asia/Jakarta')->toDateString());

        $orders = Order::with('customer')
            ->where('status', '!=', 'batal')
            ->whereDate('order_date', '>=', $start)
            ->whereDate('order_date', '<=', $end)
            ->orderByDesc('order_date')
            ->get();

        $omzet = 0;
        $hpp = 0;
        $terbayar = 0;
        foreach ($orders as $o) {
            $omzet += (int) $o->total;
            $hpp += (int) $o->total_hpp;
            $terbayar += $o->paid;
        }

        return view('reports.index', [
            'orders' => $orders,
            'start' => $start,
            'end' => $end,
            'summary' => [
                'count' => $orders->count(),
                'omzet' => $omzet,
                'hpp' => $hpp,
                'profit' => $omzet - $hpp,
                'margin' => $omzet > 0 ? round((($omzet - $hpp) / $omzet) * 100, 1) : 0,
                'terbayar' => $terbayar,
                'piutang' => max(0, $omzet - $terbayar),
            ],
        ]);
    }
}
