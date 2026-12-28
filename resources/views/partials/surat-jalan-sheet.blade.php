@php
    $sjCfg = $settings->notaConfig();
    $sjFontCss = $settings->notaCssFontFamily();
    $sjScale = (float) $sjCfg['font_scale'];
    $sjLs = (float) $sjCfg['letter_spacing'];
    $sjLh = (float) $sjCfg['line_height'];
    $sjOx = (int) $sjCfg['offset_x_pt'];
    $sjOy = (int) $sjCfg['offset_y_pt'];
    $sjLogoOx = (int) $sjCfg['logo_offset_x_pt'];
    $sjLogoOy = (int) $sjCfg['logo_offset_y_pt'];
    $sjHdrOx = (int) $sjCfg['header_offset_x_pt'];
    $sjHdrOy = (int) $sjCfg['header_offset_y_pt'];
    $sjSigOx = (int) ($sjCfg['signature_offset_x_pt'] ?? 0);
    $sjSigOy = (int) ($sjCfg['signature_offset_y_pt'] ?? 0);
    $sjElemOffsets = is_array($sjCfg['element_offsets'] ?? null) ? $sjCfg['element_offsets'] : [];
    $sjOverrides = is_array($sjCfg['text_overrides'] ?? null) ? $sjCfg['text_overrides'] : [];
    $sjHidden = is_array($sjCfg['hidden_elements'] ?? null) ? $sjCfg['hidden_elements'] : [];

    $sjText = static function (string $key, ?string $default) use ($sjOverrides): string {
        if (! \App\Models\Setting::isSafeCustomLayoutKey($key)) {
            return (string) ($default ?? '');
        }
        $val = $sjOverrides[$key] ?? null;
        return ($val !== null && $val !== '') ? (string) $val : (string) ($default ?? '');
    };
    $sjStyle = static function (string $key, int $extraX = 0, int $extraY = 0) use ($sjElemOffsets, $sjHidden): string {
        $allow = \App\Models\Setting::isSafeCustomLayoutKey($key);
        $gx = ($allow ? (int) ($sjElemOffsets[$key]['x'] ?? 0) : 0) + $extraX;
        $gy = ($allow ? (int) ($sjElemOffsets[$key]['y'] ?? 0) : 0) + $extraY;
        $hide = ($allow && in_array($key, $sjHidden, true)) ? ' display: none;' : '';
        return "transform: translate({$gx}pt, {$gy}pt);{$hide}";
    };

    $firstOrd = $orders->first();
    $noTransaksi = $orders->pluck('order_no')->filter()->implode(', ') ?: $sjNumber;
    $tglTransaksi = $firstOrd ? \App\Services\NotaFormatter::dateSlash($firstOrd->order_date) : now('Asia/Jakarta')->format('d/m/Y');
    $karyawanName = trim((string) ($firstOrd?->creator_name ?? ''));
    $totalQty = 0;
    $totalJenis = 0;
    foreach ($orders as $ord) {
        foreach ($ord->items as $it) {
            $totalQty += (float) $it->qty;
            $totalJenis++;
        }
    }
@endphp

<div class="sj-sheet relative mx-auto max-w-4xl rounded-2xl border border-[#DDD5CA] bg-white p-6 sm:p-8 text-[#000000] shadow-sm print:max-w-none print:border-none print:shadow-none print:p-4"
     style="font-family: {{ $sjFontCss }}; letter-spacing: {{ $sjLs }}pt; line-height: {{ $sjLh }}; font-size: {{ round(9.5 * $sjScale, 2) }}pt;">
    <div class="sj-offset-wrap relative" style="transform: translate({{ $sjOx }}pt, {{ $sjOy }}pt);">
        {{-- Kop Surat Jalan --}}
        @if ($sjCfg['show_header_kop'])
            <div style="padding-bottom: 5px; border-bottom: 3px double #000000;">
                <div class="flex items-start gap-3">
                    @if (!empty($logoDataUri) && $sjCfg['show_logo'])
                        <img src="{{ $logoDataUri }}"
                             alt="Logo"
                             data-nota-key="sj_logo"
                             data-nota-drag="1"
                             class="nota-logo-node shrink-0 object-contain"
                             style="height: 46pt; max-width: 54pt; width: auto; {{ $sjStyle('sj_logo', $sjLogoOx, $sjLogoOy) }}">
                    @endif
                    <div class="min-w-0 flex-1 text-xs leading-snug space-y-0.5">
                        <div class="nota-text-node w-fit text-base font-bold tracking-wide" data-nota-role="header" data-nota-key="sj_biz_name" style="{{ $sjStyle('sj_biz_name', $sjHdrOx, $sjHdrOy) }}">{{ $sjText('sj_biz_name', $settings->business_name) }}</div>
                        @if ($settings->address)
                            <div class="nota-text-node w-fit text-[11px]" data-nota-role="header" data-nota-key="sj_biz_addr" style="{{ $sjStyle('sj_biz_addr', $sjHdrOx, $sjHdrOy) }}">{{ $sjText('sj_biz_addr', $settings->address) }}</div>
                        @endif
                        <div class="nota-text-node w-fit text-[11px]" data-nota-role="header" data-nota-key="sj_biz_contact" style="{{ $sjStyle('sj_biz_contact', $sjHdrOx, $sjHdrOy) }}">{{ $sjText('sj_biz_contact', 'Tlp/Email : ' . implode(' - ', array_filter([$settings->phone, $settings->email]))) }}</div>
                    </div>
                </div>
                <div class="mt-1 flex items-baseline justify-between gap-4">
                    <div class="nota-text-node w-fit text-sm font-extrabold" data-nota-role="header" data-nota-key="sj_title" style="color: #7F1D1D; {{ $sjStyle('sj_title', $sjHdrOx, $sjHdrOy) }}">{{ $sjText('sj_title', 'Surat Jalan') }}</div>
                    <div class="nota-text-node w-fit text-[11px]" data-nota-role="header" data-nota-key="sj_date" style="{{ $sjStyle('sj_date', $sjHdrOx, $sjHdrOy) }}">{{ $sjText('sj_date', 'Tgl. Cetak : ' . now('Asia/Jakarta')->format('d/m/Y')) }}</div>
                </div>
            </div>
        @endif

        {{-- Info Transaksi & Pelanggan (sejajar horizontal) --}}
        <table class="w-full text-xs" style="margin-top: 10px; border-collapse: collapse;">
            <tr>
                <td style="width: 52%; vertical-align: top; padding: 0;">
                    <table style="border-collapse: collapse;">
                        <tr>
                            <td style="font-weight: 700; padding: 1px 8px 1px 0; white-space: nowrap;">No. Transaksi</td>
                            <td style="font-weight: 700; padding: 1px 6px 1px 0;">:</td>
                            <td class="nota-text-node font-bold" data-nota-key="sj_ref_val" style="color: #7F1D1D; padding: 1px 0; {{ $sjStyle('sj_ref_val') }}">{{ $sjText('sj_ref_val', $noTransaksi) }}</td>
                        </tr>
                        <tr>
                            <td style="font-weight: 700; padding: 1px 8px 1px 0; white-space: nowrap;">Tanggal</td>
                            <td style="font-weight: 700; padding: 1px 6px 1px 0;">:</td>
                            <td class="nota-text-node font-bold" data-nota-key="sj_trx_date" style="color: #7F1D1D; padding: 1px 0; {{ $sjStyle('sj_trx_date') }}">{{ $sjText('sj_trx_date', $tglTransaksi) }}</td>
                        </tr>
                    </table>
                </td>
                <td style="width: 48%; vertical-align: top; padding: 0;">
                    <table style="border-collapse: collapse;">
                        <tr>
                            <td style="font-weight: 700; padding: 1px 8px 1px 0; white-space: nowrap;">Karyawan</td>
                            <td style="font-weight: 700; padding: 1px 6px 1px 0;">:</td>
                            <td class="nota-text-node" data-nota-key="sj_staff" style="padding: 1px 0; {{ $sjStyle('sj_staff') }}">{{ $sjText('sj_staff', $karyawanName) }}</td>
                        </tr>
                        <tr>
                            <td style="font-weight: 700; padding: 1px 8px 1px 0; white-space: nowrap;">Pelanggan</td>
                            <td style="font-weight: 700; padding: 1px 6px 1px 0;">:</td>
                            <td class="nota-text-node font-bold" data-nota-key="sj_to_name" style="color: #7F1D1D; padding: 1px 0; {{ $sjStyle('sj_to_name') }}">{{ $sjText('sj_to_name', $customer?->name ?? '-') }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        {{-- Tabel Barang --}}
        <div class="mt-3 overflow-x-auto">
            <table class="w-full border-collapse text-xs">
                <thead>
                    <tr style="border-top: 1px solid #000000; border-bottom: 1px solid #000000;" class="text-left font-bold">
                        <th class="py-1.5 pr-2 text-right w-8"><span class="nota-text-node inline-block w-fit" data-nota-key="sj_th_no" style="{{ $sjStyle('sj_th_no') }}">{{ $sjText('sj_th_no', 'No.') }}</span></th>
                        <th class="px-2 py-1.5 w-28"><span class="nota-text-node inline-block w-fit" data-nota-key="sj_th_code" style="{{ $sjStyle('sj_th_code') }}">{{ $sjText('sj_th_code', 'Kode') }}</span></th>
                        <th class="px-2 py-1.5"><span class="nota-text-node inline-block w-fit" data-nota-key="sj_th_item" style="{{ $sjStyle('sj_th_item') }}">{{ $sjText('sj_th_item', 'Item') }}</span></th>
                        <th class="px-2 py-1.5"><span class="nota-text-node inline-block w-fit" data-nota-key="sj_th_desc" style="{{ $sjStyle('sj_th_desc') }}">{{ $sjText('sj_th_desc', 'Nama Pesanan') }}</span></th>
                        <th class="pl-2 py-1.5 text-center w-28"><span class="nota-text-node inline-block w-fit" data-nota-key="sj_th_qty" style="{{ $sjStyle('sj_th_qty') }}">{{ $sjText('sj_th_qty', 'Jumlah') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @php $rowNo = 1; @endphp
                    @forelse ($orders as $ord)
                        @foreach ($ord->items as $it)
                            @php
                                $rk = $rowNo;
                                $pesananText = trim((string) $it->description) !== '' ? trim((string) $it->description) : ($ord->title ?: '-');
                            @endphp
                            <tr>
                                <td class="py-1 pr-2 text-right font-mono align-top"><span class="nota-text-node inline-block w-fit" data-nota-key="sj_td_no_{{ $rk }}" style="{{ $sjStyle('sj_td_no_'.$rk) }}">{{ $sjText('sj_td_no_'.$rk, (string) $rowNo++) }}</span></td>
                                <td class="px-2 py-1 font-mono align-top whitespace-nowrap"><span class="nota-text-node inline-block w-fit" data-nota-key="sj_td_code_{{ $rk }}" style="{{ $sjStyle('sj_td_code_'.$rk) }}">{{ $sjText('sj_td_code_'.$rk, $it->product_code) }}</span></td>
                                <td class="px-2 py-1 align-top"><span class="nota-text-node inline-block w-fit" data-nota-key="sj_td_item_{{ $rk }}" style="{{ $sjStyle('sj_td_item_'.$rk) }}">{{ $sjText('sj_td_item_'.$rk, $it->product_name) }}</span></td>
                                <td class="px-2 py-1 align-top">
                                    <div class="nota-text-node w-fit whitespace-pre-line" data-nota-key="sj_td_desc_{{ $rk }}" style="{{ $sjStyle('sj_td_desc_'.$rk) }}">{{ $sjText('sj_td_desc_'.$rk, $pesananText) }}</div>
                                    @if ($it->notes)
                                        <div class="nota-text-node w-fit whitespace-pre-line text-[10px] text-[#475569]" data-nota-key="sj_td_notes_{{ $rk }}" style="{{ $sjStyle('sj_td_notes_'.$rk) }}">{{ $sjText('sj_td_notes_'.$rk, $it->notes) }}</div>
                                    @endif
                                </td>
                                <td class="pl-2 py-1 text-right font-mono align-top whitespace-nowrap">
                                    <span class="nota-text-node inline-flex items-baseline justify-end gap-2" data-nota-key="sj_td_qty_{{ $rk }}" style="{{ $sjStyle('sj_td_qty_'.$rk) }}">
                                        <span>{{ $sjText('sj_td_qty_'.$rk, number_format((float) $it->qty, 2, '.', '')) }}</span>
                                        <span style="display: inline-block; width: 38px; text-align: left;">{{ strtoupper((string) $it->unit_label) }}</span>
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-[#6E5C59]">Belum ada item order aktif untuk Surat Jalan ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div style="border-top: 1px solid #000000;"></div>
        </div>

        {{-- Ringkasan Jumlah Item & Jenis (sejajar horizontal di kanan) --}}
        <div style="margin-top: 4px; display: flex; justify-content: flex-end;">
            <div style="width: 260px; border-top: 1px solid #000000; padding-top: 4px; padding-right: 46px;">
                <table class="w-full text-xs" style="border-collapse: collapse;">
                    <tr>
                        <td style="font-weight: 700; padding: 1px 0;">Jml. Item</td>
                        <td style="font-weight: 700; width: 16px; text-align: center;">:</td>
                        <td class="font-mono" style="font-weight: 700; text-align: right;">{{ number_format($totalQty, 2, '.', '') }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: 700; padding: 1px 0;">Jml. Jenis</td>
                        <td style="font-weight: 700; width: 16px; text-align: center;">:</td>
                        <td class="font-mono" style="font-weight: 700; text-align: right;">{{ number_format($totalJenis, 2, '.', '') }}</td>
                    </tr>
                </table>
            </div>
        </div>

        {{-- Tanda Tangan --}}
        @if ($sjCfg['show_signatures'])
            @php
                $sjIncludeTtd = $withTtd ?? (bool) ($sjCfg['show_digital_signatures'] ?? true);
                $sjSigScale = (float) ($sjCfg['signature_scale'] ?? 1.0);
                $sjSigLeftSrc = $sjIncludeTtd ? (string) ($settings->signaturePublicUrl('left') ?? '') : '';
                $sjSigRightSrc = $sjIncludeTtd ? (string) ($settings->signaturePublicUrl('right') ?? '') : '';
                $sjSigH = round(34 * $sjSigScale);
                $sjSigMaxW = round(110 * $sjSigScale);
            @endphp
            <div class="mt-6 grid grid-cols-2 gap-12 text-center text-xs max-w-lg">
                <div class="flex flex-col items-center">
                    <div class="nota-text-node w-fit font-bold" data-nota-key="sj_sig_left" data-nota-drag="1" style="{{ $sjStyle('sj_sig_left') }}">{{ $sjText('sj_sig_left', $sjCfg['signature_left'] ?: 'Petugas') }}</div>
                    @if ($sjSigLeftSrc !== '')
                        <div class="mt-1 flex items-center justify-center overflow-visible" style="height: 38px;">
                            <img src="{{ $sjSigLeftSrc }}" alt="TTD Petugas" data-nota-key="sj_sig_left_img" data-nota-drag="1" class="nota-sig-node object-contain" style="height: {{ $sjSigH }}px; width: auto; max-width: {{ $sjSigMaxW }}px; {{ $sjStyle('sj_sig_left_img', $sjSigOx, $sjSigOy) }}">
                        </div>
                    @else
                        <div class="mt-1" style="height: 38px;"></div>
                    @endif
                    <div class="font-mono text-xs tracking-widest">( &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; )</div>
                </div>
                <div class="flex flex-col items-center">
                    <div class="nota-text-node w-fit font-bold" data-nota-key="sj_sig_right" data-nota-drag="1" style="{{ $sjStyle('sj_sig_right') }}">{{ $sjText('sj_sig_right', $sjCfg['signature_right'] ?: 'Penerima') }}</div>
                    @if ($sjSigRightSrc !== '')
                        <div class="mt-1 flex items-center justify-center overflow-visible" style="height: 38px;">
                            <img src="{{ $sjSigRightSrc }}" alt="TTD Penerima" data-nota-key="sj_sig_right_img" data-nota-drag="1" class="nota-sig-node object-contain" style="height: {{ $sjSigH }}px; width: auto; max-width: {{ $sjSigMaxW }}px; {{ $sjStyle('sj_sig_right_img', $sjSigOx, $sjSigOy) }}">
                        </div>
                    @else
                        <div class="mt-1" style="height: 38px;"></div>
                    @endif
                    <div class="nota-text-node w-fit font-semibold" data-nota-key="sj_sig_right_name" data-nota-drag="1" style="{{ $sjStyle('sj_sig_right_name') }}">{{ $sjText('sj_sig_right_name', $customer?->name ?? 'Penerima') }}</div>
                </div>
            </div>
        @endif

        @foreach ($sjCfg['custom_texts'] ?? [] as $ct)
            @if (($ct['target'] ?? 'nota') === 'sj' && !empty($ct['id']))
                @php
                    $cField = (string) ($ct['field'] ?? 'custom');
                    $cText = match ($cField) {
                        'order_no' => $orders->pluck('order_no')->implode(', '),
                        'order_date' => $firstOrd ? \App\Services\NotaFormatter::dateNota($firstOrd->order_date) : '',
                        'due_at' => $firstOrd?->due_at ? \App\Services\NotaFormatter::dateNota($firstOrd->due_at) : '-',
                        'customer_name' => (string) ($customer?->name ?? ''),
                        'customer_phone' => (string) ($contactPhone ?: ($customer?->phone ?? '')),
                        'customer_address' => $customer ? implode(', ', array_filter([$customer->address, $customer->city, $customer->province])) : '',
                        'sj_no' => $sjNumber,
                        default => (string) ($ct['text'] ?? ''),
                    };
                    $cStyle = $sjStyle('custom_'.$ct['id']).'; font-size: '.round((float) ($ct['size'] ?? 10) * $sjScale, 2).'pt;'.(!empty($ct['bold']) ? ' font-weight: bold;' : '');
                @endphp
                @if ($cText !== '')
                    <div class="nota-text-node w-fit mt-1" data-nota-key="custom_{{ $ct['id'] }}" data-nota-drag="1" style="{{ $cStyle }}">{{ $sjText('custom_'.$ct['id'], $cText) }}</div>
                @endif
            @endif
        @endforeach
    </div>
</div>
