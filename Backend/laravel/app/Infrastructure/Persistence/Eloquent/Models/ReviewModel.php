<?php

namespace App\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReviewModel extends Model
{
    protected $table = 'reviews';

    protected $fillable = ['user_id', 'product_id', 'rating', 'body', 'is_visible'];

    protected $casts = ['rating' => 'integer', 'is_visible' => 'boolean'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(UserModel::class, 'user_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(ProductModel::class, 'product_id')->withTrashed();
    }
}
