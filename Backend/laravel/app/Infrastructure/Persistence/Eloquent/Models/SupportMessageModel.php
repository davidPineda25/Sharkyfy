<?php

namespace App\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportMessageModel extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'support_messages';

    protected $fillable = ['support_ticket_id', 'user_id', 'is_staff', 'body'];

    protected $casts = ['is_staff' => 'boolean'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(UserModel::class, 'user_id');
    }
}
