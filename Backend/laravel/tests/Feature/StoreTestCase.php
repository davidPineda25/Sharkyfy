<?php

namespace Tests\Feature;

use App\Domain\User\Role;
use App\Infrastructure\Persistence\Eloquent\Models\CategoryModel;
use App\Infrastructure\Persistence\Eloquent\Models\ProductModel;
use App\Infrastructure\Persistence\Eloquent\Models\ProductVariantModel;
use App\Infrastructure\Persistence\Eloquent\Models\UserModel;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

abstract class StoreTestCase extends TestCase
{
    use RefreshDatabase;

    private int $counter = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    protected function actAs(Role $role): UserModel
    {
        $user = UserModel::factory()->create();
        $user->assignRole($role->value);
        Sanctum::actingAs($user);

        return $user;
    }

    protected function category(string $name): CategoryModel
    {
        return CategoryModel::create(['name' => $name, 'slug' => strtolower($name)]);
    }

    /** @param list<array<string, mixed>> $variants */
    protected function product(string $name, array $variants = [[]], array $categories = [], string $status = 'active'): ProductModel
    {
        $product = ProductModel::create([
            'name' => $name, 'slug' => str($name)->slug(), 'description' => 'Text', 'status' => $status,
        ]);
        $product->categories()->sync(array_map(fn ($c) => $c->id, $categories));
        foreach ($variants as $variant) {
            $product->variants()->create($variant + ['sku' => 'SKU-'.++$this->counter, 'price_cents' => 1000000, 'stock' => 10]);
        }

        return $product;
    }

    protected function variantOf(ProductModel $product): ProductVariantModel
    {
        return $product->variants()->first();
    }
}
