@php
    use App\Models\CashTransaction;
    use App\Models\Employee;
    use App\Services\NotaFormatter;
    $today = now('Asia/Jakarta')->toDateString();
    $monthStart = now('Asia/Jakarta')->startOfMonth()->toDateString();
    $totalOutstandingKasbon = $employees->sum(fn ($e) => max(0, (int) ($e->advances_total ?? 0) - (int) ($e->deducted_total ?? 0)));
@endphp
@extends('layouts.app')

@section('title', 'Kelola Keuangan')
@section('heading', 'Kelola Keuangan')
@section('subheading', 'Pemasukan order, pengeluaran toko, gaji karyawan & kasbon dalam satu tempat (khusus Owner)')

@section('content')
<div class="space-y-5">
    {{-- Navigasi Tab Utama (1 Fitur Terpadu) --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex flex-wrap items-center gap-1 rounded-xl bg-[#F3EFE8] p-1 text-xs">
            <a href="{{ route('finance.index', array_merge(request()->except('tab', 'page'), ['tab' => 'kas'])) }}"
               class="rounded-lg px-3.5 py-2 font-bold transition {{ $tab === 'kas' ? 'bg-white text-[#3B2322] shadow-2xs' : 'text-[#6E5C59] hover:text-[#241414]' }}">
                Arus Kas &amp; Pengeluaran
            </a>
            <a href="{{ route('finance.index', array_merge(request()->except('tab', 'page'), ['tab' => 'gaji'])) }}"
               class="rounded-lg px-3.5 py-2 font-bold transition {{ $tab === 'gaji' ? 'bg-white text-[#3B2322] shadow-2xs' : 'text-[#6E5C59] hover:text-[#241414]' }}">
                Gaji &amp; Kasbon ({{ $employees->where('is_active', true)->count() }})
            </a>
            <a href="{{ route('finance.index', array_merge(request()->except('tab', 'page'), ['tab' => 'riwayat'])) }}"
               class="rounded-lg px-3.5 py-2 font-bold transition {{ $tab === 'riwayat' ? 'bg-white text-[#3B2322] shadow-2xs' : 'text-[#6E5C59] hover:text-[#241414]' }}">
                Riwayat Slip Gaji &amp; Kasbon
            </a>
        </div>

        @if ($tab === 'kas')
            <form method="GET" action="{{ route('finance.index') }}" class="flex flex-wrap items-center gap-2 text-xs">
                <input type="hidden" name="tab" value="kas">
                <input type="month" name="month" value="{{ $period['month'] }}" onchange="this.form.submit()" class="sakinah-input py-1.5 text-xs">
                <select name="type" onchange="this.form.submit()" class="sakinah-input py-1.5 text-xs">
                    <option value="semua" @selected($filters['type'] === 'semua')>Semua Jenis</option>
                    <option value="in" @selected($filters['type'] === 'in')>Pemasukan</option>
                    <option value="out" @selected($filters['type'] === 'out')>Pengeluaran</option>
                </select>
            </form>
        @elseif ($tab === 'gaji')
            <button type="button" onclick="document.getElementById('addEmployeeBox').classList.toggle('hidden')" class="btn-espresso text-xs">
                + Tambah Karyawan
            </button>
        @endif
    </div>

    {{-- ================= TAB 1: ARUS KAS & PENGELUARAN ================= --}}
    @if ($tab === 'kas')
        {{-- 4 Kartu Ringkasan Utama (Simpel & Lengkap: Omzet, Pengeluaran, Gaji, Kasbon) --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="sakinah-card p-4 border-t-3 border-t-[#0E94D4]">
                <div class="text-[11px] font-bold uppercase text-[#6E5C59]">Total Uang Masuk</div>
                <div class="mt-1 font-mono text-xl font-extrabold text-[#241414] tabular-nums">{{ NotaFormatter::rupiah($summary['total_in']) }}</div>
                <div class="mt-1 text-[11px] text-[#6E5C59]">
                    Kas Order: <strong class="font-mono">{{ NotaFormatter::rupiah($summary['order_cash_in']) }}</strong>
                    @if ($summary['other_in'] > 0)
                        · Lain: <strong class="font-mono">{{ NotaFormatter::rupiah($summary['other_in']) }}</strong>
                    @endif
                </div>
            </div>
            <div class="sakinah-card p-4 border-t-3 border-t-rose-500">
                <div class="text-[11px] font-bold uppercase text-[#6E5C59]">Total Pengeluaran</div>
                <div class="mt-1 font-mono text-xl font-extrabold text-rose-700 tabular-nums">{{ NotaFormatter::rupiah($summary['total_out']) }}</div>
                <div class="mt-1 text-[11px] text-[#6E5C59]">
                    Gaji: <strong class="font-mono">{{ NotaFormatter::rupiah($summary['salary_paid_cash']) }}</strong>
                    · Kasbon: <strong class="font-mono">{{ NotaFormatter::rupiah($summary['advance_out']) }}</strong>
                </div>
            </div>
            <div class="sakinah-card p-4 border-t-3 border-t-emerald-500">
                <div class="text-[11px] font-bold uppercase text-[#6E5C59]">Saldo Kas Periode</div>
                <div class="mt-1 font-mono text-xl font-extrabold tabular-nums {{ $summary['cash_balance'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                    {{ NotaFormatter::rupiah($summary['cash_balance']) }}
                </div>
                <div class="mt-1 text-[11px] text-[#6E5C59]">Sisa kasbon berjalan: <strong class="font-mono">{{ NotaFormatter::rupiah($totalOutstandingKasbon) }}</strong></div>
            </div>
            <div class="sakinah-card p-4 border-t-3 border-t-[#B80C6E]">
                <div class="text-[11px] font-bold uppercase text-[#6E5C59]">Estimasi Laba Bersih</div>
                <div class="mt-1 font-mono text-xl font-extrabold tabular-nums {{ $summary['net_profit'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                    {{ NotaFormatter::rupiah($summary['net_profit']) }}
                </div>
                <div class="mt-1 text-[11px] text-[#6E5C59]">
                    Omzet {{ NotaFormatter::rupiah($summary['omzet']) }} &minus; HPP {{ NotaFormatter::rupiah($summary['hpp']) }} &minus; Beban {{ NotaFormatter::rupiah($summary['operational_expense'] + $summary['salary_expense']) }}
                </div>
            </div>
        </div>

        {{-- Form Ringkas Catat Pemasukan / Pengeluaran --}}
        <form method="POST" action="{{ route('finance.store') }}" class="sakinah-card p-4 grid grid-cols-1 gap-3 sm:grid-cols-6 sm:items-end">
            @csrf
            <div>
                <label class="sakinah-label">Jenis *</label>
                <select name="type" id="finTypeSelect" onchange="syncFinanceCategories()" class="sakinah-input font-semibold">
                    <option value="out" @selected(old('type', 'out') === 'out')>Pengeluaran (-)</option>
                    <option value="in" @selected(old('type') === 'in')>Pemasukan (+)</option>
                </select>
            </div>
            <div class="relative" data-fin-combo>
                <label class="sakinah-label">Kategori *</label>
                <input type="text" name="category" id="finCatInput" required autocomplete="off"
                       value="{{ old('category', $outCategoryOptions->first() ?? 'Pembelian Bahan / Tinta / Kertas') }}"
                       onfocus="openFinCatDropdown(false)" onclick="openFinCatDropdown(false)"
                       oninput="openFinCatDropdown(true)"
                       placeholder="Pilih / ketik..."
                       class="sakinah-input pr-6">
                <span class="pointer-events-none absolute right-2.5 bottom-2.5 text-[10px] text-[#6E5C59]">&#9662;</span>
                <div id="finCatMenu" class="hidden absolute left-0 top-full z-40 mt-1 max-h-56 w-full min-w-[14rem] overflow-y-auto rounded-lg border border-[#DDD5CA] bg-white py-1 shadow-lg">
                    @foreach ($outCategoryOptions as $opt)
                        <button type="button" data-cat-type="out" onclick="pickFinCat(@js($opt))"
                                class="block w-full px-3 py-1.5 text-left text-xs font-semibold text-[#241414] hover:bg-sky-50 hover:text-[#0E94D4]">
                            {{ $opt }}
                        </button>
                    @endforeach
                    @foreach ($inCategoryOptions as $opt)
                        <button type="button" data-cat-type="in" onclick="pickFinCat(@js($opt))"
                                class="block w-full px-3 py-1.5 text-left text-xs font-semibold text-[#241414] hover:bg-sky-50 hover:text-[#0E94D4]">
                            {{ $opt }}
                        </button>
                    @endforeach
                </div>
            </div>
            <div>
                <label class="sakinah-label">Nominal (Rp) *</label>
                <input type="number" name="amount" min="1" required value="{{ old('amount') }}" placeholder="50000" class="sakinah-input font-mono">
            </div>
            <div>
                <label class="sakinah-label">Tanggal *</label>
                <input type="date" name="trx_date" required value="{{ old('trx_date', $today) }}" class="sakinah-input">
            </div>
            <div>
                <label class="sakinah-label">Keterangan</label>
                <input type="text" name="description" value="{{ old('description') }}" placeholder="Beli tinta / listrik..." class="sakinah-input">
            </div>
            <div>
                <button type="submit" class="btn-espresso w-full">+ Catat</button>
            </div>
        </form>

        {{-- Ringkasan Per Kategori --}}
        @if ($outByCategory->isNotEmpty())
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="font-bold text-[#6E5C59]">Rincian Keluar:</span>
                @foreach ($outByCategory as $catKey => $catAmt)
                    <span class="rounded-full border border-[#E6DFD5] bg-white px-3 py-1">
                        <span class="font-semibold text-[#3B2322]">{{ CashTransaction::categoryLabel($catKey) }}:</span>
                        <strong class="ml-1 font-mono text-rose-700">{{ NotaFormatter::rupiah($catAmt) }}</strong>
                    </span>
                @endforeach
            </div>
        @endif

        {{-- Tabel Transaksi Kas --}}
        <div class="sakinah-card overflow-hidden">
            <div class="flex items-center justify-between border-b border-[#E6DFD5] bg-[#FAF7F2] px-5 py-3">
                <h3 class="text-sm font-bold text-[#241414]">Daftar Pemasukan &amp; Pengeluaran (termasuk Gaji &amp; Kasbon)</h3>
                <span class="font-mono text-xs text-[#6E5C59]">{{ $transactions->total() }} transaksi</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-[#E6DFD5] bg-[#F7F3EC] text-[11px] font-bold uppercase text-[#6E5C59]">
                        <tr>
                            <th class="px-4 py-2.5">Tanggal</th>
                            <th class="px-4 py-2.5">Kategori</th>
                            <th class="px-4 py-2.5">Keterangan</th>
                            <th class="px-4 py-2.5 text-right">Nominal</th>
                            <th class="px-4 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFEAE2]">
                        @forelse ($transactions as $tx)
                            <tr class="hover:bg-[#FAF7F2]/70">
                                <td class="px-4 py-2.5 font-mono whitespace-nowrap">{{ $tx->trx_date?->format('d/m/Y') }}</td>
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    <span class="rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $tx->type === 'in' ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-rose-200 bg-rose-50 text-rose-700' }}">
                                        {{ $tx->category_label }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5">{{ $tx->description ?: '-' }}</td>
                                <td class="px-4 py-2.5 text-right font-mono font-bold whitespace-nowrap {{ $tx->type === 'in' ? 'text-emerald-700' : 'text-rose-700' }}">
                                    {{ $tx->type === 'in' ? '+' : '-' }} {{ NotaFormatter::rupiah($tx->amount) }}
                                </td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    @if ($tx->source === 'manual')
                                        <form method="POST" action="{{ route('finance.destroy', $tx) }}" class="inline"
                                              data-confirm="Hapus transaksi kas ini?" data-confirm-title="Hapus Transaksi?" data-confirm-button="Ya, Hapus">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="font-semibold text-rose-600 hover:underline cursor-pointer">Hapus</button>
                                        </form>
                                    @else
                                        <a href="{{ route('finance.index', ['tab' => 'riwayat']) }}" class="text-[11px] font-semibold text-[#0E94D4] hover:underline">Lihat Riwayat</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-[#6E5C59]">Belum ada pengeluaran / pemasukan lain di periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($transactions->hasPages())
                <div class="border-t border-[#E6DFD5] px-5 py-3">{{ $transactions->links() }}</div>
            @endif
        </div>

    {{-- ================= TAB 2: KARYAWAN, GAJI & KASBON ================= --}}
    @elseif ($tab === 'gaji')
        @php
            $activeEmployees = $employees->where('is_active', true);
            $monthlyEstTotal = $activeEmployees->sum(fn ($e) => ((int) $e->base_rate + (int) $e->allowance_rate) * match ($e->pay_type) {
                'mingguan' => 4,
                'harian' => 26,
                default => 1,
            });
            $hasNonMonthly = $activeEmployees->contains(fn ($e) => $e->pay_type !== 'bulanan');
            $kasbonHolderCount = $employees->filter(fn ($e) => max(0, (int) ($e->advances_total ?? 0) - (int) ($e->deducted_total ?? 0)) > 0)->count();
            $estNetMonthly = max(0, $monthlyEstTotal - $totalOutstandingKasbon);
        @endphp

        {{-- 4 Kartu Ringkasan Total Gaji Sebulan & Kasbon --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="sakinah-card p-4 border-t-3 border-t-[#0E94D4]">
                <div class="text-[11px] font-bold uppercase text-[#6E5C59]">Total Gaji / Bulan</div>
                <div class="mt-1 font-mono text-xl font-extrabold text-[#241414] tabular-nums">{{ NotaFormatter::rupiah($monthlyEstTotal) }}</div>
                <div class="mt-1 text-[11px] text-[#6E5C59]">
                    {{ $activeEmployees->count() }} karyawan aktif{{ $hasNonMonthly ? ' · mingguan ×4, harian ×26' : '' }}
                </div>
            </div>
            <div class="sakinah-card p-4 border-t-3 border-t-rose-500">
                <div class="text-[11px] font-bold uppercase text-[#6E5C59]">Sisa Kasbon Berjalan</div>
                <div class="mt-1 font-mono text-xl font-extrabold text-rose-700 tabular-nums">{{ NotaFormatter::rupiah($totalOutstandingKasbon) }}</div>
                <div class="mt-1 text-[11px] text-[#6E5C59]">{{ $kasbonHolderCount }} karyawan punya kasbon</div>
            </div>
            <div class="sakinah-card p-4 border-t-3 border-t-emerald-500">
                <div class="text-[11px] font-bold uppercase text-[#6E5C59]">Est. Gaji Bersih Dibayarkan</div>
                <div class="mt-1 font-mono text-xl font-extrabold text-emerald-700 tabular-nums">{{ NotaFormatter::rupiah($estNetMonthly) }}</div>
                <div class="mt-1 text-[11px] text-[#6E5C59]">Total gaji &minus; sisa kasbon saat ini</div>
            </div>
            <div class="sakinah-card p-4 border-t-3 border-t-[#B80C6E]">
                <div class="text-[11px] font-bold uppercase text-[#6E5C59]">Sudah Dibayar Bulan Ini</div>
                <div class="mt-1 font-mono text-xl font-extrabold text-[#241414] tabular-nums">{{ NotaFormatter::rupiah($summary['salary_paid_cash']) }}</div>
                <div class="mt-1 text-[11px] text-[#6E5C59]">Gaji kotor: <strong class="font-mono">{{ NotaFormatter::rupiah($summary['salary_expense']) }}</strong></div>
            </div>
        </div>

        {{-- Form Tambah Karyawan (Tersembunyi sampai klik "+ Tambah Karyawan") --}}
        <form id="addEmployeeBox" method="POST" action="{{ route('employees.store') }}" class="{{ $employees->isEmpty() ? '' : 'hidden' }} sakinah-card p-4 grid grid-cols-1 gap-3 sm:grid-cols-4 sm:items-end border-[#0E94D4]/40">
            @csrf
            <div>
                <label class="sakinah-label">Nama Karyawan *</label>
                <input type="text" name="name" required placeholder="Nama..." class="sakinah-input">
            </div>
            <div>
                <label class="sakinah-label">Jabatan</label>
                <input type="text" name="position" placeholder="Kasir / Desain / Operator" class="sakinah-input">
            </div>
            <div>
                <label class="sakinah-label">No. HP / WhatsApp</label>
                <input type="text" name="phone" placeholder="08..." class="sakinah-input font-mono">
            </div>
            <div>
                <label class="sakinah-label">Sistem Gaji *</label>
                <select name="pay_type" class="sakinah-input font-semibold">
                    @foreach ($payTypes as $k => $lbl)
                        <option value="{{ $k }}">{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="sakinah-label">Gaji Pokok / Upah (Rp) *</label>
                <input type="number" name="base_rate" min="0" required value="0" class="sakinah-input font-mono">
            </div>
            <div>
                <label class="sakinah-label">Tunjangan / Makan (Rp)</label>
                <input type="number" name="allowance_rate" min="0" value="0" class="sakinah-input font-mono">
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="btn-espresso w-full">Simpan Karyawan</button>
            </div>
        </form>

        {{-- Tabel Daftar Karyawan + Rincian Kasbon + Perkiraan Gaji Diterima --}}
        <div class="sakinah-card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#E6DFD5] bg-[#FAF7F2] px-5 py-3">
                <h3 class="text-sm font-bold text-[#241414]">Daftar Karyawan, Rincian Kasbon &amp; Gaji</h3>
                <span class="text-xs text-[#6E5C59]">Total Sisa Kasbon Semua Karyawan: <strong class="font-mono text-rose-700">{{ NotaFormatter::rupiah($totalOutstandingKasbon) }}</strong></span>
            </div>

            <div class="divide-y divide-[#EFEAE2]">
                @forelse ($employees as $emp)
                    @php
                        $taken = (int) ($emp->advances_total ?? 0);
                        $deducted = (int) ($emp->deducted_total ?? 0);
                        $sisaKasbon = max(0, $taken - $deducted);
                        $gajiDasar = (int) $emp->base_rate + (int) $emp->allowance_rate;
                        $estBersih = $emp->pay_type === 'harian' ? null : max(0, $gajiDasar - $sisaKasbon);
                    @endphp
                    <div class="p-4 hover:bg-[#FAF7F2]/50">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-extrabold text-[#241414]">{{ $emp->name }}</span>
                                    @if ($emp->position)
                                        <span class="text-xs text-[#6E5C59]">· {{ $emp->position }}</span>
                                    @endif
                                    @if ($emp->phone)
                                        <span class="font-mono text-[11px] text-[#6E5C59]">· {{ $emp->phone }}</span>
                                    @endif
                                    <span class="rounded-full border border-sky-200 bg-sky-50 px-2 py-0.5 text-[10px] font-bold text-[#0E82C4]">{{ $emp->payTypeLabel() }}</span>
                                    @if (! $emp->is_active)
                                        <span class="rounded-full bg-slate-200 px-2 py-0.5 text-[10px] font-bold text-slate-600">Nonaktif</span>
                                    @endif
                                </div>
                                <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-[#6E5C59]">
                                    <span>Gaji Pokok: <strong class="font-mono text-[#241414]">{{ NotaFormatter::rupiah($emp->base_rate) }}</strong>/{{ $emp->payUnitLabel() }}</span>
                                    @if ($emp->allowance_rate > 0)
                                        <span>Tunjangan: <strong class="font-mono text-[#241414]">{{ NotaFormatter::rupiah($emp->allowance_rate) }}</strong></span>
                                    @endif
                                    <span>Sisa Kasbon: <strong class="font-mono {{ $sisaKasbon > 0 ? 'text-rose-700' : 'text-[#241414]' }}">{{ NotaFormatter::rupiah($sisaKasbon) }}</strong></span>
                                    @if ($estBersih !== null)
                                        <span>Estimasi Gaji Diterima: <strong class="font-mono text-emerald-700">{{ NotaFormatter::rupiah($estBersih) }}</strong></span>
                                    @else
                                        <span>Tarif Harian: <strong class="font-mono text-emerald-700">{{ NotaFormatter::rupiah($gajiDasar) }}/hari</strong></span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @if ($emp->is_active)
                                    <button type="button"
                                            onclick="openKasbonModal({{ $emp->id }}, @js($emp->name), {{ $sisaKasbon }})"
                                            class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">
                                        + Kasbon
                                    </button>
                                    <button type="button"
                                            onclick="openPayrollModal({{ $emp->id }}, @js($emp->name), @js($emp->pay_type), @js($emp->payUnitLabel()), {{ $emp->base_rate }}, {{ $emp->allowance_rate }}, {{ $sisaKasbon }})"
                                            class="btn-espresso py-1.5 px-3 text-xs">
                                        Bayar Gaji
                                    </button>
                                @endif
                                <button type="button"
                                        onclick="document.getElementById('empDetail{{ $emp->id }}').classList.toggle('hidden')"
                                        class="btn-paper py-1.5 px-3 text-xs">
                                    Rincian / Edit
                                </button>
                                <form method="POST" action="{{ route('employees.toggle-active', $emp) }}" class="inline">
                                    @csrf
                                    <button type="submit"
                                            class="rounded-lg border px-3 py-1.5 text-xs font-bold cursor-pointer {{ $emp->is_active ? 'border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100' : 'border-emerald-300 bg-emerald-50 text-emerald-800 hover:bg-emerald-100' }}">
                                        {{ $emp->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </div>
                        </div>

                        {{-- Panel Rincian Kasbon + Edit Karyawan (Buka/Tutup per orang) --}}
                        <div id="empDetail{{ $emp->id }}" class="hidden mt-3 space-y-3 rounded-xl border border-[#E6DFD5] bg-[#FAF7F2] p-3.5 text-xs">
                            <div>
                                <div class="mb-1.5 font-bold text-[#241414]">Rincian Kasbon {{ $emp->name }} (Total Diambil: {{ NotaFormatter::rupiah($taken) }} · Sudah Dipotong Gaji: {{ NotaFormatter::rupiah($deducted) }} · Sisa: {{ NotaFormatter::rupiah($sisaKasbon) }})</div>
                                @if ($emp->advances->isNotEmpty())
                                    <div class="space-y-1">
                                        @foreach ($emp->advances->take(10) as $adv)
                                            <div class="flex items-center justify-between rounded-lg bg-white px-3 py-1.5 border border-[#EFEAE2]">
                                                <span>
                                                    <span class="font-mono text-[#6E5C59]">{{ $adv->advance_date?->format('d/m/Y') }}</span>
                                                    <span class="ml-2">{{ $adv->note ?: 'Kasbon' }}</span>
                                                </span>
                                                <span class="font-mono font-bold text-rose-700">{{ NotaFormatter::rupiah($adv->amount) }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="text-[#6E5C59]">Belum ada catatan kasbon.</div>
                                @endif
                            </div>

                            <form method="POST" action="{{ route('employees.update', $emp) }}" class="grid grid-cols-1 gap-2.5 border-t border-[#E6DFD5] pt-3 sm:grid-cols-4 sm:items-end">
                                @csrf
                                @method('PUT')
                                <div>
                                    <label class="sakinah-label">Nama</label>
                                    <input type="text" name="name" value="{{ $emp->name }}" required class="sakinah-input">
                                </div>
                                <div>
                                    <label class="sakinah-label">Jabatan</label>
                                    <input type="text" name="position" value="{{ $emp->position }}" class="sakinah-input">
                                </div>
                                <div>
                                    <label class="sakinah-label">No. HP / WhatsApp</label>
                                    <input type="text" name="phone" value="{{ $emp->phone }}" placeholder="08..." class="sakinah-input font-mono">
                                </div>
                                <div>
                                    <label class="sakinah-label">Sistem Gaji</label>
                                    <select name="pay_type" class="sakinah-input">
                                        @foreach ($payTypes as $k => $lbl)
                                            <option value="{{ $k }}" @selected($emp->pay_type === $k)>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="sakinah-label">Pokok / Upah</label>
                                    <input type="number" min="0" name="base_rate" value="{{ $emp->base_rate }}" required class="sakinah-input font-mono">
                                </div>
                                <div>
                                    <label class="sakinah-label">Tunjangan</label>
                                    <input type="number" min="0" name="allowance_rate" value="{{ $emp->allowance_rate }}" class="sakinah-input font-mono">
                                </div>
                                <div class="sm:col-span-2 flex items-center justify-between gap-2">
                                    <label class="inline-flex items-center gap-1 text-[11px] font-semibold">
                                        <input type="checkbox" name="is_active" value="1" @checked($emp->is_active)>
                                        <span>Aktif</span>
                                    </label>
                                    <button type="submit" class="btn-espresso py-1.5 px-4 text-xs">Simpan</button>
                                </div>
                            </form>
                            <form method="POST" action="{{ route('employees.destroy', $emp) }}" class="text-right"
                                  data-confirm="Hapus data karyawan ini?" data-confirm-title="Hapus Karyawan?" data-confirm-button="Ya, Hapus">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-[11px] font-semibold text-rose-600 hover:underline cursor-pointer">Hapus Karyawan</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-xs text-[#6E5C59]">Belum ada data karyawan. Tambahkan lewat form di atas.</div>
                @endforelse
            </div>
        </div>

    {{-- ================= TAB 3: RIWAYAT SLIP GAJI & KASBON ================= --}}
    @else
        <div class="sakinah-card overflow-hidden">
            <div class="border-b border-[#E6DFD5] bg-[#FAF7F2] px-5 py-3 text-sm font-bold text-[#241414]">Riwayat Pembayaran Gaji</div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-[#E6DFD5] bg-[#F7F3EC] text-[11px] font-bold uppercase text-[#6E5C59]">
                        <tr>
                            <th class="px-4 py-2.5">Tgl Bayar</th>
                            <th class="px-4 py-2.5">Karyawan</th>
                            <th class="px-4 py-2.5">Periode</th>
                            <th class="px-4 py-2.5 text-right">Gaji Kotor</th>
                            <th class="px-4 py-2.5 text-right">Potong Kasbon</th>
                            <th class="px-4 py-2.5 text-right">Diterima Bersih</th>
                            <th class="px-4 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFEAE2]">
                        @forelse ($payrolls as $pr)
                            @php
                                $empUnitLbl = Employee::PAY_UNIT_LABELS[$pr->pay_type] ?? '';
                                $waLines = [
                                    '*SLIP GAJI — ' . ($businessName ?? 'Percetakan Sakinah') . '*',
                                    'Nama: ' . ($pr->employee?->name ?? '-'),
                                    'Periode: ' . ($pr->period_start?->format('d/m/Y') ?? '-') . ' s/d ' . ($pr->period_end?->format('d/m/Y') ?? '-'),
                                    'Gaji Pokok (' . $pr->units . ' ' . $empUnitLbl . '): ' . NotaFormatter::rupiah($pr->base_amount),
                                ];
                                if ($pr->allowance_amount > 0) {
                                    $waLines[] = 'Tunjangan: ' . NotaFormatter::rupiah($pr->allowance_amount);
                                }
                                if ($pr->bonus_amount > 0) {
                                    $waLines[] = 'Lembur/Bonus: ' . NotaFormatter::rupiah($pr->bonus_amount);
                                }
                                $waLines[] = 'Gaji Kotor: ' . NotaFormatter::rupiah($pr->gross_amount);
                                if ($pr->advance_deduction > 0) {
                                    $waLines[] = 'Potongan Kasbon: -' . NotaFormatter::rupiah($pr->advance_deduction);
                                }
                                if ($pr->other_deduction > 0) {
                                    $waLines[] = 'Potongan Lain: -' . NotaFormatter::rupiah($pr->other_deduction);
                                }
                                $waLines[] = '*Diterima Bersih: ' . NotaFormatter::rupiah($pr->net_amount) . '*';
                                if ($pr->note) {
                                    $waLines[] = 'Catatan: ' . $pr->note;
                                }
                                $signedPdfUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
                                    'payrolls.signed-pdf',
                                    now('Asia/Jakarta')->addDays(30),
                                    ['payroll' => $pr->id]
                                );
                                $waLines[] = '';
                                $waLines[] = 'Unduh Slip Gaji PDF: ' . $signedPdfUrl;
                                $empWaUrl = NotaFormatter::whatsappUrl($pr->employee?->phone, implode("\n", $waLines));
                            @endphp
                            <tr>
                                <td class="px-4 py-2.5 font-mono whitespace-nowrap">{{ $pr->paid_at?->format('d/m/Y') }}</td>
                                <td class="px-4 py-2.5 font-bold">{{ $pr->employee?->name ?? '-' }}</td>
                                <td class="px-4 py-2.5 text-[#6E5C59] whitespace-nowrap">
                                    {{ $pr->period_start?->format('d/m/Y') }} &ndash; {{ $pr->period_end?->format('d/m/Y') }}
                                    ({{ $pr->units }} {{ $empUnitLbl }})
                                </td>
                                <td class="px-4 py-2.5 text-right font-mono whitespace-nowrap">{{ NotaFormatter::rupiah($pr->gross_amount) }}</td>
                                <td class="px-4 py-2.5 text-right font-mono text-rose-700 whitespace-nowrap">{{ $pr->advance_deduction > 0 ? '-'.NotaFormatter::rupiah($pr->advance_deduction) : '-' }}</td>
                                <td class="px-4 py-2.5 text-right font-mono font-bold text-emerald-700 whitespace-nowrap">{{ NotaFormatter::rupiah($pr->net_amount) }}</td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('employees.payrolls.pdf', $pr) }}" target="_blank"
                                           class="rounded-lg border border-[#DDD5CA] bg-white px-2.5 py-1 text-[11px] font-bold text-[#3B2322] hover:bg-[#FAF7F2]">
                                            PDF
                                        </a>
                                        @if ($empWaUrl)
                                            <a href="{{ $empWaUrl }}" target="_blank" rel="noopener noreferrer"
                                               title="Kirim rincian Slip Gaji ke WhatsApp {{ $pr->employee?->name }}"
                                               class="inline-flex items-center gap-1 rounded-full bg-[#25D366] px-2.5 py-1 text-[11px] font-bold text-white shadow-2xs hover:bg-[#1EBE5D] transition">
                                                @include('partials.whatsapp-icon', ['class' => 'h-3 w-3 shrink-0'])
                                                <span>WA</span>
                                            </a>
                                        @else
                                            <a href="{{ route('finance.index', ['tab' => 'gaji']) }}"
                                               title="Isi No. HP karyawan di tab Gaji & Kasbon agar tombol WA aktif"
                                               class="rounded-full border border-slate-200 bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-500">
                                                Isi No. HP
                                            </a>
                                        @endif
                                        <form method="POST" action="{{ route('employees.payrolls.destroy', $pr) }}" class="inline"
                                              data-confirm="Hapus slip gaji ini? Potongan kasbon akan dikembalikan ke sisa kasbon karyawan."
                                              data-confirm-title="Hapus Slip Gaji?" data-confirm-button="Ya, Hapus">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="ml-1 font-semibold text-rose-600 hover:underline cursor-pointer">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-6 text-center text-[#6E5C59]">Belum ada pembayaran gaji.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="sakinah-card overflow-hidden">
            <div class="border-b border-[#E6DFD5] bg-[#FAF7F2] px-5 py-3 text-sm font-bold text-[#241414]">Riwayat Kasbon Karyawan</div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-[#E6DFD5] bg-[#F7F3EC] text-[11px] font-bold uppercase text-[#6E5C59]">
                        <tr>
                            <th class="px-4 py-2.5">Tanggal</th>
                            <th class="px-4 py-2.5">Karyawan</th>
                            <th class="px-4 py-2.5">Catatan</th>
                            <th class="px-4 py-2.5 text-right">Nominal Kasbon</th>
                            <th class="px-4 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFEAE2]">
                        @forelse ($advances as $adv)
                            <tr>
                                <td class="px-4 py-2.5 font-mono whitespace-nowrap">{{ $adv->advance_date?->format('d/m/Y') }}</td>
                                <td class="px-4 py-2.5 font-bold">{{ $adv->employee?->name ?? '-' }}</td>
                                <td class="px-4 py-2.5 text-[#6E5C59]">{{ $adv->note ?: '-' }}</td>
                                <td class="px-4 py-2.5 text-right font-mono font-bold text-rose-700 whitespace-nowrap">{{ NotaFormatter::rupiah($adv->amount) }}</td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <form method="POST" action="{{ route('employees.advances.destroy', $adv) }}" class="inline"
                                          data-confirm="Hapus catatan kasbon ini?" data-confirm-title="Hapus Kasbon?" data-confirm-button="Ya, Hapus">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="font-semibold text-rose-600 hover:underline cursor-pointer">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-6 text-center text-[#6E5C59]">Belum ada catatan kasbon.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

{{-- Modal Ringkas Catat Kasbon --}}
<div id="kasbonModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
    <form method="POST" action="{{ route('employees.advances.store') }}" class="w-full max-w-md rounded-2xl bg-white p-5 shadow-2xl space-y-3">
        @csrf
        <input type="hidden" name="employee_id" id="kmEmpId">
        <div class="flex items-center justify-between border-b border-[#EFEAE2] pb-2">
            <div>
                <h3 class="text-sm font-extrabold text-[#241414]">Catat Kasbon — <span id="kmEmpName"></span></h3>
                <p class="text-[11px] text-[#6E5C59]">Sisa kasbon saat ini: <strong id="kmOutstanding" class="font-mono text-rose-700">Rp 0</strong></p>
            </div>
            <button type="button" onclick="document.getElementById('kasbonModal').classList.add('hidden')" class="text-lg font-bold text-[#6E5C59] cursor-pointer">&times;</button>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="sakinah-label">Nominal Kasbon (Rp) *</label>
                <input type="number" name="amount" id="kmAmount" min="1" required placeholder="200000" class="sakinah-input font-mono">
            </div>
            <div>
                <label class="sakinah-label">Tanggal *</label>
                <input type="date" name="advance_date" required value="{{ $today }}" class="sakinah-input">
            </div>
        </div>
        <div>
            <label class="sakinah-label">Catatan</label>
            <input type="text" name="note" placeholder="Keperluan kasbon..." class="sakinah-input">
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="document.getElementById('kasbonModal').classList.add('hidden')" class="btn-paper">Batal</button>
            <button type="submit" class="btn-magenta">Simpan Kasbon</button>
        </div>
    </form>
</div>

{{-- Modal Ringkas Bayar Gaji --}}
<div id="payrollModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
    <form method="POST" action="{{ route('employees.payrolls.store') }}" class="w-full max-w-lg rounded-2xl bg-white p-5 shadow-2xl space-y-3">
        @csrf
        <input type="hidden" name="employee_id" id="pmEmpId">
        <div class="flex items-center justify-between border-b border-[#EFEAE2] pb-2">
            <div>
                <h3 class="text-sm font-extrabold text-[#241414]">Bayar Gaji — <span id="pmEmpName"></span></h3>
                <p class="text-[11px] text-[#6E5C59]" id="pmRateInfo"></p>
            </div>
            <button type="button" onclick="document.getElementById('payrollModal').classList.add('hidden')" class="text-lg font-bold text-[#6E5C59] cursor-pointer">&times;</button>
        </div>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            <div>
                <label class="sakinah-label" id="pmUnitsLabel">Jumlah *</label>
                <input type="number" step="0.5" min="0.5" name="units" id="pmUnits" value="1" oninput="recalcModalPayroll()" required class="sakinah-input font-mono">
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
                <label class="sakinah-label">Lembur / Bonus (Rp)</label>
                <input type="number" min="0" name="bonus_amount" id="pmBonus" value="0" oninput="recalcModalPayroll()" class="sakinah-input font-mono">
            </div>
            <div>
                <label class="sakinah-label">Potong Kasbon (<span id="pmOutHint">Rp 0</span>)</label>
                <input type="number" min="0" name="advance_deduction" id="pmAdvDed" value="0" oninput="recalcModalPayroll()" class="sakinah-input font-mono">
            </div>
            <div>
                <label class="sakinah-label">Potongan Lain (Rp)</label>
                <input type="number" min="0" name="other_deduction" id="pmOtherDed" value="0" oninput="recalcModalPayroll()" class="sakinah-input font-mono">
            </div>
            <div>
                <label class="sakinah-label">Tanggal Bayar *</label>
                <input type="date" name="paid_at" value="{{ $today }}" required class="sakinah-input">
            </div>
            <div class="col-span-2">
                <label class="sakinah-label">Catatan Slip</label>
                <input type="text" name="note" placeholder="Gaji bulan ini..." class="sakinah-input">
            </div>
        </div>
        <div class="rounded-xl border border-[#E6DFD5] bg-[#FAF7F2] px-4 py-2.5 text-xs flex flex-wrap items-center justify-between gap-2">
            <span>Gaji Kotor: <strong id="pmGross" class="font-mono">Rp 0</strong></span>
            <span>Diterima Bersih: <strong id="pmNet" class="font-mono text-base text-emerald-700">Rp 0</strong></span>
        </div>
        <div class="flex justify-end gap-2 pt-1">
            <button type="button" onclick="document.getElementById('payrollModal').classList.add('hidden')" class="btn-paper">Batal</button>
            <button type="submit" class="btn-espresso">Bayar &amp; Catat Gaji</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
function fmtRp(n) {
    return 'Rp ' + Math.round(Number(n) || 0).toLocaleString('id-ID');
}

function syncFinanceCategories() {
    const typeSel = document.getElementById('finTypeSelect');
    const inp = document.getElementById('finCatInput');
    const menu = document.getElementById('finCatMenu');
    if (!typeSel || !inp || !menu) return;
    const targetType = typeSel.value;
    const matching = Array.from(menu.querySelectorAll('button')).filter(b => b.dataset.catType === targetType);
    const currentInList = matching.some(b => b.textContent.trim() === inp.value.trim());
    if (!currentInList && matching.length > 0) {
        inp.value = matching[0].textContent.trim();
    }
    menu.classList.add('hidden');
}

function openFinCatDropdown(filterByText = false) {
    const typeSel = document.getElementById('finTypeSelect');
    const inp = document.getElementById('finCatInput');
    const menu = document.getElementById('finCatMenu');
    if (!typeSel || !inp || !menu) return;
    const targetType = typeSel.value;
    const q = filterByText ? inp.value.trim().toLowerCase() : '';
    let visible = 0;
    menu.querySelectorAll('button').forEach(btn => {
        const show = btn.dataset.catType === targetType && (q === '' || btn.textContent.trim().toLowerCase().includes(q));
        btn.classList.toggle('hidden', !show);
        if (show) visible++;
    });
    menu.classList.toggle('hidden', visible === 0);
}

function pickFinCat(val) {
    const inp = document.getElementById('finCatInput');
    const menu = document.getElementById('finCatMenu');
    if (inp) inp.value = val;
    if (menu) menu.classList.add('hidden');
}

document.addEventListener('click', (e) => {
    if (!e.target.closest('[data-fin-combo]')) {
        document.getElementById('finCatMenu')?.classList.add('hidden');
    }
});

let pmState = { base: 0, allow: 0, outstanding: 0 };

function openKasbonModal(empId, name, outstanding) {
    document.getElementById('kmEmpId').value = empId;
    document.getElementById('kmEmpName').textContent = name;
    document.getElementById('kmOutstanding').textContent = fmtRp(outstanding);
    document.getElementById('kmAmount').value = '';
    document.getElementById('kasbonModal').classList.remove('hidden');
    setTimeout(() => document.getElementById('kmAmount')?.focus(), 30);
}

function openPayrollModal(empId, name, payType, unitLabel, base, allow, outstanding) {
    pmState = { base: Number(base) || 0, allow: Number(allow) || 0, outstanding: Number(outstanding) || 0 };
    document.getElementById('pmEmpId').value = empId;
    document.getElementById('pmEmpName').textContent = name;
    document.getElementById('pmRateInfo').textContent = `Pokok ${fmtRp(base)} + Tunjangan ${fmtRp(allow)} per ${unitLabel}`;
    document.getElementById('pmUnitsLabel').textContent = `Jumlah (${unitLabel}) *`;
    document.getElementById('pmUnits').value = payType === 'harian' ? '26' : '1';
    document.getElementById('pmBonus').value = '0';
    document.getElementById('pmOtherDed').value = '0';
    document.getElementById('pmOutHint').textContent = fmtRp(outstanding);
    document.getElementById('pmAdvDed').value = String(outstanding);
    recalcModalPayroll();
    document.getElementById('payrollModal').classList.remove('hidden');
}

function recalcModalPayroll() {
    const units = Math.max(0, parseFloat(document.getElementById('pmUnits')?.value) || 0);
    const bonus = Math.max(0, parseInt(document.getElementById('pmBonus')?.value) || 0);
    const advDed = Math.max(0, parseInt(document.getElementById('pmAdvDed')?.value) || 0);
    const otherDed = Math.max(0, parseInt(document.getElementById('pmOtherDed')?.value) || 0);
    const gross = Math.round((pmState.base + pmState.allow) * units) + bonus;
    const net = Math.max(0, gross - advDed - otherDed);
    document.getElementById('pmGross').textContent = fmtRp(gross);
    document.getElementById('pmNet').textContent = fmtRp(net);
}
</script>
@endpush
