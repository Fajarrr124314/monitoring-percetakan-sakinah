<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'role', 'is_active', 'allowed_menus', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLES = [
        'admin' => 'Owner / Admin',
        'kasir' => 'Kasir / Operator',
        'desain' => 'Design Grafis',
    ];

    public const ALL_MENUS = [
        'dashboard' => 'Dashboard',
        'orders_create' => 'Buat Order & Nota',
        'orders_index' => 'Daftar Pesanan',
        'monitor' => 'Monitor Status',
        'receivables' => 'Rekap Piutang',
        'stocks' => 'Stok Barang',
        'products' => 'Bahan & Layanan',
        'customers' => 'Data Pelanggan',
        'cashbook' => 'Kas Harian',
        'hpp' => 'Kalkulator HPP',
        'reports' => 'Laporan & Laba',
        'settings' => 'Pengaturan Nota',
        'users' => 'Akun Pengguna',
    ];

    public const DEFAULT_ROLE_MENUS = [
        'kasir' => ['dashboard', 'orders_create', 'orders_index', 'monitor', 'receivables', 'stocks', 'products', 'customers', 'cashbook'],
        'desain' => ['dashboard', 'orders_create', 'orders_index', 'stocks'],
    ];

    public function isAdmin(): bool
    {
        return ($this->role ?? 'admin') === 'admin';
    }

    public function isActive(): bool
    {
        return $this->is_active ?? true;
    }

    /** @return string[] */
    public function effectiveMenus(): array
    {
        if ($this->isAdmin()) {
            return array_keys(self::ALL_MENUS);
        }

        if (is_array($this->allowed_menus)) {
            return array_values(array_intersect($this->allowed_menus, array_keys(self::ALL_MENUS)));
        }

        return self::DEFAULT_ROLE_MENUS[$this->role ?? 'kasir'] ?? self::DEFAULT_ROLE_MENUS['kasir'];
    }

    public function hasMenuAccess(string $menuKey): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return in_array($menuKey, $this->effectiveMenus(), true);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_active' => 'boolean',
            'allowed_menus' => 'array',
            'password' => 'hashed',
        ];
    }
}
