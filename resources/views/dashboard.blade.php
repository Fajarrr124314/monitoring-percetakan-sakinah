@php
    use App\Services\NotaFormatter;
    $isAdmin = auth()->user()?->isAdmin() ?? false;
@endphp
@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Dashboard Percetakan Sakinah')
@section('subheading', 'Ringkasan kasir, stok bahan, piutang, monitoring produksi & performa usaha')

@section('content')
<div class="space-y-6">
    {{-- KPI Strip --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @if ($isAdmin)
            <div class="sakinah-card p-5 border-t-3 border-t-[#0E94D4]">
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#6E5C59]">Omzet Bulan Ini</div>
                <div class="mt-1.5 font-mono text-2xl font-extrabold text-[#241414] tabular-nums">{{ NotaFormatter::rupiah($monthRevenue) }}</div>
                <div class="mt-2 flex items-center justify-between text-xs text-[#6E5C59]">
                    <span>Kas Masuk Hari Ini:</span>
                    <a href="{{ route('cashbook.index') }}" class="font-mono font-bold text-[#0E94D4] hover:underline tabular-nums">{{ NotaFormatter::rupiah($todayCashIn) }}</a>
                </div>
            </div>

            <div class="sakinah-card p-5 border-t-3 border-t-[#B80C6E]">
                <div class="flex items-center justify-between gap-2">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#6E5C59]">Estimasi Laba Bersih / Kotor</div>
                    <a href="{{ route('reports.index') }}" class="text-[10px] font-bold text-[#0E94D4] hover:underline">Arsip Bulanan &rarr;</a>
                </div>
                <div class="mt-1.5 font-mono text-2xl font-extrabold text-emerald-700 tabular-nums">{{ NotaFormatter::rupiah($monthProfit) }}</div>
                <div class="mt-2 flex items-center justify-between text-xs text-[#6E5C59]">
                    <span>Modal HPP: <strong class="font-mono text-[#3B2322] tabular-nums">{{ NotaFormatter::rupiah($monthHpp) }}</strong></span>
                    <span class="font-bold text-[#3B2322]">Margin {{ $monthRevenue > 0 ? round(($monthProfit / $monthRevenue) * 100, 1) : 0 }}%</span>
                </div>
            </div>
        @else
            <div class="sakinah-card p-5 border-t-3 border-t-[#0E94D4]">
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#6E5C59]">Kas Masuk Hari Ini</div>
                <div class="mt-1.5 font-mono text-2xl font-extrabold text-emerald-700 tabular-nums">{{ NotaFormatter::rupiah($todayCashIn) }}</div>
                <div class="mt-2 flex items-center justify-between text-xs text-[#6E5C59]">
                    <span>Buku Kas Harian:</span>
                    <a href="{{ route('cashbook.index') }}" class="font-bold text-[#0E94D4] hover:underline">Buka &rarr;</a>
                </div>
            </div>

            <div class="sakinah-card p-5 border-t-3 border-t-[#B80C6E]">
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#6E5C59]">Order Hari Ini</div>
                <div class="mt-1.5 font-mono text-2xl font-extrabold text-[#241414] tabular-nums">{{ number_format($todayOrderCount) }} Order</div>
                <div class="mt-2 flex items-center justify-between text-xs text-[#6E5C59]">
                    <span>Buat Order Baru:</span>
                    <a href="{{ route('orders.create') }}" class="font-bold text-[#B80C6E] hover:underline">Kasir POS &rarr;</a>
                </div>
            </div>
        @endif

        <a href="{{ route('receivables.index') }}" class="sakinah-card p-5 border-t-3 border-t-[#E8D400] block transition hover:shadow-sm">
            <div class="text-[11px] font-bold uppercase tracking-wider text-[#6E5C59]">Sisa Tagihan / Piutang</div>
            <div class="mt-1.5 font-mono text-2xl font-extrabold text-amber-700 tabular-nums">{{ NotaFormatter::rupiah($totalReceivable) }}</div>
            <div class="mt-2 flex items-center justify-between text-xs text-[#6E5C59]">
                <span>Antrian Aktif:</span>
                <span class="font-bold text-[#3B2322]">{{ $counts['order'] + $counts['desain'] + $counts['produksi'] + $counts['finishing'] }} order</span>
            </div>
        </a>

        <a href="{{ route('stocks.index', ['filter' => 'low']) }}" class="sakinah-card p-5 border-t-3 border-t-[#3B2322] block transition hover:shadow-sm">
            <div class="text-[11px] font-bold uppercase tracking-wider text-[#6E5C59]">Stok Menipis &amp; Deadline</div>
            <div class="mt-1.5 font-mono text-2xl font-extrabold {{ $lowStockCount > 0 ? 'text-[#B80C6E]' : 'text-[#241414]' }} tabular-nums">{{ $lowStockCount }} Bahan</div>
            <div class="mt-2 flex items-center justify-between text-xs text-[#6E5C59]">
                <span>Deadline Hari Ini / Lewat:</span>
                <span class="font-bold {{ $dueSoonCount > 0 ? 'text-[#B80C6E]' : 'text-[#3B2322]' }}">{{ $dueSoonCount }} order</span>
            </div>
        </a>
    </div>

    {{-- Peringatan Stok Menipis --}}
    @if ($lowStockProducts->isNotEmpty())
        <div class="sakinah-card border-l-4 border-l-amber-500 p-4 flex flex-wrap items-center justify-between gap-3">
            <div class="space-y-1">
                <div class="text-xs font-extrabold uppercase tracking-wider text-amber-800">Peringatan Stok Bahan Menipis / Habis</div>
                <div class="flex flex-wrap gap-2 text-xs">
                    @foreach ($lowStockProducts as $lp)
                        <span class="rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 font-mono text-[11px] font-bold text-amber-900">
                            {{ $lp->name }}: {{ rtrim(rtrim(number_format($lp->stock, 2, ',', '.'), '0'), ',') }} {{ $lp->stock_unit }}
                        </span>
                    @endforeach
                </div>
            </div>
            <a href="{{ route('stocks.index', ['filter' => 'low']) }}" class="btn-paper text-xs">Kelola Stok &rarr;</a>
        </div>
    @endif

    {{-- Pipeline Produksi --}}
    <div class="sakinah-card p-5">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-[#241414]">Status Antrian Produksi</h2>
                <p class="text-xs text-[#6E5C59]">Klik tahap manapun untuk menyaring di Daftar Pesanan atau buka papan Monitor Status.</p>
            </div>
            <a href="{{ route('monitor.index') }}" class="btn-paper text-xs">Buka Monitor Status &rarr;</a>
        </div>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
            @foreach ([
                'order' => ['Order Masuk', 'border-[#0E94D4] bg-sky-50/50 text-sky-900'],
                'desain' => ['Desain / ACC', 'border-indigo-400 bg-indigo-50/50 text-indigo-900'],
                'produksi' => ['Produksi Cetak', 'border-[#B80C6E] bg-pink-50/50 text-pink-900'],
                'finishing' => ['Finishing', 'border-amber-400 bg-amber-50/50 text-amber-900'],
                'selesai' => ['Selesai', 'border-emerald-500 bg-emerald-50/50 text-emerald-900'],
            ] as $st => [$lbl, $cls])
                <a href="{{ route('orders.index', ['status' => $st]) }}" class="rounded-xl border-l-4 border border-[#E6DFD5] p-3.5 transition hover:shadow-xs {{ $cls }}">
                    <div class="text-[11px] font-bold uppercase tracking-wide opacity-80">{{ $lbl }}</div>
                    <div class="mt-1 font-mono text-2xl font-extrabold tabular-nums">{{ $counts[$st] ?? 0 }}</div>
                </a>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Order Terbaru --}}
        <div class="sakinah-card xl:col-span-2 overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#E6DFD5] px-5 py-3.5">
                <h2 class="text-sm font-bold text-[#241414]">Daftar Pesanan Terbaru</h2>
                <div class="flex items-center gap-2">
                    @if ($isAdmin)
                        <a href="{{ route('orders.export') }}" class="btn-paper py-1.5 px-3 text-xs">Export Excel</a>
                    @endif
                    <a href="{{ route('orders.index') }}" class="text-xs font-bold text-[#0E94D4] hover:underline">Lihat Semua &rarr;</a>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#FAF7F2] text-[11px] font-bold uppercase text-[#5C4B48]">
                        <tr>
                            <th class="px-4 py-2.5">No.Order</th>
                            <th class="px-4 py-2.5">Pelanggan</th>
                            <th class="px-4 py-2.5">Tgl.Order</th>
                            <th class="px-4 py-2.5 text-right">Jml Total</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-4 py-2.5 text-right">Nota</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFE9E0]">
                        @forelse ($recentOrders as $o)
                            <tr class="hover:bg-[#FAF7F2]/80">
                                <td class="px-4 py-2.5 font-mono font-bold text-[#3B2322]">
                                    <a href="{{ route('orders.show', $o) }}" class="hover:text-[#0E94D4] hover:underline">{{ $o->order_no }}</a>
                                </td>
                                <td class="px-4 py-2.5 font-semibold text-[#241414]">{{ $o->customer?->name ?? '-' }}</td>
                                <td class="px-4 py-2.5 text-[#6E5C59]">{{ NotaFormatter::dateNota($o->order_date) }}</td>
                                <td class="px-4 py-2.5 text-right font-mono font-bold tabular-nums">{{ NotaFormatter::money($o->total) }}</td>
                                <td class="px-4 py-2.5">
                                    @include('partials.status-badge', ['status' => $o->status])
                                </td>
                                <td class="px-4 py-2.5 text-right">
                                    <a href="{{ route('orders.show', $o) }}#nota" class="font-semibold text-[#0E94D4] hover:underline">Cetak</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-[#6E5C59]">Belum ada pesanan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Jadwal Estimasi Selesai --}}
        <div class="sakinah-card overflow-hidden">
            <div class="border-b border-[#E6DFD5] px-5 py-3.5">
                <h2 class="text-sm font-bold text-[#241414]">Antrian Estimasi Terdekat</h2>
            </div>
            <div class="divide-y divide-[#EFE9E0]">
                @forelse ($urgentOrders as $uo)
                    @php
                        $late = $uo->due_at && $uo->due_at->isPast();
                    @endphp
                    <a href="{{ route('orders.show', $uo) }}" class="block px-5 py-3 hover:bg-[#FAF7F2]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-xs font-bold text-[#3B2322]">{{ $uo->order_no }}</span>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $late ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $uo->due_at ? $uo->due_at->format('d M H:i') : '-' }}
                            </span>
                        </div>
                        <div class="mt-0.5 text-xs font-semibold text-[#241414]">{{ $uo->customer?->name }}</div>
                        <div class="text-[11px] text-[#6E5C59] truncate">{{ $uo->status_note }}</div>
                    </a>
                @empty
                    <div class="px-5 py-8 text-center text-xs text-[#6E5C59]">Semua pesanan sudah selesai.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
