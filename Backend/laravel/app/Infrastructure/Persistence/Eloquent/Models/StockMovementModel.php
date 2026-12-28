<?php

namespace App\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovementModel extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'stock_movements';

    protected $fillable = ['product_variant_id', 'order_id', 'user_id', 'quantity', 'stock_after', 'reason', 'note'];

    protected $casts = ['quantity' => 'integer', 'stock_after' => 'integer'];

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariantModel::class, 'product_variant_id')->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(UserModel::class, 'user_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(OrderModel::class, 'order_id');
    }
}
