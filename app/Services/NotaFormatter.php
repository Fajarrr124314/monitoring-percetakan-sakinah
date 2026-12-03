<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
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
        return 'Rp '.number_format((int) round((float) ($n ?? 0)), 0, ',', '.');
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
                return $kata[$v - 10].' BELAS';
            }
            if ($v < 100) {
                return trim($kata[intdiv($v, 10)].' PULUH '.$spell($v % 10));
            }
            if ($v < 200) {
                return trim('SERATUS '.$spell($v - 100));
            }
            if ($v < 1000) {
                return trim($kata[intdiv($v, 100)].' RATUS '.$spell($v % 100));
            }
            if ($v < 2000) {
                return trim('SERIBU '.$spell($v - 1000));
            }
            if ($v < 1_000_000) {
                return trim($spell(intdiv($v, 1000)).' RIBU '.$spell($v % 1000));
            }
            if ($v < 1_000_000_000) {
                return trim($spell(intdiv($v, 1_000_000)).' JUTA '.$spell($v % 1_000_000));
            }
            if ($v < 1_000_000_000_000) {
                return trim($spell(intdiv($v, 1_000_000_000)).' MILIAR '.$spell($v % 1_000_000_000));
            }

            return trim($spell(intdiv($v, 1_000_000_000_000)).' TRILIUN '.$spell($v % 1_000_000_000_000));
        };

        $prefix = $angka < 0 ? 'MINUS ' : '';

        return trim($prefix.$spell($n).' RUPIAH');
    }

    /** Normalisasi nomor HP/WA Indonesia ke format internasional 628xxx untuk tautan wa.me. */
    public static function whatsappDigits(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) ($phone ?? ''));
        if ($digits === '' || strlen($digits) < 8) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (! str_starts_with($digits, '62')) {
            $digits = '62'.$digits;
        }

        return $digits;
    }

    /** Bangun tautan WhatsApp (wa.me) dengan pesan ter-encode jika nomor valid. */
    public static function whatsappUrl(?string $phone, ?string $message = null): ?string
    {
        $digits = self::whatsappDigits($phone);
        if ($digits === null) {
            return null;
        }

        $url = "https://wa.me/{$digits}";
        if ($message !== null && trim($message) !== '') {
            $url .= '?text='.rawurlencode(trim($message));
        }

        return $url;
    }

    /** Bangun tautan WhatsApp siap kirim untuk mengabari konsumen terkait status pesanannya. */
    public static function orderWhatsappUrl(Order $order, Setting|string|null $shop = null): ?string
    {
        $phone = $order->contact_phone;
        $businessName = $shop instanceof Setting
            ? $shop->business_name
            : (is_string($shop) && trim($shop) !== '' ? trim($shop) : Setting::current()->business_name);
        $businessName = $businessName ?: 'Percetakan Sakinah';
        $customerName = $order->customer?->name ?: 'Pelanggan';
        $jobTitle = trim((string) ($order->title ?: ($order->items->first()?->product_name ?? 'pesanan Anda')));
        $paymentInfo = $order->due > 0
            ? 'Sisa tagihan: '.self::rupiah($order->due).'.'
            : 'Status pembayaran: LUNAS.';

        if ($order->status === 'selesai') {
            $msg = "Halo {$customerName},\n"
                ."Pesanan Anda di *{$businessName}* dengan nomor *{$order->order_no}* ({$jobTitle}) sudah *SELESAI* dan siap diambil.\n"
                ."{$paymentInfo}\n"
                .'Terima kasih.';
        } else {
            $statusLabel = $order->status_label;
            $msg = "Halo {$customerName},\n"
                ."Update pesanan *{$order->order_no}* ({$jobTitle}) di *{$businessName}*: saat ini berstatus *{$statusLabel}*.\n"
                ."{$paymentInfo}";
        }

        return self::whatsappUrl($phone, $msg);
    }
}
