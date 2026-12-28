<?php

namespace App\Domain\Catalog;

final class Category
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $name,
        public readonly string $slug,
        public readonly ?string $department,
        public readonly ?string $description,
        public readonly string $colorHex,
        public readonly int $position,
        public readonly bool $isActive,
    ) {}
}
