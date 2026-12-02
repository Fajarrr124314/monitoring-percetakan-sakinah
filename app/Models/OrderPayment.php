<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderPayment extends Model
{
    public const METHODS = [
        'dp' => 'Uang Muka / DP',
        'tunai' => 'Tunai',
        'non_tunai' => 'Non Tunai / Transfer',
    ];

    protected $fillable = [
        'order_id',
        'amount',
        'method',
        'reference',
        'cash_received',
        'change_amount',
        'note',
        'actor_name',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'integer',
        'cash_received' => 'integer',
        'change_amount' => 'integer',
        'paid_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
