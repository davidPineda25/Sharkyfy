<?php

namespace App\Domain\Order;

use App\Domain\Shared\Money;

final readonly class ShippingPolicy
{
    public function __construct(public Money $fee, public Money $freeFrom) {}

    public function feeFor(Money $subtotal): Money
    {
        return $subtotal->isAtLeast($this->freeFrom) ? new Money(0, $subtotal->currency) : $this->fee;
    }
}
