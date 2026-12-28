<?php

namespace App\Infrastructure\Storage;

use App\Domain\Catalog\CategoryImageStore;
use App\Infrastructure\Persistence\Eloquent\Models\CategoryModel;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class DiskCategoryImageStore implements CategoryImageStore
{
    public function replace(int $categoryId, string $sourcePath, string $extension): void
    {
        $category = CategoryModel::findOrFail($categoryId);
        $previous = $category->image_path;
        $disk = Storage::disk(config('store.media_disk'));

        $category->update([
            'image_path' => $disk->putFileAs('categories', new File($sourcePath), Str::uuid().'.'.$extension),
        ]);
        if ($previous !== null) {
            $disk->delete($previous);
        }
    }
}
