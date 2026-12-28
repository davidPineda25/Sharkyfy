<?php

namespace App\Domain\Catalog;

enum StockReason: string
{
    case Initial = 'initial';
    case Restock = 'restock';
    case Correction = 'correction';
    case Damage = 'damage';
    case Sale = 'sale';
    case Release = 'release';
}
