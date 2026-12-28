<?php

namespace App\Domain\Catalog;

interface CategoryRepository
{
    public function exists(int $id): bool;

    public function save(Category $category): int;

    public function delete(int $id): void;

    public function hasProducts(int $id): bool;

    public function slugExists(string $slug, ?int $exceptId = null): bool;
}
