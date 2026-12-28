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

    private ?array $cachedNotaConfig = null;

    /** @var array<string, string> */
    private array $cachedDataUris = [];

    /** @var array<string, ?string> */
    private array $cachedPublicUrls = [];

    protected static function booted(): void
    {
        static::saved(function (self $setting): void {
            $setting->cachedNotaConfig = null;
            $setting->cachedDataUris = [];
            $setting->cachedPublicUrls = [];
        });
    }

    public const DEFAULT_NOTA_CONFIG = [
        'font_family' => 'sans',
        'font_scale' => 1.0,
        'letter_spacing' => 0.0,
        'line_height' => 1.25,
        'default_orientation' => 'landscape',
        'offset_x_pt' => 0,
        'offset_y_pt' => 0,
        'logo_offset_x_pt' => 0,
        'logo_offset_y_pt' => 0,
        'header_offset_x_pt' => 0,
        'header_offset_y_pt' => 0,
        'element_offsets' => [],
        'text_overrides' => [],
        'hidden_elements' => [],
        'custom_texts' => [],
        'show_header_kop' => true,
        'show_logo' => true,
        'show_tagline' => true,
        'show_customer_address' => true,
        'show_terbilang' => true,
        'show_signatures' => true,
        'show_digital_signatures' => true,
        'show_footer_notes' => true,
        'doc_title' => 'Invoice',
        'signature_left' => 'Petugas',
        'signature_right' => 'Penerima',
        'signature_left_path' => null,
        'signature_right_path' => null,
        'signature_scale' => 1.0,
        'signature_offset_x_pt' => 0,
        'signature_offset_y_pt' => 0,
        'dotmatrix_printer_name' => 'EPSON LX-310',
        'dotmatrix_paper' => '9.5x5.5',
        'dotmatrix_quality' => 'nlq',
    ];

    /** Hanya izinkan offset/sembunyikan untuk elemen aman (logo, TTD, teks custom) agar struktur tabel & nota tidak rusak. */
    public static function isSafeCustomLayoutKey(string $key): bool
    {
        if (in_array($key, [
            'logo',
            'sj_logo',
            'signatures',
            'sig_left_img',
            'sig_right_img',
            'sj_sig_left_img',
            'sj_sig_right_img',
            'sj_sig_left',
            'sj_sig_right',
            'sj_sig_right_name',
            'signatures_1',
            'signatures_2',
        ], true)) {
            return true;
        }

        return str_starts_with($key, 'custom_');
    }

    /** Ambil konfigurasi tata letak & font nota dengan nilai default aman (di-cache per instance agar loop banyak nota tidak mengulang sanitasi). */
    public function notaConfig(): array
    {
        if ($this->cachedNotaConfig !== null) {
            return $this->cachedNotaConfig;
        }

        $cfg = array_merge(self::DEFAULT_NOTA_CONFIG, is_array($this->nota_config) ? $this->nota_config : []);

        $cfg['font_family'] = in_array($cfg['font_family'], ['courier', 'sans', 'serif'], true) ? $cfg['font_family'] : 'sans';
        $cfg['font_scale'] = max(0.8, min(1.25, (float) $cfg['font_scale']));
        $cfg['letter_spacing'] = max(-0.5, min(2.0, (float) $cfg['letter_spacing']));
        $cfg['line_height'] = max(1.0, min(1.8, (float) $cfg['line_height']));
        $cfg['default_orientation'] = in_array($cfg['default_orientation'], ['landscape', 'fanfold11', 'portrait'], true)
            ? $cfg['default_orientation']
            : 'landscape';
        $cfg['offset_x_pt'] = max(-45, min(45, (int) $cfg['offset_x_pt']));
        $cfg['offset_y_pt'] = max(-45, min(45, (int) $cfg['offset_y_pt']));
        $cfg['logo_offset_x_pt'] = max(-80, min(80, (int) $cfg['logo_offset_x_pt']));
        $cfg['logo_offset_y_pt'] = max(-80, min(80, (int) $cfg['logo_offset_y_pt']));
        $cfg['header_offset_x_pt'] = max(-80, min(80, (int) $cfg['header_offset_x_pt']));
        $cfg['header_offset_y_pt'] = max(-80, min(80, (int) $cfg['header_offset_y_pt']));

        $cleanOffsets = [];
        if (is_array($cfg['element_offsets'] ?? null)) {
            foreach ($cfg['element_offsets'] as $gKey => $gVal) {
                if (is_string($gKey) && is_array($gVal) && self::isSafeCustomLayoutKey($gKey)) {
                    $cleanOffsets[$gKey] = [
                        'x' => max(-250, min(250, (int) ($gVal['x'] ?? 0))),
                        'y' => max(-250, min(250, (int) ($gVal['y'] ?? 0))),
                    ];
                }
            }
        }
        $cfg['element_offsets'] = $cleanOffsets;

        $cleanOverrides = [];
        if (is_array($cfg['text_overrides'] ?? null)) {
            foreach ($cfg['text_overrides'] as $oKey => $oVal) {
                if (is_string($oKey) && is_string($oVal)) {
                    $cleanOverrides[$oKey] = mb_substr($oVal, 0, 200);
                }
            }
        }
        $cfg['text_overrides'] = $cleanOverrides;

        $cleanHidden = [];
        if (is_array($cfg['hidden_elements'] ?? null)) {
            foreach ($cfg['hidden_elements'] as $hKey) {
                if (is_string($hKey) && $hKey !== '' && self::isSafeCustomLayoutKey($hKey)) {
                    $cleanHidden[] = $hKey;
                }
            }
        }
        $cfg['hidden_elements'] = array_values(array_unique($cleanHidden));

        $cleanCustomTexts = [];
        if (is_array($cfg['custom_texts'] ?? null)) {
            foreach ($cfg['custom_texts'] as $ct) {
                if (! is_array($ct) || empty($ct['id'])) {
                    continue;
                }
                $cleanCustomTexts[] = [
                    'id' => preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) $ct['id']),
                    'target' => ($ct['target'] ?? 'nota') === 'sj' ? 'sj' : 'nota',
                    'field' => (string) ($ct['field'] ?? 'custom'),
                    'text' => mb_substr((string) ($ct['text'] ?? ''), 0, 200),
                    'x' => max(0, min(650, (float) ($ct['x'] ?? 40))),
                    'y' => max(0, min(800, (float) ($ct['y'] ?? 40))),
                    'size' => max(6.0, min(18.0, (float) ($ct['size'] ?? 8.5))),
                    'bold' => (bool) ($ct['bold'] ?? false),
                ];
            }
        }
        $cfg['custom_texts'] = $cleanCustomTexts;

        foreach (['show_header_kop', 'show_logo', 'show_tagline', 'show_customer_address', 'show_terbilang', 'show_signatures', 'show_digital_signatures', 'show_footer_notes'] as $boolKey) {
            $cfg[$boolKey] = (bool) $cfg[$boolKey];
        }

        $cfg['signature_scale'] = max(0.5, min(2.2, (float) ($cfg['signature_scale'] ?? 1.0)));
        $cfg['signature_offset_x_pt'] = max(-120, min(120, (int) ($cfg['signature_offset_x_pt'] ?? 0)));
        $cfg['signature_offset_y_pt'] = max(-120, min(120, (int) ($cfg['signature_offset_y_pt'] ?? 0)));
        $cfg['signature_left_path'] = is_string($cfg['signature_left_path'] ?? null) && $cfg['signature_left_path'] !== ''
            ? $cfg['signature_left_path']
            : null;
        $cfg['signature_right_path'] = is_string($cfg['signature_right_path'] ?? null) && $cfg['signature_right_path'] !== ''
            ? $cfg['signature_right_path']
            : null;

        $cfg['doc_title'] = trim((string) ($cfg['doc_title'] ?? '')) ?: 'Invoice';
        $cfg['signature_left'] = trim((string) ($cfg['signature_left'] ?? '')) ?: 'Petugas';
        $cfg['signature_right'] = trim((string) ($cfg['signature_right'] ?? '')) ?: 'Penerima';
        $cfg['dotmatrix_printer_name'] = trim((string) ($cfg['dotmatrix_printer_name'] ?? '')) ?: 'EPSON LX-310';
        $cfg['dotmatrix_paper'] = ($cfg['dotmatrix_paper'] ?? '9.5x5.5') === '9.5x11' ? '9.5x11' : '9.5x5.5';
        $cfg['dotmatrix_quality'] = ($cfg['dotmatrix_quality'] ?? 'nlq') === 'draft' ? 'draft' : 'nlq';

        return $this->cachedNotaConfig = $cfg;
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
        return $this->resolveImageDataUri($this->logo_path, 'images/logo-nota-default.png');
    }

    public function logoPublicUrl(): string
    {
        if (array_key_exists('logo', $this->cachedPublicUrls) && $this->cachedPublicUrls['logo'] !== null) {
            return $this->cachedPublicUrls['logo'];
        }

        if ($this->logo_path && is_file(public_path($this->logo_path))) {
            return $this->cachedPublicUrls['logo'] = asset($this->logo_path).'?v='.filemtime(public_path($this->logo_path));
        }

        return $this->cachedPublicUrls['logo'] = asset('images/logo-nota-default.png');
    }

    public function signaturePath(string $side = 'left'): ?string
    {
        $key = $side === 'right' ? 'signature_right_path' : 'signature_left_path';
        $rel = $this->notaConfig()[$key] ?? null;

        return $rel && is_file(public_path($rel)) ? $rel : null;
    }

    public function signatureDataUri(string $side = 'left'): string
    {
        return $this->resolveImageDataUri($this->signaturePath($side));
    }

    public function signaturePublicUrl(string $side = 'left'): ?string
    {
        $cacheKey = 'sig_'.$side;
        if (array_key_exists($cacheKey, $this->cachedPublicUrls)) {
            return $this->cachedPublicUrls[$cacheKey];
        }

        $rel = $this->signaturePath($side);

        return $this->cachedPublicUrls[$cacheKey] = ($rel ? asset($rel).'?v='.filemtime(public_path($rel)) : null);
    }

    private function resolveImageDataUri(?string $relPath, ?string $fallbackRelPath = null): string
    {
        $cacheKey = ($relPath ?? '').'|'.($fallbackRelPath ?? '');
        if (isset($this->cachedDataUris[$cacheKey])) {
            return $this->cachedDataUris[$cacheKey];
        }

        $path = $relPath ? public_path($relPath) : ($fallbackRelPath ? public_path($fallbackRelPath) : '');

        if ($path === '' || ! is_file($path)) {
            $path = $fallbackRelPath ? public_path($fallbackRelPath) : '';
        }
        if ($path === '' || ! is_file($path)) {
            return $this->cachedDataUris[$cacheKey] = '';
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = $ext === 'jpg' || $ext === 'jpeg' ? 'image/jpeg' : 'image/png';

        return $this->cachedDataUris[$cacheKey] = 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($path));
    }
}
