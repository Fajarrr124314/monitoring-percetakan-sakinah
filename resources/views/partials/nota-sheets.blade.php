@php
    $notaW = \App\Services\NotaLayoutBuilder::NOTA_W;
    $notaH = \App\Services\NotaLayoutBuilder::NOTA_H;
    $scale = 0.817;
    $baseline = 0.9465;
    $notaSettings = $settings ?? \App\Models\Setting::current();
    $notaCfg = $notaSettings->notaConfig();
    $notaFontCss = $notaSettings->notaCssFontFamily();
@endphp

<div id="notaPreviewShell" data-orientation="landscape">
    <div class="no-print mb-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#E6DFD5] bg-white px-3.5 py-2.5">
        <div class="text-xs text-[#5C4B48]">
            <span class="font-bold text-[#241414]">Format Pratinjau Nota:</span>
            <span id="notaOrientationLabel">Landscape (Continuous Form 9.5 &times; 5.5 inci)</span>
        </div>
        <div class="inline-flex rounded-lg bg-[#F3EFE8] p-1 text-xs">
            <button type="button" onclick="setNotaOrientation('landscape')" id="btnOrientLandscape" class="rounded-md bg-white px-3 py-1 font-bold text-[#3B2322] shadow-2xs cursor-pointer">
                Landscape (Form Asli)
            </button>
            <button type="button" onclick="setNotaOrientation('portrait')" id="btnOrientPortrait" class="rounded-md px-3 py-1 font-semibold text-[#6E5C59] cursor-pointer">
                Portrait (A4 Fit)
            </button>
        </div>
    </div>

    <div class="nota-wrap space-y-5 overflow-x-auto rounded-xl bg-[#EAE4DA] p-4">
        @foreach ($pages as $p)
            <div class="nota-portrait-preview mx-auto transition-all">
                <div class="nota-scale-box mx-auto">
                    <div
                        class="nota-page mx-auto"
                        style="width: {{ $notaW }}pt; height: {{ $notaH }}pt; font-family: {{ $notaFontCss }}; letter-spacing: {{ $notaCfg['letter_spacing'] }}pt; font-variant-numeric: tabular-nums;"
                    >
                        @if (!empty($logoDataUri) && ($p['show_logo'] ?? true))
                            <img
                                src="{{ $logoDataUri }}"
                                alt="Logo Sakinah"
                                style="position: absolute; left: {{ $p['logo']['x'] }}pt; top: {{ $p['logo']['y'] }}pt; width: {{ $p['logo']['w'] }}pt; height: {{ $p['logo']['h'] }}pt; object-fit: contain; object-position: left center;"
                            >
                        @endif

                        @foreach ($p['lines'] as $l)
                            <div style="position: absolute; left: {{ $l['x1'] }}pt; top: {{ $l['y'] - 0.25 }}pt; width: {{ $l['x2'] - $l['x1'] }}pt; border-top: 0.5pt solid {{ $l['color'] }};"></div>
                        @endforeach

                        @foreach ($p['texts'] as $t)
                            @php
                                $w = $t['maxWidth'] ?? ($t['align'] === 'right' ? 220 : null);
                                $left = $t['align'] === 'right' ? $t['x'] - ($w ?? 0) : $t['x'];
                                $top = $t['y'] - $baseline * $t['size'];
                            @endphp
                            <div style="
                                position: absolute;
                                top: {{ $top }}pt;
                                left: {{ $left }}pt;
                                {{ $w ? "width: {$w}pt;" : '' }}
                                text-align: {{ $t['align'] }};
                                font-size: {{ $t['size'] }}pt;
                                line-height: {{ $notaCfg['line_height'] }};
                                letter-spacing: {{ $notaCfg['letter_spacing'] }}pt;
                                font-weight: {{ $t['bold'] ? 700 : 400 }};
                                white-space: pre;
                                {{ $t['maxWidth'] ? 'overflow: hidden; text-overflow: ellipsis;' : '' }}
                            ">{{ $t['text'] }}</div>
                        @endforeach

                        @if (!empty($p['watermark']))
                            <div style="
                                position: absolute;
                                top: {{ $notaH / 2 - 55 }}pt;
                                left: 0;
                                width: {{ $notaW }}pt;
                                text-align: center;
                                font-size: 80pt;
                                font-weight: 900;
                                letter-spacing: 0.08em;
                                color: rgba(225, 29, 72, 0.2);
                                transform: rotate(-18deg);
                                pointer-events: none;
                                user-select: none;
                            ">{{ $p['watermark'] }}</div>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

@push('scripts')
<script>
function setNotaOrientation(mode) {
    const shell = document.getElementById('notaPreviewShell');
    if (!shell) return;
    shell.dataset.orientation = mode;
    const isPortrait = mode === 'portrait';
    const label = document.getElementById('notaOrientationLabel');
    const btnL = document.getElementById('btnOrientLandscape');
    const btnP = document.getElementById('btnOrientPortrait');

    if (label) {
        label.textContent = isPortrait
            ? 'Portrait (A4 Tegak Pas Fit)'
            : 'Landscape (Continuous Form 9.5 × 5.5 inci)';
    }
    if (btnL && btnP) {
        btnL.className = isPortrait
            ? 'rounded-md px-3 py-1 font-semibold text-[#6E5C59] cursor-pointer'
            : 'rounded-md bg-white px-3 py-1 font-bold text-[#3B2322] shadow-2xs cursor-pointer';
        btnP.className = isPortrait
            ? 'rounded-md bg-white px-3 py-1 font-bold text-[#3B2322] shadow-2xs cursor-pointer'
            : 'rounded-md px-3 py-1 font-semibold text-[#6E5C59] cursor-pointer';
    }

    document.querySelectorAll('.nota-portrait-preview').forEach(wrap => {
        if (isPortrait) {
            wrap.classList.add('w-[595pt]', 'min-h-[842pt]', 'bg-white', 'py-6', 'px-4', 'rounded-xl', 'shadow-md', 'border', 'border-[#DFD7CB]');
        } else {
            wrap.classList.remove('w-[595pt]', 'min-h-[842pt]', 'bg-white', 'py-6', 'px-4', 'rounded-xl', 'shadow-md', 'border', 'border-[#DFD7CB]');
        }
    });

    document.querySelectorAll('.nota-scale-box').forEach(box => {
        if (isPortrait) {
            box.style.width = '{{ $notaW * $scale }}pt';
            box.style.height = '{{ $notaH * $scale }}pt';
            box.style.overflow = 'hidden';
        } else {
            box.style.width = '';
            box.style.height = '';
            box.style.overflow = '';
        }
    });

    document.querySelectorAll('.nota-page').forEach(page => {
        page.style.transform = isPortrait ? 'scale({{ $scale }})' : '';
        page.style.transformOrigin = isPortrait ? 'top left' : '';
    });

    let dynPage = document.getElementById('dynamicPrintPageStyle');
    if (!dynPage) {
        dynPage = document.createElement('style');
        dynPage.id = 'dynamicPrintPageStyle';
        document.head.appendChild(dynPage);
    }
    dynPage.textContent = isPortrait
        ? '@media print { @page { size: A4 portrait; margin: 0; } }'
        : '@media print { @page { size: {{ $notaW }}pt {{ $notaH }}pt; margin: 0; } }';
}
document.addEventListener('DOMContentLoaded', () => setNotaOrientation(@json($notaCfg['default_orientation'])));
</script>
@endpush
