<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HppCalculation extends Model
{
    protected $fillable = [
        'title',
        'mode',
        'inputs_json',
        'qty',
        'total_hpp',
        'hpp_per_unit',
        'margin_percent',
        'recommended_price_total',
        'recommended_price_unit',
        'estimated_profit',
        'product_id',
    ];

    protected $casts = [
        'inputs_json' => 'array',
        'qty' => 'integer',
        'total_hpp' => 'integer',
        'hpp_per_unit' => 'integer',
        'margin_percent' => 'float',
        'recommended_price_total' => 'integer',
        'recommended_price_unit' => 'integer',
        'estimated_profit' => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
