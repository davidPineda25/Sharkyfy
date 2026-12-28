<?php

namespace App\Infrastructure\Storage;

use App\Domain\Catalog\ProductImageStore;
use App\Domain\Shared\NotFound;
use App\Infrastructure\Persistence\Eloquent\Models\ProductImageModel;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class DiskProductImageStore implements ProductImageStore
{
    public function add(int $productId, string $sourcePath, string $extension, ?string $alt, ?string $colorName = null): int
    {
        $path = Storage::disk(config('store.media_disk'))
            ->putFileAs("products/{$productId}", new File($sourcePath), Str::uuid().'.'.$extension);

        return ProductImageModel::create([
            'product_id' => $productId,
            'path' => $path,
            'alt' => $alt,
            'color_name' => $colorName,
            'position' => ProductImageModel::where('product_id', $productId)->max('position') + 1,
        ])->id;
    }

    public function remove(int $productId, int $imageId): void
    {
        $image = ProductImageModel::where('product_id', $productId)->find($imageId)
            ?? throw new NotFound('Image not found.');

        $image->delete();
        Storage::disk(config('store.media_disk'))->delete($image->path);
    }
}
