@extends('layouts.app')

@section('title', 'Surat Jalan — ' . ($customer?->name ?? 'Pelanggan'))
@section('heading', 'Surat Jalan Pengiriman')
@section('subheading', 'Dokumen pengantaran / serah terima barang percetakan (tanpa rincian harga)')

@section('content')
<div class="space-y-4">
    <div class="no-print sakinah-card p-3.5 flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ url()->previous() }}" class="btn-paper">&larr; Kembali</a>
            <span class="rounded-full bg-[#F3EFE8] px-3 py-1 text-xs font-bold text-[#3B2322]">
                {{ $customer?->name ?? 'Pelanggan' }} · {{ $orders->count() }} Order ({{ $totalItemsCount }} Item)
            </span>
        </div>
        <button type="button" onclick="window.print()" class="btn-espresso">Cetak Surat Jalan (Print)</button>
    </div>

    @include('partials.surat-jalan-sheet', [
        'settings' => $settings,
        'logoDataUri' => $logoDataUri,
        'customer' => $customer,
        'contactPhone' => $contactPhone,
        'orders' => $orders,
        'sjNumber' => $sjNumber,
    ])
</div>
@endsection
