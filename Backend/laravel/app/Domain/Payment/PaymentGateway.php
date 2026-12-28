<?php

namespace App\Domain\Payment;

/** The port a real provider (Wompi, Mercado Pago, PayU, ...) has to implement. */
interface PaymentGateway
{
    public function name(): string;

    /** @param array<string, mixed> $details provider-specific data sent by the checkout */
    public function charge(Payment $payment, array $details): ChargeResult;

    public function refund(Payment $payment): void;
}
