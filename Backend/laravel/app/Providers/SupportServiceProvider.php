<?php

namespace App\Providers;

use App\Application\Support\TicketQueries;
use App\Domain\Support\TicketNotifier;
use App\Domain\Support\TicketRepository;
use App\Infrastructure\Mail\MailTicketNotifier;
use App\Infrastructure\Persistence\Eloquent\Queries\EloquentTicketQueries;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentTicketRepository;
use Illuminate\Support\ServiceProvider;

class SupportServiceProvider extends ServiceProvider
{
    public array $bindings = [
        TicketRepository::class => EloquentTicketRepository::class,
        TicketNotifier::class => MailTicketNotifier::class,
        TicketQueries::class => EloquentTicketQueries::class,
    ];
}
