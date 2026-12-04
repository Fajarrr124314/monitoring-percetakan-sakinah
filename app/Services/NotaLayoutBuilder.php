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

    public const NORMAL_LAST_PAGE_ITEMS = 2;

    private const GRAY = '#808080';

    private const LIGHT = '#c0c0c0';

    private const ROW = 27.5;

    private const LINE = 13.5;

    private const ROW_COMPACT = 23.5;

    private const LINE_COMPACT = 11.5;

    private const TOTAL_LINE_COMPACT = 12.5;

    private const BOLD_WIDTHS = [
        'A' => 722, 'B' => 722, 'C' => 722, 'D' => 722, 'E' => 667, 'F' => 611, 'G' => 778, 'H' => 722,
        'I' => 278, 'J' => 556, 'K' => 722, 'L' => 611, 'M' => 833, 'N' => 722, 'O' => 778, 'P' => 667,
        'Q' => 778, 'R' => 722, 'S' => 667, 'T' => 611, 'U' => 722, 'V' => 667, 'W' => 944, 'X' => 667,
        'Y' => 667, 'Z' => 611, ' ' => 278,
    ];

    /** @return int[] */
    public static function paginate(int $count): array
    {
        if ($count <= self::MAX_ITEMS_PER_PAGE) {
            return [$count];
        }
        $pages = (int) ceil($count / self::MAX_ITEMS_PER_PAGE);
        $sizes = [];
        for ($i = 0; $i < $pages; $i++) {
            $sizes[] = min(self::MAX_ITEMS_PER_PAGE, $count - $i * self::MAX_ITEMS_PER_PAGE);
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
     * @return array<int, array{texts: array, lines: array, logo: array{x:float,y:float,w:float,h:float}, watermark: ?string}>
     */
    public function build(Order $order, ?Setting $settings = null, ?Carbon $printedAt = null): array
    {
        $order->loadMissing(['customer', 'items']);
        $s = $settings ?? Setting::current();
        $cfg = $s->notaConfig();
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
        $sizes = self::paginate($items->count());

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
                    if (in_array($key, $hiddenElements, true)) {
                        return;
                    }
                    if (isset($textOverrides[$key]) && $textOverrides[$key] !== '') {
                        $text = $textOverrides[$key];
                    }
                    $gx = (float) ($elemOffsets[$key]['x'] ?? $elemOffsets[$grp]['x'] ?? 0);
                    $gy = (float) ($elemOffsets[$key]['y'] ?? $elemOffsets[$grp]['y'] ?? 0);
                    $minPrintSize = max(8.8, $size);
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
                if (in_array($key, $hiddenElements, true)) {
                    return;
                }
                $gx = (float) ($elemOffsets[$key]['x'] ?? $elemOffsets[$group]['x'] ?? 0);
                $gy = (float) ($elemOffsets[$key]['y'] ?? $elemOffsets[$group]['y'] ?? 0);
                $lines[] = ['x1' => $x1 + $dx + $gx, 'x2' => $x2 + $dx + $gx, 'y' => $y + $dy + $gy, 'color' => $color, 'group' => $group, 'key' => $key];
            };

            $isLast = $pi === $totalPages - 1;
            $compact = $isLast && $count > self::NORMAL_LAST_PAGE_ITEMS;
            $row = $compact ? self::ROW_COMPACT : self::ROW;
            $itemLine = $compact ? self::LINE_COMPACT : self::LINE;

            // ---- Kop ----
            if ($cfg['show_header_kop']) {
                $t(120.5 + $hdrDx, 30.9 + $hdrDy, $s->business_name, 13.0, ['bold' => true, 'maxWidth' => 410, 'role' => 'header', 'group' => 'header']);
                $t(120.5 + $hdrDx, 45.7 + $hdrDy, $s->address, 9.2, ['maxWidth' => 410, 'role' => 'header', 'group' => 'header']);
                $contact = implode(' - ', array_filter([$s->phone, $s->email]));
                $t(120.5 + $hdrDx, 55.8 + $hdrDy, 'Tlp/Email : '.$contact, 9.2, ['maxWidth' => 440, 'role' => 'header', 'group' => 'header']);
                if ($cfg['show_tagline']) {
                    $t(21.5 + $hdrDx, 84.8 + $hdrDy, $s->tagline, 8.8, ['maxWidth' => 270, 'role' => 'header', 'group' => 'header']);
                }
                $line(20, 573.5, 74, self::GRAY, 'header');
            }
            $t(567.5 + $hdrDx, 45.7 + $hdrDy, $cfg['doc_title'], 10.0, ['bold' => true, 'align' => 'right', 'role' => 'header', 'group' => 'header']);
            $t(567.5 + $hdrDx, 68.2 + $hdrDy, 'Tgl. Cetak : '.NotaFormatter::dateSlash($printed), 9.0, ['align' => 'right', 'role' => 'header', 'group' => 'header']);
            if ($totalPages > 1) {
                $t(567.5 + $hdrDx, 84.8 + $hdrDy, 'Hal. '.($pi + 1).'/'.$totalPages, 8.8, ['align' => 'right', 'role' => 'header', 'group' => 'header']);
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
                $t($hx, 169.2, $hlabel, 9.2, ['bold' => true, 'align' => $halign, 'group' => 'table']);
            }
            $line(20, 573.5, 176.5, self::GRAY, 'table');

            $slice = $items->slice($start, $count)->values();
            foreach ($slice as $i => $it) {
                $y = 186.7 + $row * $i;
                $t(37.83, $y, (string) ($start + $i + 1), 9.5, ['align' => 'right', 'group' => 'table']);
                $t(44.0, $y, $it->product_name, 9.5, ['maxWidth' => 118, 'group' => 'table']);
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
                $t(44.0, $y + $itemLine, $it->product_code, 8.8, ['maxWidth' => 118, 'group' => 'table']);
                $t(168.0, $y + $itemLine, $it->notes ?: '-', 8.8, ['maxWidth' => 134, 'group' => 'table']);
            }

            if (! $isLast) {
                $t(567.5, 385, 'Bersambung ke halaman berikutnya...', 7, ['align' => 'right', 'group' => 'footer']);
            } elseif ($compact) {
                $L = 176.5 + $row * $count + 5;
                $y0 = $L + 11;
                $line(20, 573.5, $L, self::GRAY, 'totals');

                $words = $cfg['show_terbilang'] ? self::wrapBold(NotaFormatter::terbilang((int) $order->total), 8.2 * $fontScale, 270) : [];
                foreach ($words as $wi => $wline) {
                    $t(21.5, $y0 + $wi * 11, $wline, 8.2, ['bold' => true, 'group' => 'totals']);
                }

                $mid = [
                    ['Total Transaksi', $order->subtotal],
                    ['Diskon', $order->discount],
                    ['PPN', $order->tax],
                    ['Biaya Lain', $order->other_cost],
                    ['Total', $order->total],
                ];
                foreach ($mid as $mi => [$mlabel, $mv]) {
                    $t(300.5, $y0 + self::TOTAL_LINE_COMPACT * $mi, $mlabel, 8.2, ['group' => 'totals']);
                    $t(423, $y0 + self::TOTAL_LINE_COMPACT * $mi, NotaFormatter::money2($mv), 8.2, ['align' => 'right', 'group' => 'totals']);
                }

                $right = [
                    ['Uang Muka', NotaFormatter::money2($order->down_payment)],
                    ['Tunai', NotaFormatter::money2($order->cash_paid)],
                    ['Non Tunai', NotaFormatter::money2($order->noncash_paid)],
                    ['Ref', $order->payment_ref],
                    ['Sisa/Kekurangan', NotaFormatter::money2($due)],
                ];
                foreach ($right as $ri => [$rlabel, $rv]) {
                    $t(440, $y0 + self::TOTAL_LINE_COMPACT * $ri, $rlabel, 8.2, ['group' => 'totals']);
                    $t(571.5, $y0 + self::TOTAL_LINE_COMPACT * $ri, $rv, 8.2, ['align' => 'right', 'maxWidth' => 80, 'group' => 'totals']);
                }

                if ($cfg['show_signatures']) {
                    $sigY = $y0 + max(count($words), 2) * 11 + 4;
                    $t(21.5, $sigY, $cfg['signature_left'], 8.2, ['group' => 'signatures']);
                    $t(134, $sigY - 1.65, $cfg['signature_right'], 8.2, ['group' => 'signatures']);
                }
                if ($cfg['show_footer_notes']) {
                    $F = $L + 74;
                    $line(20, 569, $F, self::LIGHT, 'footer');
                    $t(21.5, $F + 9.5, $s->footer_note, 8.0, ['maxWidth' => 545, 'group' => 'footer']);
                    $t(21.5, $F + 20.5, $s->thanks_note, 8.0, ['maxWidth' => 545, 'group' => 'footer']);
                }
            } else {
                $L = 176.5 + self::ROW * $count + 7;
                $y0 = $L + 12.2;
                $line(20, 573.5, $L, self::GRAY, 'totals');

                $words = $cfg['show_terbilang'] ? self::wrapBold(NotaFormatter::terbilang((int) $order->total), 9.0 * $fontScale, 270) : [];
                foreach ($words as $wi => $wline) {
                    $t(21.5, $y0 + $wi * 11, $wline, 9.0, ['bold' => true, 'group' => 'totals']);
                }

                $mid = [
                    ['Total Transaksi', $order->subtotal],
                    ['Diskon', $order->discount],
                    ['PPN', $order->tax],
                    ['Biaya Lain', $order->other_cost],
                    ['Total', $order->total],
                ];
                foreach ($mid as $mi => [$mlabel, $mv]) {
                    $t(300.5, $y0 + self::LINE * $mi, $mlabel, 9.2, ['group' => 'totals']);
                    $t(423, $y0 + self::LINE * $mi, NotaFormatter::money2($mv), 9.2, ['align' => 'right', 'group' => 'totals']);
                }

                $right = [
                    ['Uang Muka', NotaFormatter::money2($order->down_payment)],
                    ['Tunai', NotaFormatter::money2($order->cash_paid)],
                    ['Non Tunai', NotaFormatter::money2($order->noncash_paid)],
                    ['Ref', $order->payment_ref],
                    ['Sisa/Kekurangan', NotaFormatter::money2($due)],
                ];
                foreach ($right as $ri => [$rlabel, $rv]) {
                    $t(440, $y0 + self::LINE * $ri, $rlabel, 9.2, ['group' => 'totals']);
                    $t(571.5, $y0 + self::LINE * $ri, $rv, 9.2, ['align' => 'right', 'maxWidth' => 80, 'group' => 'totals']);
                }

                if ($cfg['show_signatures']) {
                    $t(21.5, $L + 72.35, $cfg['signature_left'], 9.2, ['group' => 'signatures']);
                    $t(134, $L + 70.7, $cfg['signature_right'], 9.2, ['group' => 'signatures']);
                }
                if ($cfg['show_footer_notes']) {
                    $line(20, 569, $L + 109.5, self::LIGHT, 'footer');
                    $t(21.5, $L + 118.2, $s->footer_note, 8.8, ['maxWidth' => 545, 'group' => 'footer']);
                    $t(21.5, $L + 130.2, $s->thanks_note, 8.8, ['maxWidth' => 545, 'group' => 'footer']);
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
                'logo' => ['x' => 20.0 + $dx + $logoDx + $logoGx, 'y' => 20.0 + $dy + $logoDy + $logoGy, 'w' => 99.0, 'h' => 54.0],
                'show_logo' => $cfg['show_header_kop'] && $cfg['show_logo'] && ! in_array('logo', $hiddenElements, true),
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
