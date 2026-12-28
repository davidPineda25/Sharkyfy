<?php

namespace App\Providers;

use App\Application\Shared\SlugMaker;
use App\Application\Shared\Transaction;
use App\Infrastructure\Persistence\DatabaseTransaction;
use App\Infrastructure\Support\UniqueSlugMaker;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public array $bindings = [
        Transaction::class => DatabaseTransaction::class,
        SlugMaker::class => UniqueSlugMaker::class,
    ];
}
