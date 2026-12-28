<?php

namespace App\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItemModel extends Model
{
    public $timestamps = false;

    protected $table = 'order_items';

    protected $fillable = [
        'order_id', 'product_id', 'product_variant_id', 'product_name',
        'variant_label', 'sku', 'unit_price_cents', 'quantity',
    ];

    protected $casts = ['unit_price_cents' => 'integer', 'quantity' => 'integer'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(OrderModel::class, 'order_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(ProductModel::class, 'product_id')->withTrashed();
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariantModel::class, 'product_variant_id')->withTrashed();
    }
}
