<?php

namespace App\Providers;

use App\Application\Dashboard\DashboardQueries;
use App\Infrastructure\Persistence\Eloquent\Queries\EloquentDashboardQueries;
use Illuminate\Support\ServiceProvider;

class DashboardServiceProvider extends ServiceProvider
{
    public array $bindings = [
        DashboardQueries::class => EloquentDashboardQueries::class,
    ];
}
