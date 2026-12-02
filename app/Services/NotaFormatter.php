<?php

namespace App\Services;

use Carbon\CarbonInterface;

class NotaFormatter
{
    public static function money(int|float|null $n): string
    {
        return number_format((int) round((float) ($n ?? 0)), 0, '.', ',');
    }

    public static function money2(int|float|null $n): string
    {
        return number_format((float) ($n ?? 0), 2, '.', ',');
    }

    public static function rupiah(int|float|null $n): string
    {
        return 'Rp ' . number_format((int) round((float) ($n ?? 0)), 0, ',', '.');
    }

    public static function meters(float|int|null $cm): string
    {
        return number_format(((float) ($cm ?? 0)) / 100, 2, '.', '');
    }

    public static function dateNota(?CarbonInterface $d): string
    {
        return $d ? $d->timezone('Asia/Jakarta')->locale('en')->translatedFormat('d M Y') : '';
    }

    public static function timeNota(?CarbonInterface $d): string
    {
        return $d ? $d->timezone('Asia/Jakarta')->format('H:i') : '';
    }

    public static function dateSlash(?CarbonInterface $d): string
    {
        return $d ? $d->timezone('Asia/Jakarta')->format('d/m/Y') : '';
    }

    /** Konversi bilangan bulat menjadi huruf terbilang Bahasa Indonesia (kapital). */
    public static function terbilang(int|float $angka): string
    {
        $n = (int) floor(abs($angka));
        if ($n === 0) {
            return 'NOL RUPIAH';
        }

        $kata = ['', 'SATU', 'DUA', 'TIGA', 'EMPAT', 'LIMA', 'ENAM', 'TUJUH', 'DELAPAN', 'SEMBILAN', 'SEPULUH', 'SEBELAS'];

        $spell = function (int $v) use (&$spell, $kata): string {
            if ($v < 12) {
                return $kata[$v];
            }
            if ($v < 20) {
                return $kata[$v - 10] . ' BELAS';
            }
            if ($v < 100) {
                return trim($kata[intdiv($v, 10)] . ' PULUH ' . $spell($v % 10));
            }
            if ($v < 200) {
                return trim('SERATUS ' . $spell($v - 100));
            }
            if ($v < 1000) {
                return trim($kata[intdiv($v, 100)] . ' RATUS ' . $spell($v % 100));
            }
            if ($v < 2000) {
                return trim('SERIBU ' . $spell($v - 1000));
            }
            if ($v < 1_000_000) {
                return trim($spell(intdiv($v, 1000)) . ' RIBU ' . $spell($v % 1000));
            }
            if ($v < 1_000_000_000) {
                return trim($spell(intdiv($v, 1_000_000)) . ' JUTA ' . $spell($v % 1_000_000));
            }
            if ($v < 1_000_000_000_000) {
                return trim($spell(intdiv($v, 1_000_000_000)) . ' MILIAR ' . $spell($v % 1_000_000_000));
            }
            return trim($spell(intdiv($v, 1_000_000_000_000)) . ' TRILIUN ' . $spell($v % 1_000_000_000_000));
        };

        $prefix = $angka < 0 ? 'MINUS ' : '';
        return trim($prefix . $spell($n) . ' RUPIAH');
    }
}
