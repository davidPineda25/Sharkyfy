<?php

namespace Tests\Feature;

use App\Domain\User\Role;
use App\Infrastructure\Persistence\Eloquent\Models\OrderModel;
use App\Infrastructure\Persistence\Eloquent\Models\PaymentModel;
use Illuminate\Database\QueryException;

/** Guards the relations that were broken in the first version of the models. */
class DatabaseRelationsTest extends StoreTestCase
{
    public function test_a_product_and_its_categories_reach_each_other(): void
    {
        $this->product('Filler');
        [$sound, $desk] = [$this->category('Sound'), $this->category('Desk')];
        $product = $this->product('Speaker', categories: [$desk]);

        $this->assertSame(['Desk'], $product->categories()->pluck('name')->all());
        $this->assertSame(['Speaker'], $desk->products()->pluck('products.name')->all());
        $this->assertSame(0, $sound->products()->count());
    }

    public function test_an_order_reaches_its_owner_address_items_and_payments(): void
    {
        $user = $this->actAs(Role::Customer);
        $address = $user->addresses()->create([
            'label' => 'Home', 'recipient' => 'A', 'phone' => '1', 'line1' => 'B', 'city' => 'C', 'state' => 'D',
        ]);
        $product = $this->product('Mug');
        $order = OrderModel::create([
            'number' => 'N1', 'user_id' => $user->id, 'address_id' => $address->id, 'status' => 'pending',
            'subtotal_cents' => 1, 'shipping_cents' => 0, 'total_cents' => 1, 'shipping_address' => [], 'placed_at' => now(),
        ]);
        $item = $order->items()->create([
            'product_id' => $product->id, 'product_variant_id' => $this->variantOf($product)->id,
            'product_name' => 'Mug', 'sku' => 'X', 'unit_price_cents' => 1, 'quantity' => 1,
        ]);
        $payment = PaymentModel::create([
            'order_id' => $order->id, 'provider' => 'sandbox', 'reference' => 'R', 'method' => 'card',
            'status' => 'pending', 'amount_cents' => 1,
        ]);

        $this->assertTrue($item->order->is($order));
        $this->assertTrue($item->product->is($product));
        $this->assertTrue($payment->order->is($order));
        $this->assertTrue($order->user->is($user));
        $this->assertTrue($address->orders->first()->is($order));
    }

    public function test_a_purchased_product_cannot_be_erased_from_the_database(): void
    {
        $this->test_an_order_reaches_its_owner_address_items_and_payments();

        $this->expectException(QueryException::class);
        OrderModel::first()->items->first()->product->forceDelete();
    }
}
