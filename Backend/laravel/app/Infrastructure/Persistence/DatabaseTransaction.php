<?php

namespace App\Infrastructure\Persistence;

use App\Application\Shared\Transaction;
use Illuminate\Support\Facades\DB;

final class DatabaseTransaction implements Transaction
{
    public function run(callable $work): mixed
    {
        // Retries when two purchases deadlock over the same rows.
        return DB::transaction(fn () => $work(), attempts: 3);
    }
}
