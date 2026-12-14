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
        @php
            $ttdActive = $withTtd ?? (bool) ($settings->notaConfig()['show_digital_signatures'] ?? true);
            $hasSigImage = $settings->signaturePath('left') || $settings->signaturePath('right');
        @endphp
        <div class="flex flex-wrap items-center gap-2">
            @if ($hasSigImage)
                <a href="{{ request()->fullUrlWithQuery(['ttd' => $ttdActive ? '0' : '1']) }}"
                   class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-2 text-xs font-bold transition {{ $ttdActive ? 'border-[#0E94D4] bg-sky-50 text-[#0E82C4]' : 'border-[#DDD5CA] bg-white text-[#6E5C59]' }}">
                    <span>{{ $ttdActive ? '✓ Sertakan TTD' : 'Tanpa TTD' }}</span>
                </a>
            @endif
            <button type="button" onclick="window.print()" class="btn-espresso">Cetak Browser (Print)</button>
            @if (!empty($rawPreviewUrl))
                <a href="{{ $rawPreviewUrl }}" target="_blank" rel="noopener" class="btn-sakinah">
                    Cetak RAW LX-310 (QZ Tray)
                </a>
            @endif
            @if (!empty($rawEscpUrl))
                <button type="button" onclick="DotMatrixPrint.printViaQz('{{ $rawEscpUrl }}', this)" class="btn-paper">
                    Cetak Langsung QZ
                </button>
                <button type="button" onclick="DotMatrixPrint.openPreviewModal('{{ $rawEscpUrl }}')" class="btn-paper">
                    Unduh .PRN
                </button>
            @endif
            @if (!empty($rawWindowsUrl))
                <form method="POST" action="{{ $rawWindowsUrl }}" class="inline">
                    @csrf
                    <button type="submit" class="btn-paper">Kirim Share Windows</button>
                </form>
            @endif
        </div>
    </div>

    @include('partials.surat-jalan-sheet', [
        'settings' => $settings,
        'logoDataUri' => $logoDataUri,
        'customer' => $customer,
        'contactPhone' => $contactPhone,
        'orders' => $orders,
        'sjNumber' => $sjNumber,
        'withTtd' => $ttdActive,
    ])
</div>

@push('scripts')
<script defer src="{{ asset('js/qz-tray.js') }}"></script>
<script defer src="{{ asset('js/dotmatrix-qz.js') }}?v={{ filemtime(public_path('js/dotmatrix-qz.js')) }}"></script>
@endpush
@endsection
