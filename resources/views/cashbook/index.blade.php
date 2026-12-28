@php
    use App\Models\OrderPayment;
    use App\Services\NotaFormatter;
@endphp
@extends('layouts.app')

@section('title', 'Kas Harian')
@section('heading', 'Rekap Kas Masuk Harian')
@section('subheading', 'Pantau total uang masuk kasir (DP, Tunai & Transfer) per tanggal atau periode')

@section('content')
<div class="space-y-5">
    <form method="GET" action="{{ route('cashbook.index') }}" class="sakinah-card p-4 flex flex-wrap items-end justify-between gap-3">
        <div class="flex flex-wrap items-end gap-3">
            <div>
                <label class="sakinah-label">Dari Tanggal</label>
                <input type="date" name="start" value="{{ $start }}" onchange="this.form.submit()" class="sakinah-input">
            </div>
            <div>
                <label class="sakinah-label">Sampai Tanggal</label>
                <input type="date" name="end" value="{{ $end }}" onchange="this.form.submit()" class="sakinah-input">
            </div>
            <button type="submit" class="btn-espresso">Tampilkan</button>
        </div>
        <div class="flex items-center gap-2 text-xs text-[#6E5C59]">
            <span>Order masuk periode ini: <strong class="font-mono text-[#241414]">{{ $summary['order_count'] }}</strong> ({{ NotaFormatter::rupiah($summary['order_value']) }})</span>
        </div>
    </form>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="sakinah-card p-4 border-t-3 border-t-[#0E94D4]">
            <div class="text-[11px] font-bold uppercase text-[#6E5C59]">Total Uang Masuk</div>
            <div class="mt-1 font-mono text-xl font-extrabold text-[#241414] tabular-nums">{{ NotaFormatter::rupiah($summary['total_in']) }}</div>
            <div class="mt-1 text-[11px] text-[#6E5C59]">{{ $summary['payment_count'] }} transaksi bayar</div>
        </div>
        <div class="sakinah-card p-4 border-t-3 border-t-emerald-500">
            <div class="text-[11px] font-bold uppercase text-[#6E5C59]">Kas Tunai</div>
            <div class="mt-1 font-mono text-xl font-extrabold text-emerald-700 tabular-nums">{{ NotaFormatter::rupiah($summary['tunai']) }}</div>
        </div>
        <div class="sakinah-card p-4 border-t-3 border-t-[#B80C6E]">
            <div class="text-[11px] font-bold uppercase text-[#6E5C59]">Transfer / Non-Tunai</div>
            <div class="mt-1 font-mono text-xl font-extrabold text-[#B80C6E] tabular-nums">{{ NotaFormatter::rupiah($summary['non_tunai']) }}</div>
        </div>
        <div class="sakinah-card p-4 border-t-3 border-t-[#E8D400]">
            <div class="text-[11px] font-bold uppercase text-[#6E5C59]">Uang Muka (DP)</div>
            <div class="mt-1 font-mono text-xl font-extrabold text-amber-700 tabular-nums">{{ NotaFormatter::rupiah($summary['dp']) }}</div>
        </div>
    </div>

    <div class="sakinah-card overflow-hidden">
        <div class="border-b border-[#EFE9E0] px-5 py-3 text-sm font-bold text-[#241414]">Rincian Transaksi Uang Masuk</div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#3B2322] text-[11px] font-bold text-white">
                    <tr>
                        <th class="px-4 py-2.5">Waktu</th>
                        <th class="px-4 py-2.5">No. Order</th>
                        <th class="px-4 py-2.5">Pelanggan</th>
                        <th class="px-4 py-2.5">Metode</th>
                        <th class="px-4 py-2.5">Ref / Catatan</th>
                        <th class="px-4 py-2.5">Kasir</th>
                        <th class="px-4 py-2.5 text-right">Nominal Masuk</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EFE9E0]">
                    @forelse ($payments as $p)
                        <tr class="hover:bg-[#FAF7F2]">
                            <td class="px-4 py-2.5 font-mono text-[#6E5C59] whitespace-nowrap">{{ $p->paid_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-2.5 font-mono font-bold whitespace-nowrap">
                                @if ($p->order)
                                    <a href="{{ route('orders.show', $p->order) }}" class="hover:text-[#0E94D4] hover:underline">{{ $p->order->order_no }}</a>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="px-4 py-2.5 font-semibold text-[#241414]">{{ $p->order?->customer?->name ?? '-' }}</td>
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                <span class="rounded-full border border-[#DDD5CA] bg-[#FAF7F2] px-2 py-0.5 text-[10px] font-bold text-[#3B2322]">
                                    {{ OrderPayment::METHODS[$p->method] ?? $p->method }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 text-[#5C4B48]">{{ $p->reference ? $p->reference . ' · ' : '' }}{{ $p->note }}</td>
                            <td class="px-4 py-2.5 text-[#6E5C59]">{{ $p->actor_name }}</td>
                            <td class="px-4 py-2.5 text-right font-mono font-extrabold text-emerald-700 tabular-nums whitespace-nowrap">{{ NotaFormatter::rupiah($p->amount) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-[#6E5C59]">Belum ada uang masuk pada tanggal ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if (method_exists($payments, 'hasPages') && $payments->hasPages())
            <div class="border-t border-[#EFE9E0] px-4 py-3">
                {{ $payments->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
