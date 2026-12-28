<?php

namespace Tests\Feature;

use App\Domain\User\Role;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;

class PanelTest extends StoreTestCase
{
    public function test_each_role_reaches_only_its_part_of_the_panel(): void
    {
        $access = [
            '/api/v1/admin/dashboard' => [200, 200, 403],
            '/api/v1/admin/products' => [200, 200, 403],
            '/api/v1/admin/categories' => [200, 200, 403],
            '/api/v1/admin/inventory' => [200, 200, 403],
            '/api/v1/admin/orders' => [200, 200, 403],
            '/api/v1/admin/reviews' => [200, 200, 403],
            '/api/v1/admin/support/tickets' => [200, 200, 403],
            '/api/v1/admin/coupons' => [200, 403, 403],
            '/api/v1/admin/payments' => [200, 403, 403],
            '/api/v1/admin/users' => [200, 403, 403],
        ];

        foreach (array_keys($access) as $url) {
            $this->getJson($url)->assertUnauthorized();
        }
        foreach ([Role::Admin, Role::Editor, Role::Customer] as $i => $role) {
            $this->actAs($role);
            foreach ($access as $url => $expected) {
                $this->assertSame($expected[$i], $this->getJson($url)->status(), "{$role->value} on {$url}");
            }
        }
    }

    public function test_only_paid_orders_count_as_sales_and_verify_reviews(): void
    {
        Mail::fake();
        config(['store.shipping_fee_cents' => 500, 'store.free_shipping_from_cents' => 10000]);
        $variant = $this->variantOf($this->product('Mug', [['price_cents' => 2000]]));
        $customer = $this->actAs(Role::Customer);
        $addressId = $customer->addresses()->create([
            'label' => 'Home', 'recipient' => 'Ana', 'phone' => '1', 'line1' => 'Street', 'city' => 'Bogota', 'state' => 'DC',
        ])->id;
        $place = fn () => $this->postJson('/api/v1/orders', [
            'address_id' => $addressId, 'items' => [['variant_id' => $variant->id, 'quantity' => 1]],
        ])->assertCreated()->json('data.number');
        $dashboard = function () {
            $this->actAs(Role::Admin);

            return $this->getJson('/api/v1/admin/dashboard')->assertOk()->assertJsonCount(14, 'data.sales');
        };

        $unpaid = $place();
        $this->postJson('/api/v1/products/mug/reviews', ['rating' => 5, 'body' => 'Good'])->assertCreated();
        $this->getJson('/api/v1/products/mug/reviews')->assertJsonPath('data.0.is_verified', false);
        $dashboard()->assertJsonPath('data.revenue_cents', 0);

        Sanctum::actingAs($customer);
        $this->postJson("/api/v1/orders/{$unpaid}/pay", ['method' => 'card'])->assertOk();
        $this->getJson('/api/v1/products/mug/reviews')->assertJsonPath('data.0.is_verified', true);
        $dashboard()->assertJsonPath('data.revenue_cents', 2500)->assertJsonPath('data.orders', 1)
            ->assertJsonPath('data.top_products.0.units', 1);
    }
}
