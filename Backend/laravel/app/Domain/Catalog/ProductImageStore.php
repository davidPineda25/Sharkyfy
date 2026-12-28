<?php

namespace App\Domain\Catalog;

interface ProductImageStore
{
    /** @param string $sourcePath local path of the uploaded file */
    public function add(int $productId, string $sourcePath, string $extension, ?string $alt): int;

    public function remove(int $productId, int $imageId): void;
}
