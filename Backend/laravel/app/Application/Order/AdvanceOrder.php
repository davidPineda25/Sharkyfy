<?php

namespace App\Application\Order;

use App\Application\Shared\Transaction;
use App\Domain\Order\OrderRepository;
use App\Domain\Order\OrderStatus;
use App\Domain\Shared\NotFound;
use App\Domain\Shared\RuleViolation;

final readonly class AdvanceOrder
{
    public function __construct(private OrderRepository $orders, private Transaction $transaction) {}

    public function handle(string $number, OrderStatus $next, int $actorId): void
    {
        if (! $next->isFulfilmentStep()) {
            throw new RuleViolation('Orders are paid, cancelled or refunded through their own actions.');
        }

        $this->transaction->run(function () use ($number, $next, $actorId) {
            $order = $this->orders->lock($number) ?? throw new NotFound('Order not found.');
            $order->changeStatus($next);
            $this->orders->saveStatus($order, $actorId);
        });
    }
}
