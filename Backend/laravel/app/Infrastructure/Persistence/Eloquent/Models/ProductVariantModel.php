<?php

namespace App\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductVariantModel extends Model
{
    use SoftDeletes;

    protected $table = 'product_variants';

    protected $fillable = ['product_id', 'sku', 'color_name', 'color_hex', 'size', 'price_cents', 'compare_at_cents', 'stock', 'position'];

    protected $casts = ['price_cents' => 'integer', 'compare_at_cents' => 'integer', 'stock' => 'integer', 'position' => 'integer'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(ProductModel::class, 'product_id')->withTrashed();
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovementModel::class, 'product_variant_id');
    }

    public function label(): ?string
    {
        return implode(' / ', array_filter([$this->color_name, $this->size])) ?: null;
    }
}
