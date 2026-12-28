<?php

namespace App\Application\Payment;

use App\Application\Shared\Transaction;
use App\Domain\Catalog\StockLedger;
use App\Domain\Catalog\StockReason;
use App\Domain\Order\OrderRepository;
use App\Domain\Order\OrderStatus;
use App\Domain\Payment\PaymentGateway;
use App\Domain\Payment\PaymentRepository;
use App\Domain\Shared\NotFound;
use App\Domain\Shared\RuleViolation;

final readonly class RefundOrder
{
    public function __construct(
        private OrderRepository $orders,
        private PaymentRepository $payments,
        private PaymentGateway $gateway,
        private StockLedger $stock,
        private Transaction $transaction,
    ) {}

    public function handle(string $number, int $actorId): void
    {
        $this->transaction->run(function () use ($number, $actorId) {
            $order = $this->orders->lock($number) ?? throw new NotFound('Order not found.');
            $payment = $this->payments->lockApprovedOf($order->id)
                ?? throw new RuleViolation('This order has no approved payment to refund.');
            $neverShipped = in_array($order->status(), [OrderStatus::Paid, OrderStatus::Preparing], true);

            $order->changeStatus(OrderStatus::Refunded);
            $payment->refund();
            $this->orders->saveStatus($order, $actorId);
            $this->payments->save($payment);

            // Delivered units come back through a manual restock, once someone has checked them.
            if ($neverShipped) {
                foreach ($order->items as $item) {
                    $this->stock->move($item->variantId, $item->quantity, StockReason::Release, $actorId, $order->id);
                }
            }

            // Last step: if the provider rejects the refund, everything above rolls back.
            $this->gateway->refund($payment);
        });
    }
}
