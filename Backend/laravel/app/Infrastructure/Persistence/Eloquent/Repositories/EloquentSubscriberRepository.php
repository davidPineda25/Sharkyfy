<?php

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Domain\Marketing\SubscriberRepository;
use Illuminate\Support\Facades\DB;

final class EloquentSubscriberRepository implements SubscriberRepository
{
    public function add(string $email): void
    {
        DB::table('newsletter_subscribers')->insertOrIgnore([
            'email' => mb_strtolower($email), 'created_at' => now(),
        ]);
    }
}
