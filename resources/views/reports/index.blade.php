@php
    use App\Services\NotaFormatter;
@endphp
@extends('layouts.app')

@section('title', 'Laporan Keuangan & Arsip Bulanan')
@section('heading', 'Laporan Keuangan &amp; Arsip Bulanan')
@section('subheading', 'Rekap omzet, modal HPP, laba bersih/kotor, arsip tutup buku bulanan &amp; export Excel keuangan')

@section('content')
<div class="space-y-6">
    {{-- Info Cara Kerja Tutup Buku / Reset Bulanan --}}
    <div class="sakinah-card border-l-4 border-l-[#0E94D4] p-4 flex flex-wrap items-center justify-between gap-3">
        <div class="space-y-0.5 text-xs">
            <div class="font-extrabold text-slate-900 dark:text-[#F5EFE8]">Sistem Reset Otomatis Awal Bulan &amp; Arsip Bulanan</div>
            <p class="text-slate-600 dark:text-[#C7B8B1]">
                Setiap pergantian bulan (tanggal 1), angka <strong>Omzet &amp; Laba</strong> di Dashboard otomatis mulai ulang dari <strong>Rp 0</strong> untuk bulan baru. Seluruh data bulan-bulan sebelumnya tetap tersimpan aman di <strong>Arsip Bulanan</strong> di bawah dan bisa di-export ke Excel kapan saja.
            </p>
        </div>
        <a href="{{ route('reports.export', $selectedMonth !== '' ? ['month' => $selectedMonth] : ['start' => $start, 'end' => $end]) }}"
           class="btn-sakinah shrink-0 text-xs">
            Export Excel Periode Aktif (.xlsx)
        </a>
    </div>

    {{-- Kotak-Kotak Arsip Bulanan --}}
    <div class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900 dark:text-[#F5EFE8]">Arsip Laporan Keuangan Per Bulan</h2>
                <p class="text-xs text-slate-500 dark:text-[#B8A8A0]">Pilih bulan untuk melihat rincian atau langsung unduh laporan keuangan Excel (3 sheet: Ringkasan, Transaksi &amp; Arus Kas).</p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 font-mono text-xs font-bold text-slate-700 dark:bg-[#271C1B] dark:text-[#D5C7C0]">
                {{ count($archives) }} Periode Arsip
            </span>
        </div>

        @if (count($archives) > 0)
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($archives as $arc)
                    @php $isSelected = $selectedMonth === $arc['month']; @endphp
                    <div class="sakinah-card relative overflow-hidden p-4 flex flex-col justify-between gap-4 {{ $isSelected ? 'ring-2 ring-[#0E94D4] border-[#0E94D4]' : '' }}">
                        <span class="pointer-events-none absolute inset-x-0 top-0 h-1 bg-gradient-to-r {{ $arc['is_current'] ? 'from-[#0E94D4] to-[#B80C6E]' : 'from-slate-400 to-slate-600' }}"></span>

                        <div class="space-y-3 pt-1">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <h3 class="text-base font-extrabold text-slate-900 dark:text-[#F5EFE8]">{{ $arc['label'] }}</h3>
                                    <div class="font-mono text-[11px] text-slate-500 dark:text-[#B8A8A0]">{{ $arc['count'] }} transaksi aktif</div>
                                </div>
                                @if ($arc['is_current'])
                                    <span class="rounded-full bg-sky-100 px-2.5 py-0.5 text-[10px] font-extrabold text-[#0E82C4] dark:bg-sky-950/60 dark:text-[#67E8F9]">Bulan Berjalan</span>
                                @else
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-extrabold text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">Arsip Bulanan</span>
                                @endif
                            </div>

                            <div class="grid grid-cols-2 gap-2 rounded-xl border border-slate-100 bg-slate-50/80 p-3 text-xs dark:border-[#322422] dark:bg-[#271C1B]">
                                <div>
                                    <div class="text-[10px] font-semibold text-slate-500 dark:text-[#B8A8A0]">Total Omzet</div>
                                    <div class="font-mono font-extrabold text-slate-900 tabular-nums dark:text-[#F5EFE8]">{{ NotaFormatter::rupiah($arc['omzet']) }}</div>
                                </div>
                                <div>
                                    <div class="text-[10px] font-semibold text-slate-500 dark:text-[#B8A8A0]">Modal (HPP)</div>
                                    <div class="font-mono font-bold text-slate-700 tabular-nums dark:text-[#D5C7C0]">{{ NotaFormatter::rupiah($arc['hpp']) }}</div>
                                </div>
                                <div>
                                    <div class="text-[10px] font-semibold text-emerald-700 dark:text-emerald-400">Laba ({{ $arc['margin'] }}%)</div>
                                    <div class="font-mono font-extrabold text-emerald-700 tabular-nums dark:text-emerald-300">{{ NotaFormatter::rupiah($arc['profit']) }}</div>
                                </div>
                                <div>
                                    <div class="text-[10px] font-semibold text-[#B80C6E] dark:text-[#F472B6]">Sisa Piutang</div>
                                    <div class="font-mono font-bold text-[#B80C6E] tabular-nums dark:text-[#F472B6]">{{ NotaFormatter::rupiah($arc['piutang']) }}</div>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3 dark:border-[#322422]">
                            <a href="{{ route('reports.index', ['month' => $arc['month']]) }}"
                               class="btn-paper flex-1 text-center text-xs {{ $isSelected ? 'border-[#0E94D4] text-[#0E82C4]' : '' }}">
                                {{ $isSelected ? 'Ditampilkan' : 'Rincian' }}
                            </a>
                            <a href="{{ route('reports.index', ['month' => $arc['month'], 'view' => 'nota']) }}"
                               target="_blank"
                               class="btn-paper text-center text-xs">
                                Print Nota
                            </a>
                            <a href="{{ route('reports.export', ['month' => $arc['month']]) }}"
                               class="btn-cyan flex-1 text-center text-xs">
                                Excel (.xlsx)
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="sakinah-card p-6 text-center text-xs text-slate-500 dark:text-[#B8A8A0]">
                Belum ada arsip transaksi bulanan.
            </div>
        @endif
    </div>

    {{-- Filter Periode Kustom --}}
    <form method="GET" action="{{ route('reports.index') }}" class="sakinah-card p-4 flex flex-wrap items-end justify-between gap-3">
        <div class="flex flex-wrap items-end gap-3">
            @if (count($archives) > 0)
                <div>
                    <label class="sakinah-label">Pilih Arsip Bulan</label>
                    <select name="month" onchange="if(this.value) this.form.submit()" class="sakinah-input">
                        <option value="">-- Rentang Tanggal Manual --</option>
                        @foreach ($archives as $arc)
                            <option value="{{ $arc['month'] }}" @selected($selectedMonth === $arc['month'])>
                                {{ $arc['label'] }} ({{ NotaFormatter::rupiah($arc['omzet']) }})
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div>
                <label class="sakinah-label">Dari Tanggal</label>
                <input type="date" name="start" value="{{ $start }}" class="sakinah-input">
            </div>
            <div>
                <label class="sakinah-label">Sampai Tanggal</label>
                <input type="date" name="end" value="{{ $end }}" class="sakinah-input">
            </div>
            <div>
                <label class="sakinah-label">Cari No. Order / Pelanggan</label>
                <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="Ketik kata kunci..." class="sakinah-input">
            </div>
            <div>
                <label class="sakinah-label">Urutkan</label>
                <select name="sort" class="sakinah-input">
                    <option value="date_desc" @selected(($sort ?? 'date_desc') === 'date_desc')>Tanggal Terbaru</option>
                    <option value="date_asc" @selected(($sort ?? '') === 'date_asc')>Tanggal Terlama</option>
                    <option value="total_desc" @selected(($sort ?? '') === 'total_desc')>Total Tertinggi</option>
                    <option value="total_asc" @selected(($sort ?? '') === 'total_asc')>Total Terendah</option>
                    <option value="order_no_asc" @selected(($sort ?? '') === 'order_no_asc')>No. Order A-Z</option>
                </select>
            </div>
            <button type="submit" class="btn-espresso">Tampilkan</button>
            <a href="{{ route('reports.index') }}" class="btn-paper">Bulan Ini</a>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('reports.index', array_filter(['month' => $selectedMonth !== '' ? $selectedMonth : null, 'start' => $selectedMonth === '' ? $start : null, 'end' => $selectedMonth === '' ? $end : null, 'q' => ($q ?? '') !== '' ? $q : null, 'sort' => $sort ?? 'date_desc', 'view' => 'nota'])) }}"
               target="_blank"
               class="btn-paper">
                Print Semua Nota Periode Ini
            </a>
            <a href="{{ route('reports.export', $selectedMonth !== '' ? ['month' => $selectedMonth] : ['start' => $start, 'end' => $end]) }}" class="btn-cyan">
                Export Excel Keuangan (.xlsx)
            </a>
        </div>
    </form>

    {{-- Ringkasan Angka Periode Terpilih --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-6">
        <div class="sakinah-card p-4">
            <div class="text-[11px] font-bold text-slate-500 dark:text-[#B8A8A0]">Jumlah Order</div>
            <div class="mt-1 font-mono text-xl font-extrabold text-slate-900 dark:text-[#F5EFE8]">{{ $summary['count'] }}</div>
        </div>
        <div class="sakinah-card p-4">
            <div class="text-[11px] font-bold text-slate-500 dark:text-[#B8A8A0]">Total Omzet</div>
            <div class="mt-1 font-mono text-xl font-extrabold text-slate-900 tabular-nums dark:text-[#F5EFE8]">{{ NotaFormatter::rupiah($summary['omzet']) }}</div>
        </div>
        <div class="sakinah-card p-4">
            <div class="text-[11px] font-bold text-slate-500 dark:text-[#B8A8A0]">Modal (HPP)</div>
            <div class="mt-1 font-mono text-xl font-extrabold text-slate-700 tabular-nums dark:text-[#D5C7C0]">{{ NotaFormatter::rupiah($summary['hpp']) }}</div>
        </div>
        <div class="sakinah-card p-4">
            <div class="text-[11px] font-bold text-emerald-700 dark:text-emerald-400">Laba ({{ $summary['margin'] }}%)</div>
            <div class="mt-1 font-mono text-xl font-extrabold text-emerald-700 tabular-nums dark:text-emerald-300">{{ NotaFormatter::rupiah($summary['profit']) }}</div>
        </div>
        <div class="sakinah-card p-4">
            <div class="text-[11px] font-bold text-[#0E82C4] dark:text-[#67E8F9]">Kas Masuk Periode</div>
            <div class="mt-1 font-mono text-xl font-extrabold text-[#0E82C4] tabular-nums dark:text-[#67E8F9]">{{ NotaFormatter::rupiah($summary['cash_in']) }}</div>
        </div>
        <div class="sakinah-card p-4">
            <div class="text-[11px] font-bold text-[#B80C6E] dark:text-[#F472B6]">Piutang Periode</div>
            <div class="mt-1 font-mono text-xl font-extrabold text-[#B80C6E] tabular-nums dark:text-[#F472B6]">{{ NotaFormatter::rupiah($summary['piutang']) }}</div>
        </div>
    </div>

    {{-- Tabel Rincian Transaksi --}}
    <div class="sakinah-card overflow-hidden">
        <div class="border-b border-slate-100 px-4 py-3 flex flex-wrap items-center justify-between gap-2 dark:border-[#352725]">
            <h3 class="text-sm font-bold text-slate-900 dark:text-[#F5EFE8]">Rincian Transaksi: {{ $periodLabel }}</h3>
            <span class="font-mono text-xs text-slate-500 dark:text-[#B8A8A0]">{{ $start }} s/d {{ $end }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#3B2322] text-white">
                    <tr>
                        <th class="px-4 py-2.5">No.Order</th>
                        <th class="px-4 py-2.5">Tgl.Order</th>
                        <th class="px-4 py-2.5">Pelanggan</th>
                        <th class="px-4 py-2.5 text-right">Omzet (Total)</th>
                        <th class="px-4 py-2.5 text-right">Est. HPP</th>
                        <th class="px-4 py-2.5 text-right">Est. Laba</th>
                        <th class="px-4 py-2.5 text-right">Sisa Piutang</th>
                        <th class="px-4 py-2.5 text-right">Cetak</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#322422]">
                    @forelse ($orders as $o)
                        <tr class="hover:bg-slate-50 dark:hover:bg-[#271C1B]">
                            <td class="px-4 py-2.5 font-mono font-bold"><a href="{{ route('orders.show', $o) }}" class="hover:text-[#0E94D4] hover:underline">{{ $o->order_no }}</a></td>
                            <td class="px-4 py-2.5">
                                @if ($o->order_date)
                                    <a href="{{ route('reports.index', ['start' => $o->order_date->toDateString(), 'end' => $o->order_date->toDateString(), 'view' => 'nota']) }}"
                                       target="_blank"
                                       title="Klik untuk print semua nota pada tanggal {{ NotaFormatter::dateNota($o->order_date) }}"
                                       class="font-semibold text-[#0E82C4] hover:underline dark:text-[#67E8F9]">
                                        {{ NotaFormatter::dateNota($o->order_date) }}
                                    </a>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 font-semibold">{{ $o->customer?->name }}</td>
                            <td class="px-4 py-2.5 text-right font-mono font-bold tabular-nums">{{ NotaFormatter::money($o->total) }}</td>
                            <td class="px-4 py-2.5 text-right font-mono text-slate-500 tabular-nums dark:text-[#B8A8A0]">{{ NotaFormatter::money($o->total_hpp) }}</td>
                            <td class="px-4 py-2.5 text-right font-mono font-bold text-emerald-700 tabular-nums dark:text-emerald-400">{{ NotaFormatter::money($o->estimated_profit) }}</td>
                            <td class="px-4 py-2.5 text-right font-mono font-bold {{ $o->due > 0 ? 'text-[#B80C6E] dark:text-[#F472B6]' : 'text-slate-500 dark:text-[#B8A8A0]' }} tabular-nums">{{ NotaFormatter::money($o->due) }}</td>
                            <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('orders.pdf', $o) }}" target="_blank" class="rounded bg-sky-50 px-2 py-1 text-[11px] font-bold text-[#0E82C4] hover:bg-sky-100 dark:bg-[#2A1F1E] dark:text-[#67E8F9]">Nota</a>
                                    <a href="{{ route('orders.surat-jalan', $o) }}" target="_blank" class="rounded bg-slate-100 px-2 py-1 text-[11px] font-bold text-slate-700 hover:bg-slate-200 dark:bg-[#2A1F1E] dark:text-[#D5C7C0]">SJ</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-8 text-center text-slate-500 dark:text-[#B8A8A0]">Belum ada transaksi pada rentang ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if (method_exists($orders, 'hasPages') && $orders->hasPages())
            <div class="border-t border-slate-100 px-4 py-3 dark:border-[#322422]">
                {{ $orders->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
