<?php

use App\Providers\AppServiceProvider;
use App\Providers\CatalogServiceProvider;
use App\Providers\DashboardServiceProvider;
use App\Providers\MarketingServiceProvider;
use App\Providers\OrderServiceProvider;
use App\Providers\ReviewServiceProvider;
use App\Providers\SupportServiceProvider;
use App\Providers\UserServiceProvider;

return [
    AppServiceProvider::class,
    CatalogServiceProvider::class,
    UserServiceProvider::class,
    ReviewServiceProvider::class,
    OrderServiceProvider::class,
    MarketingServiceProvider::class,
    SupportServiceProvider::class,
    DashboardServiceProvider::class,
];
