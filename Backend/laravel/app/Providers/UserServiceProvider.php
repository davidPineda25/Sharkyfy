<?php

namespace App\Providers;

use App\Application\User\UserQueries;
use App\Domain\Address\AddressRepository;
use App\Domain\User\AccessTokens;
use App\Domain\User\AccountNotifier;
use App\Domain\User\RecoveryCodes;
use App\Domain\User\UserRepository;
use App\Infrastructure\Auth\DatabaseRecoveryCodes;
use App\Infrastructure\Auth\SanctumAccessTokens;
use App\Infrastructure\Mail\MailAccountNotifier;
use App\Infrastructure\Persistence\Eloquent\Queries\EloquentUserQueries;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentAddressRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentUserRepository;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class UserServiceProvider extends ServiceProvider
{
    public array $bindings = [
        UserRepository::class => EloquentUserRepository::class,
        AccessTokens::class => SanctumAccessTokens::class,
        RecoveryCodes::class => DatabaseRecoveryCodes::class,
        AccountNotifier::class => MailAccountNotifier::class,
        AddressRepository::class => EloquentAddressRepository::class,
        UserQueries::class => EloquentUserQueries::class,
    ];

    public function boot(): void
    {
        // The limit by email also protects the inbox of the person and the number of codes that can be guessed.
        RateLimiter::for('recovery', fn (Request $request) => [
            Limit::perMinute(10)->by('ip:'.$request->ip()),
            Limit::perHour(5)->by('email:'.mb_strtolower(json_encode($request->input('email')))),
        ]);
    }
}
