@php
    use App\Services\NotaFormatter;
@endphp
@extends('layouts.app')

@section('title', 'Laporan & Laba')
@section('heading', 'Laporan Omzet, HPP & Piutang')
@section('subheading', 'Rekap transaksi percetakan, estimasi HPP, margin laba & export Excel per periode')

@section('content')
<div class="space-y-5">
    <form method="GET" class="sakinah-card p-4 flex flex-wrap items-end justify-between gap-3">
        <div class="flex flex-wrap items-end gap-3">
            <div>
                <label class="sakinah-label">Dari Tanggal</label>
                <input type="date" name="start" value="{{ $start }}" class="sakinah-input">
            </div>
            <div>
                <label class="sakinah-label">Sampai Tanggal</label>
                <input type="date" name="end" value="{{ $end }}" class="sakinah-input">
            </div>
            <button type="submit" class="btn-espresso">Tampilkan</button>
        </div>
        <a href="{{ route('orders.export', ['start' => $start, 'end' => $end]) }}" class="btn-cyan">Export Excel Periode Ini (.xlsx)</a>
    </form>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
        <div class="sakinah-card p-4">
            <div class="text-[11px] font-bold text-[#6E5C59]">Jumlah Order</div>
            <div class="mt-1 font-mono text-xl font-extrabold text-[#241414]">{{ $summary['count'] }}</div>
        </div>
        <div class="sakinah-card p-4">
            <div class="text-[11px] font-bold text-[#6E5C59]">Total Omzet</div>
            <div class="mt-1 font-mono text-xl font-extrabold text-[#241414] tabular-nums">{{ NotaFormatter::rupiah($summary['omzet']) }}</div>
        </div>
        <div class="sakinah-card p-4">
            <div class="text-[11px] font-bold text-[#6E5C59]">Estimasi Total HPP</div>
            <div class="mt-1 font-mono text-xl font-extrabold text-[#5C4B48] tabular-nums">{{ NotaFormatter::rupiah($summary['hpp']) }}</div>
        </div>
        <div class="sakinah-card p-4">
            <div class="text-[11px] font-bold text-emerald-700">Laba Kotor ({{ $summary['margin'] }}%)</div>
            <div class="mt-1 font-mono text-xl font-extrabold text-emerald-700 tabular-nums">{{ NotaFormatter::rupiah($summary['profit']) }}</div>
        </div>
        <div class="sakinah-card p-4">
            <div class="text-[11px] font-bold text-[#B80C6E]">Piutang / Belum Lunas</div>
            <div class="mt-1 font-mono text-xl font-extrabold text-[#B80C6E] tabular-nums">{{ NotaFormatter::rupiah($summary['piutang']) }}</div>
        </div>
    </div>

    <div class="sakinah-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#3B2322] text-white">
                    <tr>
                        <th class="px-4 py-2.5">No.Order</th>
                        <th class="px-4 py-2.5">Tgl.Order</th>
                        <th class="px-4 py-2.5">Pelanggan</th>
                        <th class="px-4 py-2.5 text-right">Jml Total</th>
                        <th class="px-4 py-2.5 text-right">Est. HPP</th>
                        <th class="px-4 py-2.5 text-right">Est. Laba</th>
                        <th class="px-4 py-2.5 text-right">Sisa Piutang</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EFE9E0]">
                    @forelse ($orders as $o)
                        <tr class="hover:bg-[#FAF7F2]">
                            <td class="px-4 py-2.5 font-mono font-bold"><a href="{{ route('orders.show', $o) }}" class="hover:text-[#0E94D4] hover:underline">{{ $o->order_no }}</a></td>
                            <td class="px-4 py-2.5">{{ NotaFormatter::dateNota($o->order_date) }}</td>
                            <td class="px-4 py-2.5 font-semibold">{{ $o->customer?->name }}</td>
                            <td class="px-4 py-2.5 text-right font-mono font-bold tabular-nums">{{ NotaFormatter::money($o->total) }}</td>
                            <td class="px-4 py-2.5 text-right font-mono text-[#6E5C59] tabular-nums">{{ NotaFormatter::money($o->total_hpp) }}</td>
                            <td class="px-4 py-2.5 text-right font-mono font-bold text-emerald-700 tabular-nums">{{ NotaFormatter::money($o->estimated_profit) }}</td>
                            <td class="px-4 py-2.5 text-right font-mono font-bold {{ $o->due > 0 ? 'text-[#B80C6E]' : 'text-[#6E5C59]' }} tabular-nums">{{ NotaFormatter::money($o->due) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-[#6E5C59]">Belum ada transaksi pada rentang ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
