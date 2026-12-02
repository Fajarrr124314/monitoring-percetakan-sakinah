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
    ];

    protected $casts = [
        'default_tax_percent' => 'float',
    ];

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

        if (!is_file($path)) {
            $path = public_path('images/logo-nota-default.png');
        }
        if (!is_file($path)) {
            return '';
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = $ext === 'jpg' || $ext === 'jpeg' ? 'image/jpeg' : 'image/png';
        return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($path));
    }

    public function logoPublicUrl(): string
    {
        if ($this->logo_path && is_file(public_path($this->logo_path))) {
            return asset($this->logo_path) . '?v=' . filemtime(public_path($this->logo_path));
        }
        return asset('images/logo-nota-default.png');
    }
}
