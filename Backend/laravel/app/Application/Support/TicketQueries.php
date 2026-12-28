<?php

namespace App\Application\Support;

use App\Application\Shared\Page;

interface TicketQueries
{
    public function ofCustomer(int $userId, int $page): Page;

    /** @return array<string, mixed>|null */
    public function detail(string $number, ?int $ownerId = null): ?array;

    public function all(?string $search, ?string $status, int $page): Page;
}
