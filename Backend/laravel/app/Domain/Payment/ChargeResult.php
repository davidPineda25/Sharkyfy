<?php

namespace App\Domain\Payment;

final readonly class ChargeResult
{
    private function __construct(public bool $approved, public ?string $reason) {}

    public static function approved(): self
    {
        return new self(true, null);
    }

    public static function declined(string $reason): self
    {
        return new self(false, $reason);
    }
}
