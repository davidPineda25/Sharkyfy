<?php

namespace App\Domain\Shared;

final readonly class Money
{
    public function __construct(public int $cents, public string $currency = 'COP')
    {
        if ($cents < 0) {
            throw new RuleViolation('An amount of money cannot be negative.');
        }
    }

    public function plus(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->cents + $other->cents, $this->currency);
    }

    public function minus(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->cents - $other->cents, $this->currency);
    }

    public function times(int $quantity): self
    {
        return new self($this->cents * $quantity, $this->currency);
    }

    public function isAtLeast(self $other): bool
    {
        $this->assertSameCurrency($other);

        return $this->cents >= $other->cents;
    }

    private function assertSameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new RuleViolation('Amounts in different currencies cannot be combined.');
        }
    }
}
