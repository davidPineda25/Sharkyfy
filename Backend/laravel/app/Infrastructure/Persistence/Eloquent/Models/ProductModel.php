<?php

namespace App\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductModel extends Model
{
    use SoftDeletes;

    protected $table = 'products';

    protected $fillable = ['name', 'slug', 'tagline', 'description', 'status', 'details', 'is_featured'];

    protected $casts = ['is_featured' => 'boolean', 'details' => 'array'];

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(CategoryModel::class, 'category_product', 'product_id', 'category_id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariantModel::class, 'product_id')->orderBy('position')->orderBy('id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImageModel::class, 'product_id')->orderBy('position')->orderBy('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ReviewModel::class, 'product_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItemModel::class, 'product_id');
    }
}
