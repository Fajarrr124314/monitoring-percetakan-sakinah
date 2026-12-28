<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\Setting;
use App\Services\NotaFormatter;
use App\Services\NotaLayoutBuilder;
use App\Services\XlsxWriter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(private readonly NotaLayoutBuilder $notaBuilder) {}

    /** @return array{0: Carbon, 1: Carbon} */
    private function dateRange(string $start, string $end): array
    {
        $startAt = Carbon::createFromFormat('Y-m-d', $start, 'Asia/Jakarta')->startOfDay();
        $endAt = Carbon::createFromFormat('Y-m-d', $end, 'Asia/Jakarta')->endOfDay();

        return [$startAt, $endAt];
    }

    private const BULAN_ID = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    private function formatMonthLabel(Carbon $date): string
    {
        $m = self::BULAN_ID[(int) $date->month] ?? $date->format('F');

        return "{$m} {$date->year}";
    }

    /**
     * Resolve requested date range (`?month=YYYY-MM` or `?start=...&end=...`).
     *
     * @return array{start: string, end: string, selected_month: string, label: string}
     */
    private function resolvePeriod(Request $request): array
    {
        $now = now('Asia/Jakarta');
        $monthParam = trim((string) $request->query('month', ''));

        if ($monthParam !== '' && preg_match('/^\d{4}-\d{2}$/', $monthParam)) {
            $parsed = Carbon::createFromFormat('Y-m-d', "{$monthParam}-01", 'Asia/Jakarta');
            if ($parsed) {
                return [
                    'start' => $parsed->copy()->startOfMonth()->toDateString(),
                    'end' => $parsed->copy()->endOfMonth()->toDateString(),
                    'selected_month' => $monthParam,
                    'label' => $this->formatMonthLabel($parsed),
                ];
            }
        }

        $start = trim((string) $request->query('start', $now->copy()->startOfMonth()->toDateString()));
        $end = trim((string) $request->query('end', $now->copy()->toDateString()));

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) {
            $start = $now->copy()->startOfMonth()->toDateString();
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
            $end = $now->copy()->toDateString();
        }

        $startCarbon = Carbon::parse($start, 'Asia/Jakarta');
        $endCarbon = Carbon::parse($end, 'Asia/Jakarta');

        $selectedMonth = ($startCarbon->format('Y-m') === $endCarbon->format('Y-m')
            && $startCarbon->day === 1)
            ? $startCarbon->format('Y-m')
            : '';

        $label = $selectedMonth !== ''
            ? $this->formatMonthLabel($startCarbon)
            : $startCarbon->format('d/m/Y').' s/d '.$endCarbon->format('d/m/Y');

        return [
            'start' => $start,
            'end' => $end,
            'selected_month' => $selectedMonth,
            'label' => $label,
        ];
    }

    /**
     * Group all active orders into monthly financial archives (`YYYY-MM`).
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildMonthlyArchives(): array
    {
        $nowMonth = now('Asia/Jakarta')->format('Y-m');
        $isSqlite = DB::connection()->getDriverName() === 'sqlite';
        $orderYmExpr = $isSqlite ? "strftime('%Y-%m', order_date)" : "DATE_FORMAT(order_date, '%Y-%m')";
        $payYmExpr = $isSqlite ? "strftime('%Y-%m', paid_at)" : "DATE_FORMAT(paid_at, '%Y-%m')";

        $orderRows = Order::query()
            ->toBase()
            ->where('status', '!=', 'batal')
            ->whereNotNull('order_date')
            ->selectRaw("
                {$orderYmExpr} as ym,
                COUNT(*) as cnt,
                COALESCE(SUM(total), 0) as omzet,
                COALESCE(SUM(total_hpp), 0) as hpp,
                COALESCE(SUM(down_payment + cash_paid + noncash_paid), 0) as terbayar
            ")
            ->groupByRaw($orderYmExpr)
            ->orderByDesc('ym')
            ->get();

        $paymentsByMonth = OrderPayment::query()
            ->toBase()
            ->whereNotNull('paid_at')
            ->selectRaw("{$payYmExpr} as ym, COALESCE(SUM(amount), 0) as cash_in")
            ->groupByRaw($payYmExpr)
            ->pluck('cash_in', 'ym');

        $archives = [];
        foreach ($orderRows as $row) {
            $monthKey = (string) $row->ym;
            if ($monthKey === '') {
                continue;
            }
            $sampleDate = Carbon::createFromFormat('Y-m-d', "{$monthKey}-01", 'Asia/Jakarta');
            $omzet = (int) $row->omzet;
            $hpp = (int) $row->hpp;
            $profit = $omzet - $hpp;
            $terbayar = (int) $row->terbayar;
            $piutang = max(0, $omzet - $terbayar);
            $cashIn = (int) ($paymentsByMonth[$monthKey] ?? 0);

            $archives[] = [
                'month' => $monthKey,
                'label' => $sampleDate ? $this->formatMonthLabel($sampleDate) : $monthKey,
                'start' => $sampleDate ? $sampleDate->copy()->startOfMonth()->toDateString() : "{$monthKey}-01",
                'end' => $sampleDate ? $sampleDate->copy()->endOfMonth()->toDateString() : "{$monthKey}-28",
                'is_current' => $monthKey === $nowMonth,
                'count' => (int) $row->cnt,
                'omzet' => $omzet,
                'hpp' => $hpp,
                'profit' => $profit,
                'margin' => $omzet > 0 ? round(($profit / $omzet) * 100, 1) : 0,
                'terbayar' => $terbayar,
                'cash_in' => $cashIn,
                'piutang' => $piutang,
            ];
        }

        return $archives;
    }

    public function index(Request $request): View
    {
        $period = $this->resolvePeriod($request);
        $start = $period['start'];
        $end = $period['end'];
        [$startAt, $endAt] = $this->dateRange($start, $end);
        $q = trim((string) $request->query('q', ''));
        $sort = (string) $request->query('sort', 'date_desc');

        $baseQuery = Order::query()
            ->where('status', '!=', 'batal')
            ->where('order_date', '>=', $startAt)
            ->where('order_date', '<=', $endAt);

        if ($q !== '') {
            $baseQuery->where(function ($sub) use ($q): void {
                $sub->where('order_no', 'like', "%{$q}%")
                    ->orWhere('title', 'like', "%{$q}%")
                    ->orWhere('customer_phone', 'like', "%{$q}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$q}%"));
            });
        }

        $orderedQuery = (clone $baseQuery)->with('customer');
        match ($sort) {
            'date_asc' => $orderedQuery->orderBy('order_date')->orderBy('id'),
            'total_desc' => $orderedQuery->orderByDesc('total')->orderByDesc('id'),
            'total_asc' => $orderedQuery->orderBy('total')->orderBy('id'),
            'order_no_asc' => $orderedQuery->orderBy('order_no'),
            default => $orderedQuery->orderByDesc('order_date')->orderByDesc('id'),
        };

        if ($request->query('view') === 'nota') {
            $orders = (clone $orderedQuery)
                ->with(['customer', 'items'])
                ->paginate(20)
                ->withQueryString();
            $settings = Setting::current();
            $printedAt = now('Asia/Jakarta');
            $sheets = [];
            foreach ($orders as $order) {
                foreach ($this->notaBuilder->build($order, $settings, $printedAt, 'landscape', null, false) as $sheet) {
                    $sheets[] = $sheet;
                }
            }

            return view('reports.nota', [
                'orders' => $orders,
                'sheets' => $sheets,
                'settings' => $settings,
                'logoDataUri' => $settings->logoPublicUrl(),
                'periodLabel' => $period['label'],
                'start' => $start,
                'end' => $end,
                'selectedMonth' => $period['selected_month'],
                'q' => $q,
            ]);
        }

        $statsRow = (clone $baseQuery)
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(total), 0) as omzet, COALESCE(SUM(total_hpp), 0) as hpp, COALESCE(SUM(down_payment + cash_paid + noncash_paid), 0) as terbayar')
            ->first();

        $omzet = (int) ($statsRow?->omzet ?? 0);
        $hpp = (int) ($statsRow?->hpp ?? 0);
        $terbayar = (int) ($statsRow?->terbayar ?? 0);
        $orderCount = (int) ($statsRow?->cnt ?? 0);

        $orders = $orderedQuery->paginate(50)->withQueryString();

        $cashInPeriod = (int) OrderPayment::query()
            ->where('paid_at', '>=', $startAt)
            ->where('paid_at', '<=', $endAt)
            ->sum('amount');

        $archives = $this->buildMonthlyArchives();

        return view('reports.index', [
            'orders' => $orders,
            'start' => $start,
            'end' => $end,
            'q' => $q,
            'sort' => $sort,
            'selectedMonth' => $period['selected_month'],
            'periodLabel' => $period['label'],
            'archives' => $archives,
            'summary' => [
                'count' => $orderCount,
                'omzet' => $omzet,
                'hpp' => $hpp,
                'profit' => $omzet - $hpp,
                'margin' => $omzet > 0 ? round((($omzet - $hpp) / $omzet) * 100, 1) : 0,
                'terbayar' => $terbayar,
                'cash_in' => $cashInPeriod,
                'piutang' => max(0, $omzet - $terbayar),
            ],
        ]);
    }

    /** Export Laporan Keuangan Lengkap (.xlsx) per bulan atau rentang tanggal. */
    public function exportExcel(Request $request): Response
    {
        $period = $this->resolvePeriod($request);
        $start = $period['start'];
        $end = $period['end'];
        [$startAt, $endAt] = $this->dateRange($start, $end);
        $settings = Setting::current();
        $printedAt = now('Asia/Jakarta');

        $orders = Order::with(['customer'])
            ->where('status', '!=', 'batal')
            ->where('order_date', '>=', $startAt)
            ->where('order_date', '<=', $endAt)
            ->orderBy('order_date')
            ->orderBy('id')
            ->get();

        $payments = OrderPayment::with(['order.customer'])
            ->where('paid_at', '>=', $startAt)
            ->where('paid_at', '<=', $endAt)
            ->orderBy('paid_at')
            ->orderBy('id')
            ->get();

        $totalOmzet = 0;
        $totalHpp = 0;
        $totalPaidOnOrders = 0;
        $daily = [];

        foreach ($orders as $o) {
            $totalOmzet += (int) $o->total;
            $totalHpp += (int) $o->total_hpp;
            $totalPaidOnOrders += $o->paid;

            $dk = $o->order_date?->timezone('Asia/Jakarta')->format('Y-m-d') ?? $start;
            if (! isset($daily[$dk])) {
                $daily[$dk] = ['count' => 0, 'omzet' => 0, 'hpp' => 0, 'cash_in' => 0];
            }
            $daily[$dk]['count']++;
            $daily[$dk]['omzet'] += (int) $o->total;
            $daily[$dk]['hpp'] += (int) $o->total_hpp;
        }

        $totalCashIn = 0;
        foreach ($payments as $pay) {
            $totalCashIn += (int) $pay->amount;
            $dk = $pay->paid_at?->timezone('Asia/Jakarta')->format('Y-m-d') ?? $start;
            if (! isset($daily[$dk])) {
                $daily[$dk] = ['count' => 0, 'omzet' => 0, 'hpp' => 0, 'cash_in' => 0];
            }
            $daily[$dk]['cash_in'] += (int) $pay->amount;
        }
        ksort($daily);

        $totalProfit = $totalOmzet - $totalHpp;
        $marginPct = $totalOmzet > 0 ? round(($totalProfit / $totalOmzet) * 100, 1) : 0;
        $totalPiutang = max(0, $totalOmzet - $totalPaidOnOrders);

        // Sheet 1: Ringkasan Keuangan & Rekap Harian
        $sheetSummary = [
            ['_height' => 24, '_cells' => [['v' => strtoupper($settings->business_name).' — LAPORAN KEUANGAN', 's' => 1, 't' => 's']]],
            ['_height' => 18, '_cells' => [['v' => 'Periode: '.$period['label']." ({$start} s/d {$end}) · Dicetak: ".$printedAt->format('d/m/Y H:i'), 's' => 2, 't' => 's']]],
            ['_height' => 8, '_cells' => []],
            [
                '_height' => 22,
                '_cells' => [
                    ['v' => 'Komponen Keuangan', 's' => 3, 't' => 's'],
                    ['v' => 'Nilai / Jumlah', 's' => 3, 't' => 's'],
                    ['v' => 'Keterangan', 's' => 3, 't' => 's'],
                ],
            ],
            ['_height' => 20, '_cells' => [['v' => 'Jumlah Transaksi Aktif', 's' => 4, 't' => 's'], ['v' => $orders->count(), 's' => 6, 't' => 'n'], ['v' => 'Order non-batal pada periode ini', 's' => 4, 't' => 's']]],
            ['_height' => 20, '_cells' => [['v' => 'Total Omzet (Penjualan)', 's' => 4, 't' => 's'], ['v' => $totalOmzet, 's' => 6, 't' => 'n'], ['v' => 'Akumulasi nilai tagihan order', 's' => 4, 't' => 's']]],
            ['_height' => 20, '_cells' => [['v' => 'Estimasi Total Modal (HPP)', 's' => 4, 't' => 's'], ['v' => $totalHpp, 's' => 6, 't' => 'n'], ['v' => 'Biaya bahan & modal pokok produksi', 's' => 4, 't' => 's']]],
            ['_height' => 22, '_cells' => [['v' => 'Estimasi Laba Bersih / Kotor', 's' => 7, 't' => 's'], ['v' => $totalProfit, 's' => 8, 't' => 'n'], ['v' => "Margin rata-rata {$marginPct}%", 's' => 7, 't' => 's']]],
            ['_height' => 20, '_cells' => [['v' => 'Total Pembayaran Masuk (Kas Harian)', 's' => 4, 't' => 's'], ['v' => $totalCashIn, 's' => 6, 't' => 'n'], ['v' => 'Uang masuk DP, Cash & Transfer', 's' => 4, 't' => 's']]],
            ['_height' => 20, '_cells' => [['v' => 'Sisa Piutang dari Order Periode Ini', 's' => 4, 't' => 's'], ['v' => $totalPiutang, 's' => 6, 't' => 'n'], ['v' => 'Tagihan yang belum dilunasi pelanggan', 's' => 4, 't' => 's']]],
            ['_height' => 12, '_cells' => []],
            ['_height' => 20, '_cells' => [['v' => 'REKAP HARIAN PERIODE INI', 's' => 1, 't' => 's']]],
            [
                '_height' => 22,
                '_cells' => [
                    ['v' => 'Tanggal', 's' => 3, 't' => 's'],
                    ['v' => 'Jml Order', 's' => 3, 't' => 's'],
                    ['v' => 'Omzet', 's' => 3, 't' => 's'],
                    ['v' => 'Modal HPP', 's' => 3, 't' => 's'],
                    ['v' => 'Estimasi Laba', 's' => 3, 't' => 's'],
                    ['v' => 'Uang Masuk', 's' => 3, 't' => 's'],
                ],
            ],
        ];

        foreach ($daily as $dk => $d) {
            $sheetSummary[] = [
                '_height' => 19,
                '_cells' => [
                    ['v' => Carbon::parse($dk)->format('d/m/Y'), 's' => 5, 't' => 's'],
                    ['v' => $d['count'], 's' => 6, 't' => 'n'],
                    ['v' => $d['omzet'], 's' => 6, 't' => 'n'],
                    ['v' => $d['hpp'], 's' => 6, 't' => 'n'],
                    ['v' => $d['omzet'] - $d['hpp'], 's' => 6, 't' => 'n'],
                    ['v' => $d['cash_in'], 's' => 6, 't' => 'n'],
                ],
            ];
        }

        $sheetSummary[] = [
            '_height' => 21,
            '_cells' => [
                ['v' => 'TOTAL PERIODE', 's' => 7, 't' => 's'],
                ['v' => $orders->count(), 's' => 8, 't' => 'n'],
                ['v' => $totalOmzet, 's' => 8, 't' => 'n'],
                ['v' => $totalHpp, 's' => 8, 't' => 'n'],
                ['v' => $totalProfit, 's' => 8, 't' => 'n'],
                ['v' => $totalCashIn, 's' => 8, 't' => 'n'],
            ],
        ];

        // Sheet 2: Rincian Transaksi
        $sheetOrders = [
            ['_height' => 22, '_cells' => [['v' => 'RINCIAN TRANSAKSI — '.$period['label'], 's' => 1, 't' => 's']]],
            ['_height' => 8, '_cells' => []],
            [
                '_height' => 22,
                '_cells' => [
                    ['v' => 'No', 's' => 3, 't' => 's'],
                    ['v' => 'No.Order', 's' => 3, 't' => 's'],
                    ['v' => 'Tgl.Order', 's' => 3, 't' => 's'],
                    ['v' => 'Pelanggan', 's' => 3, 't' => 's'],
                    ['v' => 'Judul Pekerjaan', 's' => 3, 't' => 's'],
                    ['v' => 'Status', 's' => 3, 't' => 's'],
                    ['v' => 'Omzet (Total)', 's' => 3, 't' => 's'],
                    ['v' => 'Modal HPP', 's' => 3, 't' => 's'],
                    ['v' => 'Estimasi Laba', 's' => 3, 't' => 's'],
                    ['v' => 'Sudah Dibayar', 's' => 3, 't' => 's'],
                    ['v' => 'Sisa Piutang', 's' => 3, 't' => 's'],
                ],
            ],
        ];

        foreach ($orders as $idx => $o) {
            $sheetOrders[] = [
                '_height' => 19,
                '_cells' => [
                    ['v' => $idx + 1, 's' => 5, 't' => 'n'],
                    ['v' => $o->order_no, 's' => 5, 't' => 's'],
                    ['v' => NotaFormatter::dateNota($o->order_date), 's' => 5, 't' => 's'],
                    ['v' => $o->customer?->name ?? '-', 's' => 4, 't' => 's'],
                    ['v' => $o->title ?: '-', 's' => 4, 't' => 's'],
                    ['v' => Order::STATUSES[$o->status] ?? $o->status, 's' => 5, 't' => 's'],
                    ['v' => (int) $o->total, 's' => 6, 't' => 'n'],
                    ['v' => (int) $o->total_hpp, 's' => 6, 't' => 'n'],
                    ['v' => $o->estimated_profit, 's' => 6, 't' => 'n'],
                    ['v' => $o->paid, 's' => 6, 't' => 'n'],
                    ['v' => $o->due, 's' => 6, 't' => 'n'],
                ],
            ];
        }

        $sheetOrders[] = [
            '_height' => 21,
            '_cells' => [
                ['v' => '', 's' => 7, 't' => 's'],
                ['v' => '', 's' => 7, 't' => 's'],
                ['v' => '', 's' => 7, 't' => 's'],
                ['v' => '', 's' => 7, 't' => 's'],
                ['v' => '', 's' => 7, 't' => 's'],
                ['v' => 'TOTAL', 's' => 7, 't' => 's'],
                ['v' => $totalOmzet, 's' => 8, 't' => 'n'],
                ['v' => $totalHpp, 's' => 8, 't' => 'n'],
                ['v' => $totalProfit, 's' => 8, 't' => 'n'],
                ['v' => $totalPaidOnOrders, 's' => 8, 't' => 'n'],
                ['v' => $totalPiutang, 's' => 8, 't' => 'n'],
            ],
        ];

        // Sheet 3: Arus Kas Masuk
        $sheetPayments = [
            ['_height' => 22, '_cells' => [['v' => 'RINCIAN ARUS KAS MASUK — '.$period['label'], 's' => 1, 't' => 's']]],
            ['_height' => 8, '_cells' => []],
            [
                '_height' => 22,
                '_cells' => [
                    ['v' => 'Waktu Bayar', 's' => 3, 't' => 's'],
                    ['v' => 'No.Order', 's' => 3, 't' => 's'],
                    ['v' => 'Pelanggan', 's' => 3, 't' => 's'],
                    ['v' => 'Metode', 's' => 3, 't' => 's'],
                    ['v' => 'Referensi', 's' => 3, 't' => 's'],
                    ['v' => 'Nominal Masuk', 's' => 3, 't' => 's'],
                    ['v' => 'Kembalian', 's' => 3, 't' => 's'],
                    ['v' => 'Petugas', 's' => 3, 't' => 's'],
                ],
            ],
        ];

        foreach ($payments as $pay) {
            $sheetPayments[] = [
                '_height' => 19,
                '_cells' => [
                    ['v' => $pay->paid_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-', 's' => 5, 't' => 's'],
                    ['v' => $pay->order?->order_no ?? '-', 's' => 5, 't' => 's'],
                    ['v' => $pay->order?->customer?->name ?? '-', 's' => 4, 't' => 's'],
                    ['v' => OrderPayment::METHODS[$pay->method] ?? $pay->method, 's' => 5, 't' => 's'],
                    ['v' => $pay->reference ?: '-', 's' => 4, 't' => 's'],
                    ['v' => (int) $pay->amount, 's' => 6, 't' => 'n'],
                    ['v' => (int) $pay->change_amount, 's' => 6, 't' => 'n'],
                    ['v' => $pay->actor_name ?: '-', 's' => 4, 't' => 's'],
                ],
            ];
        }

        $sheetPayments[] = [
            '_height' => 21,
            '_cells' => [
                ['v' => '', 's' => 7, 't' => 's'],
                ['v' => '', 's' => 7, 't' => 's'],
                ['v' => '', 's' => 7, 't' => 's'],
                ['v' => '', 's' => 7, 't' => 's'],
                ['v' => 'TOTAL MASUK', 's' => 7, 't' => 's'],
                ['v' => $totalCashIn, 's' => 8, 't' => 'n'],
                ['v' => '', 's' => 7, 't' => 's'],
                ['v' => '', 's' => 7, 't' => 's'],
            ],
        ];

        $binary = (new XlsxWriter)
            ->addSheet('Ringkasan Keuangan', [32, 18, 36, 16, 16, 16], $sheetSummary)
            ->addSheet('Rincian Transaksi', [6, 16, 14, 24, 26, 13, 16, 15, 16, 16, 16], $sheetOrders)
            ->addSheet('Arus Kas Masuk', [18, 16, 24, 15, 18, 16, 14, 16], $sheetPayments)
            ->toBinary();

        $slug = $period['selected_month'] !== ''
            ? $period['selected_month']
            : "{$start}-sd-{$end}";
        $filename = "Laporan-Keuangan-Sakinah-{$slug}.xlsx";

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
