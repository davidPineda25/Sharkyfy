<?php

namespace App\Domain\Support;

enum TicketTopic: string
{
    case Order = 'order';
    case Shipping = 'shipping';
    case Returns = 'returns';
    case Payment = 'payment';
    case Product = 'product';
    case Account = 'account';
    case Other = 'other';
}
