<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class ActivityLog extends Model
{
    public $timestamps = false;

    private static ?bool $hasTableCache = null;

    protected $fillable = [
        'user_id',
        'actor_name',
        'actor_role',
        'module',
        'action',
        'subject_type',
        'subject_id',
        'subject_label',
        'description',
        'ip_address',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public const MODULES = [
        'order' => 'Order & Nota',
        'payment' => 'Pembayaran',
        'status' => 'Status Produksi',
        'customer' => 'Pelanggan',
        'product' => 'Bahan & Harga',
        'stock' => 'Stok',
        'user' => 'Akun Pengguna',
        'setting' => 'Pengaturan',
        'finance' => 'Keuangan',
        'employee' => 'Karyawan, Gaji & Kasbon',
        'auth' => 'Login / Sesi',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Catat log aktivitas operasional secara aman tanpa mengganggu transaksi utama. */
    public static function record(
        string $module,
        string $action,
        string $description,
        ?Model $subject = null,
        ?string $subjectLabel = null,
        ?string $actorName = null,
    ): void {
        try {
            if (self::$hasTableCache === null) {
                self::$hasTableCache = Schema::hasTable('activity_logs');
            }
            if (! self::$hasTableCache) {
                return;
            }
            $user = Auth::user();
            $name = trim((string) ($actorName ?: $user?->name ?: 'Sistem'));

            static::create([
                'user_id' => $user?->id,
                'actor_name' => $name !== '' ? $name : 'Sistem',
                'actor_role' => $user?->role,
                'module' => $module,
                'action' => $action,
                'subject_type' => $subject ? class_basename($subject) : null,
                'subject_id' => $subject?->getKey(),
                'subject_label' => $subjectLabel,
                'description' => $description,
                'ip_address' => request()?->ip(),
                'created_at' => now('Asia/Jakarta'),
            ]);
        } catch (\Throwable) {
            // Jangan gagalkan proses operasional utama jika pencatatan log bermasalah.
        }
    }
}
