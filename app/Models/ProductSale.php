<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'midtrans_order_id',
    'snap_token',
    'buyer_user_id',
    'buyer_name',
    'buyer_phone',
    'buyer_email',
    'payment_method',
    'payment_status',
    'sale_channel',
    'total_quantity',
    'total_value',
    'notes',
    'created_by',
    'transacted_at',
    'sale_time',
    'shipping_address',
    'shipping_province',
    'shipping_city',
    'shipping_subdistrict',
    'shipping_cost',
    'shipping_courier',
    'shipping_etd',
])]
class ProductSale extends Model
{
    public const PAYMENT_METHODS = ['cash', 'transfer', 'qris', 'midtrans'];

    public const PAYMENT_STATUSES = ['paid', 'pending', 'expired', 'cancelled'];

    protected function casts(): array
    {
        return [
            'total_quantity' => 'decimal:3',
            'total_value' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'transacted_at' => 'datetime',
            'sale_time' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(ProductSaleItem::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_user_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->where('payment_status', 'paid');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('payment_status', 'pending');
    }

    public function scopeOnline(Builder $query): Builder
    {
        return $query->where('sale_channel', 'online');
    }
}
