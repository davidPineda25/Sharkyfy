<?php

namespace App\Domain\Catalog;

use App\Domain\Shared\RuleViolation;

final class Product
{
    /**
     * @param  list<array{label: string, value: string}>  $details  Material, size, care...
     * @param  list<int>  $categoryIds
     * @param  list<Variant>  $variants
     */
    public function __construct(
        public readonly ?int $id,
        public readonly string $name,
        public readonly string $slug,
        public readonly ?string $tagline,
        public readonly string $description,
        public readonly ProductStatus $status,
        public readonly array $details,
        public readonly bool $isFeatured,
        public readonly array $categoryIds,
        public readonly array $variants,
    ) {
        if ($variants === []) {
            throw new RuleViolation('A product needs at least one variant.');
        }
        if ($status === ProductStatus::Active && $categoryIds === []) {
            throw new RuleViolation('Assign a category before publishing the product.');
        }
        $this->assertUnique(array_map(fn (Variant $v) => mb_strtolower($v->sku), $variants), 'Two variants share the same SKU.');
        $this->assertUnique(array_map(fn (Variant $v) => $v->optionKey(), $variants), 'Two variants share the same color and size.');
    }

    /** @param list<string> $values */
    private function assertUnique(array $values, string $message): void
    {
        if (count($values) !== count(array_unique($values))) {
            throw new RuleViolation($message);
        }
    }
}
