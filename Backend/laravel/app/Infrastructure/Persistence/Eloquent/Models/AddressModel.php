<?php

namespace App\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AddressModel extends Model
{
    protected $table = 'addresses';

    protected $fillable = [
        'user_id', 'label', 'recipient', 'phone', 'line1', 'line2',
        'city', 'state', 'country', 'postal_code', 'is_default',
    ];

    protected $casts = [
        'recipient' => 'encrypted',
        'phone' => 'encrypted',
        'line1' => 'encrypted',
        'line2' => 'encrypted',
        'is_default' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(UserModel::class, 'user_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(OrderModel::class, 'address_id');
    }
}
