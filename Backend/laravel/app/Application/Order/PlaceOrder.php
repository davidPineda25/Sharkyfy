<?php

namespace App\Application\Order;

use App\Application\Promotion\ApplyCoupon;
use App\Application\Shared\Transaction;
use App\Domain\Address\AddressRepository;
use App\Domain\Catalog\StockLedger;
use App\Domain\Catalog\StockReason;
use App\Domain\Order\Order;
use App\Domain\Order\OrderItem;
use App\Domain\Order\OrderRepository;
use App\Domain\Order\ShippingPolicy;
use App\Domain\Shared\NotFound;
use App\Domain\Shared\RuleViolation;

final readonly class PlaceOrder
{
    public function __construct(
        private AddressRepository $addresses,
        private StockLedger $stock,
        private OrderRepository $orders,
        private ShippingPolicy $shipping,
        private ApplyCoupon $applyCoupon,
        private Transaction $transaction,
    ) {}

    /**
     * Reserves the stock and stores the order in one transaction.
     *
     * @param  array<int, int>  $quantities  variant id => quantity
     */
    public function handle(int $userId, int $addressId, array $quantities, ?string $notes, ?string $couponCode = null): Order
    {
        return $this->transaction->run(function () use ($userId, $addressId, $quantities, $notes, $couponCode) {
            $address = $this->addresses->findOwned($addressId, $userId) ?? throw new NotFound('Address not found.');
            $variants = $this->stock->lock(array_keys($quantities));
            $items = [];

            foreach ($quantities as $variantId => $quantity) {
                $variant = $variants[$variantId] ?? null;
                if ($variant === null || ! $variant->isAvailable) {
                    throw new RuleViolation('A product in your cart is no longer available.');
                }
                if ($variant->stock < $quantity) {
                    throw new RuleViolation("Only {$variant->stock} left of {$variant->productName}.");
                }
                $items[] = new OrderItem(
                    $variant->productId, $variant->id, $variant->productName,
                    $variant->label, $variant->sku, $variant->price, $quantity,
                );
            }

            [$coupon, $discount] = $couponCode !== null && $items !== []
                ? $this->applyCoupon->handle($couponCode, Order::sum($items), $userId, reserve: true)
                : [null, null];

            $order = $this->orders->add(Order::place(
                $this->orders->nextNumber(), $userId, $address->id, $address->snapshot(),
                $items, $this->shipping, $notes, $coupon?->code, $discount,
            ));

            foreach ($order->items as $item) {
                $this->stock->move($item->variantId, -$item->quantity, StockReason::Sale, $userId, $order->id);
            }

            return $order;
        });
    }
}
