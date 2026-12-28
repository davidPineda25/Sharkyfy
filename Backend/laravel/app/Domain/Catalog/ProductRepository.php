<?php

namespace App\Domain\Catalog;

interface ProductRepository
{
    public function exists(int $id): bool;

    public function idOfActive(string $slug): ?int;

    /** Creates or updates the product with its variants and returns its id. */
    public function save(Product $product): int;

    public function delete(int $id): void;

    public function slugExists(string $slug, ?int $exceptId = null): bool;
}
