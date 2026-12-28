<?php

namespace App\Domain\Catalog;

interface CategoryImageStore
{
    /** Sets the cover photo and removes the previous one. */
    public function replace(int $categoryId, string $sourcePath, string $extension): void;
}
