<?php

namespace App\Domain\Promotion;

enum CouponKind: string
{
    case Percent = 'percent';
    case Amount = 'amount';
}
