<?php

namespace App\Domain\Catalog;

use App\Domain\Shared\Money;
use App\Domain\Shared\RuleViolation;

final class Variant
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $sku,
        public readonly ?string $colorName,
        public readonly ?string $colorHex,
        public readonly ?string $size,
        public readonly Money $price,
        /** Only used when the variant is created. Later changes go through StockLedger. */
        public readonly int $initialStock = 0,
        /** Price before a discount. Null when the variant is not on sale. */
        public readonly ?Money $compareAt = null,
    ) {
        if (trim($sku) === '') {
            throw new RuleViolation('Every variant needs a SKU.');
        }
        if ($price->cents === 0) {
            throw new RuleViolation('Every variant needs a price greater than zero.');
        }
        if ($compareAt !== null && $compareAt->cents <= $price->cents) {
            throw new RuleViolation('The price before the discount must be higher than the current price.');
        }
        if ($initialStock < 0) {
            throw new RuleViolation('Stock cannot be negative.');
        }
    }

    public function optionKey(): string
    {
        return mb_strtolower(trim($this->colorName ?? '').'|'.trim($this->size ?? ''));
    }
}
