<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\Setting;
use App\Services\NotaLayoutBuilder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReceivableController extends Controller
{
    public function __construct(private readonly NotaLayoutBuilder $notaBuilder) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $customerId = (string) $request->query('customer_id', '');
        $sort = (string) $request->query('sort', 'due_desc');
        $viewMode = $request->query('view') === 'nota' ? 'nota' : 'cards';
        $autoprint = $request->boolean('autoprint');

        $rawIds = $request->query('order_ids', '');
        $selectedOrderIds = collect(is_array($rawIds) ? $rawIds : explode(',', (string) $rawIds))
            ->map(fn ($id) => trim((string) $id))
            ->filter(fn ($id) => ctype_digit($id) && (int) $id > 0)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $baseUnpaidQuery = Order::query()
            ->where('status', '!=', 'batal')
            ->where('total', '>', 0)
            ->whereRaw('(down_payment + cash_paid + noncash_paid) < total')
            ->orderByRaw('CASE WHEN due_at IS NULL THEN 1 ELSE 0 END, due_at ASC')
            ->orderByDesc('order_date');

        if ($customerId !== '' && ctype_digit($customerId)) {
            $baseUnpaidQuery->where('customer_id', (int) $customerId);
        }

        if ($q !== '') {
            $baseUnpaidQuery->where(function ($sub) use ($q) {
                $sub->where('order_no', 'like', "%{$q}%")
                    ->orWhere('title', 'like', "%{$q}%")
                    ->orWhere('customer_phone', 'like', "%{$q}%")
                    ->orWhereHas('customer', function ($cq) use ($q) {
                        $cq->where('name', 'like', "%{$q}%")
                            ->orWhere('phone', 'like', "%{$q}%");
                    });
            });
        }

        $unpaidOrders = (clone $baseUnpaidQuery)->with('customer')->get();

        $groups = $unpaidOrders->groupBy(fn (Order $o) => (int) ($o->customer_id ?? 0))
            ->map(function ($items) {
                $first = $items->first();
                $totalOrder = $items->sum('total');
                $totalPaid = $items->sum(fn (Order $o) => $o->paid);
                $totalDue = $items->sum(fn (Order $o) => $o->due);

                return [
                    'customer_id' => $first->customer_id,
                    'name' => $first->customer?->name ?? 'Tanpa Pelanggan',
                    'phone' => $items->map(fn (Order $o) => $o->contact_phone)->first(fn ($p) => $p !== '') ?? '',
                    'count' => $items->count(),
                    'total' => $totalOrder,
                    'paid' => $totalPaid,
                    'due' => $totalDue,
                    'orders' => $items->values(),
                ];
            });

        $groups = match ($sort) {
            'name_asc' => $groups->sortBy('name')->values(),
            'count_desc' => $groups->sortByDesc('count')->values(),
            default => $groups->sortByDesc('due')->values(),
        };

        $recentPayments = $viewMode === 'nota'
            ? collect()
            : OrderPayment::with(['order.customer'])
                ->whereHas('order', fn ($q) => $q->where('status', '!=', 'batal'))
                ->latest('paid_at')
                ->latest('id')
                ->limit(20)
                ->get();

        $customers = Customer::orderBy('name')->get(['id', 'name']);

        $notaPages = [];
        $notaOrdersCount = 0;
        $notaPaginator = null;
        $settings = Setting::current();

        if ($viewMode === 'nota') {
            $notaQuery = (clone $baseUnpaidQuery)->with(['customer', 'items']);
            if ($selectedOrderIds !== []) {
                $notaQuery->whereIn('id', $selectedOrderIds);
            }
            $notaPaginator = $notaQuery->paginate(20)->withQueryString();
            $notaOrdersCount = $notaPaginator->total();
            $printedAt = now('Asia/Jakarta');

            foreach ($notaPaginator as $o) {
                foreach ($this->notaBuilder->build($o, $settings, $printedAt, 'landscape', null, false) as $page) {
                    $notaPages[] = $page;
                }
            }
        }

        return view('receivables.index', [
            'groups' => $groups,
            'customers' => $customers,
            'recentPayments' => $recentPayments,
            'viewMode' => $viewMode,
            'autoprint' => $autoprint,
            'selectedOrderIds' => $selectedOrderIds,
            'notaPages' => $notaPages,
            'notaPaginator' => $notaPaginator,
            'notaOrdersCount' => $notaOrdersCount,
            'logoDataUri' => $settings->logoPublicUrl(),
            'filters' => [
                'q' => $q,
                'customer_id' => $customerId,
                'sort' => $sort,
            ],
            'summary' => [
                'total_due' => $unpaidOrders->sum(fn (Order $o) => $o->due),
                'order_count' => $unpaidOrders->count(),
                'customer_count' => $groups->count(),
            ],
        ]);
    }
}
