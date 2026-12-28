<?php

namespace App\Application\Shared;

final readonly class Page
{
    /** @param list<array<string, mixed>> $items */
    public function __construct(
        public array $items,
        public int $total,
        public int $page,
        public int $perPage,
    ) {}
}
