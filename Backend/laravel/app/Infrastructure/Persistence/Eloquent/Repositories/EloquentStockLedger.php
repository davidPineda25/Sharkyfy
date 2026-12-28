<?php

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Domain\Catalog\ProductStatus;
use App\Domain\Catalog\SellableVariant;
use App\Domain\Catalog\StockLedger;
use App\Domain\Catalog\StockReason;
use App\Domain\Shared\Money;
use App\Domain\Shared\NotFound;
use App\Domain\Shared\RuleViolation;
use App\Infrastructure\Persistence\Eloquent\Models\ProductVariantModel;
use App\Infrastructure\Persistence\Eloquent\Models\StockMovementModel;

final class EloquentStockLedger implements StockLedger
{
    public function find(array $variantIds): array
    {
        return $this->load($variantIds, false);
    }

    public function lock(array $variantIds): array
    {
        return $this->load($variantIds, true);
    }

    public function move(
        int $variantId,
        int $quantity,
        StockReason $reason,
        ?int $userId = null,
        ?int $orderId = null,
        ?string $note = null,
    ): int {
        // Trashed variants are included: cancelling an old order still returns its units.
        $variants = fn () => ProductVariantModel::withTrashed()->whereKey($variantId);

        // The condition travels with the update, so stock can never drop below zero.
        $updated = $variants()
            ->when($quantity < 0, fn ($q) => $q->where('stock', '>=', -$quantity))
            ->increment('stock', $quantity);

        $stock = $variants()->value('stock');
        if ($stock === null) {
            throw new NotFound('Variant not found.');
        }
        if ($updated === 0) {
            throw new RuleViolation("There are only {$stock} units in stock.");
        }

        StockMovementModel::create([
            'product_variant_id' => $variantId,
            'order_id' => $orderId,
            'user_id' => $userId,
            'quantity' => $quantity,
            'stock_after' => $stock,
            'reason' => $reason->value,
            'note' => $note,
        ]);

        return $stock;
    }

    /** @return array<int, SellableVariant> */
    private function load(array $variantIds, bool $lock): array
    {
        return ProductVariantModel::with('product')
            ->whereKey($variantIds)
            ->orderBy('id')
            ->when($lock, fn ($q) => $q->lockForUpdate())
            ->get()
            ->mapWithKeys(fn (ProductVariantModel $v) => [$v->id => new SellableVariant(
                $v->id, $v->product_id, $v->product->name, $v->label(), $v->sku,
                new Money($v->price_cents, config('store.currency')), $v->stock,
                ! $v->product->trashed() && $v->product->status === ProductStatus::Active->value,
            )])->all();
    }
}
