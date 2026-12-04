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
@endphp

<div class="sj-sheet relative mx-auto max-w-4xl rounded-2xl border border-[#DDD5CA] bg-white p-6 sm:p-8 text-[#000000] shadow-sm print:max-w-none print:border-none print:shadow-none print:p-4"
     style="font-family: {{ $sjFontCss }}; letter-spacing: {{ $sjLs }}pt; line-height: {{ $sjLh }}; font-size: {{ round(9.5 * $sjScale, 2) }}pt;">
    <div class="sj-offset-wrap relative" style="transform: translate({{ $sjOx }}pt, {{ $sjOy }}pt);">
        {{-- Kop Surat Jalan --}}
        @if ($sjCfg['show_header_kop'])
            <div class="flex flex-wrap items-start justify-between gap-4 border-b-2 border-[#241414] pb-4">
                <div class="flex items-start gap-3.5">
                    @if (!empty($logoDataUri) && $sjCfg['show_logo'])
                        <img src="{{ $logoDataUri }}"
                             alt="Logo"
                             data-nota-key="sj_logo"
                             class="nota-logo-node h-14 w-auto object-contain"
                             style="{{ $sjStyle('sj_logo', $sjLogoOx, $sjLogoOy) }}">
                    @endif
                    <div class="text-xs leading-snug space-y-0.5">
                        <div class="nota-text-node w-fit text-base font-extrabold uppercase tracking-wide" data-nota-role="header" data-nota-key="sj_biz_name" style="{{ $sjStyle('sj_biz_name', $sjHdrOx, $sjHdrOy) }}">{{ $sjText('sj_biz_name', $settings->business_name) }}</div>
                        @if ($settings->address)
                            <div class="nota-text-node w-fit" data-nota-role="header" data-nota-key="sj_biz_addr" style="{{ $sjStyle('sj_biz_addr', $sjHdrOx, $sjHdrOy) }}">{{ $sjText('sj_biz_addr', $settings->address) }}</div>
                        @endif
                        <div class="nota-text-node w-fit" data-nota-role="header" data-nota-key="sj_biz_contact" style="{{ $sjStyle('sj_biz_contact', $sjHdrOx, $sjHdrOy) }}">{{ $sjText('sj_biz_contact', 'Tlp/Email: ' . implode(' - ', array_filter([$settings->phone, $settings->email]))) }}</div>
                        @if ($sjCfg['show_tagline'] && $settings->tagline)
                            <div class="nota-text-node w-fit text-[10px] text-[#475569]" data-nota-role="header" data-nota-key="sj_biz_tagline" style="{{ $sjStyle('sj_biz_tagline', $sjHdrOx, $sjHdrOy) }}">{{ $sjText('sj_biz_tagline', $settings->tagline) }}</div>
                        @endif
                    </div>
                </div>
                <div class="flex flex-col items-end text-right">
                    <div class="nota-text-node w-fit text-lg font-extrabold uppercase tracking-widest" data-nota-role="header" data-nota-key="sj_title" style="{{ $sjStyle('sj_title', $sjHdrOx, $sjHdrOy) }}">{{ $sjText('sj_title', 'SURAT JALAN') }}</div>
                    <div class="nota-text-node w-fit mt-0.5 font-mono text-xs font-bold" data-nota-role="header" data-nota-key="sj_no" style="{{ $sjStyle('sj_no', $sjHdrOx, $sjHdrOy) }}">{{ $sjText('sj_no', 'No: ' . $sjNumber) }}</div>
                    <div class="nota-text-node w-fit font-mono text-xs" data-nota-role="header" data-nota-key="sj_date" style="{{ $sjStyle('sj_date', $sjHdrOx, $sjHdrOy) }}">{{ $sjText('sj_date', 'Tanggal: ' . now('Asia/Jakarta')->format('d/m/Y H:i')) }}</div>
                </div>
            </div>
        @endif

        {{-- Tujuan Pengiriman --}}
        <div class="mt-4 grid grid-cols-1 gap-4 rounded-xl border border-[#CBD5E1] p-3.5 text-xs sm:grid-cols-2">
            <div class="space-y-0.5">
                <div class="nota-text-node w-fit text-[10px] font-bold uppercase tracking-wider text-[#475569]" data-nota-key="sj_to_lbl" style="{{ $sjStyle('sj_to_lbl') }}">{{ $sjText('sj_to_lbl', 'Kepada Yth.') }}</div>
                <div class="nota-text-node w-fit text-sm font-extrabold" data-nota-key="sj_to_name" style="{{ $sjStyle('sj_to_name') }}">{{ $sjText('sj_to_name', $customer?->name ?? '-') }}</div>
                @if ($contactPhone !== '')
                    <div class="nota-text-node w-fit font-mono" data-nota-key="sj_to_phone" style="{{ $sjStyle('sj_to_phone') }}">{{ $sjText('sj_to_phone', 'Telp/WA: ' . $contactPhone) }}</div>
                @endif
                @if ($sjCfg['show_customer_address'] && $customer && ($customer->address || $customer->city || $customer->province))
                    <div class="nota-text-node w-fit" data-nota-key="sj_to_addr" style="{{ $sjStyle('sj_to_addr') }}">{{ $sjText('sj_to_addr', implode(', ', array_filter([$customer->address, $customer->city, $customer->province]))) }}</div>
                @endif
            </div>
            <div class="flex flex-col sm:items-end sm:text-right space-y-0.5">
                <div class="nota-text-node w-fit text-[10px] font-bold uppercase tracking-wider text-[#475569]" data-nota-key="sj_ref_lbl" style="{{ $sjStyle('sj_ref_lbl') }}">{{ $sjText('sj_ref_lbl', 'Referensi Order') }}</div>
                <div class="nota-text-node w-fit font-mono font-bold" data-nota-key="sj_ref_val" style="{{ $sjStyle('sj_ref_val') }}">{{ $sjText('sj_ref_val', $orders->pluck('order_no')->implode(', ')) }}</div>
                <div class="nota-text-node w-fit mt-1 text-[11px] text-[#475569]" data-nota-key="sj_ref_note" style="{{ $sjStyle('sj_ref_note') }}">{{ $sjText('sj_ref_note', 'Harap diperiksa jumlah & kondisi barang saat diterima.') }}</div>
            </div>
        </div>

        {{-- Tabel Barang --}}
        <div class="mt-4 overflow-x-auto">
            <table class="w-full border-collapse text-xs">
                <thead>
                    <tr class="border-y-2 border-[#241414] bg-[#F8FAFC] text-left font-bold uppercase">
                        <th class="px-2.5 py-2 text-center w-10"><span class="nota-text-node inline-block w-fit" data-nota-key="sj_th_no" style="{{ $sjStyle('sj_th_no') }}">{{ $sjText('sj_th_no', 'No') }}</span></th>
                        <th class="px-2.5 py-2"><span class="nota-text-node inline-block w-fit" data-nota-key="sj_th_order" style="{{ $sjStyle('sj_th_order') }}">{{ $sjText('sj_th_order', 'No. Order') }}</span></th>
                        <th class="px-2.5 py-2"><span class="nota-text-node inline-block w-fit" data-nota-key="sj_th_item" style="{{ $sjStyle('sj_th_item') }}">{{ $sjText('sj_th_item', 'Nama Barang / Bahan') }}</span></th>
                        <th class="px-2.5 py-2"><span class="nota-text-node inline-block w-fit" data-nota-key="sj_th_desc" style="{{ $sjStyle('sj_th_desc') }}">{{ $sjText('sj_th_desc', 'Keterangan / Finishing') }}</span></th>
                        <th class="px-2.5 py-2"><span class="nota-text-node inline-block w-fit" data-nota-key="sj_th_dim" style="{{ $sjStyle('sj_th_dim') }}">{{ $sjText('sj_th_dim', 'Dimensi') }}</span></th>
                        <th class="px-2.5 py-2 text-right"><span class="nota-text-node inline-block w-fit" data-nota-key="sj_th_qty" style="{{ $sjStyle('sj_th_qty') }}">{{ $sjText('sj_th_qty', 'Jumlah') }}</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#CBD5E1]">
                    @php $rowNo = 1; @endphp
                    @forelse ($orders as $ord)
                        @foreach ($ord->items as $it)
                            @php $rk = $rowNo; @endphp
                            <tr>
                                <td class="px-2.5 py-2 text-center font-mono"><span class="nota-text-node inline-block w-fit" data-nota-key="sj_td_no_{{ $rk }}" style="{{ $sjStyle('sj_td_no_'.$rk) }}">{{ $sjText('sj_td_no_'.$rk, (string) $rowNo++) }}</span></td>
                                <td class="px-2.5 py-2 font-mono font-bold whitespace-nowrap"><span class="nota-text-node inline-block w-fit" data-nota-key="sj_td_order_{{ $rk }}" style="{{ $sjStyle('sj_td_order_'.$rk) }}">{{ $sjText('sj_td_order_'.$rk, $ord->order_no) }}</span></td>
                                <td class="px-2.5 py-2 font-semibold">
                                    <div class="nota-text-node w-fit" data-nota-key="sj_td_item_{{ $rk }}" style="{{ $sjStyle('sj_td_item_'.$rk) }}">{{ $sjText('sj_td_item_'.$rk, $it->product_name) }}</div>
                                    <div class="nota-text-node w-fit font-mono text-[10px] text-[#475569]" data-nota-key="sj_td_code_{{ $rk }}" style="{{ $sjStyle('sj_td_code_'.$rk) }}">{{ $sjText('sj_td_code_'.$rk, $it->product_code) }}</div>
                                </td>
                                <td class="px-2.5 py-2">
                                    <div class="nota-text-node w-fit" data-nota-key="sj_td_desc_{{ $rk }}" style="{{ $sjStyle('sj_td_desc_'.$rk) }}">{{ $sjText('sj_td_desc_'.$rk, trim((string) $it->description) ?: ($ord->title ?: '-')) }}</div>
                                    @if ($it->notes)
                                        <div class="nota-text-node w-fit text-[11px] text-[#475569]" data-nota-key="sj_td_notes_{{ $rk }}" style="{{ $sjStyle('sj_td_notes_'.$rk) }}">{{ $sjText('sj_td_notes_'.$rk, $it->notes) }}</div>
                                    @endif
                                </td>
                                <td class="px-2.5 py-2 font-mono whitespace-nowrap">
                                    <span class="nota-text-node inline-block w-fit" data-nota-key="sj_td_dim_{{ $rk }}" style="{{ $sjStyle('sj_td_dim_'.$rk) }}">{{ $sjText('sj_td_dim_'.$rk, $it->pricing_unit === 'm2' ? \App\Services\NotaFormatter::meters($it->width_cm) . 'x' . \App\Services\NotaFormatter::meters($it->height_cm) . ' m' : '-') }}</span>
                                </td>
                                <td class="px-2.5 py-2 text-right font-mono font-bold whitespace-nowrap">
                                    <span class="nota-text-node inline-block w-fit" data-nota-key="sj_td_qty_{{ $rk }}" style="{{ $sjStyle('sj_td_qty_'.$rk) }}">{{ $sjText('sj_td_qty_'.$rk, $it->qty . ' ' . $it->unit_label) }}</span>
                                </td>
                            </tr>
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-[#6E5C59]">Belum ada item order aktif untuk Surat Jalan ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Tanda Tangan --}}
        @if ($sjCfg['show_signatures'])
            <div class="mt-8 grid grid-cols-2 gap-12 text-center text-xs">
                <div class="flex flex-col items-center">
                    <div class="nota-text-node w-fit font-bold" data-nota-key="sj_sig_left" style="{{ $sjStyle('sj_sig_left') }}">{{ $sjText('sj_sig_left', ($sjCfg['signature_left'] ?: 'Hormat Kami / Pengirim') . ',') }}</div>
                    <div class="nota-line-node mt-14 w-48 border-t border-[#475569]" data-nota-key="sj_sig_left_line" style="{{ $sjStyle('sj_sig_left_line') }}"></div>
                    <div class="nota-text-node w-fit pt-1 font-semibold" data-nota-key="sj_sig_left_name" style="{{ $sjStyle('sj_sig_left_name') }}">{{ $sjText('sj_sig_left_name', auth()->user()?->name ?? 'Admin') }}</div>
                </div>
                <div class="flex flex-col items-center">
                    <div class="nota-text-node w-fit font-bold" data-nota-key="sj_sig_right" style="{{ $sjStyle('sj_sig_right') }}">{{ $sjText('sj_sig_right', ($sjCfg['signature_right'] ?: 'Diterima Oleh') . ',') }}</div>
                    <div class="nota-line-node mt-14 w-48 border-t border-[#475569]" data-nota-key="sj_sig_right_line" style="{{ $sjStyle('sj_sig_right_line') }}"></div>
                    <div class="nota-text-node w-fit pt-1 font-semibold" data-nota-key="sj_sig_right_name" style="{{ $sjStyle('sj_sig_right_name') }}">{{ $sjText('sj_sig_right_name', $customer?->name ?? 'Penerima') }}</div>
                </div>
            </div>
        @endif

        @if ($sjCfg['show_footer_notes'] && $settings->footer_note)
            <div class="mt-6 border-t border-[#CBD5E1] pt-2 text-[10px] text-[#475569]">
                <div class="nota-text-node w-fit" data-nota-key="sj_footer" style="{{ $sjStyle('sj_footer') }}">{{ $sjText('sj_footer', $settings->footer_note) }}</div>
            </div>
        @endif

        @foreach ($sjCfg['custom_texts'] ?? [] as $ct)
            @if (($ct['target'] ?? 'nota') === 'sj' && !empty($ct['id']))
                @php
                    $cField = (string) ($ct['field'] ?? 'custom');
                    $firstOrd = $orders->first();
                    $cText = match ($cField) {
                        'order_no' => $orders->pluck('order_no')->implode(', '),
                        'order_date' => $firstOrd ? \App\Services\NotaFormatter::dateNota($firstOrd->order_date) : '',
                        'due_at' => $firstOrd?->due_at ? \App\Services\NotaFormatter::dateNota($firstOrd->due_at) : '-',
                        'customer_name' => (string) ($customer?->name ?? ''),
                        'customer_phone' => (string) ($contactPhone ?: ($customer?->phone ?? '')),
                        'customer_address' => implode(', ', array_filter([$customer?->address, $customer?->city, $customer?->province])),
                        'title' => (string) ($firstOrd?->title ?? ''),
                        'creator_name' => (string) ($firstOrd?->creator_name ?? (auth()->user()?->name ?? 'Admin')),
                        'business_name' => (string) ($settings->business_name ?? ''),
                        'business_phone' => (string) ($settings->phone ?? ''),
                        default => (string) ($ct['text'] ?? ''),
                    };
                    $cText = $sjText((string) $ct['id'], $cText);
                    $cx = (float) ($ct['x'] ?? 40);
                    $cy = (float) ($ct['y'] ?? 40);
                @endphp
                @if ($cText !== '')
                    <div class="nota-text-node w-fit"
                         data-nota-key="{{ $ct['id'] }}"
                         style="position: absolute; left: {{ $cx }}pt; top: {{ $cy }}pt; font-size: {{ (float) ($ct['size'] ?? 8.5) }}pt; font-weight: {{ !empty($ct['bold']) ? 700 : 400 }}; {{ $sjStyle((string) $ct['id']) }}">
                        {{ $cText }}
                    </div>
                @endif
            @endif
        @endforeach
    </div>
</div>
