@php
    $previewText = preg_replace('/^\[LOGO [^\]]*\]\r?\n?/m', '', (string) ($payload['preview'] ?? ''));
@endphp
@extends('layouts.app')

@section('title', $title)
@section('heading', $title)
@section('subheading', $subtitle)

@section('content')
<div class="space-y-4">
    <div class="no-print sakinah-card p-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ $backUrl }}" class="btn-paper">&larr; Kembali</a>
            <span class="rounded-full bg-[#F3EFE8] px-3 py-1 text-xs font-bold text-[#3B2322]">
                Target: {{ $payload['printer'] }} · Kertas: {{ $payload['paper'] }} · Mode: {{ strtoupper($payload['quality']) }} (10 CPI · 80 Kolom)
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="DotMatrixPrint.printViaQz('{{ $rawEscpUrl }}', this)" class="btn-sakinah">
                Cetak Sekarang (QZ Tray)
            </button>
            <button type="button" id="rawDownloadPrnBtn" class="btn-cyan">
                Unduh File .PRN
            </button>
            @if (!empty($rawWindowsUrl))
                <form method="POST" action="{{ $rawWindowsUrl }}" class="inline">
                    @csrf
                    <button type="submit" class="btn-paper">Kirim Share Windows</button>
                </form>
            @endif
            <button type="button" onclick="window.close()" class="btn-paper">Tutup Tab</button>
        </div>
    </div>

    {{-- Pratinjau Kertas Continuous Form 9.5" Skala 1:1 (8.0" Area Cetak = 80 Kolom @ 10 CPI) --}}
    <div class="overflow-x-auto pb-2">
        <div class="mx-auto rounded-xl border border-[#D9D0C4] bg-white shadow-md text-black"
             style="width: 912px; min-height: {{ ($payload['paper'] ?? '9.5x11') === '9.5x5.5' ? '528px' : '620px' }}; padding: 28px 72px;">
            <div class="mb-3 flex items-center justify-between border-b border-dashed border-slate-300 pb-2 text-[11px] text-slate-500">
                <span>Pratinjau Output Dot-Matrix Epson LX-310 (10 CPI Pica · 80 Kolom · Kertas {{ $payload['paper'] }}")</span>
                <span>{{ $filename }}.prn</span>
            </div>

            <div class="relative">
                @if (!empty($payload['logo_preview']))
                    <img src="{{ $payload['logo_preview'] }}"
                         alt="Pratinjau Logo 1-Bit ESC/P"
                         style="image-rendering: pixelated; height: 64px; width: auto; position: absolute; top: 4px; left: 0;"
                         class="block pointer-events-none">
                @endif

                <pre class="font-mono text-black whitespace-pre" style="font-size: 16px; line-height: 1.45;">{{ $previewText }}</pre>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script defer src="{{ asset('js/qz-tray.js') }}"></script>
<script defer src="{{ asset('js/dotmatrix-qz.js') }}?v={{ filemtime(public_path('js/dotmatrix-qz.js')) }}"></script>
<script>
document.getElementById('rawDownloadPrnBtn')?.addEventListener('click', function () {
    const b64 = @json($payload['base64'] ?? '');
    const binStr = atob(b64);
    const bytes = new Uint8Array(binStr.length);
    for (let i = 0; i < binStr.length; i++) bytes[i] = binStr.charCodeAt(i);
    const blob = new Blob([bytes], { type: 'application/octet-stream' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = @json(($filename ?: 'nota-lx310').'.prn');
    a.click();
    setTimeout(() => URL.revokeObjectURL(a.href), 1500);
});
</script>
@endpush
@endsection
