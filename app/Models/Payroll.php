<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payroll extends Model
{
    protected $fillable = [
        'employee_id',
        'cash_transaction_id',
        'pay_type',
        'period_start',
        'period_end',
        'units',
        'base_amount',
        'allowance_amount',
        'bonus_amount',
        'other_deduction',
        'advance_deduction',
        'gross_amount',
        'net_amount',
        'paid_at',
        'note',
        'actor_name',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'paid_at' => 'date',
        'units' => 'float',
        'base_amount' => 'integer',
        'allowance_amount' => 'integer',
        'bonus_amount' => 'integer',
        'other_deduction' => 'integer',
        'advance_deduction' => 'integer',
        'gross_amount' => 'integer',
        'net_amount' => 'integer',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function cashTransaction(): BelongsTo
    {
        return $this->belongsTo(CashTransaction::class);
    }
}
