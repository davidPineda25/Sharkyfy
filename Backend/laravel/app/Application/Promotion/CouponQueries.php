<?php

namespace App\Application\Promotion;

interface CouponQueries
{
    /** @return list<array<string, mixed>> */
    public function all(): array;
}
