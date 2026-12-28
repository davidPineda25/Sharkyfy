<?php

namespace App\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentModel extends Model
{
    protected $table = 'payments';

    protected $fillable = [
        'order_id', 'provider', 'reference', 'method', 'status',
        'amount_cents', 'currency', 'failure_reason', 'paid_at',
    ];

    protected $casts = ['amount_cents' => 'integer', 'paid_at' => 'datetime'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(OrderModel::class, 'order_id');
    }
}
