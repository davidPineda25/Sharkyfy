<?php

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Domain\Catalog\ProductStatus;
use App\Domain\Wishlist\WishlistRepository;
use App\Infrastructure\Persistence\Eloquent\Models\ProductModel;
use Illuminate\Support\Facades\DB;

final class EloquentWishlistRepository implements WishlistRepository
{
    public function slugsOf(int $userId): array
    {
        return ProductModel::query()->join('wishlist_items', 'wishlist_items.product_id', '=', 'products.id')
            ->where('wishlist_items.user_id', $userId)->where('products.status', ProductStatus::Active->value)
            ->orderByDesc('wishlist_items.created_at')->orderByDesc('products.id')->pluck('products.slug')->all();
    }

    public function add(int $userId, array $slugs): void
    {
        $rows = ProductModel::whereIn('slug', $slugs)->pluck('id')
            ->map(fn (int $id) => ['user_id' => $userId, 'product_id' => $id, 'created_at' => now()])->all();
        DB::table('wishlist_items')->insertOrIgnore($rows);
    }

    public function remove(int $userId, string $slug): void
    {
        DB::table('wishlist_items')->where('user_id', $userId)
            ->whereIn('product_id', ProductModel::withTrashed()->where('slug', $slug)->select('id'))->delete();
    }
}
