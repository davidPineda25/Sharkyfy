<?php

namespace App\Domain\Payment;

enum PaymentMethod: string
{
    case Card = 'card';
    case Pse = 'pse';
    case Nequi = 'nequi';
}
