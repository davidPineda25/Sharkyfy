<?php

namespace App\Domain\Catalog;

use App\Domain\Shared\Money;

/** What the order context needs to know about something in the catalog. */
final readonly class SellableVariant
{
    public function __construct(
        public int $id,
        public int $productId,
        public string $productName,
        public ?string $label,
        public string $sku,
        public Money $price,
        public int $stock,
        public bool $isAvailable,
    ) {}
}
