<?php

namespace App\Infrastructure\Payment;

use App\Domain\Payment\ChargeResult;
use App\Domain\Payment\Payment;
use App\Domain\Payment\PaymentGateway;

/** Simulates a provider for local development. It never handles real money or card data. */
final class SandboxPaymentGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'sandbox';
    }

    public function charge(Payment $payment, array $details): ChargeResult
    {
        return ($details['simulate'] ?? 'approve') === 'decline'
            ? ChargeResult::declined('The bank declined this payment (simulated).')
            : ChargeResult::approved();
    }

    public function refund(Payment $payment): void {}
}
