<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'product_id',
        'position',
        'product_code',
        'product_name',
        'description',
        'notes',
        'pricing_unit',
        'unit_label',
        'qty',
        'width_cm',
        'height_cm',
        'dimension_unit',
        'unit_price',
        'unit_hpp',
        'design_fee',
        'other_fee',
        'subtotal',
        'hpp_total',
    ];

    protected $casts = [
        'position' => 'integer',
        'qty' => 'integer',
        'width_cm' => 'float',
        'height_cm' => 'float',
        'unit_price' => 'integer',
        'unit_hpp' => 'integer',
        'design_fee' => 'integer',
        'other_fee' => 'integer',
        'subtotal' => 'integer',
        'hpp_total' => 'integer',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
