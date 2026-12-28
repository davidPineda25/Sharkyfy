<?php

namespace App\Application\Order;

use App\Domain\Catalog\SellableVariant;
use App\Domain\Catalog\StockLedger;
use App\Domain\Order\Order;
use App\Domain\Order\OrderItem;
use App\Domain\Order\ShippingPolicy;

/** Prices a cart with current catalog data. The browser never decides a price. */
final readonly class QuoteCart
{
    public function __construct(private StockLedger $stock, private ShippingPolicy $shipping) {}

    /**
     * @param  array<int, int>  $quantities  variant id => quantity
     * @return array<string, mixed>
     */
    public function handle(array $quantities): array
    {
        $variants = $this->stock->find(array_keys($quantities));
        $lines = [];
        $items = [];

        foreach ($quantities as $variantId => $quantity) {
            $variant = $variants[$variantId] ?? null;
            $available = $variant?->isAvailable ? $variant->stock : 0;
            $lines[] = [
                'variant_id' => $variantId,
                'quantity' => $quantity,
                'available' => $available,
                'unit_price_cents' => $variant?->price->cents ?? 0,
                'total_cents' => ($variant?->price->cents ?? 0) * $quantity,
                'problem' => $this->problem($variant, $quantity),
            ];
            if ($variant !== null && $available >= $quantity) {
                $items[] = new OrderItem(
                    $variant->productId, $variant->id, $variant->productName,
                    $variant->label, $variant->sku, $variant->price, $quantity,
                );
            }
        }

        $subtotal = $items === [] ? null : Order::sum($items);
        $fee = $subtotal === null ? null : $this->shipping->feeFor($subtotal);

        return [
            'lines' => $lines,
            'subtotal_cents' => $subtotal?->cents ?? 0,
            'shipping_cents' => $fee?->cents ?? 0,
            'total_cents' => $subtotal?->plus($fee)->cents ?? 0,
            'free_shipping_from_cents' => $this->shipping->freeFrom->cents,
            'currency' => $this->shipping->fee->currency,
            'can_checkout' => $items !== [] && count($items) === count($quantities),
        ];
    }

    private function problem(?SellableVariant $variant, int $quantity): ?string
    {
        return match (true) {
            $variant === null || ! $variant->isAvailable => 'This product is no longer available.',
            $variant->stock === 0 => 'Sold out.',
            $variant->stock < $quantity => "Only {$variant->stock} left.",
            default => null,
        };
    }
}
