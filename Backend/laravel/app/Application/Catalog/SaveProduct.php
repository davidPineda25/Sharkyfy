<?php

namespace App\Application\Catalog;

use App\Application\Shared\SlugMaker;
use App\Application\Shared\Transaction;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductRepository;
use App\Domain\Catalog\ProductStatus;
use App\Domain\Catalog\Variant;
use App\Domain\Shared\Money;
use App\Domain\Shared\NotFound;

final readonly class SaveProduct
{
    public function __construct(
        private ProductRepository $products,
        private SlugMaker $slugs,
        private Transaction $transaction,
        private string $currency,
    ) {}

    /** @param array<string, mixed> $data */
    public function handle(?int $id, array $data): int
    {
        if ($id !== null && ! $this->products->exists($id)) {
            throw new NotFound('Product not found.');
        }

        $variants = array_map(fn (array $v) => new Variant(
            id: $v['id'] ?? null,
            sku: $v['sku'],
            colorName: $v['color_name'] ?? null,
            colorHex: $v['color_hex'] ?? null,
            size: $v['size'] ?? null,
            price: new Money((int) $v['price_cents'], $this->currency),
            initialStock: (int) ($v['stock'] ?? 0),
            compareAt: isset($v['compare_at_cents']) ? new Money((int) $v['compare_at_cents'], $this->currency) : null,
        ), array_values($data['variants']));

        $product = new Product(
            id: $id,
            name: $data['name'],
            slug: $this->slugs->unique($data['name'], fn (string $slug) => $this->products->slugExists($slug, $id)),
            tagline: $data['tagline'] ?? null,
            description: $data['description'],
            status: ProductStatus::from($data['status']),
            details: array_values($data['details'] ?? []),
            isFeatured: (bool) ($data['is_featured'] ?? false),
            categoryIds: array_map('intval', array_values($data['category_ids'] ?? [])),
            variants: $variants,
        );

        return $this->transaction->run(fn () => $this->products->save($product));
    }
}
