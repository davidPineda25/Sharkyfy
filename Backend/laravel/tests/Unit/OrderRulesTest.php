<?php

namespace Tests\Unit;

use App\Domain\Order\Order;
use App\Domain\Order\OrderItem;
use App\Domain\Order\OrderStatus;
use App\Domain\Order\ShippingPolicy;
use App\Domain\Shared\Money;
use App\Domain\Shared\RuleViolation;
use PHPUnit\Framework\TestCase;

class OrderRulesTest extends TestCase
{
    private function order(int $quantity): Order
    {
        $item = new OrderItem(1, 1, 'Mug', null, 'SKU', new Money(1000), $quantity);

        return Order::place('N', 1, 1, [], [$item], new ShippingPolicy(new Money(300), new Money(5000)), null);
    }

    public function test_shipping_is_free_from_the_threshold(): void
    {
        $this->assertSame(4300, $this->order(4)->total()->cents);
        $this->assertSame(5000, $this->order(5)->total()->cents);
    }

    public function test_an_order_cannot_skip_payment(): void
    {
        $this->expectException(RuleViolation::class);
        $this->order(1)->changeStatus(OrderStatus::Shipped);
    }

    public function test_an_empty_order_is_rejected(): void
    {
        $this->expectException(RuleViolation::class);
        Order::place('N', 1, 1, [], [], new ShippingPolicy(new Money(300), new Money(5000)), null);
    }

    public function test_currencies_do_not_mix(): void
    {
        $this->expectException(RuleViolation::class);
        (new Money(1, 'COP'))->plus(new Money(1, 'USD'));
    }
}
