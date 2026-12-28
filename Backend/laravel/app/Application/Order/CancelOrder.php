<?php

namespace App\Application\Order;

use App\Application\Shared\Transaction;
use App\Domain\Catalog\StockLedger;
use App\Domain\Catalog\StockReason;
use App\Domain\Order\OrderRepository;
use App\Domain\Order\OrderStatus;
use App\Domain\Payment\PaymentRepository;
use App\Domain\Shared\NotFound;
use App\Domain\Shared\RuleViolation;

/** Cancels an unpaid order and puts its units back on sale. */
final readonly class CancelOrder
{
    public function __construct(
        private OrderRepository $orders,
        private PaymentRepository $payments,
        private StockLedger $stock,
        private Transaction $transaction,
    ) {}

    /** @param int|null $ownerId when set, the order must belong to this customer */
    public function handle(string $number, ?int $actorId, ?int $ownerId = null): void
    {
        $this->transaction->run(function () use ($number, $actorId, $ownerId) {
            $order = $this->orders->lock($number);
            if ($order === null || ($ownerId !== null && $order->userId !== $ownerId)) {
                throw new NotFound('Order not found.');
            }
            if ($this->payments->hasPendingSince($order->id, new \DateTimeImmutable('-15 minutes'))) {
                throw new RuleViolation('A payment for this order is being processed.');
            }

            $order->changeStatus(OrderStatus::Cancelled);
            $this->orders->saveStatus($order, $actorId);

            foreach ($order->items as $item) {
                $this->stock->move($item->variantId, $item->quantity, StockReason::Release, $actorId, $order->id);
            }
        });
    }
}
