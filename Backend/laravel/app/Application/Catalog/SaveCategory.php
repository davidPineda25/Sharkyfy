<?php

namespace App\Application\Catalog;

use App\Application\Shared\SlugMaker;
use App\Domain\Catalog\Category;
use App\Domain\Catalog\CategoryRepository;
use App\Domain\Shared\NotFound;

final readonly class SaveCategory
{
    public function __construct(private CategoryRepository $categories, private SlugMaker $slugs) {}

    /** @param array<string, mixed> $data */
    public function handle(?int $id, array $data): int
    {
        if ($id !== null && ! $this->categories->exists($id)) {
            throw new NotFound('Category not found.');
        }

        return $this->categories->save(new Category(
            id: $id,
            name: $data['name'],
            slug: $this->slugs->unique($data['name'], fn (string $slug) => $this->categories->slugExists($slug, $id)),
            department: $data['department'] ?? null,
            description: $data['description'] ?? null,
            colorHex: $data['color_hex'],
            position: (int) ($data['position'] ?? 0),
            isActive: (bool) ($data['is_active'] ?? true),
        ));
    }
}
