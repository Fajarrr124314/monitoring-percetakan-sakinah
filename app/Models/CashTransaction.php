<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashTransaction extends Model
{
    protected $fillable = [
        'type',
        'category',
        'amount',
        'trx_date',
        'description',
        'source',
        'actor_name',
    ];

    protected $casts = [
        'amount' => 'integer',
        'trx_date' => 'date',
    ];

    /** Kategori pengeluaran yang bisa diinput manual oleh Owner. */
    public const OUT_CATEGORIES = [
        'pembelian_bahan' => 'Pembelian Bahan / Tinta / Kertas',
        'biaya_produksi' => 'Biaya Produksi & Finishing',
        'operasional' => 'Operasional Toko (Listrik, Internet, Sewa, ATK)',
        'transport' => 'Transport / Kurir / Bensin',
        'maintenance' => 'Maintenance / Perbaikan Mesin',
        'lainnya_out' => 'Pengeluaran Lain-lain',
    ];

    /** Kategori pemasukan di luar order yang bisa diinput manual oleh Owner. */
    public const IN_CATEGORIES = [
        'modal' => 'Tambahan Modal',
        'penjualan_lain' => 'Penjualan Lain / Sisa Bahan',
        'lainnya_in' => 'Pemasukan Lain-lain',
    ];

    /** Kategori otomatis dari modul Gaji & Kasbon (tidak bisa dipilih manual). */
    public const SYSTEM_CATEGORIES = [
        'gaji' => 'Gaji Karyawan',
        'kasbon' => 'Kasbon Karyawan',
    ];

    public static function categoryLabel(string $key): string
    {
        return self::OUT_CATEGORIES[$key]
            ?? self::IN_CATEGORIES[$key]
            ?? self::SYSTEM_CATEGORIES[$key]
            ?? ucfirst(str_replace('_', ' ', $key));
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::categoryLabel((string) $this->category);
    }
}
