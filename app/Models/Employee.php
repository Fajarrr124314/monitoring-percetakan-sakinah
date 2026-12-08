<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    protected $fillable = [
        'name',
        'position',
        'phone',
        'pay_type',
        'base_rate',
        'allowance_rate',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'base_rate' => 'integer',
        'allowance_rate' => 'integer',
        'is_active' => 'boolean',
    ];

    public const PAY_TYPES = [
        'bulanan' => 'Bulanan',
        'mingguan' => 'Mingguan',
        'harian' => 'Harian',
    ];

    public const PAY_UNIT_LABELS = [
        'bulanan' => 'bulan',
        'mingguan' => 'minggu',
        'harian' => 'hari kerja',
    ];

    public function advances(): HasMany
    {
        return $this->hasMany(EmployeeAdvance::class)->latest('advance_date')->latest('id');
    }

    public function payrolls(): HasMany
    {
        return $this->hasMany(Payroll::class)->latest('paid_at')->latest('id');
    }

    /** Sisa kasbon = total kasbon diambil - total kasbon yang sudah dipotong dari gaji. */
    public function outstandingAdvance(): int
    {
        $taken = (int) $this->advances()->sum('amount');
        $deducted = (int) $this->payrolls()->sum('advance_deduction');

        return max(0, $taken - $deducted);
    }

    public function payTypeLabel(): string
    {
        return self::PAY_TYPES[$this->pay_type] ?? ucfirst((string) $this->pay_type);
    }

    public function payUnitLabel(): string
    {
        return self::PAY_UNIT_LABELS[$this->pay_type] ?? 'periode';
    }
}
