<?php

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Domain\Catalog\Category;
use App\Domain\Catalog\CategoryRepository;
use App\Infrastructure\Persistence\Eloquent\Models\CategoryModel;

final class EloquentCategoryRepository implements CategoryRepository
{
    public function exists(int $id): bool
    {
        return CategoryModel::whereKey($id)->exists();
    }

    public function save(Category $category): int
    {
        return CategoryModel::updateOrCreate(['id' => $category->id], [
            'name' => $category->name,
            'slug' => $category->slug,
            'department' => $category->department,
            'description' => $category->description,
            'color_hex' => $category->colorHex,
            'position' => $category->position,
            'is_active' => $category->isActive,
        ])->id;
    }

    public function delete(int $id): void
    {
        CategoryModel::whereKey($id)->delete();
    }

    public function hasProducts(int $id): bool
    {
        return CategoryModel::findOrFail($id)->products()->exists();
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        return CategoryModel::where('slug', $slug)->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))->exists();
    }
}
