<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MonitorController extends Controller
{
    public function index(Request $request): View
    {
        $stages = [
            'order' => 'Order Masuk',
            'desain' => 'Desain & ACC',
            'produksi' => 'Proses Cetak',
            'finishing' => 'Finishing',
            'selesai' => 'Selesai',
        ];

        $q = trim((string) $request->query('q', ''));
        $customerId = (string) $request->query('customer_id', '');
        $sort = (string) $request->query('sort', 'due_asc');
        $groupBy = $request->query('group_by', 'stage') === 'customer' ? 'customer' : 'stage';

        $query = Order::with(['customer', 'items'])
            ->where('status', '!=', 'batal');

        if ($customerId !== '' && ctype_digit($customerId)) {
            $query->where('customer_id', (int) $customerId);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('order_no', 'like', "%{$q}%")
                    ->orWhere('title', 'like', "%{$q}%")
                    ->orWhere('status_note', 'like', "%{$q}%")
                    ->orWhere('creator_name', 'like', "%{$q}%")
                    ->orWhere('customer_phone', 'like', "%{$q}%")
                    ->orWhereHas('customer', function ($cq) use ($q) {
                        $cq->where('name', 'like', "%{$q}%")
                            ->orWhere('phone', 'like', "%{$q}%");
                    })
                    ->orWhereHas('items', function ($iq) use ($q) {
                        $iq->where('description', 'like', "%{$q}%")
                            ->orWhere('product_name', 'like', "%{$q}%");
                    });
            });
        }

        match ($sort) {
            'latest' => $query->orderByDesc('order_date')->orderByDesc('id'),
            'total_desc' => $query->orderByDesc('total')->orderByDesc('id'),
            'total_asc' => $query->orderBy('total')->orderByDesc('id'),
            'customer_asc' => $query->orderBy(
                Customer::select('name')->whereColumn('customers.id', 'orders.customer_id')->limit(1)
            )->orderByRaw('CASE WHEN due_at IS NULL THEN 1 ELSE 0 END, due_at ASC'),
            default => $query->orderByRaw('CASE WHEN due_at IS NULL THEN 1 ELSE 0 END, due_at ASC')->orderByDesc('id'),
        };

        $isDefaultStageView = $groupBy === 'stage' && $q === '' && $customerId === '';
        if ($isDefaultStageView) {
            $activeOrders = (clone $query)
                ->where('status', '!=', 'selesai')
                ->get();
            $finishedOrders = (clone $query)
                ->where('status', 'selesai')
                ->limit(15)
                ->get();
            $orders = $activeOrders->concat($finishedOrders);
        } else {
            $orders = (clone $query)->limit(250)->get();
        }

        $grouped = [];
        foreach (array_keys($stages) as $key) {
            $grouped[$key] = $orders->where('status', $key)->values();
        }
        if ($q === '' && $customerId === '') {
            $grouped['selesai'] = $grouped['selesai']->take(15);
        }

        $customerGroups = collect();
        if ($groupBy === 'customer') {
            $customerGroups = $orders->groupBy(fn (Order $o) => (int) ($o->customer_id ?? 0))
                ->map(function ($items) {
                    $first = $items->first();

                    return [
                        'customer_id' => $first->customer_id,
                        'name' => $first->customer?->name ?? 'Tanpa Pelanggan',
                        'phone' => $items->map(fn (Order $o) => $o->contact_phone)->first(fn ($p) => $p !== '') ?? '',
                        'orders' => $items->values(),
                        'count' => $items->count(),
                        'total' => $items->sum('total'),
                    ];
                })
                ->sortBy('name')
                ->values();
        }

        $nextMap = [
            'order' => 'desain',
            'desain' => 'produksi',
            'produksi' => 'finishing',
            'finishing' => 'selesai',
        ];

        $customers = Customer::orderBy('name')->get(['id', 'name']);

        return view('monitor.index', [
            'stages' => $stages,
            'grouped' => $grouped,
            'customerGroups' => $customerGroups,
            'customers' => $customers,
            'nextMap' => $nextMap,
            'businessName' => Setting::current()->business_name,
            'tvMode' => $request->boolean('tv'),
            'overdueCount' => $orders->filter(fn ($o) => $o->status !== 'selesai' && $o->due_at && $o->due_at->isPast())->count(),
            'filters' => [
                'q' => $q,
                'customer_id' => $customerId,
                'sort' => $sort,
                'group_by' => $groupBy,
            ],
        ]);
    }
}
