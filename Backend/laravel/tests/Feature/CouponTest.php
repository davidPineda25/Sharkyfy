<?php

namespace Tests\Feature;

use App\Domain\User\Role;
use App\Infrastructure\Persistence\Eloquent\Models\CouponModel;
use App\Infrastructure\Persistence\Eloquent\Models\OrderModel;
use App\Infrastructure\Persistence\Eloquent\Models\PaymentModel;
use App\Infrastructure\Persistence\Eloquent\Models\ProductVariantModel;
use Illuminate\Support\Facades\Mail;

class CouponTest extends StoreTestCase
{
    private ProductVariantModel $variant;

    private int $addressId;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config(['store.shipping_fee_cents' => 50000, 'store.free_shipping_from_cents' => 10000000]);
        $this->variant = $this->variantOf($this->product('Lamp', [['price_cents' => 200000, 'stock' => 20]]));
        $this->addressId = $this->actAs(Role::Customer)->addresses()->create([
            'label' => 'Home', 'recipient' => 'Ana', 'phone' => '1', 'line1' => 'Street', 'city' => 'Bogota', 'state' => 'DC',
        ])->id;
    }

    private function coupon(array $attributes = []): CouponModel
    {
        return CouponModel::create($attributes + ['code' => 'TEN', 'kind' => 'percent', 'value' => 10]);
    }

    private function send(string $url, string $code, int $quantity = 1)
    {
        return $this->postJson("/api/v1/{$url}", [
            'address_id' => $this->addressId, 'coupon' => $code,
            'items' => [['variant_id' => $this->variant->id, 'quantity' => $quantity]],
        ]);
    }

    public function test_a_coupon_lowers_the_order_and_the_payment(): void
    {
        $this->coupon();

        $this->send('cart/quote', ' ten ')->assertJsonPath('data.discount_cents', 20000)->assertJsonPath('data.total_cents', 230000);
        $number = $this->send('orders', 'ten')->assertCreated()
            ->assertJsonPath('data.coupon_code', 'TEN')->assertJsonPath('data.total_cents', 230000)->json('data.number');
        $this->postJson("/api/v1/orders/{$number}/pay", ['method' => 'card'])->assertOk();

        $this->assertSame(230000, PaymentModel::first()->amount_cents);
    }

    public function test_a_coupon_is_used_once_until_its_order_is_cancelled(): void
    {
        $this->coupon();
        $number = $this->send('orders', 'TEN')->assertCreated()->json('data.number');

        $this->send('orders', 'TEN')->assertUnprocessable();
        $this->send('cart/quote', 'TEN')->assertOk()->assertJsonPath('data.discount_cents', 0)
            ->assertJsonPath('data.coupon_problem', 'You have already used this coupon.');

        $this->postJson("/api/v1/orders/{$number}/cancel")->assertOk();
        $this->send('orders', 'TEN')->assertCreated();
    }

    public function test_limits_are_enforced(): void
    {
        $this->coupon(['code' => 'OLD', 'ends_at' => now()->subDay()]);
        $this->coupon(['code' => 'OFF', 'is_active' => false]);
        $this->coupon(['code' => 'MIN', 'min_subtotal_cents' => 300000]);
        $this->coupon(['code' => 'ONE', 'max_uses' => 1, 'once_per_customer' => false]);

        foreach (['OLD', 'OFF', 'MIN', 'UNKNOWN'] as $code) {
            $this->send('orders', $code)->assertUnprocessable();
        }
        $this->send('orders', 'MIN', 2)->assertCreated();
        $this->send('orders', 'ONE')->assertCreated();
        $this->send('orders', 'ONE')->assertUnprocessable();
        $this->assertSame(2, OrderModel::count());
    }

    public function test_an_amount_never_exceeds_the_subtotal(): void
    {
        $this->coupon(['code' => 'BIG', 'kind' => 'amount', 'value' => 99999999]);

        $this->send('cart/quote', 'BIG')->assertJsonPath('data.discount_cents', 200000)->assertJsonPath('data.total_cents', 50000);
    }

    public function test_only_an_admin_manages_coupons(): void
    {
        $this->actAs(Role::Editor);
        $this->postJson('/api/v1/admin/coupons', ['code' => 'x', 'kind' => 'percent', 'value' => 5])->assertForbidden();

        $this->actAs(Role::Admin);
        $id = $this->postJson('/api/v1/admin/coupons', ['code' => 'spring', 'kind' => 'percent', 'value' => 5])->assertCreated()->json('data.id');
        $this->postJson('/api/v1/admin/coupons', ['code' => 'SPRING', 'kind' => 'percent', 'value' => 5])->assertUnprocessable();
        $this->putJson("/api/v1/admin/coupons/{$id}", ['code' => 'SPRING', 'kind' => 'percent', 'value' => 101])->assertUnprocessable();
        $this->getJson('/api/v1/admin/coupons')->assertJsonPath('data.0.code', 'SPRING')->assertJsonPath('data.0.uses', 0);
        $this->deleteJson("/api/v1/admin/coupons/{$id}")->assertNoContent();
    }

    public function test_the_store_announces_the_welcome_coupon_only_while_it_works(): void
    {
        config(['store.welcome_coupon' => 'HELLO']);
        $this->getJson('/api/v1/store')->assertOk()
            ->assertJsonPath('data.free_shipping_from_cents', 10000000)->assertJsonPath('data.welcome_offer', null);

        $coupon = $this->coupon(['code' => 'HELLO']);
        $this->getJson('/api/v1/store')->assertJsonPath('data.welcome_offer.code', 'HELLO');

        $coupon->update(['is_active' => false]);
        $this->getJson('/api/v1/store')->assertJsonPath('data.welcome_offer', null);
    }
}
