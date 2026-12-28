<?php

namespace App\Domain\Wishlist;

interface WishlistRepository
{
    /** @return list<string> slugs of the products still on sale, newest first */
    public function slugsOf(int $userId): array;

    /** @param list<string> $slugs unknown products are ignored */
    public function add(int $userId, array $slugs): void;

    public function remove(int $userId, string $slug): void;
}
