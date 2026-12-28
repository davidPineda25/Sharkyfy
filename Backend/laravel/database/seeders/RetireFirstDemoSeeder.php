<?php

namespace Database\Seeders;

use App\Infrastructure\Persistence\Eloquent\Models\CategoryModel;
use App\Infrastructure\Persistence\Eloquent\Models\ProductModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;

/**
 * Archives the twelve products of the first demo. They are not erased, because earlier orders point to them,
 * and products added by hand are never touched.
 */
class RetireFirstDemoSeeder extends Seeder
{
    /** Slug => beginning of its SKUs. Both have to match. */
    private const PRODUCTS = [
        'mako-headphones' => 'MAKO', 'sonar-speaker' => 'SONAR', 'eddy-turntable' => 'EDDY',
        'nautilus-keyboard' => 'NAUT', 'angler-lamp' => 'ANGL', 'kelp-planter' => 'KELP',
        'tidal-bottle' => 'TIDAL', 'depth-watch' => 'DEPTH', 'polar-shades' => 'POLAR',
        'dorsal-skateboard' => 'DORSAL', 'reef-mug' => 'REEF', 'geyser-kettle' => 'GEYS',
    ];

    public static function isNeeded(): bool
    {
        return self::products()->exists();
    }

    public function run(): void
    {
        self::products()->get()->each->delete();

        CategoryModel::whereIn('name', ['Sound', 'Desk', 'Outdoor', 'Kitchen'])->whereNull('department')
            ->whereDoesntHave('products')->delete();
    }

    private static function products(): Builder
    {
        return ProductModel::query()->where(function (Builder $q) {
            foreach (self::PRODUCTS as $slug => $code) {
                $q->orWhere(fn (Builder $q) => $q->where('slug', $slug)
                    ->whereHas('variants', fn (Builder $q) => $q->where('sku', 'like', "{$code}-%")));
            }
        });
    }
}
