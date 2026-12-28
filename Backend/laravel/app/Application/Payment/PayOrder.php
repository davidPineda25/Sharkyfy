<?php

namespace App\Application\Payment;

use App\Application\Shared\Transaction;
use App\Domain\Order\Order;
use App\Domain\Order\OrderNotifier;
use App\Domain\Order\OrderRepository;
use App\Domain\Order\OrderStatus;
use App\Domain\Payment\ChargeResult;
use App\Domain\Payment\Payment;
use App\Domain\Payment\PaymentGateway;
use App\Domain\Payment\PaymentMethod;
use App\Domain\Payment\PaymentRepository;
use App\Domain\Shared\NotFound;
use App\Domain\Shared\RuleViolation;

/**
 * The provider is called between two short transactions, so no row stays locked
 * during a network call and a double click cannot charge an order twice.
 */
final readonly class PayOrder
{
    public function __construct(
        private OrderRepository $orders,
        private PaymentRepository $payments,
        private PaymentGateway $gateway,
        private OrderNotifier $notifier,
        private Transaction $transaction,
    ) {}

    /** @param array<string, mixed> $details */
    public function handle(string $number, int $userId, PaymentMethod $method, array $details): Payment
    {
        $payment = $this->transaction->run(function () use ($number, $userId, $method) {
            $order = $this->orders->lock($number);
            if ($order === null || $order->userId !== $userId) {
                throw new NotFound('Order not found.');
            }
            if (! $order->isAwaitingPayment()) {
                throw new RuleViolation("This order is already {$order->status()->value}.");
            }
            if ($this->payments->hasPendingSince($order->id, new \DateTimeImmutable('-15 minutes'))) {
                throw new RuleViolation('A payment for this order is already being processed.');
            }

            return $this->payments->save(new Payment(
                null, $order->id, $this->gateway->name(),
                $order->number.'-'.bin2hex(random_bytes(4)), $method, $order->total(),
            ));
        });

        try {
            $result = $this->gateway->charge($payment, $details);
        } catch (\Throwable $error) {
            $this->settle($number, $payment->id, ChargeResult::declined('The payment provider did not respond.'));
            throw $error;
        }

        [$order, $payment] = $this->settle($number, $payment->id, $result);

        if ($order->status() === OrderStatus::Paid) {
            $this->notifier->orderPaid($order);
        }

        return $payment;
    }

    /** @return array{Order, Payment} */
    private function settle(string $number, int $paymentId, ChargeResult $result): array
    {
        return $this->transaction->run(function () use ($number, $paymentId, $result) {
            $order = $this->orders->lock($number);
            $payment = $this->payments->lock($paymentId);

            if ($result->approved) {
                $payment->approve();
                $order->changeStatus(OrderStatus::Paid);
                $this->orders->saveStatus($order, $order->userId);
            } else {
                $payment->decline($result->reason);
            }

            return [$order, $this->payments->save($payment)];
        });
    }
}
