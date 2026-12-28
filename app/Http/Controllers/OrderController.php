<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\HppCalculation;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\PriceTier;
use App\Models\Product;
use App\Models\Setting;
use App\Services\EscpRawPrinter;
use App\Services\HppCalculatorService;
use App\Services\NotaFormatter;
use App\Services\NotaLayoutBuilder;
use App\Services\OrderService;
use App\Services\StockService;
use App\Services\XlsxWriter;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly NotaLayoutBuilder $notaBuilder
    ) {}

    private function filteredQuery(Request $request, bool $withRelationsAndOrder = true)
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'semua');
        $payment = (string) $request->query('payment', 'semua');
        $customerId = (string) $request->query('customer_id', '');
        $start = (string) $request->query('start', '');
        $end = (string) $request->query('end', '');
        $sort = (string) $request->query('sort', 'latest');

        $query = $withRelationsAndOrder
            ? Order::with(['customer', 'items'])
            : Order::query();

        if ($customerId !== '' && ctype_digit($customerId)) {
            $query->where('customer_id', (int) $customerId);
        }
        if ($status !== '' && $status !== 'semua') {
            $query->where('status', $status);
        }
        if ($payment === 'lunas') {
            $query->where('status', '!=', 'batal')
                ->where('total', '>', 0)
                ->whereRaw('(down_payment + cash_paid + noncash_paid) >= total');
        } elseif ($payment === 'belum') {
            $query->where('status', '!=', 'batal')
                ->whereRaw('(down_payment + cash_paid + noncash_paid) < total');
        }
        if ($start !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) {
            $query->where('order_date', '>=', Carbon::createFromFormat('Y-m-d', $start, 'Asia/Jakarta')->startOfDay());
        } elseif ($start !== '') {
            $query->whereDate('order_date', '>=', $start);
        }
        if ($end !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
            $query->where('order_date', '<=', Carbon::createFromFormat('Y-m-d', $end, 'Asia/Jakarta')->endOfDay());
        } elseif ($end !== '') {
            $query->whereDate('order_date', '<=', $end);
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

        if ($withRelationsAndOrder) {
            match ($sort) {
                'oldest' => $query->orderBy('order_date')->orderBy('id'),
                'due_asc' => $query->orderByRaw('CASE WHEN due_at IS NULL THEN 1 ELSE 0 END, due_at ASC')->orderByDesc('id'),
                'total_desc' => $query->orderByDesc('total')->orderByDesc('id'),
                'total_asc' => $query->orderBy('total')->orderByDesc('id'),
                'customer_asc' => $query->orderBy(
                    Customer::select('name')->whereColumn('customers.id', 'orders.customer_id')->limit(1)
                )->orderByDesc('order_date'),
                'status' => $query->orderByRaw("CASE status WHEN 'order' THEN 1 WHEN 'desain' THEN 2 WHEN 'produksi' THEN 3 WHEN 'finishing' THEN 4 WHEN 'selesai' THEN 5 ELSE 6 END")->orderByDesc('order_date'),
                default => $query->orderByDesc('order_date')->orderByDesc('id'),
            };
        }

        return $query;
    }

    public function index(Request $request): View
    {
        $viewParam = (string) $request->query('view', 'table');
        $viewMode = match ($viewParam) {
            'nota' => 'nota',
            'surat_jalan', 'surat-jalan' => 'surat_jalan',
            default => 'table',
        };
        $groupBy = (string) $request->query('group_by', 'none');
        if (! in_array($groupBy, ['none', 'customer', 'status', 'date'], true)) {
            $groupBy = 'none';
        }

        $summaryRow = $this->filteredQuery($request, false)
            ->selectRaw("
                COUNT(*) as cnt,
                COALESCE(SUM(CASE WHEN status != 'batal' THEN total ELSE 0 END), 0) as total_amount,
                COALESCE(SUM(CASE WHEN status != 'batal' THEN (down_payment + cash_paid + noncash_paid) ELSE 0 END), 0) as total_paid
            ")
            ->first();

        $totalCount = (int) ($summaryRow?->cnt ?? 0);
        $totalAmount = (int) ($summaryRow?->total_amount ?? 0);
        $totalPaid = (int) ($summaryRow?->total_paid ?? 0);

        $baseQuery = $this->filteredQuery($request, true);
        $orders = null;
        $groupedOrders = collect();
        $groupedPaginator = null;
        $notaPages = [];
        $notaPaginator = null;
        $sjOrders = collect();
        $settings = Setting::current();

        if ($viewMode === 'nota') {
            $notaPaginator = (clone $baseQuery)
                ->where('status', '!=', 'batal')
                ->paginate(20)
                ->withQueryString();
            $printedAt = now('Asia/Jakarta');
            foreach ($notaPaginator as $o) {
                foreach ($this->notaBuilder->build($o, $settings, $printedAt, 'landscape', null, false) as $page) {
                    $notaPages[] = $page;
                }
            }
        } elseif ($viewMode === 'surat_jalan') {
            $sjOrders = (clone $baseQuery)
                ->where('status', '!=', 'batal')
                ->paginate(20)
                ->withQueryString();
        } elseif ($groupBy !== 'none') {
            $groupedPaginator = $baseQuery->paginate(100)->withQueryString();
            $groupedOrders = $groupedPaginator->getCollection()->groupBy(function (Order $o) use ($groupBy) {
                return match ($groupBy) {
                    'customer' => 'cust_'.($o->customer_id ?? 0),
                    'status' => 'st_'.$o->status,
                    'date' => 'dt_'.($o->order_date?->format('Y-m-d') ?? 'none'),
                    default => 'all',
                };
            })->map(function ($items) use ($groupBy) {
                $first = $items->first();
                $activeItems = $items->where('status', '!=', 'batal');
                $grpTotal = $activeItems->sum('total');
                $grpPaid = $activeItems->sum(fn (Order $o) => $o->paid);

                $label = match ($groupBy) {
                    'customer' => $first->customer?->name ?? 'Tanpa Pelanggan',
                    'status' => Order::STATUSES[$first->status] ?? ucfirst($first->status),
                    'date' => $first->order_date ? NotaFormatter::dateNota($first->order_date) : 'Tanpa Tanggal',
                    default => 'Semua',
                };

                return [
                    'label' => $label,
                    'customer_id' => $groupBy === 'customer' ? $first->customer_id : null,
                    'status' => $groupBy === 'status' ? $first->status : null,
                    'orders' => $items->values(),
                    'count' => $items->count(),
                    'total' => $grpTotal,
                    'due' => max(0, $grpTotal - $grpPaid),
                ];
            })->values();
        } else {
            $orders = $baseQuery->paginate(25)->withQueryString();
        }

        $customers = Customer::orderBy('name')->get(['id', 'name', 'phone']);

        return view('orders.index', [
            'orders' => $orders,
            'groupedOrders' => $groupedOrders,
            'groupedPaginator' => $groupedPaginator,
            'customers' => $customers,
            'viewMode' => $viewMode,
            'notaPages' => $notaPages,
            'notaPaginator' => $notaPaginator,
            'sjOrders' => $sjOrders,
            'settings' => $settings,
            'logoDataUri' => $settings->logoPublicUrl(),
            'filters' => [
                'q' => (string) $request->query('q', ''),
                'status' => (string) $request->query('status', 'semua'),
                'payment' => (string) $request->query('payment', 'semua'),
                'customer_id' => (string) $request->query('customer_id', ''),
                'start' => (string) $request->query('start', ''),
                'end' => (string) $request->query('end', ''),
                'sort' => (string) $request->query('sort', 'latest'),
                'group_by' => $groupBy,
            ],
            'summary' => [
                'count' => $totalCount,
                'total' => $totalAmount,
                'paid' => $totalPaid,
                'due' => max(0, $totalAmount - $totalPaid),
            ],
        ]);
    }

    /** Export Excel (.xlsx) mengikuti persis susunan kolom daftar pesanan seperti Software Percetakan. */
    public function exportExcel(Request $request): Response
    {
        $orders = $this->filteredQuery($request)->get();
        $settings = Setting::current();
        $printedAt = now('Asia/Jakarta');

        $rowsSheet1 = [
            ['_height' => 22, '_cells' => [['v' => strtoupper($settings->business_name).' — DAFTAR PESANAN', 's' => 1, 't' => 's']]],
            ['_height' => 17, '_cells' => [['v' => 'Dicetak: '.$printedAt->format('d/m/Y H:i').' · Total: '.$orders->count().' order', 's' => 2, 't' => 's']]],
            ['_height' => 8, '_cells' => []],
            [
                '_height' => 22,
                '_cells' => [
                    ['v' => 'No', 's' => 3, 't' => 's'],
                    ['v' => 'No.Order', 's' => 3, 't' => 's'],
                    ['v' => 'Tgl.Order', 's' => 3, 't' => 's'],
                    ['v' => 'Estimasi', 's' => 3, 't' => 's'],
                    ['v' => 'Pelanggan', 's' => 3, 't' => 's'],
                    ['v' => 'NoTelp', 's' => 3, 't' => 's'],
                    ['v' => 'Jml Total', 's' => 3, 't' => 's'],
                    ['v' => 'Status', 's' => 3, 't' => 's'],
                    ['v' => 'Keterangan', 's' => 3, 't' => 's'],
                ],
            ],
        ];

        $grandTotal = 0;
        $rowsSheet2 = [
            ['_height' => 22, '_cells' => [['v' => strtoupper($settings->business_name).' — RINCIAN ITEM & ESTIMASI HPP', 's' => 1, 't' => 's']]],
            ['_height' => 8, '_cells' => []],
            [
                '_height' => 22,
                '_cells' => [
                    ['v' => 'No.Order', 's' => 3, 't' => 's'],
                    ['v' => 'Pelanggan', 's' => 3, 't' => 's'],
                    ['v' => 'Kode', 's' => 3, 't' => 's'],
                    ['v' => 'Bahan / Produk', 's' => 3, 't' => 's'],
                    ['v' => 'Keterangan Item', 's' => 3, 't' => 's'],
                    ['v' => 'Qty', 's' => 3, 't' => 's'],
                    ['v' => 'Ukuran', 's' => 3, 't' => 's'],
                    ['v' => 'Subtotal Jual', 's' => 3, 't' => 's'],
                    ['v' => 'Estimasi HPP', 's' => 3, 't' => 's'],
                    ['v' => 'Estimasi Laba', 's' => 3, 't' => 's'],
                ],
            ],
        ];

        $totalSellItems = 0;
        $totalHppItems = 0;

        foreach ($orders as $idx => $o) {
            if ($o->status !== 'batal') {
                $grandTotal += (int) $o->total;
            }
            $rowsSheet1[] = [
                '_height' => 19,
                '_cells' => [
                    ['v' => $idx + 1, 's' => 5, 't' => 'n'],
                    ['v' => $o->order_no, 's' => 4, 't' => 's'],
                    ['v' => NotaFormatter::dateNota($o->order_date), 's' => 5, 't' => 's'],
                    ['v' => $o->due_at ? NotaFormatter::dateNota($o->due_at) : '-', 's' => 5, 't' => 's'],
                    ['v' => $o->customer?->name ?? '-', 's' => 4, 't' => 's'],
                    ['v' => $o->contact_phone, 's' => 4, 't' => 's'],
                    ['v' => (int) $o->total, 's' => 6, 't' => 'n'],
                    ['v' => $o->status_label, 's' => 5, 't' => 's'],
                    ['v' => $o->status_note ?: Order::defaultStatusNote($o->status), 's' => 4, 't' => 's'],
                ],
            ];

            foreach ($o->items as $it) {
                $dimText = $it->pricing_unit === 'm2'
                    ? NotaFormatter::meters($it->width_cm).'x'.NotaFormatter::meters($it->height_cm).' m'
                    : $it->unit_label;
                $profit = (int) $it->subtotal - (int) $it->hpp_total;
                if ($o->status !== 'batal') {
                    $totalSellItems += (int) $it->subtotal;
                    $totalHppItems += (int) $it->hpp_total;
                }
                $rowsSheet2[] = [
                    '_height' => 18,
                    '_cells' => [
                        ['v' => $o->order_no, 's' => 4, 't' => 's'],
                        ['v' => $o->customer?->name ?? '-', 's' => 4, 't' => 's'],
                        ['v' => $it->product_code, 's' => 4, 't' => 's'],
                        ['v' => $it->product_name, 's' => 4, 't' => 's'],
                        ['v' => trim($it->description.($it->notes ? " ({$it->notes})" : '')) ?: '-', 's' => 4, 't' => 's'],
                        ['v' => (int) $it->qty, 's' => 5, 't' => 'n'],
                        ['v' => $dimText, 's' => 5, 't' => 's'],
                        ['v' => (int) $it->subtotal, 's' => 6, 't' => 'n'],
                        ['v' => (int) $it->hpp_total, 's' => 6, 't' => 'n'],
                        ['v' => $profit, 's' => 6, 't' => 'n'],
                    ],
                ];
            }
        }

        $rowsSheet1[] = [
            '_height' => 21,
            '_cells' => [
                ['v' => '', 's' => 7, 't' => 's'],
                ['v' => '', 's' => 7, 't' => 's'],
                ['v' => '', 's' => 7, 't' => 's'],
                ['v' => '', 's' => 7, 't' => 's'],
                ['v' => '', 's' => 7, 't' => 's'],
                ['v' => 'TOTAL (Non-Batal)', 's' => 7, 't' => 's'],
                ['v' => $grandTotal, 's' => 8, 't' => 'n'],
                ['v' => '', 's' => 7, 't' => 's'],
                ['v' => '', 's' => 7, 't' => 's'],
            ],
        ];

        $rowsSheet2[] = [
            '_height' => 21,
            '_cells' => [
                ['v' => '', 's' => 7, 't' => 's'],
                ['v' => '', 's' => 7, 't' => 's'],
                ['v' => '', 's' => 7, 't' => 's'],
                ['v' => '', 's' => 7, 't' => 's'],
                ['v' => '', 's' => 7, 't' => 's'],
                ['v' => '', 's' => 7, 't' => 's'],
                ['v' => 'TOTAL', 's' => 7, 't' => 's'],
                ['v' => $totalSellItems, 's' => 8, 't' => 'n'],
                ['v' => $totalHppItems, 's' => 8, 't' => 'n'],
                ['v' => $totalSellItems - $totalHppItems, 's' => 8, 't' => 'n'],
            ],
        ];

        $binary = (new XlsxWriter)
            ->addSheet('Daftar Pesanan', [6, 16, 14, 14, 26, 18, 16, 13, 30], $rowsSheet1)
            ->addSheet('Rincian Item & HPP', [16, 24, 14, 24, 28, 8, 14, 16, 16, 16], $rowsSheet2)
            ->toBinary();

        $filename = 'Daftar-Pesanan-'.$printedAt->format('Ymd-Hi').'.xlsx';

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function create(Request $request): View
    {
        $customers = Customer::orderBy('name')->get(['id', 'name', 'phone', 'price_tier_id']);
        $products = Product::with('prices')->where('is_active', true)->orderBy('name')->get();
        $priceTiers = PriceTier::orderBy('sort_order')->orderBy('id')->get();
        $settings = Setting::current();

        $prefillItems = [];
        $prefillTitle = '';
        if ($request->filled('hpp_id')) {
            $hpp = HppCalculation::find($request->query('hpp_id'));
            if ($hpp) {
                $prefillTitle = $hpp->title;
                $inp = $hpp->inputs_json ?? [];
                $isArea = $hpp->mode === 'area';
                $prefillItems[] = [
                    'product_id' => $hpp->product_id ?? ($products->first()?->id ?? ''),
                    'description' => $hpp->title,
                    'notes' => 'Dari Kalkulator HPP',
                    'qty' => max(1, (int) $hpp->qty),
                    'width' => $isArea ? ($inp['width'] ?? 100) : ($inp['item_width_cm'] ?? 10),
                    'height' => $isArea ? ($inp['height'] ?? 100) : ($inp['item_height_cm'] ?? 10),
                    'dimension_unit' => $isArea ? ($inp['dim_unit'] ?? 'cm') : 'cm',
                    'unit_price' => $isArea && isset($inp['width'], $inp['height'])
                        ? (int) round($hpp->recommended_price_total / max(0.01, (
                            (HppCalculatorService::toCm((float) $inp['width'], $inp['dim_unit'] ?? 'cm') / 100)
                            * (HppCalculatorService::toCm((float) $inp['height'], $inp['dim_unit'] ?? 'cm') / 100)
                            * max(1, (int) $hpp->qty)
                        )))
                        : (int) $hpp->recommended_price_unit,
                    'unit_hpp' => $isArea && isset($inp['width'], $inp['height'])
                        ? (int) round($hpp->total_hpp / max(0.01, (
                            (HppCalculatorService::toCm((float) $inp['width'], $inp['dim_unit'] ?? 'cm') / 100)
                            * (HppCalculatorService::toCm((float) $inp['height'], $inp['dim_unit'] ?? 'cm') / 100)
                            * max(1, (int) $hpp->qty)
                        )))
                        : (int) $hpp->hpp_per_unit,
                    'design_fee' => (int) ($inp['design_fee'] ?? 0),
                    'other_fee' => 0,
                ];
            }
        }

        if (empty($prefillItems)) {
            $first = $products->first();
            $prefillItems[] = [
                'product_id' => $first?->id ?? '',
                'description' => '',
                'notes' => '',
                'qty' => 1,
                'width' => 100,
                'height' => 100,
                'dimension_unit' => 'cm',
                'unit_price' => $first?->price ?? 0,
                'unit_hpp' => $first?->cost_price ?? 0,
                'design_fee' => 0,
                'other_fee' => 0,
            ];
        }

        return view('orders.form', [
            'order' => null,
            'customers' => $customers,
            'products' => $products,
            'priceTiers' => $priceTiers,
            'settings' => $settings,
            'initialTitle' => $prefillTitle,
            'initialItems' => $prefillItems,
            'fromHpp' => $request->filled('hpp_id'),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $this->validateOrder($request);
        if (! $request->user()?->isAdmin()) {
            $validated['enforce_catalog_prices'] = true;
        }
        $order = $this->orders->saveOrder($validated);

        if ($request->expectsJson()) {
            $order->load(['customer', 'items']);
            $touchedProductIds = $order->items->pluck('product_id')->filter()->unique()->values()->all();
            $newCustomerPayload = ($validated['customer_id'] === 'new' || trim((string) ($validated['customer_phone'] ?? '')) !== '') && $order->customer
                ? [
                    'id' => $order->customer->id,
                    'name' => $order->customer->name,
                    'phone' => $order->customer->phone,
                    'price_tier_id' => $order->customer->price_tier_id,
                ]
                : null;

            return response()->json([
                'ok' => true,
                'message' => "Order {$order->order_no} berhasil dibuat!",
                'order' => [
                    'id' => $order->id,
                    'order_no' => $order->order_no,
                    'title' => $order->title,
                    'customer_name' => $order->customer?->name ?? '-',
                    'customer_phone' => $order->contact_phone,
                    'total' => (int) $order->total,
                    'paid' => (int) $order->paid,
                    'due' => (int) $order->due,
                    'status' => $order->status,
                    'status_label' => Order::STATUSES[$order->status] ?? $order->status,
                    'show_url' => route('orders.show', $order),
                ],
                'products' => $touchedProductIds === []
                    ? []
                    : Product::whereIn('id', $touchedProductIds)->get([
                        'id',
                        'stock',
                        'min_stock',
                        'track_stock',
                        'pricing_unit',
                        'unit_label',
                    ]),
                'new_customer' => $newCustomerPayload,
            ], 201);
        }

        return redirect()
            ->route('orders.show', $order)
            ->with('success', "Order {$order->order_no} berhasil dibuat dan nota siap dicetak.");
    }

    private function resolveTtdFlag(Request $request, Setting $settings): bool
    {
        if ($request->has('ttd')) {
            return $request->boolean('ttd');
        }

        return (bool) ($settings->notaConfig()['show_digital_signatures'] ?? true);
    }

    public function show(Request $request, Order $order): View
    {
        $order->load(['customer', 'items', 'logs']);
        $settings = Setting::current();
        $withTtd = $this->resolveTtdFlag($request, $settings);
        $pages = $this->notaBuilder->build($order, $settings, now('Asia/Jakarta'), 'landscape', $withTtd, false);

        return view('orders.show', [
            'order' => $order,
            'settings' => $settings,
            'pages' => $pages,
            'withTtd' => $withTtd,
            'logoDataUri' => $settings->logoPublicUrl(),
        ]);
    }

    public function edit(Order $order): View
    {
        $order->load(['customer', 'items']);
        $customers = Customer::orderBy('name')->get();
        $usedProductIds = $order->items->pluck('product_id')->filter()->unique()->all();
        $products = Product::with('prices')
            ->where(function ($q) use ($usedProductIds): void {
                $q->where('is_active', true);
                if ($usedProductIds !== []) {
                    $q->orWhereIn('id', $usedProductIds);
                }
            })
            ->orderBy('name')
            ->get();
        $priceTiers = PriceTier::orderBy('sort_order')->orderBy('id')->get();
        $settings = Setting::current();

        $initialItems = $order->items->map(function ($it) {
            $unit = $it->dimension_unit ?: 'cm';
            $w = match ($unit) {
                'm' => round($it->width_cm / 100, 3),
                'mm' => round($it->width_cm * 10, 2),
                default => round($it->width_cm, 2),
            };
            $h = match ($unit) {
                'm' => round($it->height_cm / 100, 3),
                'mm' => round($it->height_cm * 10, 2),
                default => round($it->height_cm, 2),
            };

            return [
                'product_id' => $it->product_id ?? '',
                'description' => $it->description,
                'notes' => $it->notes,
                'qty' => $it->qty,
                'width' => $w,
                'height' => $h,
                'dimension_unit' => $unit,
                'unit_price' => $it->unit_price,
                'unit_hpp' => $it->unit_hpp,
                'design_fee' => $it->design_fee,
                'other_fee' => $it->other_fee,
            ];
        })->all();

        return view('orders.form', [
            'order' => $order,
            'customers' => $customers,
            'products' => $products,
            'priceTiers' => $priceTiers,
            'settings' => $settings,
            'initialTitle' => $order->title,
            'initialItems' => $initialItems,
        ]);
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $validated = $this->validateOrder($request);
        $updated = $this->orders->saveOrder($validated, $order);

        return redirect()
            ->route('orders.show', $updated)
            ->with('success', "Order {$updated->order_no} berhasil diperbarui.");
    }

    public function destroy(Order $order): RedirectResponse
    {
        $no = $order->order_no;
        $custName = $order->customer?->name ?? '-';
        app(StockService::class)->revertOrderStock($order, auth()->user()?->name ?? 'Admin');
        $order->delete();
        ActivityLog::record('order', 'delete', "Menghapus order {$no} ({$custName})", null, $no);

        return redirect()
            ->route('orders.index')
            ->with('success', "Order {$no} berhasil dihapus.");
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => 'required|in:'.implode(',', array_keys(Order::STATUSES)),
            'note' => 'nullable|string|max:200',
            'actor_name' => 'nullable|string|max:80',
        ]);

        $this->orders->updateStatus(
            $order,
            $data['status'],
            $data['note'] ?? null,
            $data['actor_name'] ?? $request->user()?->name ?? 'Admin'
        );

        return back()->with('success', "Status {$order->order_no} diubah ke ".(Order::STATUSES[$data['status']] ?? $data['status']).'.');
    }

    public function recordPayment(Request $request, Order $order): RedirectResponse|JsonResponse
    {
        $actor = $request->user()?->name ?? 'Kasir';

        if ($request->filled('installment_amount')) {
            $data = $request->validate([
                'installment_amount' => 'required|integer|min:1',
                'method' => 'required|in:dp,tunai,non_tunai',
                'reference' => 'nullable|string|max:120',
                'cash_received' => 'nullable|integer|min:0',
                'note' => 'nullable|string|max:200',
            ]);

            [$freshOrder, $payment, $amount] = DB::transaction(function () use ($order, $data, $actor): array {
                /** @var Order $locked */
                $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

                if ($locked->status === 'batal') {
                    throw ValidationException::withMessages([
                        'installment_amount' => 'Order berstatus Batal tidak dapat menerima pembayaran.',
                    ]);
                }

                $remainingDue = $locked->due;
                if ($remainingDue <= 0) {
                    throw ValidationException::withMessages([
                        'installment_amount' => 'Tagihan pesanan ini sudah lunas.',
                    ]);
                }

                $amount = (int) $data['installment_amount'];
                if ($amount > $remainingDue) {
                    throw ValidationException::withMessages([
                        'installment_amount' => 'Nominal pembayaran melebihi sisa tagihan ('.NotaFormatter::rupiah($remainingDue).').',
                    ]);
                }

                $column = match ($data['method']) {
                    'dp' => 'down_payment',
                    'non_tunai' => 'noncash_paid',
                    default => 'cash_paid',
                };

                $ref = trim((string) ($data['reference'] ?? ''));
                $cashReceived = (int) ($data['cash_received'] ?? 0);
                $changeAmount = ($data['method'] === 'tunai' && $cashReceived > $amount)
                    ? ($cashReceived - $amount)
                    : 0;

                $locked->update([
                    $column => (int) $locked->{$column} + $amount,
                    'payment_ref' => $ref !== '' ? $ref : $locked->payment_ref,
                ]);

                $payment = OrderPayment::create([
                    'order_id' => $locked->id,
                    'amount' => $amount,
                    'method' => $data['method'],
                    'reference' => $ref,
                    'cash_received' => $cashReceived,
                    'change_amount' => $changeAmount,
                    'note' => trim((string) ($data['note'] ?? '')) ?: 'Pembayaran cicilan / tagihan',
                    'actor_name' => $actor,
                    'paid_at' => now('Asia/Jakarta'),
                ]);

                $fresh = $locked->fresh(['customer']);
                $fresh->logs()->create([
                    'from_status' => $fresh->status,
                    'to_status' => $fresh->status,
                    'note' => 'Cicilan '.NotaFormatter::rupiah($amount).' ('.(OrderPayment::METHODS[$data['method']] ?? $data['method']).') · Sisa: '.NotaFormatter::rupiah($fresh->due),
                    'actor_name' => $actor,
                ]);

                return [$fresh, $payment, $amount];
            });

            $freshDue = $freshOrder->due;
            $message = 'Pembayaran '.NotaFormatter::rupiah($amount)." untuk {$freshOrder->order_no} berhasil dicatat.";
            ActivityLog::record(
                'payment',
                'payment',
                'Mencatat pembayaran '.(OrderPayment::METHODS[$data['method']] ?? $data['method']).' '.NotaFormatter::rupiah($amount)." untuk {$freshOrder->order_no} (Sisa: ".NotaFormatter::rupiah($freshDue).')',
                $freshOrder,
                $freshOrder->order_no,
                $actor,
            );

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'message' => $message,
                    'order' => [
                        'id' => $freshOrder->id,
                        'order_no' => $freshOrder->order_no,
                        'customer_name' => $freshOrder->customer?->name ?? '-',
                        'total' => (int) $freshOrder->total,
                        'paid' => (int) $freshOrder->paid,
                        'due' => (int) $freshDue,
                        'is_paid' => $freshDue <= 0,
                        'show_url' => route('orders.show', $freshOrder),
                    ],
                    'payment' => [
                        'id' => $payment->id,
                        'amount' => (int) $payment->amount,
                        'method' => $payment->method,
                        'method_label' => OrderPayment::METHODS[$payment->method] ?? $payment->method,
                        'reference' => $payment->reference,
                        'change_amount' => (int) $payment->change_amount,
                        'paid_at_label' => $payment->paid_at?->timezone('Asia/Jakarta')->format('d M Y H:i'),
                    ],
                ]);
            }

            return back()->with('success', $message);
        }

        if ($request->filled('payment_status')) {
            $paymentStatus = $request->validate([
                'payment_status' => 'required|in:lunas,belum',
            ])['payment_status'];

            if ($paymentStatus === 'lunas') {
                $statusResult = DB::transaction(function () use ($order, $actor): string {
                    /** @var Order $locked */
                    $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
                    if ($locked->status === 'batal') {
                        return 'cancelled';
                    }

                    $remaining = $locked->due;
                    if ($remaining <= 0) {
                        return 'already';
                    }

                    $locked->update([
                        'cash_paid' => (int) $locked->cash_paid + $remaining,
                        'payment_ref' => trim((string) $locked->payment_ref) ?: 'LUNAS',
                    ]);
                    OrderPayment::create([
                        'order_id' => $locked->id,
                        'amount' => $remaining,
                        'method' => 'tunai',
                        'reference' => trim((string) $locked->payment_ref) ?: 'LUNAS',
                        'note' => 'Pelunasan dari daftar pesanan',
                        'actor_name' => $actor,
                        'paid_at' => now('Asia/Jakarta'),
                    ]);
                    $locked->logs()->create([
                        'from_status' => $locked->status,
                        'to_status' => $locked->status,
                        'note' => 'Pembayaran ditandai LUNAS ('.NotaFormatter::rupiah($remaining).')',
                        'actor_name' => $actor,
                    ]);

                    return 'settled';
                });

                if ($statusResult === 'cancelled') {
                    return back()->with('error', 'Order berstatus Batal tidak dapat ditandai lunas.');
                }
                if ($statusResult === 'already') {
                    return back()->with('info', "Pembayaran {$order->order_no} sudah lunas.");
                }

                return back()->with('success', "Pembayaran {$order->order_no} ditandai LUNAS.");
            }

            if (! $request->user()?->isAdmin()) {
                abort(403, 'Hanya Admin yang dapat membatalkan status lunas.');
            }

            DB::transaction(function () use ($order, $actor): void {
                /** @var Order $locked */
                $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
                $locked->update([
                    'down_payment' => 0,
                    'cash_paid' => 0,
                    'noncash_paid' => 0,
                    'payment_ref' => strtoupper(trim((string) $locked->payment_ref)) === 'LUNAS' ? '' : (string) $locked->payment_ref,
                ]);
                $locked->payments()->delete();
                $locked->logs()->create([
                    'from_status' => $locked->status,
                    'to_status' => $locked->status,
                    'note' => 'Status pembayaran diubah menjadi BELUM LUNAS',
                    'actor_name' => $actor,
                ]);
            });

            return back()->with('success', "Pembayaran {$order->order_no} diubah menjadi Belum Lunas.");
        }

        if ($request->boolean('quick_settle')) {
            $quickResult = DB::transaction(function () use ($order, $request, $actor): string {
                /** @var Order $locked */
                $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
                if ($locked->status === 'batal') {
                    return 'cancelled';
                }

                $remaining = $locked->due;
                if ($remaining <= 0) {
                    return 'already';
                }

                $locked->update([
                    'cash_paid' => (int) $locked->cash_paid + $remaining,
                    'payment_ref' => trim((string) $request->input('payment_ref', $locked->payment_ref)) ?: 'LUNAS',
                ]);
                OrderPayment::create([
                    'order_id' => $locked->id,
                    'amount' => $remaining,
                    'method' => 'tunai',
                    'reference' => trim((string) $locked->payment_ref) ?: 'LUNAS',
                    'note' => 'Pelunasan cepat',
                    'actor_name' => $actor,
                    'paid_at' => now('Asia/Jakarta'),
                ]);
                $locked->logs()->create([
                    'from_status' => $locked->status,
                    'to_status' => $locked->status,
                    'note' => 'Pelunasan dicatat ('.NotaFormatter::rupiah($remaining).')',
                    'actor_name' => $actor,
                ]);

                return 'settled';
            });

            if ($quickResult === 'cancelled') {
                return back()->with('error', 'Order berstatus Batal tidak dapat ditandai lunas.');
            }
            if ($quickResult === 'already') {
                return back()->with('info', "Pembayaran {$order->order_no} sudah lunas.");
            }

            return back()->with('success', 'Pembayaran ditandai LUNAS.');
        }

        if (! $request->user()?->isAdmin()) {
            abort(403, 'Hanya Admin yang dapat mengubah rincian pembayaran secara manual.');
        }

        if ($order->status === 'batal') {
            return back()->with('error', 'Order berstatus Batal tidak dapat menerima pembaruan nominal pembayaran.');
        }

        $data = $request->validate([
            'down_payment' => 'required|integer|min:0',
            'cash_paid' => 'required|integer|min:0',
            'noncash_paid' => 'required|integer|min:0',
            'payment_ref' => 'nullable|string|max:120',
        ]);

        $newSum = (int) $data['down_payment'] + (int) $data['cash_paid'] + (int) $data['noncash_paid'];
        if ($newSum > (int) $order->total) {
            return back()->with('error', 'Total pembayaran ('.NotaFormatter::rupiah($newSum).') melebihi total tagihan ('.NotaFormatter::rupiah((int) $order->total).').');
        }

        $prevDown = (int) $order->down_payment;
        $prevCash = (int) $order->cash_paid;
        $prevNoncash = (int) $order->noncash_paid;

        $order->update([
            'down_payment' => $data['down_payment'],
            'cash_paid' => $data['cash_paid'],
            'noncash_paid' => $data['noncash_paid'],
            'payment_ref' => (string) ($data['payment_ref'] ?? ''),
        ]);

        $this->orders->syncPaymentDeltas(
            $order,
            [
                'dp' => (int) $data['down_payment'] - $prevDown,
                'tunai' => (int) $data['cash_paid'] - $prevCash,
                'non_tunai' => (int) $data['noncash_paid'] - $prevNoncash,
            ],
            (string) ($data['payment_ref'] ?? ''),
            "update manual {$order->order_no}",
            $actor,
        );

        $order->logs()->create([
            'from_status' => $order->status,
            'to_status' => $order->status,
            'note' => 'Update pembayaran (Sisa: '.NotaFormatter::rupiah($order->fresh()->due).')',
            'actor_name' => $actor,
        ]);
        ActivityLog::record(
            'payment',
            'update',
            "Update manual pembayaran {$order->order_no} (Total bayar: ".NotaFormatter::rupiah($newSum).', Sisa: '.NotaFormatter::rupiah($order->fresh()->due).')',
            $order,
            $order->order_no,
            $actor,
        );

        return back()->with('success', 'Data pembayaran berhasil diperbarui.');
    }

    public function suratJalan(Request $request, Order $order): View
    {
        $order->load(['customer', 'items']);
        $settings = Setting::current();
        $withTtd = $this->resolveTtdFlag($request, $settings);
        $ttdParam = ['ttd' => $withTtd ? '1' : '0'];

        return view('orders.surat-jalan', [
            'customer' => $order->customer,
            'orders' => collect([$order]),
            'settings' => $settings,
            'withTtd' => $withTtd,
            'logoDataUri' => $settings->logoPublicUrl(),
            'contactPhone' => $order->contact_phone,
            'sjNumber' => 'SJ-'.$order->order_no,
            'totalItemsCount' => $order->items->count(),
            'rawEscpUrl' => route('orders.surat-jalan.raw-escp', array_merge(['order' => $order], $ttdParam)),
            'rawPreviewUrl' => route('orders.surat-jalan.raw-preview', array_merge(['order' => $order], $ttdParam)),
            'rawWindowsUrl' => route('orders.surat-jalan.raw-windows', array_merge(['order' => $order], $ttdParam)),
        ]);
    }

    public function rawPreview(Request $request, Order $order, EscpRawPrinter $escp)
    {
        $settings = Setting::current();
        $withTtd = $this->resolveTtdFlag($request, $settings);
        $ttdParam = ['ttd' => $withTtd ? '1' : '0'];
        $res = $escp->formatNota($order, $settings, now('Asia/Jakarta'), $withTtd);

        return view('orders.raw-preview', [
            'title' => 'Pratinjau RAW LX-310 — '.($order->order_no ?: ('Nota #'.$order->id)),
            'subtitle' => ($order->customer?->name ?? '-').' · ESC/P 10 CPI (80 Kolom)',
            'payload' => $res,
            'filename' => $order->order_no ?: ('nota-'.$order->id),
            'rawEscpUrl' => route('orders.raw-escp', array_merge(['order' => $order], $ttdParam)),
            'rawWindowsUrl' => route('orders.raw-windows', array_merge(['order' => $order], $ttdParam)),
            'backUrl' => route('orders.show', array_merge(['order' => $order], $ttdParam)),
        ]);
    }

    public function rawSuratJalanPreview(Request $request, Order $order, EscpRawPrinter $escp)
    {
        $order->load(['customer', 'items']);
        $settings = Setting::current();
        $withTtd = $this->resolveTtdFlag($request, $settings);
        $ttdParam = ['ttd' => $withTtd ? '1' : '0'];
        $sjNo = 'SJ-'.$order->order_no;
        $sender = auth()->user()?->name ?? 'Admin';
        $res = $escp->formatSuratJalan(collect([$order]), $order->customer, $settings, $sjNo, (string) $order->contact_phone, $sender, $withTtd);

        return view('orders.raw-preview', [
            'title' => 'Pratinjau RAW Surat Jalan — '.$sjNo,
            'subtitle' => ($order->customer?->name ?? '-').' · ESC/P 10 CPI (80 Kolom)',
            'payload' => $res,
            'filename' => $sjNo,
            'rawEscpUrl' => route('orders.surat-jalan.raw-escp', array_merge(['order' => $order], $ttdParam)),
            'rawWindowsUrl' => route('orders.surat-jalan.raw-windows', array_merge(['order' => $order], $ttdParam)),
            'backUrl' => route('orders.surat-jalan', array_merge(['order' => $order], $ttdParam)),
        ]);
    }

    public function rawEscp(Request $request, Order $order, EscpRawPrinter $escp): JsonResponse
    {
        $settings = Setting::current();
        $withTtd = $this->resolveTtdFlag($request, $settings);
        $res = $escp->formatNota($order, $settings, now('Asia/Jakarta'), $withTtd);

        return response()->json([
            'ok' => true,
            'filename' => $order->order_no ?: ('nota-'.$order->id),
            'printer' => $res['printer'],
            'paper' => $res['paper'],
            'quality' => $res['quality'],
            'base64' => $res['base64'],
            'preview' => $res['preview'],
            'logo_preview' => $res['logo_preview'] ?? null,
        ]);
    }

    public function rawSuratJalanEscp(Request $request, Order $order, EscpRawPrinter $escp): JsonResponse
    {
        $order->load(['customer', 'items']);
        $settings = Setting::current();
        $withTtd = $this->resolveTtdFlag($request, $settings);
        $sjNo = 'SJ-'.$order->order_no;
        $sender = auth()->user()?->name ?? 'Admin';
        $res = $escp->formatSuratJalan(collect([$order]), $order->customer, $settings, $sjNo, (string) $order->contact_phone, $sender, $withTtd);

        return response()->json([
            'ok' => true,
            'filename' => $sjNo,
            'printer' => $res['printer'],
            'paper' => $res['paper'],
            'quality' => $res['quality'],
            'base64' => $res['base64'],
            'preview' => $res['preview'],
            'logo_preview' => $res['logo_preview'] ?? null,
        ]);
    }

    public function printWindows(Request $request, Order $order, EscpRawPrinter $escp): RedirectResponse
    {
        $settings = Setting::current();
        $withTtd = $this->resolveTtdFlag($request, $settings);
        $target = trim((string) $request->input('printer_name', $settings->notaConfig()['dotmatrix_printer_name'] ?? 'EPSON LX-310'));
        $res = $escp->formatNota($order, $settings, now('Asia/Jakarta'), $withTtd);
        $send = $escp->sendToWindowsShare($res['raw'], $target);

        return back()->with($send['ok'] ? 'success' : 'error', $send['message']);
    }

    public function printSuratJalanWindows(Request $request, Order $order, EscpRawPrinter $escp): RedirectResponse
    {
        $order->load(['customer', 'items']);
        $settings = Setting::current();
        $withTtd = $this->resolveTtdFlag($request, $settings);
        $target = trim((string) $request->input('printer_name', $settings->notaConfig()['dotmatrix_printer_name'] ?? 'EPSON LX-310'));
        $sjNo = 'SJ-'.$order->order_no;
        $sender = auth()->user()?->name ?? 'Admin';
        $res = $escp->formatSuratJalan(collect([$order]), $order->customer, $settings, $sjNo, (string) $order->contact_phone, $sender, $withTtd);
        $send = $escp->sendToWindowsShare($res['raw'], $target);

        return back()->with($send['ok'] ? 'success' : 'error', $send['message']);
    }

    public function pdf(Request $request, Order $order)
    {
        $orientation = $request->query('orientation', 'landscape') === 'portrait' ? 'portrait' : 'landscape';
        $settings = Setting::current();
        $withTtd = $this->resolveTtdFlag($request, $settings);
        $pages = $this->notaBuilder->build($order, $settings, now('Asia/Jakarta'), $orientation, $withTtd);
        $logoDataUri = $settings->logoDataUri();

        $pdf = Pdf::loadView('orders.pdf', [
            'order' => $order,
            'pages' => $pages,
            'orientation' => $orientation,
            'logoDataUri' => $logoDataUri,
        ]);

        if ($orientation === 'portrait') {
            $pdf->setPaper('a4', 'portrait');
        } else {
            $pdf->setPaper([0, 0, NotaLayoutBuilder::NOTA_W, NotaLayoutBuilder::NOTA_H]);
        }

        $filename = "{$order->order_no}-{$orientation}.pdf";

        return $pdf->stream($filename);
    }

    private function validateOrder(Request $request): array
    {
        $rules = [
            'customer_id' => 'required|string',
            'customer_phone' => 'nullable|string|max:50',
            'price_tier_id' => 'nullable|integer|exists:price_tiers,id',
            'nc_name' => 'required_if:customer_id,new|nullable|string|max:150',
            'nc_phone' => 'nullable|string|max:50',
            'nc_price_tier_id' => 'nullable|integer|exists:price_tiers,id',
            'nc_address' => 'nullable|string|max:255',
            'nc_city' => 'nullable|string|max:100',
            'nc_province' => 'nullable|string|max:100',
            'title' => 'nullable|string|max:180',
            'creator_name' => 'nullable|string|max:100',
            'order_date' => 'nullable|string',
            'due_at' => 'nullable|string',
            'status' => 'nullable|in:'.implode(',', array_keys(Order::STATUSES)),
            'status_note' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
            'discount' => 'nullable|integer|min:0',
            'tax_percent' => 'nullable|numeric|min:0|max:100',
            'other_cost' => 'nullable|integer|min:0',
            'down_payment' => 'nullable|integer|min:0',
            'cash_paid' => 'nullable|integer|min:0',
            'noncash_paid' => 'nullable|integer|min:0',
            'cash_received' => 'nullable|integer|min:0',
            'payment_ref' => 'nullable|string|max:120',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.description' => 'nullable|string|max:180',
            'items.*.notes' => 'nullable|string|max:5000',
            'items.*.qty' => 'required|integer|min:1|max:1000000',
            'items.*.width' => 'required|numeric|min:0.01|max:1000000',
            'items.*.height' => 'required|numeric|min:0.01|max:1000000',
            'items.*.dimension_unit' => 'required|in:cm,m,mm',
            'items.*.unit_price' => 'nullable|integer|min:0',
            'items.*.unit_hpp' => 'nullable|integer|min:0',
            'items.*.design_fee' => 'nullable|integer|min:0',
            'items.*.other_fee' => 'nullable|integer|min:0',
        ];

        $validated = $request->validate($rules, [
            'customer_id.required' => 'Pelanggan wajib dipilih.',
            'nc_name.required_if' => 'Nama pelanggan baru wajib diisi.',
            'items.required' => 'Minimal harus ada 1 item pesanan.',
        ]);

        if ($validated['customer_id'] !== 'new') {
            $request->validate(['customer_id' => 'exists:customers,id']);
        }

        return $validated;
    }
}
