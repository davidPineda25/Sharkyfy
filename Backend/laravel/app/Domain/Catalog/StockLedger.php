<?php

namespace App\Domain\Catalog;

interface StockLedger
{
    /**
     * @param  list<int>  $variantIds
     * @return array<int, SellableVariant> keyed by variant id
     */
    public function find(array $variantIds): array;

    /** Same as find(), but holds the rows until the current transaction ends. */
    public function lock(array $variantIds): array;

    /**
     * Adds (or subtracts, when negative) units and records the movement.
     * Fails when the result would be negative.
     */
    public function move(
        int $variantId,
        int $quantity,
        StockReason $reason,
        ?int $userId = null,
        ?int $orderId = null,
        ?string $note = null,
    ): int;
}
