<?php

namespace App\Providers;

use App\Application\Promotion\CouponQueries;
use App\Application\Promotion\SaveCoupon;
use App\Domain\Marketing\SubscriberRepository;
use App\Domain\Promotion\CouponRepository;
use App\Domain\Wishlist\WishlistRepository;
use App\Infrastructure\Persistence\Eloquent\Queries\EloquentCouponQueries;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentCouponRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentSubscriberRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentWishlistRepository;
use Illuminate\Support\ServiceProvider;

class MarketingServiceProvider extends ServiceProvider
{
    public array $bindings = [
        CouponRepository::class => EloquentCouponRepository::class,
        CouponQueries::class => EloquentCouponQueries::class,
        SubscriberRepository::class => EloquentSubscriberRepository::class,
        WishlistRepository::class => EloquentWishlistRepository::class,
    ];

    public function register(): void
    {
        $this->app->when(SaveCoupon::class)->needs('$currency')->giveConfig('store.currency');
    }
}
