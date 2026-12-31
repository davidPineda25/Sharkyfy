<?php

namespace Tests\Feature;

use App\Infrastructure\Persistence\Eloquent\Models\CategoryModel;
use App\Infrastructure\Persistence\Eloquent\Models\ProductImageModel;
use App\Infrastructure\Persistence\Eloquent\Models\ProductModel;
use App\Infrastructure\Persistence\Eloquent\Models\ProductVariantModel;
use App\Infrastructure\Persistence\Eloquent\Models\ReviewModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DemoCatalogTest extends StoreTestCase
{
    public function test_an_earlier_demo_moves_to_the_new_catalog_and_real_products_stay(): void
    {
        Storage::fake('public');
        $this->app->detectEnvironment(fn () => 'local');
        $sound = $this->category('Sound');
        $kitchen = $this->category('Kitchen');
        $this->product('Mako Headphones', [['sku' => 'MAKO-FOA']], [$sound]);
        $this->product('Reef Mug', [['sku' => 'MY-OWN-MUG']], [$kitchen]);

        $this->artisan('store:prepare')->assertSuccessful();

        $this->assertSoftDeleted('products', ['slug' => 'mako-headphones']);
        $this->assertNotSoftDeleted('products', ['slug' => 'reef-mug']);
        $this->assertSame(['Kitchen'], CategoryModel::whereNull('department')->pluck('name')->all());
        $this->assertGreaterThan(240, ProductModel::count());
        $this->assertSame(ProductImageModel::count(), count(Storage::disk('public')->allFiles('products')));
        $this->assertGreaterThan(100, ReviewModel::count());

        // A copy with an older catalog receives what it is missing, and nothing twice.
        $catalog = ProductModel::count();
        $newest = ProductVariantModel::orderByDesc('sku')->where('sku', 'like', 'SF%')->first()->product;
        $newest->variants()->forceDelete();
        $newest->forceDelete();
        $this->artisan('store:prepare')->assertSuccessful();
        $this->assertSame($catalog, ProductModel::count());

        $before = [ProductModel::count(), ReviewModel::count()];
        $this->artisan('store:prepare')->assertSuccessful();
        $this->assertSame($before, [ProductModel::count(), ReviewModel::count()]);
    }

    public function test_a_database_encrypted_with_another_key_stops_with_an_explanation(): void
    {
        $this->category('Kitchen');
        $this->product('Reef Mug', [['sku' => 'MY-OWN-MUG']]);
        DB::table('users')->insert(['name' => 'Ana', 'email' => 'ana@mail.test', 'password' => 'x', 'phone' => 'from another key']);

        $this->artisan('store:prepare')->expectsOutputToContain('another APP_KEY')->assertFailed();
    }
}
