<?php

namespace App\Domain\Payment;

interface PaymentRepository
{
    public function save(Payment $payment): Payment;

    public function lock(int $id): ?Payment;

    public function lockApprovedOf(int $orderId): ?Payment;

    /** True while an attempt started after the given time has no answer yet. */
    public function hasPendingSince(int $orderId, \DateTimeImmutable $since): bool;
}
