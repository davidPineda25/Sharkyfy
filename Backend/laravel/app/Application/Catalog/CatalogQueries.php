<?php

namespace App\Application\Catalog;

use App\Application\Shared\Page;

/** Read side of the catalog: returns data ready to show, without building entities. */
interface CatalogQueries
{
    /** @return list<array<string, mixed>> */
    public function categories(bool $onlyActive = true): array;

    public function products(ProductFilter $filter): Page;

    /** @return array<string, mixed>|null */
    public function productBySlug(string $slug): ?array;

    /** @return array<string, mixed>|null */
    public function productById(int $id): ?array;

    public function inventory(?string $search, bool $onlyLow, int $page): Page;

    /** @return list<array<string, mixed>> */
    public function movements(int $variantId): array;
}
