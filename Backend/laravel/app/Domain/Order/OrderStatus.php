<?php

namespace App\Domain\Order;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Preparing = 'preparing';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    /** @return list<self> */
    public function next(): array
    {
        return match ($this) {
            self::Pending => [self::Paid, self::Cancelled],
            self::Paid => [self::Preparing, self::Refunded],
            self::Preparing => [self::Shipped, self::Refunded],
            self::Shipped => [self::Delivered],
            self::Delivered => [self::Refunded],
            self::Cancelled, self::Refunded => [],
        };
    }

    /** Steps a person moves by hand. Paid, cancelled and refunded are results of other actions. */
    public function isFulfilmentStep(): bool
    {
        return in_array($this, [self::Preparing, self::Shipped, self::Delivered], true);
    }

    /** Statuses that count as a completed sale. */
    public static function sold(): array
    {
        return [self::Paid, self::Preparing, self::Shipped, self::Delivered];
    }
}
