<?php

namespace App\Application\Catalog;

use App\Application\Shared\Transaction;
use App\Domain\Catalog\StockLedger;
use App\Domain\Catalog\StockReason;
use App\Domain\Shared\RuleViolation;

final readonly class AdjustStock
{
    public function __construct(private StockLedger $stock, private Transaction $transaction) {}

    public function handle(int $variantId, int $quantity, StockReason $reason, int $userId, ?string $note): int
    {
        if ($quantity === 0) {
            throw new RuleViolation('Enter how many units to add or remove.');
        }

        return $this->transaction->run(
            fn () => $this->stock->move($variantId, $quantity, $reason, $userId, note: $note)
        );
    }
}
