@php
    use App\Models\Employee;
    use App\Services\NotaFormatter;
    $today = now('Asia/Jakarta')->toDateString();
    $monthStart = now('Asia/Jakarta')->startOfMonth()->toDateString();
@endphp
@extends('layouts.app')

@section('title', 'Gaji & Kasbon Karyawan')
@section('heading', 'Karyawan, Kasbon & Penggajian')
@section('subheading', 'Dukung sistem gaji Bulanan, Mingguan, atau Harian — otomatis terhubung dengan potongan kasbon & Kelola Keuangan (khusus Owner)')

@section('content')
<div class="space-y-5">
    {{-- Form Tambah Karyawan --}}
    <form method="POST" action="{{ route('employees.store') }}" class="sakinah-card p-5 grid grid-cols-1 gap-3 sm:grid-cols-12 sm:items-end">
        @csrf
        <div class="sm:col-span-3">
            <label class="sakinah-label">Nama Karyawan *</label>
            <input type="text" name="name" required placeholder="Contoh: Budi Santoso" class="sakinah-input">
        </div>
        <div class="sm:col-span-2">
            <label class="sakinah-label">Jabatan</label>
            <input type="text" name="position" placeholder="Kasir / Desain / Operator" class="sakinah-input">
        </div>
        <div class="sm:col-span-2">
            <label class="sakinah-label">Sistem Gaji *</label>
            <select name="pay_type" class="sakinah-input font-semibold">
                @foreach ($payTypes as $k => $lbl)
                    <option value="{{ $k }}">{{ $lbl }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2">
            <label class="sakinah-label">Gaji Pokok / Upah (Rp) *</label>
            <input type="number" name="base_rate" min="0" required value="0" class="sakinah-input font-mono">
        </div>
        <div class="sm:col-span-2">
            <label class="sakinah-label">Tunjangan / Makan (Rp)</label>
            <input type="number" name="allowance_rate" min="0" value="0" class="sakinah-input font-mono">
        </div>
        <div class="sm:col-span-1">
            <button type="submit" class="btn-espresso w-full">+ Tambah</button>
        </div>
    </form>

    {{-- Form Kasbon & Bayar Gaji (Berdampingan) --}}
    @if ($employees->isNotEmpty())
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
            {{-- Catat Kasbon --}}
            <form method="POST" action="{{ route('employees.advances.store') }}" class="sakinah-card p-5 space-y-3 lg:col-span-5">
                @csrf
                <div>
                    <h3 class="text-sm font-bold text-[#241414]">Catat Kasbon Karyawan</h3>
                    <p class="text-[11px] text-[#6E5C59]">Otomatis menambah sisa kasbon karyawan &amp; mencatat Kas Keluar di Kelola Keuangan.</p>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="sakinah-label">Karyawan *</label>
                        <select name="employee_id" required class="sakinah-input">
                            @foreach ($employees->where('is_active', true) as $emp)
                                @php $sisa = max(0, (int) ($emp->advances_total ?? 0) - (int) ($emp->deducted_total ?? 0)); @endphp
                                <option value="{{ $emp->id }}">{{ $emp->name }} (Sisa kasbon: {{ NotaFormatter::rupiah($sisa) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="sakinah-label">Nominal Kasbon (Rp) *</label>
                        <input type="number" name="amount" min="1" required placeholder="200000" class="sakinah-input font-mono">
                    </div>
                    <div>
                        <label class="sakinah-label">Tanggal *</label>
                        <input type="date" name="advance_date" required value="{{ $today }}" class="sakinah-input">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="sakinah-label">Catatan</label>
                        <input type="text" name="note" placeholder="Keperluan kasbon..." class="sakinah-input">
                    </div>
                </div>
                <button type="submit" class="btn-magenta w-full">Simpan Kasbon</button>
            </form>

            {{-- Hitung & Bayar Gaji --}}
            <form method="POST" action="{{ route('employees.payrolls.store') }}" class="sakinah-card p-5 space-y-3 lg:col-span-7">
                @csrf
                <div>
                    <h3 class="text-sm font-bold text-[#241414]">Hitung &amp; Bayar Gaji Karyawan</h3>
                    <p class="text-[11px] text-[#6E5C59]">Gaji Bersih = (Gaji Pokok + Tunjangan) &times; Jumlah Periode/Hari + Lembur/Bonus &minus; Potongan Kasbon.</p>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label class="sakinah-label">Karyawan *</label>
                        <select name="employee_id" id="payEmpSelect" onchange="recalcPayrollPreview()" required class="sakinah-input font-semibold">
                            @foreach ($employees->where('is_active', true) as $emp)
                                @php $sisa = max(0, (int) ($emp->advances_total ?? 0) - (int) ($emp->deducted_total ?? 0)); @endphp
                                <option value="{{ $emp->id }}"
                                        data-pay-type="{{ $emp->pay_type }}"
                                        data-unit-label="{{ $emp->payUnitLabel() }}"
                                        data-base="{{ $emp->base_rate }}"
                                        data-allowance="{{ $emp->allowance_rate }}"
                                        data-outstanding="{{ $sisa }}">
                                    {{ $emp->name }} — {{ $emp->payTypeLabel() }} ({{ NotaFormatter::rupiah($emp->base_rate) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="sakinah-label" id="payUnitsLabel">Jumlah (bulan) *</label>
                        <input type="number" step="0.5" min="0.5" name="units" id="payUnits" value="1" oninput="recalcPayrollPreview()" required class="sakinah-input font-mono">
                    </div>
                    <div>
                        <label class="sakinah-label">Periode Dari *</label>
                        <input type="date" name="period_start" value="{{ $monthStart }}" required class="sakinah-input">
                    </div>
                    <div>
                        <label class="sakinah-label">Periode Sampai *</label>
                        <input type="date" name="period_end" value="{{ $today }}" required class="sakinah-input">
                    </div>
                    <div>
                        <label class="sakinah-label">Tanggal Bayar *</label>
                        <input type="date" name="paid_at" value="{{ $today }}" required class="sakinah-input">
                    </div>
                    <div>
                        <label class="sakinah-label">Lembur / Bonus (Rp)</label>
                        <input type="number" min="0" name="bonus_amount" id="payBonus" value="0" oninput="recalcPayrollPreview()" class="sakinah-input font-mono">
                    </div>
                    <div>
                        <label class="sakinah-label">Potong Kasbon (<span id="payOutstandingHint">Rp 0</span>)</label>
                        <input type="number" min="0" name="advance_deduction" id="payAdvDed" value="0" oninput="recalcPayrollPreview()" class="sakinah-input font-mono">
                    </div>
                    <div>
                        <label class="sakinah-label">Potongan Lain (Rp)</label>
                        <input type="number" min="0" name="other_deduction" id="payOtherDed" value="0" oninput="recalcPayrollPreview()" class="sakinah-input font-mono">
                    </div>
                    <div class="sm:col-span-3">
                        <label class="sakinah-label">Catatan Slip</label>
                        <input type="text" name="note" placeholder="Contoh: Gaji bulan ini / lembur minggu ke-2" class="sakinah-input">
                    </div>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#E6DFD5] bg-[#FAF7F2] px-4 py-2.5 text-xs">
                    <div>
                        Gaji Kotor: <strong id="payGrossPreview" class="font-mono text-[#241414]">Rp 0</strong>
                        · Diterima Bersih (Kas Keluar): <strong id="payNetPreview" class="font-mono text-base text-emerald-700">Rp 0</strong>
                    </div>
                    <button type="submit" class="btn-espresso">Bayar &amp; Catat Gaji</button>
                </div>
            </form>
        </div>
    @endif

    {{-- Daftar Karyawan --}}
    <div class="sakinah-card overflow-hidden">
        <div class="flex items-center justify-between border-b border-[#E6DFD5] bg-[#FAF7F2] px-5 py-3">
            <h3 class="text-sm font-bold text-[#241414]">Daftar Karyawan ({{ $employees->count() }})</h3>
            <a href="{{ route('finance.index') }}" class="text-xs font-bold text-[#0E94D4] hover:underline">Lihat Kelola Keuangan &rarr;</a>
        </div>
        <div class="divide-y divide-[#EFEAE2]">
            @forelse ($employees as $emp)
                @php $sisa = max(0, (int) ($emp->advances_total ?? 0) - (int) ($emp->deducted_total ?? 0)); @endphp
                <details class="group px-5 py-3">
                    <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-2 text-xs">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-bold text-sm text-[#241414]">{{ $emp->name }}</span>
                            @if ($emp->position)
                                <span class="text-[#6E5C59]">{{ $emp->position }}</span>
                            @endif
                            <span class="rounded-full border border-sky-200 bg-sky-50 px-2 py-0.5 text-[10px] font-bold text-[#0E82C4]">{{ $emp->payTypeLabel() }}</span>
                            @if (! $emp->is_active)
                                <span class="rounded-full bg-slate-200 px-2 py-0.5 text-[10px] font-bold text-slate-600">Nonaktif</span>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-3 font-mono">
                            <span>Pokok: <strong>{{ NotaFormatter::rupiah($emp->base_rate) }}</strong></span>
                            @if ($emp->allowance_rate > 0)
                                <span>Tunj: <strong>{{ NotaFormatter::rupiah($emp->allowance_rate) }}</strong></span>
                            @endif
                            <span class="{{ $sisa > 0 ? 'font-bold text-rose-700' : 'text-[#6E5C59]' }}">Sisa Kasbon: {{ NotaFormatter::rupiah($sisa) }}</span>
                            <span class="font-sans font-semibold text-[#0E94D4] group-open:hidden">Edit</span>
                        </div>
                    </summary>
                    <div class="mt-3 rounded-xl border border-[#E6DFD5] bg-[#FAF7F2] p-3.5">
                        <form method="POST" action="{{ route('employees.update', $emp) }}" class="grid grid-cols-1 gap-2.5 sm:grid-cols-12 sm:items-end">
                            @csrf
                            @method('PUT')
                            <div class="sm:col-span-3">
                                <label class="sakinah-label">Nama</label>
                                <input type="text" name="name" value="{{ $emp->name }}" required class="sakinah-input">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="sakinah-label">Jabatan</label>
                                <input type="text" name="position" value="{{ $emp->position }}" class="sakinah-input">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="sakinah-label">Sistem Gaji</label>
                                <select name="pay_type" class="sakinah-input">
                                    @foreach ($payTypes as $k => $lbl)
                                        <option value="{{ $k }}" @selected($emp->pay_type === $k)>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="sakinah-label">Pokok / Upah</label>
                                <input type="number" min="0" name="base_rate" value="{{ $emp->base_rate }}" required class="sakinah-input font-mono">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="sakinah-label">Tunjangan</label>
                                <input type="number" min="0" name="allowance_rate" value="{{ $emp->allowance_rate }}" class="sakinah-input font-mono">
                            </div>
                            <div class="sm:col-span-1 flex items-center gap-2">
                                <label class="inline-flex items-center gap-1 text-[11px] font-semibold">
                                    <input type="checkbox" name="is_active" value="1" @checked($emp->is_active)>
                                    <span>Aktif</span>
                                </label>
                            </div>
                            <div class="sm:col-span-12 flex justify-between pt-1">
                                <button type="submit" class="btn-espresso text-xs">Simpan Perubahan</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('employees.destroy', $emp) }}" class="mt-2 text-right"
                              data-confirm="Hapus data karyawan ini?" data-confirm-title="Hapus Karyawan?" data-confirm-button="Ya, Hapus">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline cursor-pointer">Hapus Karyawan</button>
                        </form>
                    </div>
                </details>
            @empty
                <div class="px-5 py-8 text-center text-xs text-[#6E5C59]">Belum ada data karyawan. Tambahkan di form atas.</div>
            @endforelse
        </div>
    </div>

    {{-- Riwayat Kasbon & Riwayat Gaji --}}
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <div class="sakinah-card overflow-hidden">
            <div class="border-b border-[#E6DFD5] bg-[#FAF7F2] px-5 py-3 text-sm font-bold text-[#241414]">Riwayat Kasbon Terbaru</div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-[#E6DFD5] bg-[#F7F3EC] text-[11px] font-bold uppercase text-[#6E5C59]">
                        <tr>
                            <th class="px-3 py-2">Tanggal</th>
                            <th class="px-3 py-2">Karyawan</th>
                            <th class="px-3 py-2">Catatan</th>
                            <th class="px-3 py-2 text-right">Nominal</th>
                            <th class="px-3 py-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFEAE2]">
                        @forelse ($advances as $adv)
                            <tr>
                                <td class="px-3 py-2 font-mono whitespace-nowrap">{{ $adv->advance_date?->format('d/m/Y') }}</td>
                                <td class="px-3 py-2 font-bold">{{ $adv->employee?->name ?? '-' }}</td>
                                <td class="px-3 py-2 text-[#6E5C59]">{{ $adv->note ?: '-' }}</td>
                                <td class="px-3 py-2 text-right font-mono font-bold text-rose-700 whitespace-nowrap">{{ NotaFormatter::rupiah($adv->amount) }}</td>
                                <td class="px-3 py-2 text-right">
                                    <form method="POST" action="{{ route('employees.advances.destroy', $adv) }}" class="inline"
                                          data-confirm="Hapus catatan kasbon ini?" data-confirm-title="Hapus Kasbon?" data-confirm-button="Ya, Hapus">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:underline cursor-pointer">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-3 py-6 text-center text-[#6E5C59]">Belum ada catatan kasbon.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="sakinah-card overflow-hidden">
            <div class="border-b border-[#E6DFD5] bg-[#FAF7F2] px-5 py-3 text-sm font-bold text-[#241414]">Riwayat Pembayaran Gaji</div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-[#E6DFD5] bg-[#F7F3EC] text-[11px] font-bold uppercase text-[#6E5C59]">
                        <tr>
                            <th class="px-3 py-2">Tgl Bayar</th>
                            <th class="px-3 py-2">Karyawan</th>
                            <th class="px-3 py-2 text-right">Kotor</th>
                            <th class="px-3 py-2 text-right">Pot. Kasbon</th>
                            <th class="px-3 py-2 text-right">Diterima</th>
                            <th class="px-3 py-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFEAE2]">
                        @forelse ($payrolls as $pr)
                            <tr>
                                <td class="px-3 py-2 font-mono whitespace-nowrap">{{ $pr->paid_at?->format('d/m/Y') }}</td>
                                <td class="px-3 py-2">
                                    <div class="font-bold">{{ $pr->employee?->name ?? '-' }}</div>
                                    <div class="text-[10px] text-[#6E5C59]">{{ $pr->period_start?->format('d/m') }}&ndash;{{ $pr->period_end?->format('d/m/Y') }} ({{ $pr->units }} {{ Employee::PAY_UNIT_LABELS[$pr->pay_type] ?? '' }})</div>
                                </td>
                                <td class="px-3 py-2 text-right font-mono whitespace-nowrap">{{ NotaFormatter::rupiah($pr->gross_amount) }}</td>
                                <td class="px-3 py-2 text-right font-mono text-rose-700 whitespace-nowrap">{{ $pr->advance_deduction > 0 ? '-'.NotaFormatter::rupiah($pr->advance_deduction) : '-' }}</td>
                                <td class="px-3 py-2 text-right font-mono font-bold text-emerald-700 whitespace-nowrap">{{ NotaFormatter::rupiah($pr->net_amount) }}</td>
                                <td class="px-3 py-2 text-right">
                                    <form method="POST" action="{{ route('employees.payrolls.destroy', $pr) }}" class="inline"
                                          data-confirm="Hapus slip gaji ini? Potongan kasbon akan dikembalikan ke sisa kasbon karyawan."
                                          data-confirm-title="Hapus Slip Gaji?" data-confirm-button="Ya, Hapus">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:underline cursor-pointer">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-3 py-6 text-center text-[#6E5C59]">Belum ada pembayaran gaji.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function formatIdr(n) {
    return 'Rp ' + Math.round(Number(n) || 0).toLocaleString('id-ID');
}
function recalcPayrollPreview() {
    const sel = document.getElementById('payEmpSelect');
    const opt = sel?.options[sel.selectedIndex];
    if (!opt) return;
    const base = Number(opt.dataset.base) || 0;
    const allow = Number(opt.dataset.allowance) || 0;
    const outstanding = Number(opt.dataset.outstanding) || 0;
    const unitLbl = opt.dataset.unitLabel || 'periode';

    document.getElementById('payUnitsLabel').textContent = `Jumlah (${unitLbl}) *`;
    document.getElementById('payOutstandingHint').textContent = formatIdr(outstanding);

    const units = Math.max(0, parseFloat(document.getElementById('payUnits')?.value) || 0);
    const bonus = Math.max(0, parseInt(document.getElementById('payBonus')?.value) || 0);
    const advDed = Math.max(0, parseInt(document.getElementById('payAdvDed')?.value) || 0);
    const otherDed = Math.max(0, parseInt(document.getElementById('payOtherDed')?.value) || 0);

    const gross = Math.round((base + allow) * units) + bonus;
    const net = Math.max(0, gross - advDed - otherDed);
    document.getElementById('payGrossPreview').textContent = formatIdr(gross);
    document.getElementById('payNetPreview').textContent = formatIdr(net);
}
document.addEventListener('DOMContentLoaded', recalcPayrollPreview);
</script>
@endpush
