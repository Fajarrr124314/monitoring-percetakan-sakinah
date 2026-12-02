<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'code',
        'name',
        'category',
        'pricing_unit',
        'unit_label',
        'price',
        'cost_price',
        'stock',
        'min_stock',
        'track_stock',
        'is_active',
    ];

    protected $casts = [
        'price' => 'integer',
        'cost_price' => 'integer',
        'stock' => 'float',
        'min_stock' => 'float',
        'track_stock' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->latest();
    }

    public function getStockUnitAttribute(): string
    {
        return $this->pricing_unit === 'm2' ? 'm²' : $this->unit_label;
    }

    public function isLowStock(): bool
    {
        return $this->track_stock && (float) $this->stock <= (float) $this->min_stock;
    }

    public function isOutOfStock(): bool
    {
        return $this->track_stock && (float) $this->stock <= 0;
    }
}
