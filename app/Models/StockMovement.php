<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public const TYPES = [
        'in' => 'Stok Masuk',
        'out' => 'Stok Keluar',
        'adjust' => 'Stok Opname',
    ];

    protected $fillable = [
        'product_id',
        'order_id',
        'type',
        'quantity',
        'stock_before',
        'stock_after',
        'note',
        'actor_name',
    ];

    protected $casts = [
        'quantity' => 'float',
        'stock_before' => 'float',
        'stock_after' => 'float',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
