<?php

namespace App\Domain\Order;

use App\Domain\Shared\Money;
use App\Domain\Shared\RuleViolation;

final readonly class OrderItem
{
    public function __construct(
        public int $productId,
        public int $variantId,
        public string $productName,
        public ?string $variantLabel,
        public string $sku,
        public Money $unitPrice,
        public int $quantity,
    ) {
        if ($quantity < 1) {
            throw new RuleViolation('Quantity must be at least 1.');
        }
    }

    public function total(): Money
    {
        return $this->unitPrice->times($this->quantity);
    }
}
