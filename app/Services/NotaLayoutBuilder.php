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

    private const ROW = 27.0;

    private const LINE = 13.5;

    private const ROW_COMPACT = 21.0;

    private const LINE_COMPACT = 10.0;

    private const TOTAL_LINE_COMPACT = 12.0;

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

            $t = static function (float $x, float $y, ?string $text, float $size = 8.5, array $opts = []) use (&$texts): void {
                if ($text !== null && $text !== '') {
                    $texts[] = array_merge([
                        'x' => $x,
                        'y' => $y,
                        'text' => $text,
                        'size' => $size,
                        'bold' => false,
                        'align' => 'left',
                        'maxWidth' => null,
                    ], $opts);
                }
            };

            $line = static function (float $x1, float $x2, float $y, string $color = self::GRAY) use (&$lines): void {
                $lines[] = ['x1' => $x1, 'x2' => $x2, 'y' => $y, 'color' => $color];
            };

            $isLast = $pi === $totalPages - 1;
            $compact = $isLast && $count > self::NORMAL_LAST_PAGE_ITEMS;
            $row = $compact ? self::ROW_COMPACT : self::ROW;
            $itemLine = $compact ? self::LINE_COMPACT : self::LINE;

            // ---- Kop ----
            $t(120.5, 30.9, $s->business_name, 12, ['bold' => true, 'maxWidth' => 410]);
            $t(120.5, 45.7, $s->address, 8.5, ['maxWidth' => 410]);
            $contact = implode(' - ', array_filter([$s->phone, $s->email]));
            $t(120.5, 54.85, 'Tlp/Email : '.$contact, 8.5, ['maxWidth' => 440]);
            $t(21.5, 84.8, $s->tagline, 7, ['maxWidth' => 270]);
            $t(567.5, 45.7, 'Faktur', 8.5, ['bold' => true, 'align' => 'right']);
            $t(567.5, 68.2, 'Tgl. Cetak : '.NotaFormatter::dateSlash($printed), 8.5, ['align' => 'right']);
            if ($totalPages > 1) {
                $t(567.5, 84.8, 'Hal. '.($pi + 1).'/'.$totalPages, 7, ['align' => 'right']);
            }
            $line(20, 573.5, 74);

            // ---- Kepada ----
            $cust = $order->customer;
            $t(21.5, 104.2, 'Kepada', 8.5, ['bold' => true]);
            $t(103, 105.6, $order->due_at ? NotaFormatter::dateNota($order->due_at) : '', 10);
            $t(22, 119.2, $cust?->name ?? '', 10, ['maxWidth' => 245]);
            $line(20, 269.45, 128.25, self::LIGHT);
            $addrCity = implode(', ', array_filter([$cust?->address, $cust?->city]));
            $t(22, 139.35, $addrCity, 10, ['maxWidth' => 245]);
            $t(22, 150.95, $cust?->province ?? '', 10, ['maxWidth' => 245]);

            // ---- Info Order ----
            $t(319.7, 104.2, 'No. Order', 8.5, ['bold' => true]);
            $t(393.9, 105.6, $order->order_no ?? '', 10);
            $t(319.7, 117.8, 'Tanggal', 8.5, ['bold' => true]);
            $t(395.5, 119.1, NotaFormatter::dateNota($order->order_date), 10);
            $t(463, 119.1, NotaFormatter::timeNota($order->order_date), 10);
            $t(320, 131.2, 'Estimasi Selesai', 8.5, ['bold' => true]);
            $t(395.5, 132.6, $order->due_at ? NotaFormatter::dateNota($order->due_at) : '', 10);
            $t(463, 132.6, NotaFormatter::timeNota($order->due_at), 10);
            $t(320, 144.7, 'Karyawan', 8.5, ['bold' => true]);
            $t(395.5, 146.1, $order->creator_name ?: 'Designer', 10, ['maxWidth' => 175]);

            // ---- Tabel Item ----
            $line(20, 573.5, 159.5);
            foreach ([
                [22.4, 'No.'], [44.0, 'Item Pesanan'], [148.0, 'Nama Pesanan'], [244.85, 'Jml & Dimensi'], [345.9, 'Harga'],
                [392.6, 'Jasa Desain'], [466.35, 'Lain2'], [519.65, 'Subtotal'],
            ] as [$hx, $hlabel]) {
                $t($hx, 169.2, $hlabel);
            }
            $line(20, 573.5, 176.5);

            $slice = $items->slice($start, $count)->values();
            foreach ($slice as $i => $it) {
                $y = 186.7 + $row * $i;
                $t(37.83, $y, (string) ($start + $i + 1), 8.5, ['align' => 'right']);
                $t(44.5, $y, $it->product_code, 8.5, ['maxWidth' => 100]);
                $itemDesc = trim((string) $it->description) !== ''
                    ? $it->description
                    : (trim((string) $order->title) !== '' ? $order->title : '-');
                $t(148, $y, $itemDesc, 8.5, ['maxWidth' => 104]);
                $t(265.48, $y, (string) $it->qty, 8.5, ['align' => 'right']);
                $dim = $it->pricing_unit === 'm2'
                    ? NotaFormatter::meters($it->width_cm).'x'.NotaFormatter::meters($it->height_cm).' '.$it->unit_label
                    : $it->unit_label;
                $t(269.5, $y, $dim, 8.5, ['maxWidth' => 74]);
                $t(382.48, $y, NotaFormatter::money($it->unit_price), 8.5, ['align' => 'right']);
                $t(445.48, $y, NotaFormatter::money2($it->design_fee), 8.5, ['align' => 'right']);
                $t(503.98, $y, NotaFormatter::money($it->other_fee), 8.5, ['align' => 'right']);
                $t(571.48, $y, NotaFormatter::money($it->subtotal), 8.5, ['align' => 'right']);
                $t(44.5, $y + $itemLine, $it->product_name, 8.5, ['maxWidth' => 100]);
                $t(148, $y + $itemLine, $it->notes ?: '-', 8.5, ['maxWidth' => 108]);
            }

            if (! $isLast) {
                $t(567.5, 385, 'Bersambung ke halaman berikutnya...', 7, ['align' => 'right']);
            } elseif ($compact) {
                $L = 176.5 + $row * $count + 5;
                $y0 = $L + 11;
                $line(20, 573.5, $L);

                $words = self::wrapBold(NotaFormatter::terbilang((int) $order->total), 8.5, 270);
                foreach ($words as $wi => $wline) {
                    $t(21.5, $y0 + $wi * 10.5, $wline, 8.5, ['bold' => true]);
                }

                $mid = [
                    ['Total Transaksi', $order->subtotal],
                    ['Diskon', $order->discount],
                    ['PPN', $order->tax],
                    ['Biaya Lain', $order->other_cost],
                    ['Total', $order->total],
                ];
                foreach ($mid as $mi => [$mlabel, $mv]) {
                    $t(300.5, $y0 + self::TOTAL_LINE_COMPACT * $mi, $mlabel);
                    $t(423, $y0 + self::TOTAL_LINE_COMPACT * $mi, NotaFormatter::money2($mv), 8.5, ['align' => 'right']);
                }

                $right = [
                    ['Uang Muka', NotaFormatter::money2($order->down_payment)],
                    ['Tunai', NotaFormatter::money2($order->cash_paid)],
                    ['Non Tunai', NotaFormatter::money2($order->noncash_paid)],
                    ['Ref', $order->payment_ref],
                    ['Sisa/Kekurangan', NotaFormatter::money2($due)],
                ];
                foreach ($right as $ri => [$rlabel, $rv]) {
                    $t(440, $y0 + self::TOTAL_LINE_COMPACT * $ri, $rlabel);
                    $t(571.5, $y0 + self::TOTAL_LINE_COMPACT * $ri, $rv, 8.5, ['align' => 'right', 'maxWidth' => 80]);
                }

                $sigY = $y0 + max(count($words), 2) * 10.5 + 4;
                $t(21.5, $sigY, 'Petugas');
                $t(134, $sigY - 1.65, 'Penerima');
                $F = $L + 72;
                $line(20, 569, $F, self::LIGHT);
                $t(21.5, $F + 9.5, $s->footer_note, 8.5, ['maxWidth' => 545]);
                $t(21.5, $F + 20, $s->thanks_note, 8.5, ['maxWidth' => 545]);
            } else {
                $L = 176.5 + self::ROW * $count + 7;
                $y0 = $L + 12.2;
                $line(20, 573.5, $L);

                $words = self::wrapBold(NotaFormatter::terbilang((int) $order->total), 8.5, 270);
                foreach ($words as $wi => $wline) {
                    $t(21.5, $y0 + $wi * 10.5, $wline, 8.5, ['bold' => true]);
                }

                $mid = [
                    ['Total Transaksi', $order->subtotal],
                    ['Diskon', $order->discount],
                    ['PPN', $order->tax],
                    ['Biaya Lain', $order->other_cost],
                    ['Total', $order->total],
                ];
                foreach ($mid as $mi => [$mlabel, $mv]) {
                    $t(300.5, $y0 + self::LINE * $mi, $mlabel);
                    $t(423, $y0 + self::LINE * $mi, NotaFormatter::money2($mv), 8.5, ['align' => 'right']);
                }

                $right = [
                    ['Uang Muka', NotaFormatter::money2($order->down_payment)],
                    ['Tunai', NotaFormatter::money2($order->cash_paid)],
                    ['Non Tunai', NotaFormatter::money2($order->noncash_paid)],
                    ['Ref', $order->payment_ref],
                    ['Sisa/Kekurangan', NotaFormatter::money2($due)],
                ];
                foreach ($right as $ri => [$rlabel, $rv]) {
                    $t(440, $y0 + self::LINE * $ri, $rlabel);
                    $t(571.5, $y0 + self::LINE * $ri, $rv, 8.5, ['align' => 'right', 'maxWidth' => 80]);
                }

                $t(21.5, $L + 72.35, 'Petugas');
                $t(134, $L + 70.7, 'Penerima');
                $line(20, 569, $L + 109.5, self::LIGHT);
                $t(21.5, $L + 118.2, $s->footer_note, 8.5, ['maxWidth' => 545]);
                $t(21.5, $L + 130.2, $s->thanks_note, 8.5, ['maxWidth' => 545]);
            }

            $pages[] = [
                'texts' => $texts,
                'lines' => $lines,
                'logo' => ['x' => 20.0, 'y' => 20.0, 'w' => 99.0, 'h' => 54.0],
                'watermark' => $watermark,
            ];
            $start += $count;
        }

        return $pages;
    }
}
