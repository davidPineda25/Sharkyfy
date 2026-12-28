<?php

namespace App\Providers;

use App\Application\Review\ReviewQueries;
use App\Domain\Review\ReviewRepository;
use App\Infrastructure\Persistence\Eloquent\Queries\EloquentReviewQueries;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentReviewRepository;
use Illuminate\Support\ServiceProvider;

class ReviewServiceProvider extends ServiceProvider
{
    public array $bindings = [
        ReviewRepository::class => EloquentReviewRepository::class,
        ReviewQueries::class => EloquentReviewQueries::class,
    ];
}
