<?php

namespace App\Providers;

use App\Application\User\UserQueries;
use App\Domain\Address\AddressRepository;
use App\Domain\User\AccessTokens;
use App\Domain\User\UserRepository;
use App\Infrastructure\Auth\SanctumAccessTokens;
use App\Infrastructure\Persistence\Eloquent\Queries\EloquentUserQueries;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentAddressRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentUserRepository;
use Illuminate\Support\ServiceProvider;

class UserServiceProvider extends ServiceProvider
{
    public array $bindings = [
        UserRepository::class => EloquentUserRepository::class,
        AccessTokens::class => SanctumAccessTokens::class,
        AddressRepository::class => EloquentAddressRepository::class,
        UserQueries::class => EloquentUserQueries::class,
    ];
}
