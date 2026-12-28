<?php

namespace App\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;

class CouponModel extends Model
{
    protected $table = 'coupons';

    protected $fillable = [
        'code', 'kind', 'value', 'min_subtotal_cents', 'max_uses', 'once_per_customer', 'ends_at', 'is_active',
    ];

    protected $casts = [
        'value' => 'integer',
        'min_subtotal_cents' => 'integer',
        'max_uses' => 'integer',
        'once_per_customer' => 'boolean',
        'is_active' => 'boolean',
        'ends_at' => 'datetime',
    ];
}
