<?php

namespace App\Application\Payment;

use App\Application\Shared\Page;

interface PaymentQueries
{
    public function all(?string $search, ?string $status, int $page): Page;
}
