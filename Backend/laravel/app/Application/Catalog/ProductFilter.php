<?php

namespace App\Application\Catalog;

final readonly class ProductFilter
{
    /** @param list<string> $slugs */
    public function __construct(
        public ?string $search = null,
        public ?string $category = null,
        public ?string $department = null,
        public ?int $minCents = null,
        public ?int $maxCents = null,
        public bool $inStock = false,
        public bool $featured = false,
        public bool $onSale = false,
        public ?int $minRating = null,
        /** Limits the list to these products, for wishlists and recently viewed. */
        public array $slugs = [],
        public string $sort = 'featured',
        public int $page = 1,
        public int $perPage = 12,
        /** Null lists every status, which only the panel does. */
        public ?string $status = 'active',
    ) {}
}
