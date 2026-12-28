<?php

namespace App\Domain\Order;

use App\Domain\Shared\Money;
use App\Domain\Shared\RuleViolation;

final class Order
{
    /**
     * @param  list<OrderItem>  $items
     * @param  array<string, string|null>  $shippingAddress
     */
    public function __construct(
        public readonly ?int $id,
        public readonly string $number,
        public readonly int $userId,
        public readonly ?int $addressId,
        public readonly array $shippingAddress,
        public readonly array $items,
        public readonly Money $shipping,
        public readonly ?string $notes,
        public readonly \DateTimeImmutable $placedAt,
        private OrderStatus $status,
        public readonly ?string $couponCode = null,
        public readonly ?Money $discount = null,
    ) {
        if ($items === []) {
            throw new RuleViolation('Your cart is empty.');
        }
    }

    /**
     * @param  list<OrderItem>  $items
     * @param  array<string, string|null>  $shippingAddress
     */
    public static function place(
        string $number,
        int $userId,
        int $addressId,
        array $shippingAddress,
        array $items,
        ShippingPolicy $policy,
        ?string $notes,
        ?string $couponCode = null,
        ?Money $discount = null,
    ): self {
        if ($items === []) {
            throw new RuleViolation('Your cart is empty.');
        }

        // Free shipping depends on what was bought, so a coupon never takes it away.
        return new self(
            null, $number, $userId, $addressId, $shippingAddress, $items,
            $policy->feeFor(self::sum($items)), $notes, new \DateTimeImmutable, OrderStatus::Pending,
            $couponCode, $discount,
        );
    }

    public function status(): OrderStatus
    {
        return $this->status;
    }

    public function subtotal(): Money
    {
        return self::sum($this->items);
    }

    public function total(): Money
    {
        $subtotal = $this->subtotal();

        return ($this->discount ? $subtotal->minus($this->discount) : $subtotal)->plus($this->shipping);
    }

    public function isAwaitingPayment(): bool
    {
        return $this->status === OrderStatus::Pending;
    }

    public function changeStatus(OrderStatus $next): void
    {
        if (! in_array($next, $this->status->next(), true)) {
            throw new RuleViolation("An order that is {$this->status->value} cannot become {$next->value}.");
        }
        $this->status = $next;
    }

    /** @param list<OrderItem> $items */
    public static function sum(array $items): Money
    {
        return array_reduce(
            array_slice($items, 1),
            fn (Money $sum, OrderItem $item) => $sum->plus($item->total()),
            $items[0]->total(),
        );
    }
}
