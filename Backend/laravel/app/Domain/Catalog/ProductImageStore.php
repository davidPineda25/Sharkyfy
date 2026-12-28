<?php

namespace App\Domain\Catalog;

interface ProductImageStore
{
    /**
     * @param  string  $sourcePath  local path of the uploaded file
     * @param  string|null  $colorName  ties the photo to one color of the product
     */
    public function add(int $productId, string $sourcePath, string $extension, ?string $alt, ?string $colorName = null): int;

    public function remove(int $productId, int $imageId): void;
}
