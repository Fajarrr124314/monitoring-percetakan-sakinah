<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'business_name',
        'address',
        'phone',
        'email',
        'tagline',
        'footer_note',
        'thanks_note',
        'order_prefix',
        'default_tax_percent',
        'logo_path',
        'nota_config',
    ];

    protected $casts = [
        'default_tax_percent' => 'float',
        'nota_config' => 'array',
    ];

    public const DEFAULT_NOTA_CONFIG = [
        'font_family' => 'courier',
        'font_scale' => 1.0,
        'letter_spacing' => 0.35,
        'line_height' => 1.3,
        'default_orientation' => 'landscape',
        'offset_x_pt' => 0,
        'offset_y_pt' => 0,
        'show_header_kop' => true,
        'show_logo' => true,
        'show_tagline' => true,
        'show_customer_address' => true,
        'show_terbilang' => true,
        'show_signatures' => true,
        'show_footer_notes' => true,
        'doc_title' => 'Faktur',
        'signature_left' => 'Petugas',
        'signature_right' => 'Penerima',
    ];

    /** Ambil konfigurasi tata letak & font nota dengan nilai default aman. */
    public function notaConfig(): array
    {
        $cfg = array_merge(self::DEFAULT_NOTA_CONFIG, is_array($this->nota_config) ? $this->nota_config : []);

        $cfg['font_family'] = in_array($cfg['font_family'], ['courier', 'sans', 'serif'], true) ? $cfg['font_family'] : 'courier';
        $cfg['font_scale'] = max(0.8, min(1.25, (float) $cfg['font_scale']));
        $cfg['letter_spacing'] = max(0.0, min(2.0, (float) $cfg['letter_spacing']));
        $cfg['line_height'] = max(1.0, min(1.8, (float) $cfg['line_height']));
        $cfg['default_orientation'] = $cfg['default_orientation'] === 'portrait' ? 'portrait' : 'landscape';
        $cfg['offset_x_pt'] = max(-45, min(45, (int) $cfg['offset_x_pt']));
        $cfg['offset_y_pt'] = max(-45, min(45, (int) $cfg['offset_y_pt']));

        foreach (['show_header_kop', 'show_logo', 'show_tagline', 'show_customer_address', 'show_terbilang', 'show_signatures', 'show_footer_notes'] as $boolKey) {
            $cfg[$boolKey] = (bool) $cfg[$boolKey];
        }

        $cfg['doc_title'] = trim((string) ($cfg['doc_title'] ?? '')) ?: 'Faktur';
        $cfg['signature_left'] = trim((string) ($cfg['signature_left'] ?? '')) ?: 'Petugas';
        $cfg['signature_right'] = trim((string) ($cfg['signature_right'] ?? '')) ?: 'Penerima';

        return $cfg;
    }

    public function notaCssFontFamily(): string
    {
        return match ($this->notaConfig()['font_family']) {
            'sans' => 'Arial, Helvetica, sans-serif',
            'serif' => "'Times New Roman', Times, serif",
            default => "'Courier New', Consolas, 'Lucida Console', monospace",
        };
    }

    public function notaPdfFontFamily(): string
    {
        return match ($this->notaConfig()['font_family']) {
            'sans' => 'Helvetica, Arial, sans-serif',
            'serif' => "'Times New Roman', Times, serif",
            default => "'Courier', 'Courier New', monospace",
        };
    }

    /** Ambil konfigurasi toko (otomatis buat baris default jika tabel kosong). */
    public static function current(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            [
                'business_name' => 'Percetakan Sakinah',
                'address' => 'Jl. Arif Rahman Hakim Niaga, Nagasari Karawang Barat, Karawang',
                'phone' => '0895626621300',
                'email' => 'percetakansakinah@gmail.com',
                'tagline' => 'Smart Shoping for Smart Buyer',
                'footer_note' => 'Barang yang sudah dibeli tidak dapat dikembalikan tanpa ada perjanjian sebelumnya',
                'thanks_note' => 'Terima Kasih Banyak Atas Kepercayaannya, Bca.1091937731 a/n.saeful anwar',
                'order_prefix' => 'SO',
                'default_tax_percent' => 0,
            ]
        );
    }

    /** Data URI gambar logo nota (dipakai bersama oleh preview HTML & DomPDF). */
    public function logoDataUri(): string
    {
        $path = $this->logo_path
            ? public_path($this->logo_path)
            : public_path('images/logo-nota-default.png');

        if (! is_file($path)) {
            $path = public_path('images/logo-nota-default.png');
        }
        if (! is_file($path)) {
            return '';
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = $ext === 'jpg' || $ext === 'jpeg' ? 'image/jpeg' : 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($path));
    }

    public function logoPublicUrl(): string
    {
        if ($this->logo_path && is_file(public_path($this->logo_path))) {
            return asset($this->logo_path).'?v='.filemtime(public_path($this->logo_path));
        }

        return asset('images/logo-nota-default.png');
    }
}
