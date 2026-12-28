<?php

namespace App\Domain\Payment;

use App\Domain\Shared\Money;
use App\Domain\Shared\RuleViolation;

final class Payment
{
    public function __construct(
        public readonly ?int $id,
        public readonly int $orderId,
        public readonly string $provider,
        public readonly string $reference,
        public readonly PaymentMethod $method,
        public readonly Money $amount,
        private PaymentStatus $status = PaymentStatus::Pending,
        private ?string $failureReason = null,
        private ?\DateTimeImmutable $paidAt = null,
    ) {}

    public function status(): PaymentStatus
    {
        return $this->status;
    }

    public function failureReason(): ?string
    {
        return $this->failureReason;
    }

    public function paidAt(): ?\DateTimeImmutable
    {
        return $this->paidAt;
    }

    public function approve(): void
    {
        $this->assertStatus(PaymentStatus::Pending);
        $this->status = PaymentStatus::Approved;
        $this->paidAt = new \DateTimeImmutable;
    }

    public function decline(string $reason): void
    {
        $this->assertStatus(PaymentStatus::Pending);
        $this->status = PaymentStatus::Declined;
        $this->failureReason = $reason;
    }

    public function refund(): void
    {
        $this->assertStatus(PaymentStatus::Approved);
        $this->status = PaymentStatus::Refunded;
    }

    private function assertStatus(PaymentStatus $expected): void
    {
        if ($this->status !== $expected) {
            throw new RuleViolation("This payment is already {$this->status->value}.");
        }
    }
}
