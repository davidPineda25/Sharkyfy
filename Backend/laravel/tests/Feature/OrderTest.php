<?php

namespace Tests\Feature;

use App\Domain\User\Role;
use App\Infrastructure\Mail\OrderPaidMail;
use App\Infrastructure\Persistence\Eloquent\Models\OrderModel;
use App\Infrastructure\Persistence\Eloquent\Models\PaymentModel;
use App\Infrastructure\Persistence\Eloquent\Models\ProductVariantModel;
use App\Infrastructure\Persistence\Eloquent\Models\UserModel;
use Illuminate\Support\Facades\Mail;

class OrderTest extends StoreTestCase
{
    private UserModel $customer;

    private ProductVariantModel $variant;

    private int $addressId;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config(['store.shipping_fee_cents' => 500, 'store.free_shipping_from_cents' => 10000]);
        $this->variant = $this->variantOf($this->product('Mug', [['price_cents' => 2000, 'stock' => 5, 'color_name' => 'Red']]));
        $this->customer = $this->actAs(Role::Customer);
        $this->addressId = $this->customer->addresses()->create([
            'label' => 'Home', 'recipient' => 'Ana', 'phone' => '1', 'line1' => 'Street', 'city' => 'Bogota', 'state' => 'DC',
        ])->id;
    }

    private function place(int $quantity = 2)
    {
        return $this->postJson('/api/v1/orders', [
            'address_id' => $this->addressId,
            'items' => [['variant_id' => $this->variant->id, 'quantity' => $quantity, 'price_cents' => 1]],
        ]);
    }

    private function pay(string $number, string $simulate = 'approve')
    {
        return $this->postJson("/api/v1/orders/{$number}/pay", ['method' => 'card', 'simulate' => $simulate]);
    }

    public function test_the_server_sets_prices_and_reserves_stock(): void
    {
        $this->place()->assertCreated()
            ->assertJsonPath('data.subtotal_cents', 4000)
            ->assertJsonPath('data.shipping_cents', 500)
            ->assertJsonPath('data.total_cents', 4500)
            ->assertJsonPath('data.items.0.variant_label', 'Red')
            ->assertJsonPath('data.status', 'pending');

        $this->assertSame(3, $this->variant->fresh()->stock);
        $this->place(5)->assertUnprocessable();
        $this->assertSame(3, $this->variant->fresh()->stock);
    }

    public function test_quote_flags_what_cannot_be_bought(): void
    {
        $this->postJson('/api/v1/cart/quote', ['items' => [
            ['variant_id' => $this->variant->id, 'quantity' => 6], ['variant_id' => 999, 'quantity' => 1],
        ]])->assertOk()
            ->assertJsonPath('data.can_checkout', false)
            ->assertJsonPath('data.lines.0.problem', 'Only 5 left.')
            ->assertJsonPath('data.lines.1.problem', 'This product is no longer available.');

        $this->postJson('/api/v1/cart/quote', ['items' => [['variant_id' => $this->variant->id, 'quantity' => 5]]])
            ->assertJsonPath('data.shipping_cents', 0)->assertJsonPath('data.can_checkout', true);
    }

    public function test_an_order_is_paid_once_after_a_declined_attempt(): void
    {
        $number = $this->place()->json('data.number');

        $this->pay($number, 'decline')->assertOk()->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.payments.0.status', 'declined');
        Mail::assertNothingQueued();

        $this->pay($number)->assertOk()->assertJsonPath('data.status', 'paid');
        Mail::assertQueued(OrderPaidMail::class, 1);

        $this->pay($number)->assertUnprocessable();
        $this->assertSame(1, PaymentModel::where('status', 'approved')->count());
    }

    public function test_a_payment_in_progress_blocks_paying_again_and_cancelling(): void
    {
        $number = $this->place()->json('data.number');
        PaymentModel::create([
            'order_id' => OrderModel::value('id'), 'provider' => 'x', 'reference' => 'R', 'method' => 'card',
            'status' => 'pending', 'amount_cents' => 4500,
        ]);

        $this->pay($number)->assertUnprocessable();
        $this->postJson("/api/v1/orders/{$number}/cancel")->assertUnprocessable();
    }

    public function test_cancelling_returns_the_units_only_once(): void
    {
        $number = $this->place()->json('data.number');

        $this->postJson("/api/v1/orders/{$number}/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->assertSame(5, $this->variant->fresh()->stock);
        $this->postJson("/api/v1/orders/{$number}/cancel")->assertUnprocessable();
        $this->assertSame(5, $this->variant->fresh()->stock);
    }

    public function test_orders_are_private(): void
    {
        $number = $this->place()->json('data.number');
        $this->actAs(Role::Customer);

        $this->getJson("/api/v1/orders/{$number}")->assertNotFound();
        $this->pay($number)->assertNotFound();
        $this->postJson("/api/v1/orders/{$number}/cancel")->assertNotFound();
        $this->postJson('/api/v1/orders', [
            'address_id' => $this->addressId, 'items' => [['variant_id' => $this->variant->id, 'quantity' => 1]],
        ])->assertNotFound();
    }

    public function test_history_survives_catalog_and_address_changes(): void
    {
        $number = $this->place()->json('data.number');
        $this->variant->product->update(['name' => 'Renamed']);
        $this->variant->update(['price_cents' => 99999]);
        $this->variant->product->delete();
        $this->deleteJson("/api/v1/addresses/{$this->addressId}")->assertNoContent();

        $this->getJson("/api/v1/orders/{$number}")->assertOk()
            ->assertJsonPath('data.items.0.product_name', 'Mug')
            ->assertJsonPath('data.total_cents', 4500)
            ->assertJsonPath('data.shipping_address.city', 'Bogota');
    }

    public function test_staff_move_an_order_forward_step_by_step(): void
    {
        $number = $this->place()->json('data.number');
        $this->pay($number);

        $this->actAs(Role::Editor);
        $this->putJson("/api/v1/admin/orders/{$number}/status", ['status' => 'preparing'])->assertForbidden();

        $this->actAs(Role::Admin);
        $url = "/api/v1/admin/orders/{$number}/status";
        $this->putJson($url, ['status' => 'delivered'])->assertUnprocessable();
        $this->putJson($url, ['status' => 'preparing'])->assertOk()->assertJsonPath('data.next_statuses', ['shipped']);
        $this->putJson($url, ['status' => 'shipped'])->assertOk();
        $this->putJson($url, ['status' => 'refunded'])->assertUnprocessable();
        $this->putJson($url, ['status' => 'delivered'])->assertOk();
    }

    public function test_a_refund_returns_units_that_never_shipped(): void
    {
        $number = $this->place()->json('data.number');
        $this->pay($number);
        $this->actAs(Role::Admin);

        $this->postJson("/api/v1/admin/orders/{$number}/refund")->assertOk()
            ->assertJsonPath('data.status', 'refunded')->assertJsonPath('data.payments.0.status', 'refunded');
        $this->assertSame(5, $this->variant->fresh()->stock);
        $this->postJson("/api/v1/admin/orders/{$number}/refund")->assertUnprocessable();
    }

    public function test_unpaid_orders_release_their_stock(): void
    {
        $this->place();
        $this->artisan('orders:release-unpaid')->assertSuccessful();
        $this->assertSame(3, $this->variant->fresh()->stock);

        OrderModel::query()->update(['placed_at' => now()->subHours(2)]);
        $this->artisan('orders:release-unpaid')->assertSuccessful();
        $this->assertSame(5, $this->variant->fresh()->stock);
        $this->assertSame('cancelled', OrderModel::value('status'));
    }
}
