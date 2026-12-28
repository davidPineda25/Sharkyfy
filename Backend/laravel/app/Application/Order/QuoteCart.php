<?php

namespace App\Application\Order;

use App\Application\Promotion\ApplyCoupon;
use App\Domain\Catalog\SellableVariant;
use App\Domain\Catalog\StockLedger;
use App\Domain\Order\Order;
use App\Domain\Order\OrderItem;
use App\Domain\Order\ShippingPolicy;
use App\Domain\Shared\RuleViolation;

/** Prices a cart with current catalog data. The browser never decides a price. */
final readonly class QuoteCart
{
    public function __construct(
        private StockLedger $stock,
        private ShippingPolicy $shipping,
        private ApplyCoupon $applyCoupon,
    ) {}

    /**
     * @param  array<int, int>  $quantities  variant id => quantity
     * @return array<string, mixed>
     */
    public function handle(array $quantities, ?string $couponCode = null, ?int $userId = null): array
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

        $discount = null;
        $couponProblem = null;
        if ($couponCode !== null && $subtotal !== null) {
            try {
                [, $discount] = $this->applyCoupon->handle($couponCode, $subtotal, $userId);
            } catch (RuleViolation $e) {
                // A coupon that does not apply is a note in the bag, not a failed request.
                $couponProblem = $e->getMessage();
            }
        }

        return [
            'lines' => $lines,
            'subtotal_cents' => $subtotal?->cents ?? 0,
            'discount_cents' => $discount?->cents ?? 0,
            'coupon_problem' => $couponProblem,
            'shipping_cents' => $fee?->cents ?? 0,
            'total_cents' => ($discount ? $subtotal->minus($discount) : $subtotal)?->plus($fee)->cents ?? 0,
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
