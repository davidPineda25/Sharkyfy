<?php

namespace App\Providers;

use App\Application\Order\OrderQueries;
use App\Application\Payment\PaymentQueries;
use App\Domain\Order\OrderNotifier;
use App\Domain\Order\OrderRepository;
use App\Domain\Order\ShippingPolicy;
use App\Domain\Payment\PaymentGateway;
use App\Domain\Payment\PaymentRepository;
use App\Domain\Shared\Money;
use App\Infrastructure\Mail\MailOrderNotifier;
use App\Infrastructure\Payment\SandboxPaymentGateway;
use App\Infrastructure\Persistence\Eloquent\Queries\EloquentOrderQueries;
use App\Infrastructure\Persistence\Eloquent\Queries\EloquentPaymentQueries;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentOrderRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentPaymentRepository;
use Illuminate\Support\ServiceProvider;

class OrderServiceProvider extends ServiceProvider
{
    public array $bindings = [
        OrderRepository::class => EloquentOrderRepository::class,
        OrderQueries::class => EloquentOrderQueries::class,
        OrderNotifier::class => MailOrderNotifier::class,
        PaymentRepository::class => EloquentPaymentRepository::class,
        PaymentQueries::class => EloquentPaymentQueries::class,
    ];

    public function register(): void
    {
        $this->app->bind(ShippingPolicy::class, fn () => new ShippingPolicy(
            new Money(config('store.shipping_fee_cents'), config('store.currency')),
            new Money(config('store.free_shipping_from_cents'), config('store.currency')),
        ));

        $this->app->bind(PaymentGateway::class, fn () => match (config('store.payment_gateway')) {
            // Never let simulated payments run in production.
            'sandbox' => $this->app->isProduction()
                ? throw new \LogicException('Configure a real PAYMENT_GATEWAY before going to production.')
                : new SandboxPaymentGateway,
            default => throw new \LogicException('Unknown PAYMENT_GATEWAY.'),
        });
    }
}
