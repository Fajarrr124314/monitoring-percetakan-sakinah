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
    $sjElemOffsets = is_array($sjCfg['element_offsets'] ?? null) ? $sjCfg['element_offsets'] : [];
    $sjOverrides = is_array($sjCfg['text_overrides'] ?? null) ? $sjCfg['text_overrides'] : [];
    $sjHidden = is_array($sjCfg['hidden_elements'] ?? null) ? $sjCfg['hidden_elements'] : [];

    $sjText = static function (string $key, ?string $default) use ($sjOverrides): string {
        $val = $sjOverrides[$key] ?? null;
        return ($val !== null && $val !== '') ? (string) $val : (string) ($default ?? '');
    };
    $sjStyle = static function (string $key, int $extraX = 0, int $extraY = 0) use ($sjElemOffsets, $sjHidden): string {
        $gx = (int) ($sjElemOffsets[$key]['x'] ?? 0) + $extraX;
        $gy = (int) ($sjElemOffsets[$key]['y'] ?? 0) + $extraY;
        $hide = in_array($key, $sjHidden, true) ? ' display: none;' : '';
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
            <div class="pb-1.5 border-b-[3px] border-double border-[#000000]">
                <div class="flex items-start gap-3">
                    @if (!empty($logoDataUri) && $sjCfg['show_logo'])
                        <img src="{{ $logoDataUri }}"
                             alt="Logo"
                             data-nota-key="sj_logo"
                             class="nota-logo-node h-12 max-w-[54pt] w-auto shrink-0 object-contain"
                             style="{{ $sjStyle('sj_logo', $sjLogoOx, $sjLogoOy) }}">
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
                    <div class="nota-text-node w-fit text-sm font-extrabold text-[#7F1D1D]" data-nota-role="header" data-nota-key="sj_title" style="{{ $sjStyle('sj_title', $sjHdrOx, $sjHdrOy) }}">{{ $sjText('sj_title', 'Surat Jalan') }}</div>
                    <div class="nota-text-node w-fit text-[11px]" data-nota-role="header" data-nota-key="sj_date" style="{{ $sjStyle('sj_date', $sjHdrOx, $sjHdrOy) }}">{{ $sjText('sj_date', 'Tgl. Cetak : ' . now('Asia/Jakarta')->format('d/m/Y')) }}</div>
                </div>
            </div>
        @endif

        {{-- Info Transaksi & Pelanggan --}}
        <div class="mt-3 grid grid-cols-1 gap-x-8 gap-y-1 text-xs sm:grid-cols-2">
            <div class="space-y-1">
                <div class="grid grid-cols-[100px_10px_1fr] items-baseline">
                    <span class="font-bold">No. Transaksi</span>
                    <span class="font-bold">:</span>
                    <span class="nota-text-node w-fit font-bold text-[#7F1D1D]" data-nota-key="sj_ref_val" style="{{ $sjStyle('sj_ref_val') }}">{{ $sjText('sj_ref_val', $noTransaksi) }}</span>
                </div>
                <div class="grid grid-cols-[100px_10px_1fr] items-baseline">
                    <span class="font-bold">Tanggal</span>
                    <span class="font-bold">:</span>
                    <span class="nota-text-node w-fit font-bold text-[#7F1D1D]" data-nota-key="sj_trx_date" style="{{ $sjStyle('sj_trx_date') }}">{{ $sjText('sj_trx_date', $tglTransaksi) }}</span>
                </div>
            </div>
            <div class="space-y-1">
                <div class="grid grid-cols-[88px_10px_1fr] items-baseline">
                    <span class="font-bold">Karyawan</span>
                    <span class="font-bold">:</span>
                    <span class="nota-text-node w-fit" data-nota-key="sj_staff" style="{{ $sjStyle('sj_staff') }}">{{ $sjText('sj_staff', $karyawanName) }}</span>
                </div>
                <div class="grid grid-cols-[88px_10px_1fr] items-baseline">
                    <span class="font-bold">Pelanggan</span>
                    <span class="font-bold">:</span>
                    <span class="nota-text-node w-fit font-bold text-[#7F1D1D]" data-nota-key="sj_to_name" style="{{ $sjStyle('sj_to_name') }}">{{ $sjText('sj_to_name', $customer?->name ?? '-') }}</span>
                </div>
            </div>
        </div>

        {{-- Tabel Barang --}}
        <div class="mt-3 overflow-x-auto">
            <table class="w-full border-collapse text-xs">
                <thead>
                    <tr class="border-y border-[#000000] text-left font-bold">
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
                                        <span class="inline-block w-10 text-left">{{ strtoupper((string) $it->unit_label) }}</span>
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
            <div class="border-t border-[#000000]"></div>
        </div>

        {{-- Ringkasan Jumlah Item & Jenis --}}
        <div class="mt-1.5 flex justify-end text-xs">
            <div class="w-72 border-t border-[#000000] pt-1 space-y-0.5 pr-12">
                <div class="grid grid-cols-[1fr_14px_auto] items-baseline font-bold">
                    <span>Jml. Item</span>
                    <span>:</span>
                    <span class="font-mono text-right">{{ number_format($totalQty, 2, '.', '') }}</span>
                </div>
                <div class="grid grid-cols-[1fr_14px_auto] items-baseline font-bold">
                    <span>Jml. Jenis</span>
                    <span>:</span>
                    <span class="font-mono text-right">{{ number_format($totalJenis, 2, '.', '') }}</span>
                </div>
            </div>
        </div>

        {{-- Tanda Tangan --}}
        @if ($sjCfg['show_signatures'])
            <div class="mt-6 grid grid-cols-2 gap-12 text-center text-xs max-w-lg">
                <div class="flex flex-col items-center">
                    <div class="nota-text-node w-fit font-bold" data-nota-key="sj_sig_left" style="{{ $sjStyle('sj_sig_left') }}">{{ $sjText('sj_sig_left', 'Petugas') }}</div>
                    <div class="mt-10 font-mono text-xs tracking-widest">( &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; )</div>
                </div>
                <div class="flex flex-col items-center">
                    <div class="nota-text-node w-fit font-bold" data-nota-key="sj_sig_right" style="{{ $sjStyle('sj_sig_right') }}">{{ $sjText('sj_sig_right', 'Penerima') }}</div>
                    <div class="nota-text-node w-fit mt-10 font-semibold" data-nota-key="sj_sig_right_name" style="{{ $sjStyle('sj_sig_right_name') }}">{{ $sjText('sj_sig_right_name', $customer?->name ?? 'Penerima') }}</div>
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
                    <div class="nota-text-node w-fit mt-1" data-nota-key="custom_{{ $ct['id'] }}" style="{{ $cStyle }}">{{ $sjText('custom_'.$ct['id'], $cText) }}</div>
                @endif
            @endif
        @endforeach
    </div>
</div>
