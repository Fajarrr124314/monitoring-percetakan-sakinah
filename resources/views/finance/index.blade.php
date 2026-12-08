@php
    use App\Models\CashTransaction;
    use App\Services\NotaFormatter;
@endphp
@extends('layouts.app')

@section('title', 'Kelola Keuangan')
@section('heading', 'Kelola Keuangan (Pemasukan & Pengeluaran)')
@section('subheading', 'Terhubung otomatis ke Omzet & Kas Masuk Order, ditambah pengeluaran operasional, bahan, gaji & kasbon (khusus Owner)')

@section('content')
<div class="space-y-5">
    {{-- Filter Periode --}}
    <form method="GET" action="{{ route('finance.index') }}" class="sakinah-card p-4 flex flex-wrap items-end justify-between gap-3">
        <div class="flex flex-wrap items-end gap-3">
            <div>
                <label class="sakinah-label">Bulan</label>
                <input type="month" name="month" value="{{ $period['month'] }}" onchange="this.form.start.value=''; this.form.end.value=''; this.form.submit()" class="sakinah-input">
            </div>
            <div>
                <label class="sakinah-label">Dari Tanggal</label>
                <input type="date" name="start" value="{{ $period['start'] }}" class="sakinah-input">
            </div>
            <div>
                <label class="sakinah-label">Sampai Tanggal</label>
                <input type="date" name="end" value="{{ $period['end'] }}" class="sakinah-input">
            </div>
            <div>
                <label class="sakinah-label">Jenis</label>
                <select name="type" onchange="this.form.submit()" class="sakinah-input">
                    <option value="semua" @selected($filters['type'] === 'semua')>Semua</option>
                    <option value="in" @selected($filters['type'] === 'in')>Pemasukan</option>
                    <option value="out" @selected($filters['type'] === 'out')>Pengeluaran</option>
                </select>
            </div>
            <button type="submit" class="btn-espresso">Tampilkan</button>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('employees.index') }}" class="btn-cyan text-xs">Kelola Gaji &amp; Kasbon &rarr;</a>
        </div>
    </form>

    {{-- Ringkasan Arus Kas (Uang Masuk vs Keluar) --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="sakinah-card p-4 border-t-3 border-t-[#0E94D4]">
            <div class="text-[11px] font-bold uppercase text-[#6E5C59]">Total Pemasukan Kas</div>
            <div class="mt-1 font-mono text-xl font-extrabold text-[#241414] tabular-nums">{{ NotaFormatter::rupiah($summary['total_in']) }}</div>
            <div class="mt-1 text-[11px] text-[#6E5C59]">
                Kas Order: <strong class="font-mono">{{ NotaFormatter::rupiah($summary['order_cash_in']) }}</strong>
                · Lain: <strong class="font-mono">{{ NotaFormatter::rupiah($summary['other_in']) }}</strong>
            </div>
        </div>
        <div class="sakinah-card p-4 border-t-3 border-t-rose-500">
            <div class="text-[11px] font-bold uppercase text-[#6E5C59]">Total Pengeluaran Kas</div>
            <div class="mt-1 font-mono text-xl font-extrabold text-rose-700 tabular-nums">{{ NotaFormatter::rupiah($summary['total_out']) }}</div>
            <div class="mt-1 text-[11px] text-[#6E5C59]">
                Bahan: <strong class="font-mono">{{ NotaFormatter::rupiah($summary['material_purchase']) }}</strong>
                · Kasbon: <strong class="font-mono">{{ NotaFormatter::rupiah($summary['advance_out']) }}</strong>
            </div>
        </div>
        <div class="sakinah-card p-4 border-t-3 border-t-emerald-500">
            <div class="text-[11px] font-bold uppercase text-[#6E5C59]">Saldo Arus Kas Periode</div>
            <div class="mt-1 font-mono text-xl font-extrabold tabular-nums {{ $summary['cash_balance'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                {{ NotaFormatter::rupiah($summary['cash_balance']) }}
            </div>
            <div class="mt-1 text-[11px] text-[#6E5C59]">Uang Masuk &minus; Uang Keluar</div>
        </div>
        <div class="sakinah-card p-4 border-t-3 border-t-[#B80C6E]">
            <div class="text-[11px] font-bold uppercase text-[#6E5C59]">Estimasi Laba Bersih Usaha</div>
            <div class="mt-1 font-mono text-xl font-extrabold tabular-nums {{ $summary['net_profit'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                {{ NotaFormatter::rupiah($summary['net_profit']) }}
            </div>
            <div class="mt-1 text-[11px] text-[#6E5C59]">
                Omzet {{ NotaFormatter::rupiah($summary['omzet']) }} &minus; HPP {{ NotaFormatter::rupiah($summary['hpp']) }} &minus; Ops/Gaji {{ NotaFormatter::rupiah($summary['operational_expense'] + $summary['salary_expense']) }}
            </div>
        </div>
    </div>

    {{-- Form Catat Pemasukan / Pengeluaran Manual --}}
    <form method="POST" action="{{ route('finance.store') }}" class="sakinah-card p-5 grid grid-cols-1 gap-3 sm:grid-cols-12 sm:items-end">
        @csrf
        <div class="sm:col-span-2">
            <label class="sakinah-label">Jenis Transaksi *</label>
            <select name="type" id="finTypeSelect" onchange="syncFinanceCategories()" class="sakinah-input font-semibold">
                <option value="out" @selected(old('type', 'out') === 'out')>Pengeluaran (-)</option>
                <option value="in" @selected(old('type') === 'in')>Pemasukan Lain (+)</option>
            </select>
        </div>
        <div class="sm:col-span-3 relative" data-fin-combo>
            <label class="sakinah-label">Kategori *</label>
            <input type="text" name="category" id="finCatInput" required autocomplete="off"
                   value="{{ old('category', $outCategoryOptions->first() ?? 'Pembelian Bahan / Tinta / Kertas') }}"
                   onfocus="openFinCatDropdown(false)" onclick="openFinCatDropdown(false)"
                   oninput="openFinCatDropdown(true)"
                   placeholder="Pilih atau ketik kategori..."
                   class="sakinah-input pr-6">
            <span class="pointer-events-none absolute right-2.5 bottom-2.5 text-[10px] text-[#6E5C59]">&#9662;</span>
            <div id="finCatMenu" class="hidden absolute left-0 top-full z-40 mt-1 max-h-56 w-full overflow-y-auto rounded-lg border border-[#DDD5CA] bg-white py-1 shadow-lg">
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
        <div class="sm:col-span-2">
            <label class="sakinah-label">Nominal (Rp) *</label>
            <input type="number" name="amount" min="1" required value="{{ old('amount') }}" placeholder="50000" class="sakinah-input font-mono">
        </div>
        <div class="sm:col-span-2">
            <label class="sakinah-label">Tanggal *</label>
            <input type="date" name="trx_date" required value="{{ old('trx_date', now('Asia/Jakarta')->toDateString()) }}" class="sakinah-input">
        </div>
        <div class="sm:col-span-2">
            <label class="sakinah-label">Keterangan</label>
            <input type="text" name="description" value="{{ old('description') }}" placeholder="Contoh: Beli tinta CMYK" class="sakinah-input">
        </div>
        <div class="sm:col-span-1">
            <button type="submit" class="btn-espresso w-full">+ Catat</button>
        </div>
    </form>

    {{-- Rincian Pengeluaran per Kategori --}}
    @if ($outByCategory->isNotEmpty())
        <div class="sakinah-card p-4">
            <div class="mb-2 text-xs font-bold uppercase tracking-wider text-[#6E5C59]">Rincian Pengeluaran per Kategori</div>
            <div class="flex flex-wrap gap-2">
                @foreach ($outByCategory as $catKey => $catAmt)
                    <div class="rounded-lg border border-[#E6DFD5] bg-[#FAF7F2] px-3 py-1.5 text-xs">
                        <span class="font-semibold text-[#3B2322]">{{ CashTransaction::categoryLabel($catKey) }}:</span>
                        <span class="ml-1 font-mono font-bold text-rose-700">{{ NotaFormatter::rupiah($catAmt) }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Daftar Transaksi Kas --}}
    <div class="sakinah-card overflow-hidden">
        <div class="flex items-center justify-between border-b border-[#E6DFD5] bg-[#FAF7F2] px-5 py-3">
            <h3 class="text-sm font-bold text-[#241414]">Daftar Pemasukan Lain &amp; Pengeluaran</h3>
            <span class="font-mono text-xs text-[#6E5C59]">{{ $transactions->total() }} transaksi</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-[#E6DFD5] bg-[#F7F3EC] text-[11px] font-bold uppercase tracking-wider text-[#6E5C59]">
                    <tr>
                        <th class="px-4 py-3 whitespace-nowrap">Tanggal</th>
                        <th class="px-4 py-3 whitespace-nowrap">Jenis</th>
                        <th class="px-4 py-3 whitespace-nowrap">Kategori</th>
                        <th class="px-4 py-3">Keterangan</th>
                        <th class="px-4 py-3 whitespace-nowrap">Dicatat Oleh</th>
                        <th class="px-4 py-3 text-right whitespace-nowrap">Nominal</th>
                        <th class="px-4 py-3 text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EFEAE2]">
                    @forelse ($transactions as $tx)
                        <tr class="hover:bg-[#FAF7F2]/70">
                            <td class="px-4 py-2.5 font-mono whitespace-nowrap">{{ $tx->trx_date?->format('d/m/Y') }}</td>
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                @if ($tx->type === 'in')
                                    <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-800">Pemasukan</span>
                                @else
                                    <span class="rounded-full border border-rose-200 bg-rose-50 px-2 py-0.5 text-[10px] font-bold text-rose-700">Pengeluaran</span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 font-semibold whitespace-nowrap">{{ $tx->category_label }}</td>
                            <td class="px-4 py-2.5">{{ $tx->description ?: '-' }}</td>
                            <td class="px-4 py-2.5 text-[#6E5C59] whitespace-nowrap">{{ $tx->actor_name ?: '-' }}</td>
                            <td class="px-4 py-2.5 text-right font-mono font-bold whitespace-nowrap {{ $tx->type === 'in' ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ $tx->type === 'in' ? '+' : '-' }} {{ NotaFormatter::rupiah($tx->amount) }}
                            </td>
                            <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                @if ($tx->source === 'manual')
                                    <form method="POST" action="{{ route('finance.destroy', $tx) }}" class="inline"
                                          data-confirm="Transaksi kas ini akan dihapus permanen."
                                          data-confirm-title="Hapus Transaksi?"
                                          data-confirm-button="Ya, Hapus">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="font-semibold text-rose-600 hover:underline cursor-pointer">Hapus</button>
                                    </form>
                                @else
                                    <a href="{{ route('employees.index') }}" class="text-[11px] font-semibold text-[#0E94D4] hover:underline">Via Gaji/Kasbon</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-[#6E5C59]">Belum ada transaksi pemasukan lain / pengeluaran pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($transactions->hasPages())
            <div class="border-t border-[#E6DFD5] px-5 py-3">{{ $transactions->links() }}</div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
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
</script>
@endpush
