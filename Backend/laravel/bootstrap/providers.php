<?php

use App\Providers\AppServiceProvider;
use App\Providers\CatalogServiceProvider;
use App\Providers\DashboardServiceProvider;
use App\Providers\OrderServiceProvider;
use App\Providers\ReviewServiceProvider;
use App\Providers\UserServiceProvider;

return [
    AppServiceProvider::class,
    CatalogServiceProvider::class,
    UserServiceProvider::class,
    ReviewServiceProvider::class,
    OrderServiceProvider::class,
    DashboardServiceProvider::class,
];
