<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use Carbon\Carbon;

/**
 * Pembangun tata letak Nota/Faktur Percetakan Sakinah (continuous form 684 x 396 pt / 9.5 x 5.5 inci).
 * Maksimal 5 item per lembar: 1-2 item jarak normal, 3-5 item di lembar terakhir memakai mode rapat.
 */
class NotaLayoutBuilder
{
    public const NOTA_W = 684.0;

    public const NOTA_H = 396.0;

    public const MAX_ITEMS_PER_PAGE = 5;

    public const CONT_ITEMS_PER_PAGE = 12;

    public const PORTRAIT_FIRST_PAGE_ITEMS = 22;

    public const PORTRAIT_CONT_PAGE_ITEMS = 34;

    public const NORMAL_LAST_PAGE_ITEMS = 2;

    private const GRAY = '#808080';

    private const LIGHT = '#c0c0c0';

    private const ROW = 25.0;

    private const LINE = 12.0;

    private const ROW_COMPACT = 19.2;

    private const LINE_COMPACT = 9.2;

    private const TOTAL_LINE_COMPACT = 10.5;

    private const BOLD_WIDTHS = [
        'A' => 722, 'B' => 722, 'C' => 722, 'D' => 722, 'E' => 667, 'F' => 611, 'G' => 778, 'H' => 722,
        'I' => 278, 'J' => 556, 'K' => 722, 'L' => 611, 'M' => 833, 'N' => 722, 'O' => 778, 'P' => 667,
        'Q' => 778, 'R' => 722, 'S' => 667, 'T' => 611, 'U' => 722, 'V' => 667, 'W' => 944, 'X' => 667,
        'Y' => 667, 'Z' => 611, ' ' => 278,
    ];

    /** @return int[] */
    public static function paginate(
        int $count,
        int $firstMax = self::MAX_ITEMS_PER_PAGE,
        int $contMax = self::CONT_ITEMS_PER_PAGE,
    ): array {
        if ($count <= $firstMax) {
            return [$count];
        }
        $sizes = [$firstMax];
        $remaining = $count - $firstMax;
        while ($remaining > 0) {
            $take = min($contMax, $remaining);
            $sizes[] = $take;
            $remaining -= $take;
        }

        return $sizes;
    }

    public static function boldWidth(string $text, float $size): float
    {
        $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $sum = 0;
        foreach ($chars as $ch) {
            $sum += self::BOLD_WIDTHS[$ch] ?? 611;
        }

        return ($sum / 1000.0) * $size;
    }

    /** @return string[] */
    public static function wrapBold(string $text, float $size, float $maxWidth): array
    {
        $lines = [];
        $cur = '';
        foreach (explode(' ', $text) as $word) {
            $next = $cur !== '' ? $cur.' '.$word : $word;
            if ($cur !== '' && self::boldWidth($next, $size) > $maxWidth) {
                $lines[] = $cur;
                $cur = $word;
            } else {
                $cur = $next;
            }
        }
        if ($cur !== '') {
            $lines[] = $cur;
        }

        return $lines;
    }

    /**
     * Alias kompatibilitas untuk memanggil build() dari controller arsip/laporan.
     *
     * @return array<int, array{texts: array, lines: array, logo: array{x:float,y:float,w:float,h:float}, watermark: ?string}>
     */
    public function buildOrderSheets(Order $order, ?Setting $settings = null, ?Carbon $printedAt = null): array
    {
        return $this->build($order, $settings, $printedAt);
    }

    /**
     * @return array<int, array{texts: array, lines: array, logo: array{x:float,y:float,w:float,h:float}, watermark: ?string}>
     */
    public function build(
        Order $order,
        ?Setting $settings = null,
        ?Carbon $printedAt = null,
        string $orientation = 'landscape',
        ?bool $withSignatures = null,
        bool $inlineImages = true,
    ): array {
        $order->loadMissing(['customer', 'items']);
        $s = $settings ?? Setting::current();
        $cfg = $s->notaConfig();
        $includeDigitalSig = $withSignatures ?? (bool) ($cfg['show_digital_signatures'] ?? true);
        $fontScale = (float) $cfg['font_scale'];
        $dx = (float) $cfg['offset_x_pt'];
        $dy = (float) $cfg['offset_y_pt'];
        $logoDx = (float) $cfg['logo_offset_x_pt'];
        $logoDy = (float) $cfg['logo_offset_y_pt'];
        $hdrDx = (float) $cfg['header_offset_x_pt'];
        $hdrDy = (float) $cfg['header_offset_y_pt'];
        $elemOffsets = is_array($cfg['element_offsets'] ?? null) ? $cfg['element_offsets'] : [];
        $textOverrides = is_array($cfg['text_overrides'] ?? null) ? $cfg['text_overrides'] : [];
        $hiddenElements = is_array($cfg['hidden_elements'] ?? null) ? $cfg['hidden_elements'] : [];
        $printed = $printedAt ?? now('Asia/Jakarta');
        $items = $order->items->values();
        $isPortrait = $orientation === 'portrait';
        $sizes = $isPortrait
            ? self::paginate($items->count(), self::PORTRAIT_FIRST_PAGE_ITEMS, self::PORTRAIT_CONT_PAGE_ITEMS)
            : self::paginate($items->count());

        $due = (int) $order->total - (int) $order->down_payment - (int) $order->cash_paid - (int) $order->noncash_paid;
        $watermark = $order->status === 'batal' ? 'BATAL' : null;

        $pages = [];
        $start = 0;
        $totalPages = count($sizes);

        foreach ($sizes as $pi => $count) {
            $texts = [];
            $lines = [];
            $grpTextCounts = [];
            $grpLineCounts = [];

            $t = static function (float $x, float $y, ?string $text, float $size = 8.5, array $opts = []) use (&$texts, &$grpTextCounts, $fontScale, $dx, $dy, $elemOffsets, $textOverrides, $hiddenElements): void {
                if ($text !== null && $text !== '') {
                    $grp = $opts['group'] ?? 'body';
                    $grpTextCounts[$grp] = ($grpTextCounts[$grp] ?? 0) + 1;
                    $key = $opts['key'] ?? ($grp.'_'.$grpTextCounts[$grp]);
                    $allowCustom = Setting::isSafeCustomLayoutKey($key) || Setting::isSafeCustomLayoutKey($grp);
                    if ($allowCustom && in_array($key, $hiddenElements, true)) {
                        return;
                    }
                    if ($allowCustom && isset($textOverrides[$key]) && $textOverrides[$key] !== '') {
                        $text = $textOverrides[$key];
                    }
                    $gx = $allowCustom ? (float) ($elemOffsets[$key]['x'] ?? $elemOffsets[$grp]['x'] ?? 0) : 0.0;
                    $gy = $allowCustom ? (float) ($elemOffsets[$key]['y'] ?? $elemOffsets[$grp]['y'] ?? 0) : 0.0;
                    $minPrintSize = max(8.5, $size);
                    $texts[] = array_merge([
                        'x' => $x + $dx + $gx,
                        'y' => $y + $dy + $gy,
                        'text' => $text,
                        'size' => round($minPrintSize * $fontScale, 2),
                        'bold' => false,
                        'align' => 'left',
                        'maxWidth' => null,
                        'group' => $grp,
                        'key' => $key,
                    ], $opts);
                }
            };

            $line = static function (float $x1, float $x2, float $y, string $color = self::GRAY, string $group = 'table') use (&$lines, &$grpLineCounts, $dx, $dy, $elemOffsets, $hiddenElements): void {
                $grpLineCounts[$group] = ($grpLineCounts[$group] ?? 0) + 1;
                $key = 'line_'.$group.'_'.$grpLineCounts[$group];
                $allowCustom = Setting::isSafeCustomLayoutKey($key) || Setting::isSafeCustomLayoutKey($group);
                if ($allowCustom && in_array($key, $hiddenElements, true)) {
                    return;
                }
                $gx = $allowCustom ? (float) ($elemOffsets[$key]['x'] ?? $elemOffsets[$group]['x'] ?? 0) : 0.0;
                $gy = $allowCustom ? (float) ($elemOffsets[$key]['y'] ?? $elemOffsets[$group]['y'] ?? 0) : 0.0;
                $lines[] = ['x1' => $x1 + $dx + $gx, 'x2' => $x2 + $dx + $gx, 'y' => $y + $dy + $gy, 'color' => $color, 'group' => $group, 'key' => $key];
            };

            $isFirst = $pi === 0;
            $isLast = $pi === $totalPages - 1;
            $compact = $isLast && ($isFirst ? $count > self::NORMAL_LAST_PAGE_ITEMS : $count > 4);
            $row = $compact ? self::ROW_COMPACT : self::ROW;
            $itemLine = $compact ? self::LINE_COMPACT : self::LINE;

            if ($isFirst) {
                // ---- Kop (hanya halaman pertama; halaman lanjutan langsung ke daftar produk) ----
                if ($cfg['show_header_kop']) {
                    $t(82.0 + $hdrDx, 30.9 + $hdrDy, $s->business_name, 12.0, ['bold' => true, 'maxWidth' => 420, 'role' => 'header', 'group' => 'header']);
                    $t(82.0 + $hdrDx, 45.7 + $hdrDy, $s->address, 8.5, ['maxWidth' => 420, 'role' => 'header', 'group' => 'header']);
                    $contact = implode(' - ', array_filter([$s->phone, $s->email]));
                    $t(82.0 + $hdrDx, 55.8 + $hdrDy, 'Tlp/Email : '.$contact, 8.5, ['maxWidth' => 440, 'role' => 'header', 'group' => 'header']);
                    if ($cfg['show_tagline']) {
                        $t(21.5 + $hdrDx, 84.8 + $hdrDy, $s->tagline, 8.5, ['maxWidth' => 270, 'role' => 'header', 'group' => 'header']);
                    }
                    $line(20, 573.5, 74, self::GRAY, 'header');
                }
                $t(567.5 + $hdrDx, 45.7 + $hdrDy, $cfg['doc_title'], 8.5, ['bold' => true, 'align' => 'right', 'role' => 'header', 'group' => 'header']);
                $t(567.5 + $hdrDx, 65.5 + $hdrDy, 'Tgl. Cetak : '.NotaFormatter::dateSlash($printed), 8.5, ['align' => 'right', 'role' => 'header', 'group' => 'header']);
                if ($totalPages > 1) {
                    $t(567.5 + $hdrDx, 84.8 + $hdrDy, 'Hal. '.($pi + 1).'/'.$totalPages, 8.5, ['align' => 'right', 'role' => 'header', 'group' => 'header']);
                }

                // ---- Kepada ----
                $cust = $order->customer;
                $t(21.5, 104.2, 'Kepada', 9.2, ['bold' => true, 'group' => 'customer']);
                $t(103, 105.6, $order->due_at ? NotaFormatter::dateNota($order->due_at) : '', 10.0, ['group' => 'customer']);
                $t(22, 119.2, $cust?->name ?? '', 10.0, ['maxWidth' => 245, 'group' => 'customer']);
                $line(20, 269.45, 128.25, self::LIGHT, 'customer');
                if ($cfg['show_customer_address']) {
                    $addrCity = implode(', ', array_filter([$cust?->address, $cust?->city]));
                    $t(22, 139.35, $addrCity, 9.2, ['maxWidth' => 245, 'group' => 'customer']);
                    $t(22, 150.95, $cust?->province ?? '', 9.2, ['maxWidth' => 245, 'group' => 'customer']);
                } elseif ($order->contact_phone !== '') {
                    $t(22, 139.35, 'HP/WA: '.$order->contact_phone, 9.2, ['maxWidth' => 245, 'group' => 'customer']);
                }

                // ---- Info Order ----
                $t(319.7, 104.2, 'No. Order', 9.2, ['bold' => true, 'group' => 'order_info']);
                $t(393.9, 105.6, $order->order_no ?? '', 10.0, ['group' => 'order_info']);
                $t(319.7, 117.8, 'Tanggal', 9.2, ['bold' => true, 'group' => 'order_info']);
                $t(395.5, 119.1, NotaFormatter::dateNota($order->order_date), 10.0, ['group' => 'order_info']);
                $t(463, 119.1, NotaFormatter::timeNota($order->order_date), 10.0, ['group' => 'order_info']);
                $t(320, 131.2, 'Estimasi Selesai', 9.2, ['bold' => true, 'group' => 'order_info']);
                $t(395.5, 132.6, $order->due_at ? NotaFormatter::dateNota($order->due_at) : '', 10.0, ['group' => 'order_info']);
                $t(463, 132.6, NotaFormatter::timeNota($order->due_at), 10.0, ['group' => 'order_info']);
                $t(320, 144.7, 'Karyawan', 9.2, ['bold' => true, 'group' => 'order_info']);
                $t(395.5, 146.1, $order->creator_name ?: 'Designer', 10.0, ['maxWidth' => 175, 'group' => 'order_info']);

                // ---- Tabel Item ----
                $line(20, 573.5, 159.5, self::GRAY, 'table');
                foreach ([
                    [22.4, 'No.', 'left'],
                    [44.0, 'Nama Item', 'left'],
                    [168.0, 'Keterangan', 'left'],
                    [362.0, 'Jumlah', 'right'],
                    [432.0, 'Dimensi', 'right'],
                    [502.0, 'Harga', 'right'],
                    [571.5, 'Subtotal', 'right'],
                ] as [$hx, $hlabel, $halign]) {
                    $t($hx, 169.5, $hlabel, 9.0, ['bold' => true, 'align' => $halign, 'group' => 'table']);
                }
                $line(20, 573.5, 176.5, self::GRAY, 'table');
                $itemsTopY = 186.7;
                $tableBottomBaseY = 176.5;
            } else {
                // Halaman lanjutan: langsung ke urutan produk tanpa mengulang header
                $itemsTopY = 26.0;
                $tableBottomBaseY = 18.0;
            }

            $slice = $items->slice($start, $count)->values();
            $curY = $itemsTopY;
            foreach ($slice as $i => $it) {
                $y = $curY;
                $hasCode = trim((string) $it->product_code) !== '';
                $t(37.83, $y, (string) ($start + $i + 1), 9.5, ['align' => 'right', 'group' => 'table']);
                $t(44.0, $y, $hasCode ? $it->product_code : $it->product_name, $hasCode ? 8.8 : 9.5, ['maxWidth' => 118, 'group' => 'table']);
                $itemDesc = trim((string) $it->description) !== ''
                    ? $it->description
                    : (trim((string) $order->title) !== '' ? $order->title : '-');
                $t(168.0, $y, $itemDesc, 9.5, ['maxWidth' => 134, 'group' => 'table']);
                $t(362.0, $y, $it->qty.' '.$it->unit_label, 9.5, ['align' => 'right', 'maxWidth' => 52, 'group' => 'table']);
                $dim = $it->pricing_unit === 'm2'
                    ? NotaFormatter::meters($it->width_cm).'x'.NotaFormatter::meters($it->height_cm).' m'
                    : '-';
                $t(432.0, $y, $dim, 9.5, ['align' => 'right', 'maxWidth' => 64, 'group' => 'table']);
                $t(502.0, $y, NotaFormatter::money($it->unit_price), 9.5, ['align' => 'right', 'maxWidth' => 60, 'group' => 'table']);
                $t(571.5, $y, NotaFormatter::money($it->subtotal), 9.5, ['align' => 'right', 'maxWidth' => 64, 'group' => 'table']);
                if ($hasCode) {
                    $t(44.0, $y + $itemLine, $it->product_name, 9.5, ['maxWidth' => 118, 'group' => 'table']);
                }

                $rawNotes = trim((string) $it->notes);
                $noteLines = [];
                if ($rawNotes !== '') {
                    foreach (preg_split('/\r?\n/', $rawNotes) ?: [] as $nl) {
                        $nl = trim($nl);
                        if ($nl !== '') {
                            $noteLines[] = $nl;
                        }
                    }
                }
                foreach ($noteLines as $ni => $nl) {
                    $t(168.0, $y + $itemLine * ($ni + 1), $nl, 8.8, ['maxWidth' => count($noteLines) > 1 ? 395 : 134, 'group' => 'table']);
                }

                $extraLines = max(0, count($noteLines) - 1);
                $curY += $row + $extraLines * $itemLine;
            }
            $tableEndY = $curY - $row;

            if (! $isLast) {
                $t(567.5, $isPortrait ? 945 : 385, 'Bersambung ke halaman berikutnya...', 7, ['align' => 'right', 'group' => 'footer']);
            } else {
                // Rincian Total & Pembayaran rata ke bawah satu kolom (6 baris: Total Transaksi, Diskon, PPN, Grand Total, Uang Muka, Sisa/Kekurangan)
                $paidTotal = (int) $order->down_payment + (int) $order->cash_paid + (int) $order->noncash_paid;
                $summaryRows = [
                    ['Total Transaksi', NotaFormatter::money2($order->subtotal), false],
                    ['Diskon', NotaFormatter::money2($order->discount), false],
                    ['PPN', NotaFormatter::money2($order->tax), false],
                    ['Grand Total', NotaFormatter::money2($order->total), true],
                    ['Uang Muka', NotaFormatter::money2($paidTotal), false],
                    ['Sisa/Kekurangan', NotaFormatter::money2($due), true],
                ];

                $defaultL = $tableBottomBaseY + $row * $count + ($compact ? 7.0 : 10.0);
                $dynamicL = $count > 0 ? ($tableEndY + $itemLine + ($compact ? 11.0 : 14.0)) : $defaultL;
                $L = max($defaultL, $dynamicL);
                $y0 = $L + ($compact ? 11.5 : 13.0);
                $lineStep = $compact ? self::TOTAL_LINE_COMPACT : 11.0;
                $totSize = $compact ? 8.2 : 9.0;
                $line(20, 573.5, $L, self::GRAY, 'totals');

                $words = $cfg['show_terbilang'] ? self::wrapBold(NotaFormatter::terbilang((int) $order->total), $totSize * $fontScale, 330) : [];
                foreach ($words as $wi => $wline) {
                    $t(21.5, $y0 + $wi * 11, $wline, $totSize, ['bold' => true, 'group' => 'totals']);
                }

                foreach ($summaryRows as $si => [$slabel, $sv, $sbold]) {
                    $sy = $y0 + $lineStep * $si;
                    $t(375.0, $sy, $slabel, $totSize, ['bold' => $sbold, 'group' => 'totals']);
                    $t(463.0, $sy, ':', $totSize, ['bold' => $sbold, 'group' => 'totals']);
                    $t(571.5, $sy, $sv, $totSize, ['align' => 'right', 'bold' => $sbold, 'maxWidth' => 98, 'group' => 'totals']);
                }

                $digitalSignatures = [];
                if ($cfg['show_signatures']) {
                    $sigY = $y0 + max(count($words), 2) * 11 + ($compact ? 6 : 14);
                    $t(21.5, $sigY, $cfg['signature_left'], $totSize, ['group' => 'signatures']);
                    $t(145, $sigY, $cfg['signature_right'], $totSize, ['group' => 'signatures']);

                    if ($includeDigitalSig) {
                        $sigImgScale = (float) ($cfg['signature_scale'] ?? 1.0);
                        $sigOffX = (int) ($cfg['signature_offset_x_pt'] ?? 0);
                        $sigOffY = (int) ($cfg['signature_offset_y_pt'] ?? 0);
                        foreach (['left' => ['sig_left_img', 18.0], 'right' => ['sig_right_img', 140.0]] as $side => [$sKey, $baseX]) {
                            if (in_array($sKey, $hiddenElements, true)) {
                                continue;
                            }
                            $sUri = $inlineImages
                                ? $s->signatureDataUri($side)
                                : (string) ($s->signaturePublicUrl($side) ?? '');
                            if ($sUri === '') {
                                continue;
                            }
                            $sgx = (float) ($elemOffsets[$sKey]['x'] ?? $elemOffsets['signatures']['x'] ?? 0);
                            $sgy = (float) ($elemOffsets[$sKey]['y'] ?? $elemOffsets['signatures']['y'] ?? 0);
                            $digitalSignatures[] = [
                                'key' => $sKey,
                                'src' => $sUri,
                                'x' => $baseX + $dx + $sigOffX + $sgx,
                                'y' => ($sigY + 2.0) + $dy + $sigOffY + $sgy,
                                'w' => round(74.0 * $sigImgScale, 1),
                                'h' => round(26.0 * $sigImgScale, 1),
                            ];
                        }
                    }
                }
                if ($cfg['show_footer_notes']) {
                    $F = max($y0 + max(0, count($summaryRows) - 1) * $lineStep + 5.0, $L + 74);
                    $line(20, 569, $F, self::LIGHT, 'footer');
                    $t(21.5, $F + 9.5, $s->footer_note, 8.0, ['maxWidth' => 545, 'group' => 'footer']);
                    $t(21.5, $F + 19.5, $s->thanks_note, 8.0, ['maxWidth' => 545, 'group' => 'footer']);
                }
            }

            foreach ($cfg['custom_texts'] ?? [] as $ct) {
                if (($ct['target'] ?? 'nota') !== 'nota' || empty($ct['id'])) {
                    continue;
                }
                $field = (string) ($ct['field'] ?? 'custom');
                $resolved = $field === 'custom'
                    ? (string) ($ct['text'] ?? '')
                    : self::resolveCustomField($field, $order, $s, $due);
                if ($resolved !== '') {
                    $t((float) ($ct['x'] ?? 40), (float) ($ct['y'] ?? 40), $resolved, (float) ($ct['size'] ?? 8.5), [
                        'bold' => (bool) ($ct['bold'] ?? false),
                        'key' => (string) $ct['id'],
                        'group' => 'custom',
                    ]);
                }
            }

            $logoGx = (float) ($elemOffsets['logo']['x'] ?? 0);
            $logoGy = (float) ($elemOffsets['logo']['y'] ?? 0);
            $pages[] = [
                'texts' => $texts,
                'lines' => $lines,
                'logo' => ['x' => 22.0 + $dx + $logoDx + $logoGx, 'y' => 21.0 + $dy + $logoDy + $logoGy, 'w' => 54.0, 'h' => 48.0],
                'show_logo' => $isFirst && $cfg['show_header_kop'] && $cfg['show_logo'] && ! in_array('logo', $hiddenElements, true),
                'signatures' => $isLast ? ($digitalSignatures ?? []) : [],
                'watermark' => $watermark,
            ];
            $start += $count;
        }

        return $pages;
    }

    private static function resolveCustomField(string $field, Order $order, Setting $s, int $due): string
    {
        $cust = $order->customer;

        return match ($field) {
            'order_no' => (string) ($order->order_no ?? ''),
            'order_date' => NotaFormatter::dateNota($order->order_date),
            'due_at' => $order->due_at ? NotaFormatter::dateNota($order->due_at) : '-',
            'customer_name' => (string) ($cust?->name ?? ''),
            'customer_phone' => (string) ($order->contact_phone ?: ($cust?->phone ?? '')),
            'customer_address' => implode(', ', array_filter([$cust?->address, $cust?->city, $cust?->province])),
            'title' => (string) ($order->title ?? ''),
            'creator_name' => (string) ($order->creator_name ?: 'Designer'),
            'total' => NotaFormatter::rupiah($order->total),
            'due' => NotaFormatter::rupiah($due),
            'business_name' => (string) ($s->business_name ?? ''),
            'business_phone' => (string) ($s->phone ?? ''),
            default => '',
        };
    }
}
