<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Formatter RAW ESC/P khusus printer dot-matrix Epson LX-310 (9-pin)
 * pada kertas continuous form 9.5 x 11" (66 baris @ 6 LPI) atau 9.5 x 5.5" (33 baris).
 *
 * Menggunakan 10 CPI Pica (80 kolom per baris) dan murni ASCII 7-bit agar huruf & garis
 * tercetak tegas, lega, dan tidak rapet menggunakan font internal chip printer, tanpa rasterisasi browser.
 */
class EscpRawPrinter
{
    public const COLS = 80;

    // Kode ESC/P standar Epson LX-310
    private const ESC = "\x1B";

    private const INIT = "\x1B\x40";        // ESC @ : Reset printer ke default pabrik

    private const CHAR_TABLE_STD = "\x1B\x74\x00"; // ESC t 0 : Character table standar PC437

    private const LPI_6 = "\x1B\x32";       // ESC 2 : 6 lines per inch (1/6 inci)

    private const CPI_10 = "\x1B\x50";      // ESC P : Pica 10 CPI (80 kolom di 8 inci, lega & tidak rapet)

    private const DRAFT = "\x1B\x78\x00";   // Draft quality (1x ketuk tajam & cepat di NCR)

    private const NLQ_SANS = "\x1B\x78\x01\x1B\x6B\x01"; // Near Letter Quality + font Sans Serif (bersih & tegas seperti nota offline)

    private const BOLD_ON = "\x1B\x45";

    private const BOLD_OFF = "\x1B\x46";

    private const FF = "\x0C";              // Form Feed ke batas sobek berikutnya

    private const CRLF = "\r\n";

    /**
     * Menghasilkan stream ESC/P mentah dan versi teks pratinjau untuk Nota / Faktur.
     *
     * @return array{raw: string, base64: string, preview: string, printer: string, paper: string, quality: string}
     */
    public function formatNota(
        Order $order,
        ?Setting $settings = null,
        ?Carbon $printedAt = null,
        ?bool $withSignatures = null,
    ): array {
        $order->loadMissing(['customer', 'items']);
        $s = $settings ?? Setting::current();
        $cfg = $s->notaConfig();
        $printed = $printedAt ?? now('Asia/Jakarta');

        $paper = $cfg['dotmatrix_paper'] ?? '9.5x11';
        $quality = $cfg['dotmatrix_quality'] ?? 'nlq';
        $printer = $cfg['dotmatrix_printer_name'] ?? 'EPSON LX-310';

        // Halaman 1 ada kop & info order: 9.5x5.5 muat 5 item, 9.5x11 muat 16 item.
        // Halaman lanjutan tanpa kop: muat lebih banyak (10 item untuk 9.5x5.5, 24 item untuk 9.5x11).
        $firstPageLimit = $paper === '9.5x5.5' ? 5 : 16;
        $contPageLimit = $paper === '9.5x5.5' ? 10 : 24;
        $items = $order->items->values();
        $chunks = collect();
        if ($items->count() === 0) {
            $chunks->push(collect());
        } else {
            $chunks->push($items->slice(0, $firstPageLimit)->values());
            $offset = $firstPageLimit;
            while ($offset < $items->count()) {
                $chunks->push($items->slice($offset, $contPageLimit)->values());
                $offset += $contPageLimit;
            }
        }
        $totalPages = $chunks->count();

        $due = (int) $order->total - (int) $order->down_payment - (int) $order->cash_paid - (int) $order->noncash_paid;
        $cust = $order->customer;
        $docTitle = strtoupper($cfg['doc_title'] ?: 'FAKTUR');

        $rawPages = [];
        $previewPages = [];

        $logoPreview = null;
        $rowOffset = 0;
        foreach ($chunks as $pi => $chunk) {
            $rawLines = [];
            $prvLines = [];

            $emit = static function (string $plain, ?string $escp = null) use (&$rawLines, &$prvLines): void {
                $prvLines[] = $plain;
                $rawLines[] = $escp ?? $plain;
            };

            $isFirst = $pi === 0;
            if ($isFirst) {
                // ---- KOP USAHA & LOGO KIRI SEJAJAR (hanya halaman pertama) ----
                $biz = $this->ascii($s->business_name);
                $rightTitle = $docTitle.($totalPages > 1 ? ' (Hal. '.($pi + 1).'/'.$totalPages.')' : '');
                $showLogo = $cfg['show_header_kop'] && ($cfg['show_logo'] ?? true) && ! in_array('logo', $cfg['hidden_elements'] ?? [], true);
                // 40 px tinggi @ 72 DPI = 0.556" (5 band x 8 pin); lebar dihitung di 60 DPI agar 1:1 anti-gepeng
                $logoData = $showLogo ? $this->buildEscpLogoData($s, 40) : ['bands' => [], 'cols' => 0, 'preview_data_uri' => null];

                if ($logoData['bands'] !== []) {
                    $logoPreview = $logoData['preview_data_uri'];
                    $padCols = $logoData['cols'] + 2;
                    $kopWidth = max(40, self::COLS - $padCols);

                    $addrWrapped = $cfg['show_header_kop'] ? $this->wrapText($this->ascii($s->address), max(20, $kopWidth - 24)) : [];
                    $addrLine = $addrWrapped[0] ?? '';
                    $contact = implode(' - ', array_filter([$s->phone, $s->email]));
                    $contactWrapped = ($cfg['show_header_kop'] && $contact !== '') ? $this->wrapText($contact, $kopWidth) : [];

                    // Cetak teks pada band 0, 2, 4 (jarak 16/72" agar tidak dempet vertikal), lalu sisa info di bawahnya
                    $kopByBand = [
                        0 => [$this->lr($biz, $rightTitle, $kopWidth), true],
                        2 => [$this->lr($addrLine, 'Tgl. Cetak : '.NotaFormatter::dateSlash($printed), $kopWidth), false],
                        4 => [$contactWrapped[0] ?? '', false],
                    ];

                    $rows = max(count($logoData['bands']), 5);
                    $rawKop = [];
                    for ($ki = 0; $ki < $rows; $ki++) {
                        $band = $logoData['bands'][$ki] ?? null;
                        [$txt, $isBold] = $kopByBand[$ki] ?? ['', false];
                        if ($txt !== '') {
                            $prvLines[] = str_repeat(' ', $padCols).$txt;
                        }
                        if ($band !== null) {
                            $lineRaw = $txt !== ''
                                ? $band.'  '.($isBold ? self::BOLD_ON.$txt.self::BOLD_OFF : $txt)
                                : $band;
                            $rawKop[] = $lineRaw;
                        } elseif ($txt !== '') {
                            $rawKop[] = str_repeat(' ', $padCols).($isBold ? self::BOLD_ON.$txt.self::BOLD_OFF : $txt);
                        }
                    }
                    // ESC 3 24 (24/216" = 8/72"): strip logo menyatu sempurna tanpa garis putih, lalu ESC 2 (6 LPI)
                    $rawLines[] = "\x1B\x33\x18".implode(self::CRLF, $rawKop).self::CRLF."\x1B\x32";

                    // Baris lanjutan kontak (email) atau tagline di bawah logo memakai lebar penuh 80 kolom
                    for ($ci = 1; $ci < count($contactWrapped); $ci++) {
                        $emit(str_repeat(' ', $padCols).$contactWrapped[$ci]);
                    }
                    if ($cfg['show_header_kop'] && ($cfg['show_tagline'] ?? true) && trim((string) $s->tagline) !== '') {
                        $emit($this->cut($this->ascii($s->tagline), self::COLS));
                    }
                } else {
                    $emit(
                        $this->lr($biz, $rightTitle),
                        self::BOLD_ON.$this->lr($biz, $rightTitle).self::BOLD_OFF
                    );
                    if ($cfg['show_header_kop']) {
                        if (trim((string) $s->address) !== '') {
                            $emit($this->lr($this->cut($this->ascii($s->address), 54), 'Tgl. Cetak : '.NotaFormatter::dateSlash($printed)));
                        } else {
                            $emit($this->lr('', 'Tgl. Cetak : '.NotaFormatter::dateSlash($printed)));
                        }
                        $contact = implode(' - ', array_filter([$s->phone, $s->email]));
                        if ($contact !== '') {
                            foreach ($this->wrapText('Tlp/Email : '.$contact, self::COLS) as $cl) {
                                $emit($cl);
                            }
                        }
                    }
                }
                $emit(str_repeat('=', self::COLS));

                // ---- INFO PELANGGAN & ORDER ----
                $left1 = 'Kepada   : '.$this->ascii($cust?->name ?? '-');
                $right1 = 'No. Order : '.$this->ascii($order->order_no ?? '-');
                $emit($this->col2($left1, $right1, 42));

                $addrCity = implode(', ', array_filter([$cust?->address, $cust?->city, $cust?->province]));
                $left2 = $cfg['show_customer_address'] && $addrCity !== ''
                    ? 'Alamat   : '.$this->ascii($addrCity)
                    : ($order->contact_phone !== '' ? 'HP/WA    : '.$this->ascii($order->contact_phone) : '');
                $right2 = 'Tanggal   : '.NotaFormatter::dateNota($order->order_date).' '.NotaFormatter::timeNota($order->order_date);
                $emit($this->col2($left2, $right2, 42));

                $dueStr = $order->due_at
                    ? NotaFormatter::dateNota($order->due_at).' '.NotaFormatter::timeNota($order->due_at)
                    : '-';
                $left3 = ($cfg['show_customer_address'] && $order->contact_phone !== '')
                    ? 'HP/WA    : '.$this->ascii($order->contact_phone)
                    : '';
                $right3 = 'Estimasi  : '.$dueStr;
                $emit($this->col2($left3, $right3, 42));

                $left4 = '';
                $right4 = 'Karyawan  : '.$this->ascii($order->creator_name ?: 'Designer');
                $emit($this->col2($left4, $right4, 42));

                // ---- HEADER TABEL ITEM (80 kolom / 10 CPI) ----
                $emit(str_repeat('-', self::COLS));
                $hdr = $this->notaRow('No', 'Nama Item', 'Keterangan', 'Jumlah', 'Dimensi', 'Harga', 'Subtotal');
                $emit($hdr, self::BOLD_ON.$hdr.self::BOLD_OFF);
                $emit(str_repeat('-', self::COLS));
            }

            // ---- BARIS ITEM ----
            foreach ($chunk->values() as $idx => $it) {
                $no = (string) ($rowOffset + $idx + 1);
                $hasCode = trim((string) $it->product_code) !== '';
                $nama = [];
                if ($hasCode) {
                    $nama[] = $this->cut($this->ascii($it->product_code), 16);
                }
                foreach ($this->wrapText($this->ascii($it->product_name), 16) as $nl) {
                    $nama[] = $nl;
                }
                $descRaw = trim((string) $it->description) !== ''
                    ? (string) $it->description
                    : (trim((string) $order->title) !== '' ? (string) $order->title : '-');
                $ketLines = $this->wrapText($this->ascii($descRaw), 19);
                $noteLines = [];
                if (trim((string) $it->notes) !== '') {
                    foreach (preg_split('/\r?\n/', trim((string) $it->notes)) ?: [] as $rawLine) {
                        $cleanLine = $this->ascii($rawLine);
                        if ($cleanLine === '') {
                            continue;
                        }
                        foreach ($this->wrapText($cleanLine, 58) as $nl) {
                            $noteLines[] = $nl;
                        }
                    }
                }

                $dim = $it->pricing_unit === 'm2'
                    ? NotaFormatter::meters($it->width_cm).'x'.NotaFormatter::meters($it->height_cm).'m'
                    : '-';
                $jml = $it->qty.' '.$this->ascii($it->unit_label);
                $hrg = NotaFormatter::money($it->unit_price);
                $sub = NotaFormatter::money($it->subtotal);

                $baseLines = max(count($nama), count($ketLines));
                for ($li = 0; $li < $baseLines; $li++) {
                    $emit($this->notaRow(
                        $li === 0 ? $no : '',
                        $nama[$li] ?? '',
                        $ketLines[$li] ?? '',
                        $li === 0 ? $jml : '',
                        $li === 0 ? $dim : '',
                        $li === 0 ? $hrg : '',
                        $li === 0 ? $sub : ''
                    ));
                }
                // Rincian multi-baris (mis. daftar nama KEMEJA 1..12) dicetak rapi sejajar kolom Keterangan tanpa terpotong
                foreach ($noteLines as $nl) {
                    $emit(str_repeat(' ', 19).$nl);
                }
            }

            $emit(str_repeat('-', self::COLS));

            // ---- BLOK TOTAL & TANDA TANGAN ----
            $isLast = $pi === $totalPages - 1;
            if (! $isLast) {
                $emit($this->lr('', 'Bersambung ke halaman berikutnya...'));
            } else {
                $terbilangLines = $cfg['show_terbilang']
                    ? $this->wrapText('Terbilang: '.NotaFormatter::terbilang((int) $order->total), 42)
                    : [];

                $sigLeftData = ['bands' => [], 'cols' => 0, 'preview_data_uri' => null];
                $sigRightData = ['bands' => [], 'cols' => 0, 'preview_data_uri' => null];
                $sigBandStartRow = null;

                $leftBlock = $terbilangLines;
                if ($cfg['show_signatures']) {
                    $leftBlock[] = '';
                    $sigL = $this->padCenter($this->ascii($cfg['signature_left'] ?: 'Petugas'), 18);
                    $sigR = $this->padCenter($this->ascii($cfg['signature_right'] ?: 'Penerima'), 18);
                    $leftBlock[] = ' '.$sigL.'   '.$sigR;

                    $includeDigitalSig = $withSignatures ?? (bool) ($cfg['show_digital_signatures'] ?? true);
                    if ($includeDigitalSig) {
                        $sigLeftData = $this->buildEscpSignatureData($s, 'left', 24);
                        $sigRightData = $this->buildEscpSignatureData($s, 'right', 24);
                    }

                    if ($sigLeftData['bands'] !== [] || $sigRightData['bands'] !== []) {
                        $sigBandStartRow = count($leftBlock);
                        $leftBlock[] = '';
                        $leftBlock[] = '';
                    } else {
                        $leftBlock[] = '';
                    }
                    $leftBlock[] = ' (________________)   (________________)';
                }

                // Rincian total & pembayaran rata ke bawah 1 kolom di kanan (6 baris seperti Faktur2Order)
                $paidTotal = (int) $order->down_payment + (int) $order->cash_paid + (int) $order->noncash_paid;
                $summaryRows = [
                    ['Total Transaksi', NotaFormatter::money($order->subtotal), false],
                    ['Diskon', NotaFormatter::money($order->discount), false],
                    ['PPN', NotaFormatter::money($order->tax), false],
                    ['Grand Total', NotaFormatter::money($order->total), true],
                    ['Uang Muka', NotaFormatter::money($paidTotal), false],
                    ['Sisa/Kekurangan', NotaFormatter::money($due), true],
                ];

                $maxRows = max(count($leftBlock), count($summaryRows));
                for ($si = 0; $si < $maxRows; $si++) {
                    if ($sigBandStartRow !== null && $si === $sigBandStartRow) {
                        $sigComposed = $this->composeDualSignatureBands($sigLeftData, $sigRightData, 10, 31);
                        $sigBands = $sigComposed['bands'];
                        $bCols = $sigComposed['widthCols'];
                        $row0Right = isset($summaryRows[$si])
                            ? $this->padRight($summaryRows[$si][0], 16).' : '.$this->padLeft($summaryRows[$si][1], 15)
                            : '';
                        $row0Bold = $summaryRows[$si][2] ?? false;
                        $row1Right = isset($summaryRows[$si + 1])
                            ? $this->padRight($summaryRows[$si + 1][0], 16).' : '.$this->padLeft($summaryRows[$si + 1][1], 15)
                            : '';
                        $row1Bold = $summaryRows[$si + 1][2] ?? false;

                        $prvLines[] = $this->padRight('[TTD Digital]', 44).($row0Right !== '' ? '  '.$row0Right : '');
                        $prvLines[] = str_repeat(' ', 44).($row1Right !== '' ? '  '.$row1Right : '');

                        $r0Fmt = $row0Right !== '' ? ($row0Bold ? self::BOLD_ON.$row0Right.self::BOLD_OFF : $row0Right) : '';
                        $r1Fmt = $row1Right !== '' ? ($row1Bold ? self::BOLD_ON.$row1Right.self::BOLD_OFF : $row1Right) : '';

                        $b0 = $sigBands[0] ?? '';
                        $b1 = $sigBands[1] ?? '';
                        $b2 = $sigBands[2] ?? '';
                        $b0Pad = max(1, 46 - ($b0 !== '' ? $bCols : 0));

                        $block = "\x1B\x33\x18".$b0.($r0Fmt !== '' ? str_repeat(' ', $b0Pad).$r0Fmt : '').self::CRLF;
                        if ($r1Fmt !== '') {
                            $block .= $b1."\x1B\x33\x0C".self::CRLF;
                            $block .= str_repeat(' ', 46).$r1Fmt."\x1B\x33\x0C".self::CRLF;
                        } else {
                            $block .= $b1.self::CRLF;
                        }
                        $block .= $b2."\x1B\x33\x18";
                        $rawLines[] = $block;
                        // Pulihkan 6 LPI setelah CRLF pemisah baris untuk baris berikutnya
                        if (isset($leftBlock[$si + 2]) || isset($summaryRows[$si + 2])) {
                            $leftBlock[$si + 2] = $leftBlock[$si + 2] ?? '';
                        }
                        $restoreLpiNext = true;

                        $si++;

                        continue;
                    }

                    $leftPart = $this->padRight($leftBlock[$si] ?? '', 44);
                    $lpiPrefix = ! empty($restoreLpiNext) ? self::LPI_6 : '';
                    $restoreLpiNext = false;
                    if (isset($summaryRows[$si])) {
                        [$lbl, $val, $isBold] = $summaryRows[$si];
                        $rightCol = $this->padRight($lbl, 16).' : '.$this->padLeft($val, 15);
                        $lineText = $leftPart.'  '.$rightCol;
                        if ($isBold) {
                            $emit($lineText, $lpiPrefix.self::BOLD_ON.$lineText.self::BOLD_OFF);
                        } else {
                            $emit($lineText, $lpiPrefix.$lineText);
                        }
                    } else {
                        $emit($leftPart, $lpiPrefix.$leftPart);
                    }
                }

                if ($order->status === 'batal') {
                    $emit(str_repeat(' ', 29).'*** STATUS: BATAL ***', self::BOLD_ON.str_repeat(' ', 29).'*** STATUS: BATAL ***'.self::BOLD_OFF);
                } elseif ((int) $order->total > 0 && $due <= 0) {
                    $emit(str_repeat(' ', 30).'*** STATUS: LUNAS ***', self::BOLD_ON.str_repeat(' ', 30).'*** STATUS: LUNAS ***'.self::BOLD_OFF);
                }

                if ($cfg['show_footer_notes']) {
                    $emit(str_repeat('-', self::COLS));
                    if (trim((string) $s->footer_note) !== '') {
                        foreach ($this->wrapText($this->ascii($s->footer_note), self::COLS) as $fl) {
                            $emit($fl);
                        }
                    }
                    if (trim((string) $s->thanks_note) !== '') {
                        foreach ($this->wrapText($this->ascii($s->thanks_note), self::COLS) as $tl) {
                            $emit($tl);
                        }
                    }
                }
            }

            $rowOffset += $chunk->count();
            $rawPages[] = implode(self::CRLF, $rawLines).self::FF;
            $previewPages[] = implode("\n", $prvLines);
        }

        $headerEscp = $this->buildInitSequence($paper, $quality);
        $raw = $headerEscp.implode('', $rawPages);

        return [
            'raw' => $raw,
            'base64' => base64_encode($raw),
            'preview' => implode("\n".str_repeat('=', self::COLS)."\n", $previewPages),
            'logo_preview' => $logoPreview,
            'printer' => $printer,
            'paper' => $paper,
            'quality' => $quality,
        ];
    }

    /**
     * Menghasilkan stream ESC/P mentah dan pratinjau untuk Surat Jalan.
     *
     * @param  Collection<int, Order>  $orders
     * @return array{raw: string, base64: string, preview: string, printer: string, paper: string, quality: string}
     */
    public function formatSuratJalan(
        Collection $orders,
        ?Customer $customer,
        Setting $s,
        string $sjNumber,
        string $contactPhone = '',
        string $senderName = 'Admin',
        ?bool $withSignatures = null,
    ): array {
        $cfg = $s->notaConfig();
        $paper = $cfg['dotmatrix_paper'] ?? '9.5x11';
        $quality = $cfg['dotmatrix_quality'] ?? 'nlq';
        $printer = $cfg['dotmatrix_printer_name'] ?? 'EPSON LX-310';
        $printed = now('Asia/Jakarta');

        $rawLines = [];
        $prvLines = [];
        $emit = static function (string $plain, ?string $escp = null) use (&$rawLines, &$prvLines): void {
            $prvLines[] = $plain;
            $rawLines[] = $escp ?? $plain;
        };

        $logoPreview = null;
        $showLogo = $cfg['show_header_kop'] && ($cfg['show_logo'] ?? true) && ! in_array('logo', $cfg['hidden_elements'] ?? [], true);
        $logoData = $showLogo ? $this->buildEscpLogoData($s, 40) : ['bands' => [], 'cols' => 0, 'preview_data_uri' => null];
        $contact = implode(' - ', array_filter([$s->phone, $s->email]));

        if ($logoData['bands'] !== []) {
            $logoPreview = $logoData['preview_data_uri'];
            $padCols = $logoData['cols'] + 2;
            $kopWidth = max(40, self::COLS - $padCols);
            $addrLine = trim((string) $s->address) !== '' ? $this->cut($this->ascii($s->address), $kopWidth) : '';
            $contactWrapped = $contact !== '' ? $this->wrapText('Tlp/Email : '.$this->ascii($contact), $kopWidth) : [];

            $kopByBand = [
                0 => [$this->cut($this->ascii($s->business_name), $kopWidth), true],
                2 => [$addrLine, false],
                4 => [$contactWrapped[0] ?? '', false],
            ];
            $rows = max(count($logoData['bands']), 5);
            $rawKop = [];
            for ($ki = 0; $ki < $rows; $ki++) {
                $band = $logoData['bands'][$ki] ?? null;
                [$txt, $isBold] = $kopByBand[$ki] ?? ['', false];
                if ($txt !== '') {
                    $prvLines[] = str_repeat(' ', $padCols).$txt;
                }
                if ($band !== null) {
                    $rawKop[] = $txt !== ''
                        ? $band.'  '.($isBold ? self::BOLD_ON.$txt.self::BOLD_OFF : $txt)
                        : $band;
                } elseif ($txt !== '') {
                    $rawKop[] = str_repeat(' ', $padCols).($isBold ? self::BOLD_ON.$txt.self::BOLD_OFF : $txt);
                }
            }
            $rawLines[] = "\x1B\x33\x18".implode(self::CRLF, $rawKop).self::CRLF."\x1B\x32";
            for ($ci = 1; $ci < count($contactWrapped); $ci++) {
                $emit(str_repeat(' ', $padCols).$contactWrapped[$ci]);
            }
        } else {
            $emit($this->ascii($s->business_name), self::BOLD_ON.$this->ascii($s->business_name).self::BOLD_OFF);
            if (trim((string) $s->address) !== '') {
                $emit($this->cut($this->ascii($s->address), self::COLS));
            }
            if ($contact !== '') {
                $emit($this->cut('Tlp/Email : '.$this->ascii($contact), self::COLS));
            }
        }
        $sjHdrLine = $this->lr('SURAT JALAN', 'Tgl. Cetak : '.$printed->format('d/m/Y'));
        $emit($sjHdrLine, self::BOLD_ON.'SURAT JALAN'.self::BOLD_OFF.substr($sjHdrLine, strlen('SURAT JALAN')));
        $emit(str_repeat('=', self::COLS));

        $firstOrd = $orders->first();
        $noTrx = $orders->pluck('order_no')->filter()->implode(', ') ?: $sjNumber;
        $tglTrx = $firstOrd ? NotaFormatter::dateSlash($firstOrd->order_date) : $printed->format('d/m/Y');
        $karyawan = trim((string) ($firstOrd?->creator_name ?? ''));
        $emit($this->col2('No. Transaksi : '.$this->ascii($noTrx), 'Karyawan  : '.$this->ascii($karyawan), 44));
        $emit($this->col2('Tanggal       : '.$tglTrx, 'Pelanggan : '.$this->ascii($customer?->name ?? '-'), 44));
        $emit(str_repeat('-', self::COLS));

        // 2 + 1 + 12 + 1 + 20 + 1 + 29 + 1 + 13 = 80
        $hdr = $this->sjRow('No', 'Kode', 'Item', 'Nama Pesanan', 'Jumlah');
        $emit($hdr, self::BOLD_ON.$hdr.self::BOLD_OFF);
        $emit(str_repeat('-', self::COLS));

        $no = 1;
        $totalQty = 0.0;
        $totalJenis = 0;
        foreach ($orders as $ord) {
            foreach ($ord->items as $it) {
                $kode = $this->cut($this->ascii($it->product_code), 12);
                $nama = $this->wrapText($this->ascii($it->product_name), 20);
                $desc = trim((string) $it->description) !== '' ? (string) $it->description : ($ord->title ?: '-');
                $ket = $this->wrapText($this->ascii($desc), 29);
                if (trim((string) $it->notes) !== '') {
                    foreach ($this->wrapText($this->ascii($it->notes), 29) as $nl) {
                        $ket[] = $nl;
                    }
                }
                $jml = number_format((float) $it->qty, 2, '.', '').' '.$this->cut(strtoupper($this->ascii($it->unit_label)), 5);
                $totalQty += (float) $it->qty;
                $totalJenis++;

                $lineCount = max(count($nama), count($ket));
                for ($li = 0; $li < $lineCount; $li++) {
                    $emit($this->sjRow(
                        $li === 0 ? (string) $no : '',
                        $li === 0 ? $kode : '',
                        $nama[$li] ?? '',
                        $ket[$li] ?? '',
                        $li === 0 ? $jml : ''
                    ));
                }
                $no++;
            }
        }

        $emit(str_repeat('-', self::COLS));
        $emit(str_repeat(' ', 44).str_repeat('-', 36));
        $emit(str_repeat(' ', 44).$this->lr('Jml. Item  :', number_format($totalQty, 2, '.', ''), 30));
        $emit(str_repeat(' ', 44).$this->lr('Jml. Jenis :', number_format($totalJenis, 2, '.', ''), 30));
        if ($cfg['show_signatures']) {
            $emit('');
            $sigL = $this->padCenter($this->ascii($cfg['signature_left'] ?: 'Petugas'), 24);
            $sigR = $this->padCenter($this->ascii($cfg['signature_right'] ?: 'Penerima'), 24);
            $emit('   '.$sigL.str_repeat(' ', 14).$sigR);

            $includeDigitalSig = $withSignatures ?? (bool) ($cfg['show_digital_signatures'] ?? true);
            $sjSigL = $includeDigitalSig ? $this->buildEscpSignatureData($s, 'left', 24) : ['bands' => [], 'cols' => 0];
            $sjSigR = $includeDigitalSig ? $this->buildEscpSignatureData($s, 'right', 24) : ['bands' => [], 'cols' => 0];
            if ($sjSigL['bands'] !== [] || $sjSigR['bands'] !== []) {
                $sjComposed = $this->composeDualSignatureBands($sjSigL, $sjSigR, 15, 53);
                $sjBands = $sjComposed['bands'];
                $prvLines[] = '   '.$this->padCenter('[TTD]', 24).str_repeat(' ', 14).$this->padCenter($sjSigR['bands'] !== [] ? '[TTD]' : '', 24);
                $rawLines[] = "\x1B\x33\x18".implode(self::CRLF, [$sjBands[0] ?? '', $sjBands[1] ?? '', $sjBands[2] ?? '']);
                $sjNameLine = '   '.$this->padCenter('(                 )', 24).str_repeat(' ', 14).$this->padCenter($this->cut($this->ascii($customer?->name ?? 'Penerima'), 24), 24);
                $emit($sjNameLine, self::LPI_6.$sjNameLine);
            } else {
                $emit('');
                $emit('');
                $emit('   '.$this->padCenter('(                 )', 24).str_repeat(' ', 14).$this->padCenter($this->cut($this->ascii($customer?->name ?? 'Penerima'), 24), 24));
            }
        }

        $raw = $this->buildInitSequence($paper, $quality).implode(self::CRLF, $rawLines).self::FF;

        return [
            'raw' => $raw,
            'base64' => base64_encode($raw),
            'preview' => implode("\n", $prvLines),
            'logo_preview' => $logoPreview,
            'printer' => $printer,
            'paper' => $paper,
            'quality' => $quality,
        ];
    }

    /** Kirim stream ESC/P langsung ke share printer Windows dari Laragon (opsional bila satu jaringan/PC). */
    public function sendToWindowsShare(string $rawBytes, string $printerTarget): array
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return ['ok' => false, 'message' => 'Cetak langsung Windows spooler hanya berjalan di server Windows (Laragon).'];
        }

        $target = trim($printerTarget);
        if ($target === '' || ! preg_match('/^[a-zA-Z0-9 _\-.\\\\:]{1,120}$/', $target)) {
            return ['ok' => false, 'message' => 'Nama printer / share Windows tidak valid.'];
        }

        // Jika pengguna mengisi nama share singkat ("LX310"), arahkan ke \\127.0.0.1\LX310
        $unc = str_starts_with($target, '\\\\') ? $target : '\\\\127.0.0.1\\'.$target;

        $tmp = tempnam(sys_get_temp_dir(), 'escp_');
        if ($tmp === false) {
            return ['ok' => false, 'message' => 'Gagal membuat file sementara untuk cetak RAW.'];
        }
        file_put_contents($tmp, $rawBytes);

        $cmd = 'cmd /c copy /b '.escapeshellarg($tmp).' '.escapeshellarg($unc).' 2>&1';
        $output = [];
        $code = 0;
        @exec($cmd, $output, $code);
        @unlink($tmp);

        if ($code !== 0) {
            $detail = trim(implode(' ', $output));

            return [
                'ok' => false,
                'message' => 'Gagal mengirim ke printer '.$unc.'. Pastikan printer sudah di-share di Windows dengan nama tersebut, atau gunakan QZ Tray. '.($detail ? "({$detail})" : ''),
            ];
        }

        return ['ok' => true, 'message' => 'Perintah cetak RAW ESC/P berhasil dikirim ke '.$unc];
    }

    private function buildInitSequence(string $paper, string $quality): string
    {
        // ESC C n: 66 baris untuk 11 inci @ 6 LPI, 33 baris untuk 5.5 inci @ 6 LPI
        $pageLen = $paper === '9.5x5.5' ? chr(33) : chr(66);
        $qualCmd = $quality === 'nlq' ? self::NLQ_SANS : self::DRAFT;

        return self::INIT.self::CHAR_TABLE_STD.self::LPI_6.self::ESC.'C'.$pageLen.self::CPI_10.$qualCmd;
    }

    /** Total lebar baris = 2 + 1 + 16 + 1 + 19 + 1 + 8 + 1 + 10 + 1 + 9 + 1 + 10 = 80 kolom (10 CPI Pica). */
    private function notaRow(string $no, string $nama, string $ket, string $jml, string $dim, string $hrg, string $sub): string
    {
        return $this->padRight($no, 2).' '
            .$this->padRight($nama, 16).' '
            .$this->padRight($ket, 19).' '
            .$this->padLeft($jml, 8).' '
            .$this->padLeft($dim, 10).' '
            .$this->padLeft($hrg, 9).' '
            .$this->padLeft($sub, 10);
    }

    /** Total lebar baris = 2 + 1 + 12 + 1 + 20 + 1 + 29 + 1 + 13 = 80 kolom (10 CPI Pica). */
    private function sjRow(string $no, string $kode, string $item, string $pesanan, string $jml): string
    {
        return $this->padLeft($no, 2).' '
            .$this->padRight($kode, 12).' '
            .$this->padRight($item, 20).' '
            .$this->padRight($pesanan, 29).' '
            .$this->padLeft($jml, 13);
    }

    private function lr(string $left, string $right, int $width = self::COLS): string
    {
        $rLen = strlen($right);
        $maxLeft = max(0, $width - $rLen - 1);
        $l = $this->cut($left, $maxLeft);
        $gap = max(1, $width - strlen($l) - $rLen);

        return $l.str_repeat(' ', $gap).$right;
    }

    private function col2(string $left, string $right, int $leftWidth): string
    {
        return $this->padRight($left, $leftWidth).' '.$this->cut($right, self::COLS - $leftWidth - 1);
    }

    private function cut(string $s, int $max): string
    {
        return strlen($s) > $max ? substr($s, 0, max(0, $max)) : $s;
    }

    private function padRight(string $s, int $len): string
    {
        $s = $this->cut($s, $len);

        return str_pad($s, $len, ' ', STR_PAD_RIGHT);
    }

    private function padLeft(string $s, int $len): string
    {
        $s = $this->cut($s, $len);

        return str_pad($s, $len, ' ', STR_PAD_LEFT);
    }

    private function padCenter(string $s, int $len): string
    {
        $s = $this->cut($s, $len);

        return str_pad($s, $len, ' ', STR_PAD_BOTH);
    }

    /** @return string[] */
    private function wrapText(string $text, int $width): array
    {
        $clean = trim(preg_replace('/\s+/', ' ', $text) ?? '');
        if ($clean === '') {
            return [];
        }

        return explode("\n", wordwrap($clean, $width, "\n", true));
    }

    /**
     * Mengubah file logo toko menjadi strip bit-image ESC/P (ESC * m=0, 60 DPI H x 72 DPI V)
     * dengan rasio fisik 1:1 agar logo TIDAK gepeng dan setiap strip lebarnya seragam.
     *
     * @return array{bands: string[], cols: int, preview_data_uri: ?string}
     */
    private function buildEscpLogoData(Setting $s, int $targetHeightPx = 40): array
    {
        $path = $s->logo_path
            ? public_path($s->logo_path)
            : public_path('images/logo-nota-default.png');
        if (! is_file($path)) {
            $path = public_path('images/logo-nota-default.png');
        }

        return $this->buildEscpBitmapData($path, $targetHeightPx, 1.0);
    }

    private function buildEscpSignatureData(Setting $s, string $side, int $targetHeightPx = 24): array
    {
        $rel = $s->signaturePath($side);

        return $rel ? $this->buildEscpBitmapData(public_path($rel), $targetHeightPx, 1.3) : ['bands' => [], 'cols' => 0, 'preview_data_uri' => null];
    }

    /**
     * Gabungkan pita grafik 1-bit TTD Kiri & Kanan pada satu baris sejajar kolom tanda tangan.
     *
     * @return array{bands: array<int, string>, widthCols: int}
     */
    private function composeDualSignatureBands(array $left, array $right, int $centerLeftCol, int $centerRightCol): array
    {
        $colsL = (int) ($left['cols'] ?? 0);
        $colsR = (int) ($right['cols'] ?? 0);
        $offsetL = $colsL > 0 ? max(1, (int) round($centerLeftCol - $colsL / 2)) : 0;
        $offsetR = $colsR > 0 ? max($offsetL + $colsL + 2, (int) round($centerRightCol - $colsR / 2)) : 0;

        $bandCount = max(count($left['bands'] ?? []), count($right['bands'] ?? []), 3);
        $bands = [];
        for ($bi = 0; $bi < $bandCount; $bi++) {
            $line = '';
            $cursor = 0;
            if ($colsL > 0 && isset($left['bands'][$bi])) {
                $line .= str_repeat(' ', $offsetL).$left['bands'][$bi];
                $cursor = $offsetL + $colsL;
            }
            if ($colsR > 0 && isset($right['bands'][$bi])) {
                $gap = max(1, $offsetR - $cursor);
                $line .= str_repeat(' ', $gap).$right['bands'][$bi];
            }
            $bands[$bi] = $line;
        }

        return [
            'bands' => $bands,
            'widthCols' => $colsR > 0 ? ($offsetR + $colsR) : ($offsetL + $colsL),
        ];
    }

    private function buildEscpBitmapData(?string $path, int $targetHeightPx = 40, float $maxWidthInches = 1.0): array
    {
        if (! $path || ! is_file($path) || ! function_exists('imagecreatefromstring')) {
            return ['bands' => [], 'cols' => 0, 'preview_data_uri' => null];
        }

        $bin = @file_get_contents($path);
        if ($bin === false || $bin === '') {
            return ['bands' => [], 'cols' => 0, 'preview_data_uri' => null];
        }

        $src = @imagecreatefromstring($bin);
        if ($src === false) {
            return ['bands' => [], 'cols' => 0, 'preview_data_uri' => null];
        }

        $srcW = imagesx($src);
        $srcH = imagesy($src);
        if ($srcW <= 0 || $srcH <= 0) {
            imagedestroy($src);

            return ['bands' => [], 'cols' => 0, 'preview_data_uri' => null];
        }

        $whiteCanvas = imagecreatetruecolor($srcW, $srcH);
        $bgWhite = imagecolorallocate($whiteCanvas, 255, 255, 255);
        imagefill($whiteCanvas, 0, 0, $bgWhite);
        imagecopy($whiteCanvas, $src, 0, 0, 0, 0, $srcW, $srcH);
        imagedestroy($src);

        // Auto-crop margin putih/transparan agar ikon logo tampil penuh
        $minX = $srcW;
        $minY = $srcH;
        $maxX = -1;
        $maxY = -1;
        for ($y = 0; $y < $srcH; $y += 2) {
            for ($x = 0; $x < $srcW; $x += 2) {
                $rgb = imagecolorat($whiteCanvas, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $bl = $rgb & 0xFF;
                if (min($r, $g, $bl) < 232) {
                    if ($x < $minX) {
                        $minX = $x;
                    }
                    if ($x > $maxX) {
                        $maxX = $x;
                    }
                    if ($y < $minY) {
                        $minY = $y;
                    }
                    if ($y > $maxY) {
                        $maxY = $y;
                    }
                }
            }
        }
        if ($maxX >= $minX && $maxY >= $minY) {
            $cropX = max(0, $minX - 2);
            $cropY = max(0, $minY - 2);
            $cropW = min($srcW - $cropX, ($maxX - $minX) + 5);
            $cropH = min($srcH - $cropY, ($maxY - $minY) + 5);
        } else {
            $cropX = 0;
            $cropY = 0;
            $cropW = $srcW;
            $cropH = $srcH;
        }

        // Hitung ukuran fisik tepat: ESC * m=0 = 60 DPI horizontal, 72 DPI vertikal -> 1:1 proporsional di kertas
        $dstH = max(16, min(48, $targetHeightPx));
        $physH = $dstH / 72.0;
        $physW = $physH * ($cropW / max(1, $cropH));
        // Batasi lebar maks agar proporsional di 10 CPI
        if ($physW > $maxWidthInches) {
            $physW = $maxWidthInches;
            $dstH = max(16, (int) round(($physW * ($cropH / max(1, $cropW))) * 72.0));
        }
        // Bulatkan lebar ke kelipatan 6 px (= 0.1 inci = tepat 1 kolom 10 CPI!) agar tidak zig-zag
        $cols = max(4, (int) ceil(($physW * 60.0) / 6.0));
        $dstW = $cols * 6;
        $drawW = max(1, (int) round($physW * 60.0));

        $canvas = imagecreatetruecolor($dstW, $dstH);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagecopyresampled($canvas, $whiteCanvas, 0, 0, $cropX, $cropY, $drawW, $dstH, $cropW, $cropH);
        imagedestroy($whiteCanvas);

        // Buat preview PNG 1:1 (skala 72 DPI agar di layar persis proporsional dengan kertas!)
        $prevW = max(1, (int) round($drawW * (72.0 / 60.0)));
        $mono = imagecreatetruecolor($drawW, $dstH);
        $mWhite = imagecolorallocate($mono, 255, 255, 255);
        $mBlack = imagecolorallocate($mono, 0, 0, 0);
        imagefill($mono, 0, 0, $mWhite);

        $bands = [];
        $bandCount = (int) ceil($dstH / 8);
        for ($b = 0; $b < $bandCount; $b++) {
            $colBytes = '';
            for ($x = 0; $x < $dstW; $x++) {
                $byte = 0;
                for ($bit = 0; $bit < 8; $bit++) {
                    $y = $b * 8 + $bit;
                    if ($y < $dstH) {
                        $rgb = imagecolorat($canvas, $x, $y);
                        $r = ($rgb >> 16) & 0xFF;
                        $g = ($rgb >> 8) & 0xFF;
                        $bl = $rgb & 0xFF;
                        $lum = 0.299 * $r + 0.587 * $g + 0.114 * $bl;
                        $isColored = min($r, $g, $bl) < 225;
                        $strike = $lum < 155
                            || ($isColored && $lum < 210 && (($x + $y) % 2 === 0))
                            || ($isColored && $lum >= 210 && ($x % 2 === 0) && ($y % 2 === 0));
                        if ($strike) {
                            $byte |= (1 << (7 - $bit));
                            if ($x < $drawW) {
                                imagesetpixel($mono, $x, $y, $mBlack);
                            }
                        }
                    }
                }
                $colBytes .= chr($byte);
            }
            // Jangan pangkas $colBytes agar semua band lebarnya persis $dstW (= $cols kolom 10 CPI)
            $bands[] = self::ESC."\x2A\x00".chr($dstW % 256).chr(intdiv($dstW, 256)).$colBytes;
        }

        imagedestroy($canvas);

        $previewDataUri = null;
        if ($bands !== []) {
            $monoProp = imagecreatetruecolor($prevW, $dstH);
            imagecopyresampled($monoProp, $mono, 0, 0, 0, 0, $prevW, $dstH, $drawW, $dstH);
            ob_start();
            imagepng($monoProp);
            $pngBin = ob_get_clean();
            imagedestroy($monoProp);
            if (is_string($pngBin) && $pngBin !== '') {
                $previewDataUri = 'data:image/png;base64,'.base64_encode($pngBin);
            }
        }
        imagedestroy($mono);

        return ['bands' => $bands, 'cols' => $cols, 'preview_data_uri' => $previewDataUri];
    }

    /** Konversi string UTF-8 menjadi ASCII 7-bit murni agar aman di semua firmware Epson LX-310. */
    private function ascii(?string $text): string
    {
        $s = (string) ($text ?? '');
        $s = str_replace(['×', '–', '—', '•', '·', '“', '”', '‘', '’'], ['x', '-', '-', '*', '-', '"', '"', "'", "'"], $s);
        $s = preg_replace('/[^\x20-\x7E]/', ' ', $s) ?? '';

        return trim(preg_replace('/\s+/', ' ', $s) ?? '');
    }
}
