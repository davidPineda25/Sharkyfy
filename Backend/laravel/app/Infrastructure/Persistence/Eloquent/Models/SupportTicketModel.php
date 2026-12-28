<?php

namespace App\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportTicketModel extends Model
{
    protected $table = 'support_tickets';

    protected $fillable = ['number', 'user_id', 'order_id', 'name', 'email', 'topic', 'subject', 'status'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(OrderModel::class, 'order_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SupportMessageModel::class, 'support_ticket_id')->orderBy('id');
    }
}
