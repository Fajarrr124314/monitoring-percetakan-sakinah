@php
    use App\Services\NotaFormatter;
@endphp
@extends('layouts.app')

@section('title', 'Monitor Status Produksi')
@section('heading', 'Monitor Status Produksi')
@section('subheading', 'Pantau progres order, cari pelanggan, sortir & kelompokkan · Auto-refresh tiap 20 detik')

@section('content')
<div class="space-y-4">
    <div class="sakinah-card p-3.5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3 text-xs">
            <span class="inline-flex items-center gap-1.5 font-semibold text-[#241414]">
                <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                Mode Workshop Aktif
            </span>
            @if ($overdueCount > 0)
                <span class="rounded-full bg-rose-100 px-2.5 py-0.5 font-bold text-rose-800">
                    {{ $overdueCount }} order lewat estimasi
                </span>
            @endif
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('monitor.index', request()->query()) }}" class="btn-paper text-xs">Refresh Sekarang</a>
            <a href="{{ route('orders.create') }}" class="btn-espresso text-xs">+ Order Baru</a>
        </div>
    </div>

    {{-- Bar Search, Grouping & Sortir Monitor --}}
    <form method="GET" action="{{ route('monitor.index') }}" class="sakinah-card p-3.5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12 lg:items-end">
        <div class="lg:col-span-4">
            <label class="sakinah-label">CARI ORDER / PELANGGAN / ITEM</label>
            <input type="text"
                   id="monitorSearchInput"
                   name="q"
                   value="{{ $filters['q'] }}"
                   placeholder="No.Order, Yogya Karawang, Spanduk..."
                   class="sakinah-input">
        </div>
        <div class="lg:col-span-3">
            <label class="sakinah-label">FILTER PELANGGAN</label>
            <select name="customer_id" onchange="this.form.submit()" class="sakinah-input">
                <option value="">-- Semua Pelanggan --</option>
                @foreach ($customers as $c)
                    <option value="{{ $c->id }}" @selected($filters['customer_id'] === (string) $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="lg:col-span-2">
            <label class="sakinah-label">KELOMPOKKAN</label>
            <select name="group_by" onchange="this.form.submit()" class="sakinah-input">
                <option value="stage" @selected($filters['group_by'] === 'stage')>Per Tahap Produksi</option>
                <option value="customer" @selected($filters['group_by'] === 'customer')>Per Pelanggan</option>
            </select>
        </div>
        <div class="lg:col-span-2">
            <label class="sakinah-label">SORTIR</label>
            <select name="sort" onchange="this.form.submit()" class="sakinah-input">
                <option value="due_asc" @selected($filters['sort'] === 'due_asc')>Estimasi Terdekat</option>
                <option value="latest" @selected($filters['sort'] === 'latest')>Order Terbaru</option>
                <option value="total_desc" @selected($filters['sort'] === 'total_desc')>Nilai Tertinggi</option>
                <option value="total_asc" @selected($filters['sort'] === 'total_asc')>Nilai Terendah</option>
                <option value="customer_asc" @selected($filters['sort'] === 'customer_asc')>Pelanggan A–Z</option>
            </select>
        </div>
        <div class="lg:col-span-1 flex gap-1.5">
            <button type="submit" class="btn-espresso w-full">Cari</button>
        </div>
        @if ($filters['q'] !== '' || $filters['customer_id'] !== '' || $filters['sort'] !== 'due_asc' || $filters['group_by'] !== 'stage')
            <div class="lg:col-span-12 flex flex-wrap items-center justify-between gap-2 border-t border-[#EFE9E0] pt-2.5 text-xs">
                <span class="text-[#6E5C59]">Menampilkan hasil sesuai filter/sortir monitor.</span>
                <div class="flex items-center gap-2">
                    @if ($filters['customer_id'] !== '')
                        <a href="{{ route('orders.index', ['customer_id' => $filters['customer_id'], 'view' => 'nota']) }}" class="btn-cyan py-1 px-3 text-[11px]">
                            Lihat Semua Nota Pelanggan Ini &rarr;
                        </a>
                    @endif
                    <a href="{{ route('monitor.index') }}" class="btn-paper py-1 px-3 text-[11px]">Reset</a>
                </div>
            </div>
        @endif
    </form>

    @if ($filters['group_by'] === 'customer')
        {{-- TAMPILAN DIKELOMPOKKAN PER PELANGGAN --}}
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($customerGroups as $grp)
                <div class="sakinah-card border-t-4 border-t-[#0E94D4] flex flex-col bg-[#FDFBF8]">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#EFE9E0] px-4 py-3">
                        <div class="min-w-0">
                            <div class="truncate text-sm font-extrabold text-[#241414]">{{ $grp['name'] }}</div>
                            <div class="text-[11px] font-mono text-[#6E5C59]">
                                {{ $grp['count'] }} order · {{ NotaFormatter::rupiah($grp['total']) }}
                            </div>
                        </div>
                        @if ($grp['customer_id'])
                            <div class="flex items-center gap-1.5">
                                @if ($grpWa = NotaFormatter::whatsappUrl($grp['phone'] ?? '', "Halo {$grp['name']}, informasi pesanan Anda di " . ($businessName ?? 'Percetakan Sakinah') . '.'))
                                    <a href="{{ $grpWa }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       title="WhatsApp {{ $grp['name'] }}"
                                       class="inline-flex items-center gap-1 rounded-lg bg-[#25D366] px-2 py-1 text-[10px] font-bold text-white hover:bg-[#1EBE5D] transition">
                                        @include('partials.whatsapp-icon', ['class' => 'h-3 w-3 shrink-0'])
                                        <span>WA</span>
                                    </a>
                                @endif
                                <a href="{{ route('orders.index', ['customer_id' => $grp['customer_id'], 'view' => 'nota']) }}"
                                   class="rounded-lg bg-[#3B2322] px-2.5 py-1 text-[10px] font-bold text-white hover:bg-[#0E94D4] transition">
                                    Nota Grup &rarr;
                                </a>
                            </div>
                        @endif
                    </div>

                    <div class="flex-1 space-y-2.5 p-3 max-h-[65vh] overflow-y-auto">
                        @foreach ($grp['orders'] as $o)
                            @include('monitor._card', ['o' => $o, 'stages' => $stages, 'nextMap' => $nextMap, 'showStatusBadge' => true])
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="sakinah-card md:col-span-2 xl:col-span-3 p-10 text-center text-xs text-[#6E5C59]">
                    Tidak ada order aktif yang cocok dengan pencarian/filter.
                </div>
            @endforelse
        </div>
    @else
        {{-- TAMPILAN PAPAN TAHAP PRODUKSI --}}
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-5">
            @php
                $colColors = [
                    'order' => 'border-t-[#0E94D4]',
                    'desain' => 'border-t-indigo-500',
                    'produksi' => 'border-t-[#B80C6E]',
                    'finishing' => 'border-t-amber-500',
                    'selesai' => 'border-t-emerald-600',
                ];
            @endphp
            @foreach ($stages as $stageKey => $stageTitle)
                @php $list = $grouped[$stageKey] ?? collect(); @endphp
                <div class="sakinah-card border-t-4 {{ $colColors[$stageKey] ?? '' }} flex flex-col bg-[#FDFBF8]">
                    <div class="flex items-center justify-between border-b border-[#EFE9E0] px-3.5 py-2.5">
                        <span class="text-xs font-extrabold uppercase tracking-wider text-[#241414]">{{ $stageTitle }}</span>
                        <span class="rounded-full bg-[#3B2322] px-2 py-0.5 font-mono text-[11px] font-bold text-white">{{ $list->count() }}</span>
                    </div>

                    <div class="flex-1 space-y-2.5 p-2.5 max-h-[72vh] overflow-y-auto">
                        @forelse ($list as $o)
                            @include('monitor._card', ['o' => $o, 'stages' => $stages, 'nextMap' => $nextMap, 'showStatusBadge' => false])
                        @empty
                            <div class="py-8 text-center text-[11px] text-[#94827C]">Kosong</div>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

@push('scripts')
<script>
    setTimeout(() => {
        const active = document.activeElement;
        if (active && (active.tagName === 'INPUT' || active.tagName === 'SELECT')) {
            return;
        }
        window.location.reload();
    }, 20000);
</script>
@endpush
@endsection
