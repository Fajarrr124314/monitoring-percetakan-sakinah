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

    public function prices(): HasMany
    {
        return $this->hasMany(ProductPrice::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->latest();
    }

    /** Ambil harga jual produk berdasarkan kategori harga (fallback ke harga default produk). */
    public function priceForTier(?int $tierId = null): int
    {
        if ($tierId !== null) {
            $matched = $this->relationLoaded('prices')
                ? $this->prices->firstWhere('price_tier_id', $tierId)
                : $this->prices()->where('price_tier_id', $tierId)->first();

            if ($matched !== null && (int) $matched->price > 0) {
                return (int) $matched->price;
            }
        }

        return (int) $this->price;
    }

    /** Peta harga per tier_id untuk keperluan JSON frontend POS/Form. */
    public function tierPriceMap(): array
    {
        $map = [];
        $rows = $this->relationLoaded('prices') ? $this->prices : $this->prices()->get();
        foreach ($rows as $row) {
            if ((int) $row->price > 0) {
                $map[(string) $row->price_tier_id] = (int) $row->price;
            }
        }

        return $map;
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
