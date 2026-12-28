<?php

namespace App\Application\Order;

use App\Application\Shared\Page;

interface OrderQueries
{
    public function ofCustomer(int $userId, int $page): Page;

    /** @return array<string, mixed>|null */
    public function detail(string $number, ?int $ownerId = null): ?array;

    public function all(?string $search, ?string $status, int $page): Page;
}
