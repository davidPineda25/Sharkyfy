<?php

namespace App\Infrastructure\Persistence\Eloquent\Queries;

use App\Application\Catalog\CatalogQueries;
use App\Application\Catalog\ProductFilter;
use App\Application\Shared\Page;
use App\Domain\Catalog\ProductStatus;
use App\Domain\Order\OrderStatus;
use App\Infrastructure\Persistence\Eloquent\Models\CategoryModel;
use App\Infrastructure\Persistence\Eloquent\Models\OrderItemModel;
use App\Infrastructure\Persistence\Eloquent\Models\ProductImageModel;
use App\Infrastructure\Persistence\Eloquent\Models\ProductModel;
use App\Infrastructure\Persistence\Eloquent\Models\ProductVariantModel;
use App\Infrastructure\Persistence\Eloquent\Models\ReviewModel;
use App\Infrastructure\Persistence\Eloquent\Models\StockMovementModel;
use Illuminate\Database\Eloquent\Builder;

final class EloquentCatalogQueries implements CatalogQueries
{
    use BuildsPages, LinksMedia;

    public function categories(bool $onlyActive = true): array
    {
        return CategoryModel::query()
            ->when($onlyActive, fn ($q) => $q->where('is_active', true))
            ->withCount(['products' => fn ($q) => $q->when($onlyActive, fn ($q) => $q->where('status', ProductStatus::Active->value))])
            ->orderBy('position')->orderBy('name')->get()
            ->map(fn (CategoryModel $c) => $this->category($c) + ['products_count' => $c->products_count])->all();
    }

    public function products(ProductFilter $filter): Page
    {
        $query = $this->withSummary(ProductModel::query())
            ->when($filter->status, fn ($q) => $q->where('status', $filter->status))
            ->when($filter->search, fn ($q) => $this->contains($q, ['name', 'tagline', 'description'], $filter->search))
            ->when($filter->category, fn ($q) => $q->whereHas(
                'categories', fn ($q) => $q->where('slug', $filter->category)->where('is_active', true)
            ))
            ->when($filter->department, fn ($q) => $q->whereHas(
                'categories', fn ($q) => $q->where('department', $filter->department)->where('is_active', true)
            ))
            ->when($filter->featured, fn ($q) => $q->where('is_featured', true))
            ->when($filter->slugs !== [], fn ($q) => $q->whereIn('slug', $filter->slugs))
            ->when($filter->minRating, fn ($q) => $q->whereIn('id', ReviewModel::query()->select('product_id')
                ->where('is_visible', true)->groupBy('product_id')->havingRaw('AVG(rating) >= ?', [$filter->minRating])));

        // One variant has to satisfy every condition at once.
        if ($filter->minCents !== null || $filter->maxCents !== null || $filter->inStock || $filter->onSale) {
            $query->whereHas('variants', fn ($q) => $q
                ->when($filter->minCents !== null, fn ($q) => $q->where('price_cents', '>=', $filter->minCents))
                ->when($filter->maxCents !== null, fn ($q) => $q->where('price_cents', '<=', $filter->maxCents))
                ->when($filter->inStock, fn ($q) => $q->where('stock', '>', 0))
                ->when($filter->onSale, fn ($q) => $q->whereNotNull('compare_at_cents')));
        }

        match ($filter->sort) {
            'price_asc' => $query->orderBy('min_price_cents'),
            'price_desc' => $query->orderByDesc('min_price_cents'),
            'rating' => $query->orderByDesc('rating'),
            'best_selling' => $query->orderByDesc(OrderItemModel::query()->selectRaw('COALESCE(SUM(quantity), 0)')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->whereIn('orders.status', array_column(OrderStatus::sold(), 'value'))
                ->whereColumn('order_items.product_id', 'products.id'))
                ->orderByDesc('is_featured')->orderByDesc('reviews_count'),
            'newest' => $query->latest(),
            default => $query->orderByDesc('is_featured'),
        };

        return $this->page($query->orderByDesc('id'), $filter->page, $filter->perPage, $this->summary(...));
    }

    public function productBySlug(string $slug): ?array
    {
        $product = $this->withSummary(ProductModel::query())
            ->where('status', ProductStatus::Active->value)->where('slug', $slug)->first();

        return $product ? $this->detail($product) : null;
    }

    public function productById(int $id): ?array
    {
        $product = $this->withSummary(ProductModel::query())->find($id);

        return $product ? $this->detail($product) : null;
    }

    public function inventory(?string $search, bool $onlyLow, int $page): Page
    {
        $query = ProductVariantModel::with('product')->whereHas('product', function (Builder $q) use ($search) {
            $q->whereNull('deleted_at');
            if ($search !== null) {
                $matches = $this->contains(ProductVariantModel::query(), ['sku'], $search)->select('product_id');
                $q->where(fn ($q) => $this->contains($q, ['name'], $search)->orWhereIn('id', $matches));
            }
        })->when($onlyLow, fn ($q) => $q->where('stock', '<=', config('store.low_stock_threshold')))
            ->orderBy('stock')->orderBy('sku');

        return $this->page($query, $page, 20, fn (ProductVariantModel $v) => [
            'variant_id' => $v->id,
            'product_id' => $v->product_id,
            'product_name' => $v->product->name,
            'label' => $v->label(),
            'color_hex' => $v->color_hex,
            'sku' => $v->sku,
            'stock' => $v->stock,
            'is_low' => $v->stock <= config('store.low_stock_threshold'),
        ]);
    }

    public function movements(int $variantId): array
    {
        return StockMovementModel::with(['user', 'order'])->where('product_variant_id', $variantId)
            ->latest('id')->limit(50)->get()->map(fn (StockMovementModel $m) => [
                'id' => $m->id,
                'quantity' => $m->quantity,
                'stock_after' => $m->stock_after,
                'reason' => $m->reason,
                'note' => $m->note,
                'user' => $m->user?->name,
                'order_number' => $m->order?->number,
                'created_at' => $m->created_at->toIso8601String(),
            ])->all();
    }

    /** Everything a product card shows, in a fixed number of queries whatever the page size. */
    private function withSummary(Builder $query): Builder
    {
        return $query->with(['categories', 'variants', 'images'])
            ->withMin('variants as min_price_cents', 'price_cents')
            ->withAvg(['reviews as rating' => fn ($q) => $q->where('is_visible', true)], 'rating')
            ->withCount(['reviews' => fn ($q) => $q->where('is_visible', true)]);
    }

    /** @return array<string, mixed> */
    private function summary(ProductModel $p): array
    {
        return [
            'id' => $p->id,
            'name' => $p->name,
            'slug' => $p->slug,
            'tagline' => $p->tagline,
            'status' => $p->status,
            'is_featured' => $p->is_featured,
            'image' => $this->photoOf($p),
            'hover_image' => $this->mediaUrl($p->images->get(1)?->path),
            'min_price_cents' => (int) $p->min_price_cents,
            'max_price_cents' => (int) $p->variants->max('price_cents'),
            'compare_at_cents' => $p->variants->sortBy('price_cents')->first()?->compare_at_cents,
            'stock' => (int) $p->variants->sum('stock'),
            'rating' => $p->rating === null ? null : round((float) $p->rating, 1),
            'reviews_count' => $p->reviews_count,
            'categories' => $p->categories->map($this->category(...))->all(),
            'colors' => $p->variants->whereNotNull('color_hex')->unique('color_hex')
                ->map(fn ($v) => [
                    'name' => $v->color_name, 'hex' => $v->color_hex, 'image' => $this->photoOf($p, $v->color_name),
                ])->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function detail(ProductModel $p): array
    {
        return $this->summary($p) + [
            'description' => $p->description,
            'details' => $p->details ?? [],
            'images' => $p->images->map(fn (ProductImageModel $i) => [
                'id' => $i->id, 'url' => $this->mediaUrl($i->path), 'alt' => $i->alt, 'color_name' => $i->color_name,
            ])->all(),
            'variants' => $p->variants->map(fn (ProductVariantModel $v) => [
                'id' => $v->id,
                'sku' => $v->sku,
                'color_name' => $v->color_name,
                'color_hex' => $v->color_hex,
                'size' => $v->size,
                'price_cents' => $v->price_cents,
                'compare_at_cents' => $v->compare_at_cents,
                'stock' => $v->stock,
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function category(CategoryModel $c): array
    {
        return $c->only(['id', 'name', 'slug', 'department', 'description', 'color_hex', 'position', 'is_active'])
            + ['image' => $this->mediaUrl($c->image_path)];
    }
}
