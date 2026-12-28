<?php

namespace App\Providers;

use App\Application\Catalog\CatalogQueries;
use App\Application\Catalog\SaveProduct;
use App\Domain\Catalog\CategoryImageStore;
use App\Domain\Catalog\CategoryRepository;
use App\Domain\Catalog\ProductImageStore;
use App\Domain\Catalog\ProductRepository;
use App\Domain\Catalog\StockLedger;
use App\Infrastructure\Persistence\Eloquent\Queries\EloquentCatalogQueries;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentCategoryRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentProductRepository;
use App\Infrastructure\Persistence\Eloquent\Repositories\EloquentStockLedger;
use App\Infrastructure\Storage\DiskCategoryImageStore;
use App\Infrastructure\Storage\DiskProductImageStore;
use Illuminate\Support\ServiceProvider;

class CatalogServiceProvider extends ServiceProvider
{
    public array $bindings = [
        CategoryRepository::class => EloquentCategoryRepository::class,
        CategoryImageStore::class => DiskCategoryImageStore::class,
        ProductRepository::class => EloquentProductRepository::class,
        ProductImageStore::class => DiskProductImageStore::class,
        StockLedger::class => EloquentStockLedger::class,
        CatalogQueries::class => EloquentCatalogQueries::class,
    ];

    public function register(): void
    {
        $this->app->when(SaveProduct::class)->needs('$currency')->giveConfig('store.currency');
    }
}
