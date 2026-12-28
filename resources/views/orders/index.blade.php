@php
    use App\Models\Order;
    use App\Services\NotaFormatter;
@endphp
@extends('layouts.app')

@section('title', 'Daftar Pesanan')
@section('heading', 'Daftar Pesanan')
@section('subheading', 'Pencatatan order, grouping pelanggan, sortir data, export Excel & cetak nota')

@section('content')
<div class="space-y-4">
    {{-- Toolbar Aksi Cepat --}}
    <div class="no-print sakinah-card p-3.5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('orders.create') }}" class="btn-espresso">
                <span>+ Baru</span>
            </a>
            @if (auth()->user()?->isAdmin())
                <a href="{{ route('orders.export', request()->query()) }}" class="btn-cyan">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M8 13l3 4M11 13l-3 4"/></svg>
                    <span>Export Excel (.xlsx)</span>
                </a>
            @endif
            <a href="{{ route('monitor.index', array_filter(['q' => $filters['q'], 'customer_id' => $filters['customer_id']])) }}" class="btn-paper">
                <span>Monitor Status</span>
            </a>
            <a href="{{ route('orders.index', request()->query()) }}" class="btn-paper">
                <span>Refresh</span>
            </a>
        </div>

        <div class="no-print flex w-full flex-wrap items-center gap-1.5 rounded-xl bg-[#F3EFE8] p-1 text-xs sm:w-auto">
            <a href="{{ route('orders.index', array_merge(request()->query(), ['view' => 'table'])) }}"
               class="rounded-lg px-3 py-1.5 font-bold transition {{ $viewMode === 'table' ? 'bg-white text-[#3B2322] shadow-2xs' : 'text-[#6E5C59]' }}">
                Tabel Pesanan
            </a>
            <a href="{{ route('orders.index', array_merge(request()->query(), ['view' => 'nota'])) }}"
               class="rounded-lg px-3 py-1.5 font-bold transition {{ $viewMode === 'nota' ? 'bg-white text-[#3B2322] shadow-2xs' : 'text-[#6E5C59]' }}">
                Tampilan Nota ({{ $summary['count'] }})
            </a>
            <a href="{{ route('orders.index', array_merge(request()->query(), ['view' => 'surat_jalan'])) }}"
               class="rounded-lg px-3 py-1.5 font-bold transition {{ $viewMode === 'surat_jalan' ? 'bg-white text-[#3B2322] shadow-2xs' : 'text-[#6E5C59]' }}">
                Surat Jalan ({{ $summary['count'] }})
            </a>
            @if ($viewMode === 'nota' && count($notaPages) > 0)
                <button type="button" onclick="window.print()" class="btn-magenta ml-1 py-1.5 px-3 text-xs">
                    Cetak Semua Nota ({{ count($notaPages) }})
                </button>
            @elseif ($viewMode === 'surat_jalan' && $sjOrders->isNotEmpty())
                <button type="button" onclick="window.print()" class="btn-cyan ml-1 py-1.5 px-3 text-xs">
                    Cetak Semua SJ ({{ $sjOrders->count() }})
                </button>
            @endif
        </div>
    </div>

    {{-- Bar Cari Data, Grouping, Sortir & Filter --}}
    <form method="GET" action="{{ route('orders.index') }}" class="no-print sakinah-card p-3.5 space-y-3">
        <input type="hidden" name="view" value="{{ $viewMode }}">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12 lg:items-end">
            <div class="lg:col-span-3">
                <label class="sakinah-label">CARI DATA</label>
                <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="No.Order, Pelanggan, Item, Ket..." class="sakinah-input">
            </div>
            <div class="lg:col-span-3">
                <label class="sakinah-label">PELANGGAN (FILTER / GRUP)</label>
                <select name="customer_id" onchange="this.form.submit()" class="sakinah-input">
                    <option value="">-- Semua Pelanggan --</option>
                    @foreach ($customers as $c)
                        <option value="{{ $c->id }}" @selected($filters['customer_id'] === (string) $c->id)>
                            {{ $c->name }}{{ $c->phone ? " ({$c->phone})" : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-2">
                <label class="sakinah-label">STATUS</label>
                <select name="status" onchange="this.form.submit()" class="sakinah-input">
                    <option value="semua" @selected($filters['status'] === 'semua')>Semua Status</option>
                    @foreach (Order::STATUSES as $k => $v)
                        <option value="{{ $k }}" @selected($filters['status'] === $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-2">
                <label class="sakinah-label">KELOMPOKKAN (GROUP)</label>
                <select name="group_by" onchange="this.form.submit()" class="sakinah-input">
                    <option value="none" @selected($filters['group_by'] === 'none')>Tanpa Grouping</option>
                    <option value="customer" @selected($filters['group_by'] === 'customer')>Per Pelanggan</option>
                    <option value="status" @selected($filters['group_by'] === 'status')>Per Status</option>
                    <option value="date" @selected($filters['group_by'] === 'date')>Per Tanggal Order</option>
                </select>
            </div>
            <div class="lg:col-span-2">
                <label class="sakinah-label">SORTIR / URUTKAN</label>
                <select name="sort" onchange="this.form.submit()" class="sakinah-input">
                    <option value="latest" @selected($filters['sort'] === 'latest')>Terbaru (Tgl. Order)</option>
                    <option value="oldest" @selected($filters['sort'] === 'oldest')>Terlama (Tgl. Order)</option>
                    <option value="due_asc" @selected($filters['sort'] === 'due_asc')>Estimasi Terdekat</option>
                    <option value="total_desc" @selected($filters['sort'] === 'total_desc')>Nilai Tertinggi</option>
                    <option value="total_asc" @selected($filters['sort'] === 'total_asc')>Nilai Terendah</option>
                    <option value="customer_asc" @selected($filters['sort'] === 'customer_asc')>Pelanggan A–Z</option>
                    <option value="status" @selected($filters['sort'] === 'status')>Status Produksi</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12 lg:items-end border-t border-[#EFE9E0] pt-3">
            <div class="lg:col-span-3">
                <label class="sakinah-label">PEMBAYARAN</label>
                <select name="payment" onchange="this.form.submit()" class="sakinah-input">
                    <option value="semua" @selected($filters['payment'] === 'semua')>Semua Pembayaran</option>
                    <option value="lunas" @selected($filters['payment'] === 'lunas')>Sudah Lunas</option>
                    <option value="belum" @selected($filters['payment'] === 'belum')>Belum Lunas</option>
                </select>
            </div>
            <div class="lg:col-span-3">
                <label class="sakinah-label">DARI TANGGAL</label>
                <input type="date" name="start" value="{{ $filters['start'] }}" onchange="this.form.submit()" class="sakinah-input">
            </div>
            <div class="lg:col-span-3">
                <label class="sakinah-label">SAMPAI TANGGAL</label>
                <input type="date" name="end" value="{{ $filters['end'] }}" onchange="this.form.submit()" class="sakinah-input">
            </div>
            <div class="lg:col-span-3 flex flex-wrap items-center justify-end gap-2">
                <a href="{{ route('orders.index', ['view' => $viewMode]) }}" class="btn-paper">Reset</a>
                <button type="submit" class="btn-espresso px-4">Cari</button>
            </div>
        </div>
    </form>

    {{-- Banner Info Filter Aktif + Shortcut Cetak Nota Hasil Sortir --}}
    @php
        $selectedCustomerObj = $filters['customer_id'] !== ''
            ? $customers->firstWhere('id', (int) $filters['customer_id'])
            : null;
        $hasActiveFilter = $filters['q'] !== '' || $filters['status'] !== 'semua' || $filters['payment'] !== 'semua' || $selectedCustomerObj !== null || $filters['start'] !== '' || $filters['end'] !== '';
    @endphp
    @if ($hasActiveFilter)
        <div class="no-print flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#0E94D4]/30 bg-sky-50/70 px-4 py-2.5 text-xs">
            <div class="flex flex-wrap items-center gap-2 text-[#241414]">
                <span class="font-bold text-[#0E94D4]">Filter Aktif:</span>
                @if ($selectedCustomerObj)
                    <span class="rounded-full bg-[#3B2322] px-2.5 py-0.5 font-bold text-white">Pelanggan: {{ $selectedCustomerObj->name }}</span>
                @endif
                @if ($filters['q'] !== '')
                    <span class="rounded-full bg-white border border-[#DDD5CA] px-2.5 py-0.5 font-semibold">Cari: "{{ $filters['q'] }}"</span>
                @endif
                @if ($filters['status'] !== 'semua')
                    <span class="rounded-full bg-white border border-[#DDD5CA] px-2.5 py-0.5 font-semibold">Status: {{ Order::STATUSES[$filters['status']] ?? $filters['status'] }}</span>
                @endif
                @if ($filters['payment'] !== 'semua')
                    <span class="rounded-full bg-white border border-[#DDD5CA] px-2.5 py-0.5 font-semibold">Pembayaran: {{ $filters['payment'] === 'lunas' ? 'Sudah Lunas' : 'Belum Lunas' }}</span>
                @endif
                @if ($filters['start'] !== '' || $filters['end'] !== '')
                    <span class="rounded-full bg-white border border-[#DDD5CA] px-2.5 py-0.5 font-semibold">Tanggal: {{ $filters['start'] ?: '...' }} s/d {{ $filters['end'] ?: '...' }}</span>
                @endif
            </div>
            @if ($viewMode === 'table' && $summary['count'] > 0)
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('orders.index', array_merge(request()->query(), ['view' => 'nota'])) }}" class="btn-magenta py-1 px-3 text-[11px]">
                        Buka Semua Nota ({{ $summary['count'] }}) &rarr;
                    </a>
                    <a href="{{ route('orders.index', array_merge(request()->query(), ['view' => 'surat_jalan'])) }}" class="btn-cyan py-1 px-3 text-[11px]">
                        Buka Semua SJ ({{ $summary['count'] }}) &rarr;
                    </a>
                </div>
            @endif
        </div>
    @endif

    {{-- Ringkasan Angka --}}
    <div class="no-print grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="sakinah-card px-4 py-3">
            <div class="text-[11px] font-semibold text-[#6E5C59]">Jumlah Order</div>
            <div class="mt-0.5 font-mono text-lg font-extrabold text-[#241414]">{{ $summary['count'] }}</div>
        </div>
        <div class="sakinah-card px-4 py-3">
            <div class="text-[11px] font-semibold text-[#6E5C59]">Total Nilai Order</div>
            <div class="mt-0.5 font-mono text-lg font-extrabold text-[#241414] tabular-nums">{{ NotaFormatter::rupiah($summary['total']) }}</div>
        </div>
        <div class="sakinah-card px-4 py-3">
            <div class="text-[11px] font-semibold text-[#6E5C59]">Sudah Dibayar / DP</div>
            <div class="mt-0.5 font-mono text-lg font-extrabold text-emerald-700 tabular-nums">{{ NotaFormatter::rupiah($summary['paid']) }}</div>
        </div>
        <div class="sakinah-card px-4 py-3">
            <div class="text-[11px] font-semibold text-[#6E5C59]">Sisa Tagihan</div>
            <div class="mt-0.5 font-mono text-lg font-extrabold text-[#B80C6E] tabular-nums">{{ NotaFormatter::rupiah($summary['due']) }}</div>
        </div>
    </div>

    @if ($viewMode === 'table')
        @if ($filters['group_by'] !== 'none')
            {{-- TAMPILAN TABEL DIKELOMPOKKAN (GROUPED) --}}
            @forelse ($groupedOrders as $grp)
                <div class="sakinah-card overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#E6DFD5] bg-[#FAF7F2] px-4 py-3">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <span class="text-sm font-extrabold text-[#241414]">{{ $grp['label'] }}</span>
                            <span class="rounded-full bg-[#3B2322] px-2.5 py-0.5 font-mono text-[11px] font-bold text-white">{{ $grp['count'] }} order</span>
                            <span class="font-mono text-xs font-bold text-[#241414]">Total: {{ NotaFormatter::rupiah($grp['total']) }}</span>
                            @if ($grp['due'] > 0)
                                <span class="font-mono text-xs font-bold text-[#B80C6E]">Sisa: {{ NotaFormatter::rupiah($grp['due']) }}</span>
                            @endif
                        </div>
                        @if ($filters['group_by'] === 'customer' && $grp['customer_id'])
                            <div class="flex items-center gap-2">
                                <a href="{{ route('orders.index', array_merge(request()->query(), ['customer_id' => $grp['customer_id'], 'group_by' => 'none', 'view' => 'nota'])) }}"
                                   class="btn-cyan py-1 px-3 text-[11px]">
                                    Lihat &amp; Cetak Nota {{ $grp['label'] }} &rarr;
                                </a>
                            </div>
                        @elseif ($filters['group_by'] === 'status' && $grp['status'])
                            <a href="{{ route('orders.index', array_merge(request()->query(), ['status' => $grp['status'], 'group_by' => 'none', 'view' => 'nota'])) }}"
                               class="btn-paper py-1 px-3 text-[11px]">
                                Lihat Nota Grup Ini &rarr;
                            </a>
                        @endif
                    </div>
                    @include('orders._table', ['rows' => $grp['orders']])
                </div>
            @empty
                <div class="sakinah-card p-10 text-center text-xs text-[#6E5C59]">Belum ada data pesanan yang cocok.</div>
            @endforelse
            @if (!empty($groupedPaginator) && $groupedPaginator->hasPages())
                <div class="sakinah-card px-4 py-3">
                    {{ $groupedPaginator->links() }}
                </div>
            @endif
        @else
            {{-- TABEL PESANAN STANDAR --}}
            <div class="sakinah-card overflow-hidden">
                @include('orders._table', ['rows' => $orders])
                @if (method_exists($orders, 'links'))
                    <div class="border-t border-[#EFE9E0] px-4 py-3">
                        {{ $orders->links() }}
                    </div>
                @endif
            </div>
        @endif
    @elseif ($viewMode === 'surat_jalan')
        {{-- TAMPILAN SURAT JALAN GABUNGAN (PER HALAMAN AGAR CEPAT & ANTI-500) --}}
        @if ($sjOrders->isEmpty())
            <div class="sakinah-card p-10 text-center text-sm text-[#6E5C59]">Tidak ada Surat Jalan aktif pada filter ini.</div>
        @else
            @if (method_exists($sjOrders, 'hasPages') && $sjOrders->hasPages())
                <div class="no-print sakinah-card px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="text-[#5C4B48]">
                        Menampilkan Surat Jalan <strong>{{ $sjOrders->firstItem() }}–{{ $sjOrders->lastItem() }}</strong> dari <strong>{{ $sjOrders->total() }}</strong> order aktif (maks. 20 order per halaman agar cepat &amp; bebas error 500)
                    </span>
                    <div>{{ $sjOrders->links() }}</div>
                </div>
            @endif
            <div class="space-y-6 print:space-y-0">
                @foreach ($sjOrders as $sjOrder)
                    <div class="print:break-after-page last:print:break-after-auto">
                        @include('partials.surat-jalan-sheet', [
                            'orders' => collect([$sjOrder]),
                            'customer' => $sjOrder->customer,
                            'settings' => $settings,
                            'sjNumber' => 'SJ-' . $sjOrder->order_no,
                            'contactPhone' => (string) ($sjOrder->contact_phone ?? ''),
                            'logoDataUri' => $logoDataUri,
                        ])
                    </div>
                @endforeach
            </div>
            @if (method_exists($sjOrders, 'hasPages') && $sjOrders->hasPages())
                <div class="no-print sakinah-card px-4 py-3">{{ $sjOrders->links() }}</div>
            @endif
        @endif
    @else
        {{-- TAMPILAN NOTA GABUNGAN (PER HALAMAN AGAR CEPAT & ANTI-500) --}}
        @if (count($notaPages) === 0)
            <div class="sakinah-card p-10 text-center text-sm text-[#6E5C59]">Tidak ada nota aktif pada filter ini.</div>
        @else
            @if (!empty($notaPaginator) && $notaPaginator->hasPages())
                <div class="no-print sakinah-card px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="text-[#5C4B48]">
                        Menampilkan Nota <strong>{{ $notaPaginator->firstItem() }}–{{ $notaPaginator->lastItem() }}</strong> dari <strong>{{ $notaPaginator->total() }}</strong> order aktif (maks. 20 order per halaman agar cepat &amp; bebas error 500)
                    </span>
                    <div>{{ $notaPaginator->links() }}</div>
                </div>
            @endif
            @include('partials.nota-sheets', ['pages' => $notaPages, 'logoDataUri' => $logoDataUri])
            @if (!empty($notaPaginator) && $notaPaginator->hasPages())
                <div class="no-print sakinah-card px-4 py-3">{{ $notaPaginator->links() }}</div>
            @endif
        @endif
    @endif
</div>
@endsection
