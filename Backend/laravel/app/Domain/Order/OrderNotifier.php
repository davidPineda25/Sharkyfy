<?php

namespace App\Domain\Order;

interface OrderNotifier
{
    public function orderPaid(Order $order): void;
}
