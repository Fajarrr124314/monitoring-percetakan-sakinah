<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>{{ $order->order_no }}</title>
@php
    $notaSettings = $settings ?? \App\Models\Setting::current();
    $notaCfg = $notaSettings->notaConfig();
    $pdfFont = $notaSettings->notaPdfFontFamily();
@endphp
<style>
    @page { margin: 0; }
    * { box-sizing: border-box; }
    body {
        margin: 0;
        padding: 0;
        font-family: {{ $pdfFont }};
        letter-spacing: {{ $notaCfg['letter_spacing'] }}pt;
        color: #000000;
        background: #ffffff;
    }
    .pdf-page {
        position: relative;
        width: {{ $orientation === 'portrait' ? '595.28pt' : '684pt' }};
        height: {{ $orientation === 'portrait' ? '841.89pt' : '396pt' }};
        page-break-after: always;
        overflow: hidden;
    }
    .pdf-page:last-child { page-break-after: auto; }
</style>
</head>
<body>
@php
    $isPortrait = $orientation === 'portrait';
    $scale = $isPortrait ? 0.817 : 1.0;
    $offsetX = $isPortrait ? (595.28 - 684.0 * $scale) / 2.0 : 0.0;
    $offsetY = $isPortrait ? 36.0 : 0.0;
    $baseline = 0.90;
@endphp

@foreach ($pages as $p)
    <div class="pdf-page">
        @if (!empty($logoDataUri) && ($p['show_logo'] ?? true))
            <img src="{{ $logoDataUri }}" alt="Logo" style="
                position: absolute;
                left: {{ $p['logo']['x'] * $scale + $offsetX }}pt;
                top: {{ $p['logo']['y'] * $scale + $offsetY }}pt;
                max-width: {{ $p['logo']['w'] * $scale }}pt;
                max-height: {{ $p['logo']['h'] * $scale }}pt;
                width: auto;
                height: auto;
            ">
        @endif

        @foreach ($p['signatures'] ?? [] as $sig)
            <img src="{{ $sig['src'] }}" alt="TTD" style="
                position: absolute;
                left: {{ $sig['x'] * $scale + $offsetX }}pt;
                top: {{ $sig['y'] * $scale + $offsetY }}pt;
                max-width: {{ $sig['w'] * $scale }}pt;
                max-height: {{ $sig['h'] * $scale }}pt;
                width: auto;
                height: auto;
            ">
        @endforeach

        @foreach ($p['lines'] as $l)
            <div style="
                position: absolute;
                left: {{ $l['x1'] * $scale + $offsetX }}pt;
                top: {{ ($l['y'] - 0.25) * $scale + $offsetY }}pt;
                width: {{ ($l['x2'] - $l['x1']) * $scale }}pt;
                border-top: {{ max(0.75, 0.75 * $scale) }}pt solid #000000;
            "></div>
        @endforeach

        @foreach ($p['texts'] as $t)
            @php
                $rawW = $t['maxWidth'] ?? ($t['align'] === 'right' ? 220 : 684 - $t['x'] - 4);
                $w = $rawW * $scale;
                $tx = $t['x'] * $scale + $offsetX;
                $ty = $t['y'] * $scale + $offsetY;
                $tSize = $t['size'] * $scale;
                $left = $t['align'] === 'right' ? $tx - $w : $tx;
                $top = $ty - $baseline * $tSize;
            @endphp
            <div style="
                position: absolute;
                top: {{ $top }}pt;
                left: {{ $left }}pt;
                width: {{ $w }}pt;
                font-size: {{ $tSize }}pt;
                line-height: {{ $notaCfg['line_height'] }};
                letter-spacing: {{ $notaCfg['letter_spacing'] * $scale }}pt;
                font-weight: {{ $t['bold'] ? 'bold' : 'normal' }};
                text-align: {{ $t['align'] }};
                white-space: nowrap;
                overflow: hidden;
            ">{{ $t['text'] }}</div>
        @endforeach

        @if (!empty($p['watermark']))
            <div style="
                position: absolute;
                top: {{ (396 / 2 - 50) * $scale + $offsetY }}pt;
                left: {{ $offsetX }}pt;
                width: {{ 684 * $scale }}pt;
                text-align: center;
                font-size: {{ 80 * $scale }}pt;
                font-weight: bold;
                color: #f3a6b8;
                transform: rotate(-18deg);
            ">{{ $p['watermark'] }}</div>
        @endif
    </div>
@endforeach
</body>
</html>
