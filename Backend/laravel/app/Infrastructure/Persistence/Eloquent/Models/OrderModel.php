<?php

namespace App\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderModel extends Model
{
    protected $table = 'orders';

    protected $fillable = [
        'number', 'user_id', 'address_id', 'status', 'currency', 'subtotal_cents',
        'coupon_code', 'discount_cents', 'shipping_cents', 'total_cents', 'shipping_address', 'notes', 'placed_at',
    ];

    protected $casts = [
        'subtotal_cents' => 'integer',
        'discount_cents' => 'integer',
        'shipping_cents' => 'integer',
        'total_cents' => 'integer',
        'shipping_address' => 'encrypted:array',
        'placed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(UserModel::class, 'user_id');
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(AddressModel::class, 'address_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItemModel::class, 'order_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PaymentModel::class, 'order_id')->orderBy('id');
    }

    public function statusChanges(): HasMany
    {
        return $this->hasMany(OrderStatusChangeModel::class, 'order_id')->orderBy('id');
    }
}
