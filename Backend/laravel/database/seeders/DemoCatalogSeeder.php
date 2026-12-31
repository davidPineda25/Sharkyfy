<?php

namespace Database\Seeders;

use App\Application\Catalog\SaveCategory;
use App\Application\Catalog\SaveProduct;
use App\Infrastructure\Persistence\Eloquent\Models\CategoryModel;
use App\Infrastructure\Persistence\Eloquent\Models\ProductImageModel;
use App\Infrastructure\Persistence\Eloquent\Models\ProductModel;
use App\Infrastructure\Persistence\Eloquent\Models\ProductVariantModel;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Loads database/seeders/demo/catalog.json with its photos. Safe to repeat: what already exists is skipped.
 * The photos are CC BY 4.0, see PHOTO_CREDITS.md.
 */
class DemoCatalogSeeder extends Seeder
{
    private const FOLDER = __DIR__.'/demo';

    /** True when this database has the demo catalog, but not its latest products. */
    public static function isOutdated(): bool
    {
        $codes = array_column(self::catalog()['products'], 'code');
        $has = fn (string $code) => ProductVariantModel::withTrashed()->where('sku', 'like', $code.'-%')->exists();

        return $has($codes[0]) && ! $has(end($codes));
    }

    private static function catalog(): array
    {
        return json_decode(file_get_contents(self::FOLDER.'/catalog.json'), true, flags: JSON_THROW_ON_ERROR);
    }

    public function run(SaveCategory $saveCategory, SaveProduct $saveProduct): void
    {
        $catalog = self::catalog();
        $media = Storage::disk(config('store.media_disk'));

        $categoryIds = [];
        foreach ($catalog['categories'] as $position => $c) {
            $categoryIds[$c['name']] = CategoryModel::where('name', $c['name'])->value('id')
                ?? $this->category($saveCategory, $media, $c, $position);
        }

        foreach ($this->mixed($catalog['products']) as $p) {
            $isLoaded = ProductVariantModel::withTrashed()->where('sku', 'like', $p['code'].'-%')->exists();
            if (! $isLoaded) {
                $this->product($saveProduct, $media, $p, $categoryIds);
            }
        }
    }

    /** @param array<string, mixed> $c */
    private function category(SaveCategory $save, Filesystem $media, array $c, int $position): int
    {
        $id = $save->handle(null, [
            'name' => $c['name'],
            'department' => $c['department'],
            'description' => $c['description'],
            'color_hex' => $c['color'],
            'position' => $position,
        ]);
        $path = "categories/demo-{$c['photo']}";
        $media->put($path, file_get_contents(self::FOLDER."/categories/{$c['photo']}"));
        CategoryModel::whereKey($id)->update(['image_path' => $path]);

        return $id;
    }

    /**
     * @param  array<string, mixed>  $p  prices in whole pesos
     * @param  array<string, int>  $categoryIds
     */
    private function product(SaveProduct $save, Filesystem $media, array $p, array $categoryIds): void
    {
        $id = $save->handle(null, [
            'name' => $p['name'],
            'tagline' => $p['tagline'],
            'description' => $p['description'],
            'status' => 'active',
            'details' => $p['details'],
            'is_featured' => $p['featured'],
            'category_ids' => array_map(fn (string $name) => $categoryIds[$name], $p['categories']),
            'variants' => $this->variants($p),
        ]);

        $photos = [];
        foreach ($p['colors'] as $color) {
            foreach ($color['photos'] as $file) {
                $path = "products/demo/{$file}";
                $media->put($path, file_get_contents(self::FOLDER."/photos/{$file}"));
                $photos[] = [
                    'product_id' => $id, 'path' => $path, 'color_name' => $color['name'], 'position' => count($photos),
                    'alt' => "{$p['name']}, ".mb_strtolower($color['name']), 'created_at' => now(), 'updated_at' => now(),
                ];
            }
        }
        ProductImageModel::insert($photos);
        // Spread over the last two months, so "newest" mixes the categories in a stable order.
        ProductModel::whereKey($id)->update(['created_at' => now()->subHours(2 + crc32($p['slug']) % 1440)]);
    }

    /** @return list<array<string, mixed>> */
    private function variants(array $p): array
    {
        $variants = [];
        foreach ($p['colors'] as $color) {
            foreach ($p['sizes'] ?: [null => $p['price']] as $size => $price) {
                $size = (string) $size;
                $sku = strtoupper(implode('-', array_filter([
                    $p['code'],
                    $this->colorCode($color['name']),
                    substr(preg_replace('/[^0-9A-Za-z]/', '', $size), 0, 8),
                ])));
                $variants[] = [
                    'sku' => $sku,
                    'color_name' => $color['name'],
                    'color_hex' => $color['hex'],
                    'size' => $size ?: null,
                    'price_cents' => $price * 100,
                    'compare_at_cents' => $p['was'] ? (int) (round($p['was'] * $price / $p['price'], -4) * 100) : null,
                    'stock' => $this->stock($sku),
                ];
            }
        }

        return $variants;
    }

    /** "Navy" is NAVY and "White and tan" is WHITAN. */
    private function colorCode(string $name): string
    {
        $words = array_values(array_diff(explode(' ', strtolower($name)), ['and']));

        return count($words) === 1 ? substr($words[0], 0, 5) : implode('', array_map(fn ($word) => substr($word, 0, 3), $words));
    }

    /** Always the same number for a SKU: a few sold out, some low, most of them available. */
    private function stock(string $sku): int
    {
        $n = crc32($sku) % 100;

        return match (true) {
            $n < 4 => 0,
            $n < 14 => $n % 5 + 1,
            default => 8 + $n % 45,
        };
    }

    /**
     * Takes one product of each category in turn, so the first page shows a bit of everything.
     *
     * @return list<array<string, mixed>>
     */
    private function mixed(array $products): array
    {
        $byCategory = collect($products)->groupBy(fn (array $p) => $p['categories'][0]);
        $rows = range(0, $byCategory->max(fn ($group) => $group->count()) - 1);

        return collect($rows)->flatMap(fn (int $i) => $byCategory->map(fn ($group) => $group->get($i))->filter()->values())
            ->values()->all();
    }
}
