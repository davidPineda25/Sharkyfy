<?php

namespace Tests\Feature;

use App\Domain\User\Role;
use App\Infrastructure\Persistence\Eloquent\Models\OrderModel;
use App\Infrastructure\Persistence\Eloquent\Models\ProductModel;
use App\Infrastructure\Persistence\Eloquent\Models\StockMovementModel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CatalogTest extends StoreTestCase
{
    public function test_shoppers_only_see_active_products(): void
    {
        $this->product('Visible');
        $this->product('Hidden', status: 'draft');

        $this->getJson('/api/v1/products')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Visible');
        $this->getJson('/api/v1/products/hidden')->assertNotFound();
    }

    public function test_filters_combine(): void
    {
        $sound = $this->category('Sound');
        $this->product('Cheap speaker', [['price_cents' => 100]], [$sound]);
        $this->product('Pricey speaker', [['price_cents' => 900]], [$sound]);
        $this->product('Sold out speaker', [['price_cents' => 100, 'stock' => 0]], [$sound]);
        $this->product('Cheap mug', [['price_cents' => 100]]);

        $names = $this->getJson('/api/v1/products?category=sound&max_cents=500&in_stock=1&search=SPEAKER')
            ->assertOk()->json('data.*.name');

        $this->assertSame(['Cheap speaker'], $names);
    }

    public function test_price_and_stock_filters_apply_to_the_same_variant(): void
    {
        $this->product('Mixed', [['price_cents' => 100, 'stock' => 0], ['price_cents' => 900, 'stock' => 5]]);

        $this->getJson('/api/v1/products?max_cents=500&in_stock=1')->assertJsonCount(0, 'data');
    }

    public function test_search_treats_wildcards_as_text(): void
    {
        $this->product('Plain');
        $this->product('100% cotton');

        $this->assertSame(['100% cotton'], $this->getJson('/api/v1/products?search=%25')->json('data.*.name'));
    }

    public function test_sale_rating_and_department_filters(): void
    {
        $sofas = $this->category('Sofas');
        $sofas->update(['department' => 'Home']);
        $sale = $this->product('Sale sofa', [['price_cents' => 100, 'compare_at_cents' => 200]], [$sofas]);
        $this->product('Plain shoe');
        $sale->reviews()->create(['user_id' => $this->actAs(Role::Customer)->id, 'rating' => 5, 'body' => 'Good']);

        foreach (['on_sale=1', 'min_rating=4', 'department=Home', 'slugs=sale-sofa,unknown'] as $filter) {
            $this->assertSame(['Sale sofa'], $this->getJson("/api/v1/products?{$filter}")->json('data.*.name'), $filter);
        }
        $this->getJson('/api/v1/products/sale-sofa')->assertJsonPath('data.compare_at_cents', 200);
    }

    public function test_best_selling_counts_only_paid_orders(): void
    {
        $user = $this->actAs(Role::Customer);
        foreach (['Unpaid' => ['pending', 9], 'Sold' => ['paid', 2]] as $name => [$status, $quantity]) {
            $product = $this->product($name);
            OrderModel::create([
                'number' => $name, 'user_id' => $user->id, 'status' => $status, 'subtotal_cents' => 1,
                'shipping_cents' => 0, 'total_cents' => 1, 'shipping_address' => [], 'placed_at' => now(),
            ])->items()->create([
                'product_id' => $product->id, 'product_variant_id' => $this->variantOf($product)->id,
                'product_name' => $name, 'sku' => $name, 'unit_price_cents' => 1, 'quantity' => $quantity,
            ]);
        }

        $this->assertSame(['Sold', 'Unpaid'], $this->getJson('/api/v1/products?sort=best_selling')->json('data.*.name'));
    }

    public function test_a_sale_price_must_be_lower_than_the_previous_one(): void
    {
        $this->actAs(Role::Admin);

        $this->postJson('/api/v1/admin/products', [
            'name' => 'X', 'description' => 'Text', 'status' => 'draft',
            'variants' => [['sku' => 'A', 'price_cents' => 500, 'compare_at_cents' => 500]],
        ])->assertUnprocessable();
    }

    public function test_listing_does_not_run_a_query_per_product(): void
    {
        $category = $this->category('Sound');
        $this->product('One', categories: [$category]);
        $count = function () {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->getJson('/api/v1/products')->assertOk();

            return count(DB::getQueryLog());
        };
        $withOne = $count();
        foreach (range(1, 8) as $n) {
            $this->product("More {$n}", categories: [$category]);
        }

        $this->assertSame($withOne, $count());
    }

    public function test_an_editor_creates_and_edits_a_product(): void
    {
        $this->actAs(Role::Editor);
        $category = $this->category('Sound');
        $payload = [
            'name' => 'Reef Radio', 'description' => 'Text', 'status' => 'active', 'category_ids' => [$category->id],
            'details' => [['label' => 'Material', 'value' => 'Oak']],
            'variants' => [
                ['sku' => 'R-1', 'color_name' => 'Red', 'color_hex' => '#ff0000', 'price_cents' => 500, 'stock' => 7],
                ['sku' => 'R-2', 'color_name' => 'Blue', 'color_hex' => '#0000ff', 'price_cents' => 700, 'stock' => 2],
            ],
        ];

        $created = $this->postJson('/api/v1/admin/products', $payload)->assertCreated()
            ->assertJsonPath('data.slug', 'reef-radio')->assertJsonPath('data.stock', 9)
            ->assertJsonPath('data.details.0.value', 'Oak')->json('data');
        $this->assertSame(2, StockMovementModel::where('reason', 'initial')->count());

        // Keep the first variant, drop the second. Stock sent for an existing variant is ignored.
        $payload['variants'] = [['id' => $created['variants'][0]['id'], 'stock' => 999, 'price_cents' => 650] + $payload['variants'][0]];
        $this->putJson("/api/v1/admin/products/{$created['id']}", $payload)->assertOk()
            ->assertJsonCount(1, 'data.variants')
            ->assertJsonPath('data.variants.0.price_cents', 650)
            ->assertJsonPath('data.variants.0.stock', 7);
    }

    public function test_a_product_rejects_repeated_options_and_skus(): void
    {
        $this->actAs(Role::Admin);
        $base = ['name' => 'X', 'description' => 'Text', 'status' => 'draft'];

        $this->postJson('/api/v1/admin/products', $base + ['variants' => [
            ['sku' => 'A', 'color_name' => 'Red', 'price_cents' => 1], ['sku' => 'B', 'color_name' => 'red', 'price_cents' => 1],
        ]])->assertUnprocessable();

        $this->product('Existing', [['sku' => 'TAKEN']]);
        $this->postJson('/api/v1/admin/products', $base + ['variants' => [['sku' => 'TAKEN', 'price_cents' => 1]]])
            ->assertUnprocessable();
        $this->assertSame(1, ProductModel::count(), 'A failed save must not leave half a product behind.');
    }

    public function test_stock_changes_are_recorded_and_never_negative(): void
    {
        $user = $this->actAs(Role::Editor);
        $variant = $this->variantOf($this->product('Mug', [['stock' => 3]]));
        $url = "/api/v1/admin/inventory/{$variant->id}/movements";

        $this->postJson($url, ['quantity' => -4, 'reason' => 'damage'])->assertUnprocessable();
        $this->postJson($url, ['quantity' => 5, 'reason' => 'restock'])->assertCreated()->assertJsonPath('data.stock', 8);
        $this->postJson($url, ['quantity' => 5, 'reason' => 'sale'])->assertUnprocessable();

        $this->getJson($url)->assertJsonCount(1, 'data')->assertJsonPath('data.0.user', $user->name);
    }

    public function test_inventory_search_matches_name_or_sku(): void
    {
        $this->actAs(Role::Editor);
        $this->product('Mug', [['sku' => 'AAA']]);
        $this->product('Lamp', [['sku' => 'BBB']]);

        $this->assertSame(['AAA'], $this->getJson('/api/v1/admin/inventory?search=mug')->json('data.*.sku'));
        $this->assertSame(['BBB'], $this->getJson('/api/v1/admin/inventory?search=bb')->json('data.*.sku'));
    }

    public function test_images_are_stored_and_removed(): void
    {
        Storage::fake('public');
        $this->actAs(Role::Editor);
        $product = $this->product('Mug');
        // A real 1x1 PNG, so the test does not need the GD extension.
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        $image = $this->post("/api/v1/admin/products/{$product->id}/images", [
            'image' => UploadedFile::fake()->createWithContent('photo.png', $png), 'color' => 'Red',
        ], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('data.0.color_name', 'Red')->json('data.0');
        $this->assertCount(1, Storage::disk('public')->allFiles());

        // A real upload: the fake one reports its type from the name instead of the content.
        $path = tempnam(sys_get_temp_dir(), 'upload');
        file_put_contents($path, '<?php echo 1;');
        $this->post("/api/v1/admin/products/{$product->id}/images", [
            'image' => new UploadedFile($path, 'shell.png', 'image/png', test: true),
        ], ['Accept' => 'application/json'])->assertUnprocessable();

        $this->deleteJson("/api/v1/admin/products/{$product->id}/images/{$image['id']}")->assertNoContent();
        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_a_category_cover_replaces_the_previous_one(): void
    {
        Storage::fake('public');
        $this->actAs(Role::Editor);
        $category = $this->category('Sofas');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        foreach ([1, 2] as $n) {
            $this->post("/api/v1/admin/categories/{$category->id}/image", [
                'image' => UploadedFile::fake()->createWithContent("{$n}.png", $png),
            ], ['Accept' => 'application/json'])->assertNoContent();
        }

        $this->assertCount(1, Storage::disk('public')->allFiles('categories'));
        $this->assertNotNull($this->getJson('/api/v1/categories')->json('data.0.image'));
    }

    public function test_a_category_with_products_cannot_be_deleted(): void
    {
        $this->actAs(Role::Admin);
        $category = $this->category('Sound');
        $product = $this->product('Speaker', categories: [$category]);

        $this->deleteJson("/api/v1/admin/categories/{$category->id}")->assertUnprocessable();
        $product->categories()->detach();
        $this->deleteJson("/api/v1/admin/categories/{$category->id}")->assertNoContent();
    }
}
