<?php

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductRepository;
use App\Domain\Catalog\ProductStatus;
use App\Domain\Catalog\StockLedger;
use App\Domain\Catalog\StockReason;
use App\Domain\Shared\RuleViolation;
use App\Infrastructure\Persistence\Eloquent\Models\ProductModel;
use App\Infrastructure\Persistence\Eloquent\Models\ProductVariantModel;

final readonly class EloquentProductRepository implements ProductRepository
{
    public function __construct(private StockLedger $stock) {}

    public function exists(int $id): bool
    {
        return ProductModel::whereKey($id)->exists();
    }

    public function idOfActive(string $slug): ?int
    {
        return ProductModel::where('slug', $slug)->where('status', ProductStatus::Active->value)->value('id');
    }

    public function save(Product $product): int
    {
        $model = ProductModel::updateOrCreate(['id' => $product->id], [
            'name' => $product->name,
            'slug' => $product->slug,
            'tagline' => $product->tagline,
            'description' => $product->description,
            'status' => $product->status->value,
            'details' => $product->details,
            'is_featured' => $product->isFeatured,
        ]);
        $model->categories()->sync($product->categoryIds);
        $this->saveVariants($model, $product);

        return $model->id;
    }

    public function delete(int $id): void
    {
        ProductModel::whereKey($id)->delete();
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        return ProductModel::withTrashed()->where('slug', $slug)
            ->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))->exists();
    }

    private function saveVariants(ProductModel $model, Product $product): void
    {
        $keptIds = array_filter(array_map(fn ($v) => $v->id, $product->variants));
        $model->variants()->whereNotIn('id', $keptIds)->delete();
        $userId = auth()->id();

        foreach ($product->variants as $position => $variant) {
            // Withdrawn variants keep their SKU because old orders reference it.
            $taken = ProductVariantModel::withTrashed()->where('sku', $variant->sku)
                ->when($variant->id, fn ($q) => $q->whereKeyNot($variant->id))->exists();
            if ($taken) {
                throw new RuleViolation("The SKU {$variant->sku} is already in use.");
            }

            $attributes = [
                'sku' => $variant->sku,
                'color_name' => $variant->colorName,
                'color_hex' => $variant->colorHex,
                'size' => $variant->size,
                'price_cents' => $variant->price->cents,
                'compare_at_cents' => $variant->compareAt?->cents,
                'position' => $position,
            ];

            if ($variant->id !== null) {
                $existing = $model->variants()->find($variant->id)
                    ?? throw new RuleViolation('A variant does not belong to this product.');
                $existing->update($attributes);

                continue;
            }

            $created = $model->variants()->create($attributes);
            if ($variant->initialStock > 0) {
                $this->stock->move($created->id, $variant->initialStock, StockReason::Initial, $userId);
            }
        }
    }
}
