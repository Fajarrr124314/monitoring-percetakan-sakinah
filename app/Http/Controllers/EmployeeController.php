<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CashTransaction;
use App\Models\Employee;
use App\Models\EmployeeAdvance;
use App\Models\Payroll;
use App\Models\Setting;
use App\Services\NotaFormatter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(): View
    {
        $employees = Employee::query()
            ->withSum('advances as advances_total', 'amount')
            ->withSum('payrolls as deducted_total', 'advance_deduction')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        $advances = EmployeeAdvance::with('employee')->latest('advance_date')->latest('id')->limit(30)->get();
        $payrolls = Payroll::with('employee')->latest('paid_at')->latest('id')->limit(30)->get();

        return view('employees.index', [
            'employees' => $employees,
            'advances' => $advances,
            'payrolls' => $payrolls,
            'payTypes' => Employee::PAY_TYPES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateEmployee($request);
        $emp = Employee::create($data + ['is_active' => true]);
        ActivityLog::record('employee', 'create', "Menambahkan karyawan {$emp->name} ({$emp->payTypeLabel()})", $emp, $emp->name);

        return back()->with('success', "Karyawan {$emp->name} ditambahkan.");
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $data = $this->validateEmployee($request);
        $data['is_active'] = $request->boolean('is_active');
        $employee->update($data);
        ActivityLog::record('employee', 'update', "Memperbarui data karyawan {$employee->name}", $employee, $employee->name);

        return back()->with('success', "Data {$employee->name} diperbarui.");
    }

    public function toggleActive(Employee $employee): RedirectResponse
    {
        $next = ! $employee->is_active;
        $employee->update(['is_active' => $next]);
        $label = $next ? 'diaktifkan kembali' : 'dinonaktifkan';
        ActivityLog::record('employee', 'update', "Karyawan {$employee->name} {$label}", $employee, $employee->name);

        return back()->with('success', "Karyawan {$employee->name} berhasil {$label}.");
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        if ($employee->advances()->exists() || $employee->payrolls()->exists()) {
            return back()->with('error', 'Karyawan sudah memiliki riwayat kasbon/gaji. Nonaktifkan saja agar riwayat keuangan tetap utuh.');
        }
        $name = $employee->name;
        $employee->delete();
        ActivityLog::record('employee', 'delete', "Menghapus karyawan {$name}", null, $name);

        return back()->with('success', "Karyawan {$name} dihapus.");
    }

    public function storeAdvance(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'amount' => 'required|integer|min:1|max:1000000000',
            'advance_date' => 'required|date',
            'note' => 'nullable|string|max:255',
        ]);

        $actor = $request->user()?->name ?? 'Owner';
        $employee = Employee::findOrFail($data['employee_id']);

        $advance = DB::transaction(function () use ($data, $employee, $actor): EmployeeAdvance {
            $tx = CashTransaction::create([
                'type' => 'out',
                'category' => 'kasbon',
                'amount' => (int) $data['amount'],
                'trx_date' => $data['advance_date'],
                'description' => 'Kasbon '.$employee->name.(! empty($data['note']) ? ' - '.$data['note'] : ''),
                'source' => 'kasbon',
                'actor_name' => $actor,
            ]);

            return EmployeeAdvance::create([
                'employee_id' => $employee->id,
                'cash_transaction_id' => $tx->id,
                'amount' => (int) $data['amount'],
                'advance_date' => $data['advance_date'],
                'note' => trim((string) ($data['note'] ?? '')),
                'actor_name' => $actor,
            ]);
        });

        ActivityLog::record('employee', 'kasbon', "Mencatat kasbon {$employee->name} ".NotaFormatter::rupiah($advance->amount), $employee, $employee->name, $actor);

        return back()->with('success', "Kasbon {$employee->name} ".NotaFormatter::rupiah($advance->amount).' dicatat.');
    }

    public function destroyAdvance(EmployeeAdvance $advance): RedirectResponse
    {
        $employee = $advance->employee;
        $remainingTaken = (int) $employee->advances()->where('id', '!=', $advance->id)->sum('amount');
        $deducted = (int) $employee->payrolls()->sum('advance_deduction');
        if ($remainingTaken < $deducted) {
            return back()->with('error', 'Kasbon ini sudah dipotong dari gaji. Hapus dulu slip gaji terkait.');
        }

        $label = NotaFormatter::rupiah($advance->amount);
        DB::transaction(function () use ($advance): void {
            $txId = $advance->cash_transaction_id;
            $advance->delete();
            if ($txId) {
                CashTransaction::whereKey($txId)->delete();
            }
        });
        ActivityLog::record('employee', 'delete', "Menghapus kasbon {$employee->name} {$label}", $employee, $employee->name);

        return back()->with('success', 'Kasbon dihapus.');
    }

    public function storePayroll(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'period_start' => 'required|date',
            'period_end' => 'required|date|after_or_equal:period_start',
            'units' => 'required|numeric|min:0.5|max:400',
            'bonus_amount' => 'nullable|integer|min:0',
            'other_deduction' => 'nullable|integer|min:0',
            'advance_deduction' => 'nullable|integer|min:0',
            'paid_at' => 'required|date',
            'note' => 'nullable|string|max:255',
        ]);

        $employee = Employee::findOrFail($data['employee_id']);
        $actor = $request->user()?->name ?? 'Owner';

        $units = round((float) $data['units'], 2);
        $base = (int) round($employee->base_rate * $units);
        $allowance = (int) round($employee->allowance_rate * $units);
        $bonus = (int) ($data['bonus_amount'] ?? 0);
        $otherDed = (int) ($data['other_deduction'] ?? 0);
        $advDed = (int) ($data['advance_deduction'] ?? 0);
        $gross = $base + $allowance + $bonus;

        $outstanding = $employee->outstandingAdvance();
        if ($advDed > $outstanding) {
            return back()->withInput()->withErrors(['advance_deduction' => 'Potongan kasbon melebihi sisa kasbon ('.NotaFormatter::rupiah($outstanding).').']);
        }
        if ($otherDed + $advDed > $gross) {
            return back()->withInput()->withErrors(['advance_deduction' => 'Total potongan melebihi gaji kotor ('.NotaFormatter::rupiah($gross).').']);
        }
        $net = $gross - $otherDed - $advDed;

        $payroll = DB::transaction(function () use ($employee, $data, $units, $base, $allowance, $bonus, $otherDed, $advDed, $gross, $net, $actor): Payroll {
            $txId = null;
            if ($net > 0) {
                $txId = CashTransaction::create([
                    'type' => 'out',
                    'category' => 'gaji',
                    'amount' => $net,
                    'trx_date' => $data['paid_at'],
                    'description' => 'Gaji '.$employee->name.' periode '.$data['period_start'].' s/d '.$data['period_end'],
                    'source' => 'gaji',
                    'actor_name' => $actor,
                ])->id;
            }

            return Payroll::create([
                'employee_id' => $employee->id,
                'cash_transaction_id' => $txId,
                'pay_type' => $employee->pay_type,
                'period_start' => $data['period_start'],
                'period_end' => $data['period_end'],
                'units' => $units,
                'base_amount' => $base,
                'allowance_amount' => $allowance,
                'bonus_amount' => $bonus,
                'other_deduction' => $otherDed,
                'advance_deduction' => $advDed,
                'gross_amount' => $gross,
                'net_amount' => $net,
                'paid_at' => $data['paid_at'],
                'note' => trim((string) ($data['note'] ?? '')),
                'actor_name' => $actor,
            ]);
        });

        ActivityLog::record(
            'employee',
            'gaji',
            "Membayar gaji {$employee->name}: kotor ".NotaFormatter::rupiah($gross).', potong kasbon '.NotaFormatter::rupiah($advDed).', diterima '.NotaFormatter::rupiah($net),
            $employee,
            $employee->name,
            $actor,
        );

        return back()->with('success', "Gaji {$employee->name} dibayar ".NotaFormatter::rupiah($payroll->net_amount).'.');
    }

    public function payrollPdf(Payroll $payroll): Response
    {
        $payroll->load('employee');
        $settings = Setting::current();
        $employee = $payroll->employee;
        $remainingAdvance = $employee ? $employee->outstandingAdvance() : 0;

        $pdf = Pdf::loadView('employees.payroll-pdf', [
            'payroll' => $payroll,
            'employee' => $employee,
            'settings' => $settings,
            'logoDataUri' => $settings->logoDataUri(),
            'remainingAdvance' => $remainingAdvance,
        ])->setPaper('a5', 'landscape');

        $slugName = Str::slug($employee?->name ?? 'karyawan');
        $dateStr = $payroll->paid_at?->format('Ymd') ?? now('Asia/Jakarta')->format('Ymd');

        return $pdf->stream("Slip-Gaji-{$slugName}-{$dateStr}.pdf");
    }

    public function destroyPayroll(Payroll $payroll): RedirectResponse
    {
        $employee = $payroll->employee;
        $label = NotaFormatter::rupiah($payroll->net_amount);
        DB::transaction(function () use ($payroll): void {
            $txId = $payroll->cash_transaction_id;
            $payroll->delete();
            if ($txId) {
                CashTransaction::whereKey($txId)->delete();
            }
        });
        ActivityLog::record('employee', 'delete', "Menghapus slip gaji {$employee?->name} {$label}", $employee, $employee?->name);

        return back()->with('success', 'Slip gaji dihapus dan kasbon yang dipotong dikembalikan.');
    }

    /** @return array<string, mixed> */
    private function validateEmployee(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'position' => 'nullable|string|max:80',
            'phone' => 'nullable|string|max:50',
            'pay_type' => 'required|in:'.implode(',', array_keys(Employee::PAY_TYPES)),
            'base_rate' => 'required|integer|min:0',
            'allowance_rate' => 'nullable|integer|min:0',
            'notes' => 'nullable|string|max:255',
        ]);
        $data['allowance_rate'] = (int) ($data['allowance_rate'] ?? 0);

        return $data;
    }
}
