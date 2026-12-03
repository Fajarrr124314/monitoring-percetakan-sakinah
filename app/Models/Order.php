<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUSES = [
        'order' => 'Order',
        'desain' => 'Desain',
        'produksi' => 'Produksi',
        'finishing' => 'Finishing',
        'selesai' => 'Selesai',
        'batal' => 'Batal',
    ];

    protected $fillable = [
        'order_no',
        'customer_id',
        'customer_phone',
        'price_tier_id',
        'price_tier_name',
        'title',
        'order_date',
        'due_at',
        'status',
        'status_note',
        'creator_name',
        'notes',
        'subtotal',
        'discount',
        'tax_percent',
        'tax',
        'other_cost',
        'total',
        'total_hpp',
        'down_payment',
        'cash_paid',
        'noncash_paid',
        'payment_ref',
        'issued_at',
    ];

    protected $casts = [
        'order_date' => 'datetime',
        'due_at' => 'datetime',
        'issued_at' => 'datetime',
        'subtotal' => 'integer',
        'discount' => 'integer',
        'tax_percent' => 'float',
        'tax' => 'integer',
        'other_cost' => 'integer',
        'total' => 'integer',
        'total_hpp' => 'integer',
        'down_payment' => 'integer',
        'cash_paid' => 'integer',
        'noncash_paid' => 'integer',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function priceTier(): BelongsTo
    {
        return $this->belongsTo(PriceTier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('position');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(OrderLog::class)->latest();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(OrderPayment::class)->latest('paid_at');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->latest();
    }

    public function getPaidAttribute(): int
    {
        return (int) $this->down_payment + (int) $this->cash_paid + (int) $this->noncash_paid;
    }

    public function getDueAttribute(): int
    {
        return max(0, (int) $this->total - $this->paid);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function getContactPhoneAttribute(): string
    {
        $direct = trim((string) ($this->customer_phone ?? ''));

        return $direct !== '' ? $direct : trim((string) ($this->customer?->phone ?? ''));
    }

    public function getEstimatedProfitAttribute(): int
    {
        return (int) $this->total - (int) $this->total_hpp;
    }

    public static function defaultStatusNote(string $status): string
    {
        return match ($status) {
            'order' => 'Order - Order Masuk',
            'desain' => 'Desain - Proses Layout / ACC',
            'produksi' => 'Produksi - Sedang Dicetak',
            'finishing' => 'Finishing - Potong & Finishing',
            'selesai' => 'Selesai - Update status order',
            'batal' => 'Batal - Order Dibatalkan',
            default => ucfirst($status),
        };
    }
}
