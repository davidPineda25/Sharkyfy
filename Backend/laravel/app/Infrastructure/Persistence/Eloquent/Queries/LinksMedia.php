<?php

namespace App\Infrastructure\Persistence\Eloquent\Queries;

use App\Infrastructure\Persistence\Eloquent\Models\ProductModel;
use Illuminate\Support\Facades\Storage;

trait LinksMedia
{
    private function mediaUrl(?string $path): ?string
    {
        return $path === null ? null : Storage::disk(config('store.media_disk'))->url($path);
    }

    /** The photo of that color, or the main one when the color has none. */
    private function photoOf(ProductModel $product, ?string $colorName = null): ?string
    {
        $photo = ($colorName ? $product->images->firstWhere('color_name', $colorName) : null) ?? $product->images->first();

        return $this->mediaUrl($photo?->path);
    }
}
