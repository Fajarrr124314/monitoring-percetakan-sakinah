<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CashTransaction;
use App\Models\Employee;
use App\Models\EmployeeAdvance;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\Payroll;
use App\Services\NotaFormatter;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinanceController extends Controller
{
    /** @return array{start: string, end: string, month: string} */
    private function period(Request $request): array
    {
        $now = now('Asia/Jakarta');
        $month = trim((string) $request->query('month', ''));
        $start = trim((string) $request->query('start', ''));
        $end = trim((string) $request->query('end', ''));

        if ($start !== '' && $end !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
            return ['start' => $start, 'end' => $end, 'month' => ''];
        }

        if (! preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = $now->format('Y-m');
        }
        $m = Carbon::createFromFormat('Y-m-d', "{$month}-01", 'Asia/Jakarta');

        return [
            'start' => $m->copy()->startOfMonth()->toDateString(),
            'end' => $m->copy()->endOfMonth()->toDateString(),
            'month' => $month,
        ];
    }

    public function index(Request $request): View
    {
        $p = $this->period($request);
        $startAt = Carbon::createFromFormat('Y-m-d', $p['start'], 'Asia/Jakarta')->startOfDay();
        $endAt = Carbon::createFromFormat('Y-m-d', $p['end'], 'Asia/Jakarta')->endOfDay();
        $type = (string) $request->query('type', 'semua');
        $category = (string) $request->query('category', '');

        // 1. Kas masuk otomatis dari pembayaran order (DP/Tunai/Transfer) — terhubung ke Kasir
        $orderCashIn = (int) OrderPayment::query()
            ->whereHas('order', fn ($q) => $q->where('status', '!=', 'batal'))
            ->where('paid_at', '>=', $startAt)
            ->where('paid_at', '<=', $endAt)
            ->sum('amount');

        // 2. Transaksi kas manual + otomatis (kasbon/gaji)
        $periodTx = CashTransaction::query()
            ->where('trx_date', '>=', $p['start'])
            ->where('trx_date', '<=', $p['end']);

        $otherIn = (int) (clone $periodTx)->where('type', 'in')->sum('amount');
        $totalOut = (int) (clone $periodTx)->where('type', 'out')->sum('amount');
        $outByCategory = (clone $periodTx)->where('type', 'out')
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->map(fn ($v) => (int) $v);

        // 3. Omzet & HPP order (basis tanggal order) untuk Laba
        $orderStats = Order::query()
            ->where('status', '!=', 'batal')
            ->where('order_date', '>=', $startAt)
            ->where('order_date', '<=', $endAt)
            ->selectRaw('COALESCE(SUM(total), 0) as omzet, COALESCE(SUM(total_hpp), 0) as hpp, COUNT(*) as cnt')
            ->first();
        $omzet = (int) ($orderStats?->omzet ?? 0);
        $hpp = (int) ($orderStats?->hpp ?? 0);

        // Beban gaji = gaji kotor (termasuk bagian yang dipotong dari kasbon), agar kasbon tidak dihitung dua kali
        $salaryExpense = (int) Payroll::query()
            ->where('paid_at', '>=', $p['start'])
            ->where('paid_at', '<=', $p['end'])
            ->sum('gross_amount');

        // Beban operasional = pengeluaran selain pembelian bahan (sudah masuk HPP), gaji & kasbon
        $operationalExpense = (int) $outByCategory
            ->except(['pembelian_bahan', 'gaji', 'kasbon'])
            ->sum();

        $grossProfit = $omzet - $hpp;
        $netProfit = $grossProfit - $operationalExpense - $salaryExpense;
        $cashBalance = $orderCashIn + $otherIn - $totalOut;

        $transactions = (clone $periodTx)
            ->when(in_array($type, ['in', 'out'], true), fn ($q) => $q->where('type', $type))
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->latest('trx_date')
            ->latest('id')
            ->paginate(40)
            ->withQueryString();

        $customOutCats = CashTransaction::query()
            ->where('type', 'out')
            ->where('source', 'manual')
            ->distinct()
            ->pluck('category')
            ->map(fn ($c) => CashTransaction::categoryLabel((string) $c));
        $outCategoryOptions = collect(array_values(CashTransaction::OUT_CATEGORIES))
            ->merge($customOutCats)
            ->map(fn ($v) => trim((string) $v))
            ->filter()
            ->unique()
            ->values();

        $customInCats = CashTransaction::query()
            ->where('type', 'in')
            ->where('source', 'manual')
            ->distinct()
            ->pluck('category')
            ->map(fn ($c) => CashTransaction::categoryLabel((string) $c));
        $inCategoryOptions = collect(array_values(CashTransaction::IN_CATEGORIES))
            ->merge($customInCats)
            ->map(fn ($v) => trim((string) $v))
            ->filter()
            ->unique()
            ->values();

        $tab = (string) $request->query('tab', 'kas');
        if (! in_array($tab, ['kas', 'gaji', 'riwayat'], true)) {
            $tab = 'kas';
        }

        $employees = Employee::query()
            ->with(['advances' => fn ($q) => $q->latest('advance_date')->latest('id')])
            ->withSum('advances as advances_total', 'amount')
            ->withSum('payrolls as deducted_total', 'advance_deduction')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        $advances = EmployeeAdvance::with('employee')->latest('advance_date')->latest('id')->limit(40)->get();
        $payrolls = Payroll::with('employee')->latest('paid_at')->latest('id')->limit(40)->get();

        return view('finance.index', [
            'tab' => $tab,
            'period' => $p,
            'filters' => compact('type', 'category'),
            'transactions' => $transactions,
            'outByCategory' => $outByCategory,
            'outCategoryOptions' => $outCategoryOptions,
            'inCategoryOptions' => $inCategoryOptions,
            'employees' => $employees,
            'advances' => $advances,
            'payrolls' => $payrolls,
            'payTypes' => Employee::PAY_TYPES,
            'summary' => [
                'order_cash_in' => $orderCashIn,
                'other_in' => $otherIn,
                'total_in' => $orderCashIn + $otherIn,
                'total_out' => $totalOut,
                'cash_balance' => $cashBalance,
                'omzet' => $omzet,
                'hpp' => $hpp,
                'order_count' => (int) ($orderStats?->cnt ?? 0),
                'gross_profit' => $grossProfit,
                'operational_expense' => $operationalExpense,
                'salary_expense' => $salaryExpense,
                'salary_paid_cash' => (int) ($outByCategory['gaji'] ?? 0),
                'material_purchase' => (int) ($outByCategory['pembelian_bahan'] ?? 0),
                'advance_out' => (int) ($outByCategory['kasbon'] ?? 0),
                'net_profit' => $netProfit,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => 'required|in:in,out',
            'category' => 'required|string|max:40',
            'amount' => 'required|integer|min:1|max:10000000000',
            'trx_date' => 'required|date',
            'description' => 'nullable|string|max:255',
        ], [
            'amount.min' => 'Nominal wajib lebih dari 0.',
        ]);

        $rawCat = trim((string) $data['category']);
        $presetMap = $data['type'] === 'out' ? CashTransaction::OUT_CATEGORIES : CashTransaction::IN_CATEGORIES;
        $matchedKey = array_search($rawCat, $presetMap, true);
        $categoryValue = is_string($matchedKey) ? $matchedKey : $rawCat;

        $actor = $request->user()?->name ?? 'Owner';
        $tx = CashTransaction::create([
            'type' => $data['type'],
            'category' => $categoryValue,
            'amount' => (int) $data['amount'],
            'trx_date' => $data['trx_date'],
            'description' => trim((string) ($data['description'] ?? '')),
            'source' => 'manual',
            'actor_name' => $actor,
        ]);

        ActivityLog::record(
            'finance',
            'create',
            ($tx->type === 'in' ? 'Mencatat pemasukan ' : 'Mencatat pengeluaran ').$tx->category_label.' '.NotaFormatter::rupiah($tx->amount).($tx->description ? " ({$tx->description})" : ''),
            $tx,
            $tx->category_label,
            $actor,
        );

        return back()->with('success', ($tx->type === 'in' ? 'Pemasukan' : 'Pengeluaran').' berhasil dicatat.');
    }

    public function destroy(Request $request, CashTransaction $transaction): RedirectResponse
    {
        if ($transaction->source !== 'manual') {
            return back()->with('error', 'Transaksi otomatis dari Gaji/Kasbon hanya bisa dihapus lewat menu Gaji & Kasbon.');
        }

        $label = $transaction->category_label.' '.NotaFormatter::rupiah($transaction->amount);
        $transaction->delete();
        ActivityLog::record('finance', 'delete', "Menghapus transaksi kas {$label}", null, $label);

        return back()->with('success', 'Transaksi kas dihapus.');
    }
}
