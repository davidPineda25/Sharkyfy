<?php

namespace Database\Seeders;

use App\Application\Order\AdvanceOrder;
use App\Application\Order\CancelOrder;
use App\Application\Order\PlaceOrder;
use App\Application\Payment\PayOrder;
use App\Application\Review\WriteReview;
use App\Domain\Order\Order;
use App\Domain\Order\OrderNotifier;
use App\Domain\Order\OrderStatus;
use App\Domain\Payment\PaymentMethod;
use App\Infrastructure\Persistence\Eloquent\Models\OrderModel;
use App\Infrastructure\Persistence\Eloquent\Models\OrderStatusChangeModel;
use App\Infrastructure\Persistence\Eloquent\Models\PaymentModel;
use App\Infrastructure\Persistence\Eloquent\Models\ProductVariantModel;
use App\Infrastructure\Persistence\Eloquent\Models\ReviewModel;
use App\Infrastructure\Persistence\Eloquent\Models\UserModel;
use Illuminate\Database\Seeder;

/** Two weeks of sample orders and reviews, created through the real use cases. */
class DemoActivitySeeder extends Seeder
{
    public function run(): void
    {
        if (OrderModel::exists()) {
            return;
        }

        app()->instance(OrderNotifier::class, new class implements OrderNotifier
        {
            public function orderPaid(Order $order): void {}
        });

        $admin = UserModel::where('email', 'admin@sharkyfy.test')->value('id');
        $P = OrderStatus::Preparing;
        $S = OrderStatus::Shipped;
        $D = OrderStatus::Delivered;

        // days ago, customer, [sku => quantity], method, fulfilment steps
        $orders = [
            [13, 'laura', ['REEF-REE' => 2], 'nequi', [$P, $S, $D]],
            [12, 'andres', ['MAKO-FOA' => 1], 'card', [$P, $S, $D]],
            [11, 'sofia', ['TIDAL-MIS-500ML' => 2, 'POLAR-ABY' => 1], 'pse', [$P, $S, $D]],
            [9, 'laura', ['ANGL-REE' => 1, 'KELP-PEA' => 2], 'card', [$P, $S, $D]],
            [8, 'customer', ['NAUT-LAG' => 1], 'card', [$P, $S, $D]],
            [7, 'andres', ['SONAR-LAG' => 1, 'REEF-MIS' => 4], 'nequi', [$P, $S, $D]],
            [6, 'sofia', ['GEYS-PEA' => 1, 'REEF-FOA' => 2], 'pse', [$P, $S]],
            [5, 'laura', ['DEPTH-REE' => 1], 'card', [$P, $S]],
            [4, 'customer', ['TIDAL-LAG-750ML' => 1], 'nequi', [$P, $S]],
            [3, 'andres', ['EDDY-MIS' => 1], 'card', [$P]],
            [2, 'sofia', ['DORSAL-REE-80IN' => 1, 'POLAR-FOA' => 1], 'pse', [$P]],
            [1, 'laura', ['MAKO-MIS' => 1, 'ANGL-MIS' => 1], 'card', []],
            [0, 'andres', ['KELP-REE' => 1, 'TIDAL-FOA-500ML' => 1], 'nequi', []],
            [5, 'sofia', ['SONAR-REE' => 1], null, []],
        ];

        foreach ($orders as [$daysAgo, $customer, $skus, $method, $steps]) {
            $user = UserModel::where('email', "{$customer}@sharkyfy.test")->first();
            $quantities = [];
            foreach ($skus as $sku => $quantity) {
                $quantities[ProductVariantModel::where('sku', $sku)->valueOrFail('id')] = $quantity;
            }
            $order = app(PlaceOrder::class)->handle($user->id, $user->addresses()->value('id'), $quantities, null);

            if ($method === null) {
                app(CancelOrder::class)->handle($order->number, $user->id);
            } else {
                app(PayOrder::class)->handle($order->number, $user->id, PaymentMethod::from($method), []);
            }
            foreach ($steps as $step) {
                app(AdvanceOrder::class)->handle($order->number, $step, $admin);
            }

            $at = $daysAgo === 0 ? now()->subMinutes(20) : now()->subDays($daysAgo)->setTime(10 + $daysAgo % 8, 15);
            OrderModel::whereKey($order->id)->update(['placed_at' => $at, 'created_at' => $at]);
            PaymentModel::where('order_id', $order->id)->update(['paid_at' => $method ? $at : null, 'created_at' => $at]);
            foreach (OrderStatusChangeModel::where('order_id', $order->id)->orderBy('id')->get() as $i => $change) {
                $change->forceFill(['created_at' => min(now(), $at->copy()->addHours(max(0, $i - 1) * 9))])->save();
            }
        }

        foreach ([
            ['andres', 'mako-headphones', 5, 'Wore them on a ten hour bus ride and forgot I had them on. The color is brighter in person, in a good way.'],
            ['laura', 'mako-headphones', 4, 'Great sound. I would have liked a hard case instead of the pouch.'],
            ['sofia', 'tidal-bottle', 5, 'Ice still there the next morning. The loop on the cap is what sold me.'],
            ['laura', 'reef-mug', 5, 'Finally a handle that fits my whole hand. Bought two, now I want four.'],
            ['andres', 'reef-mug', 4, 'Heavier than it looks, keeps coffee hot for a while.'],
            ['laura', 'angler-lamp', 5, 'The arm stays exactly where you leave it.'],
            ['customer', 'nautilus-keyboard', 4, 'Lovely to type on. My office mates have opinions about the noise.'],
            ['andres', 'sonar-speaker', 5, 'Put it in a corner and it fills the living room.'],
            ['sofia', 'geyser-kettle', 4, 'Very precise pour. Takes a minute longer than my old one to boil.'],
            ['sofia', 'polar-shades', 5, 'Comfortable even after a full day by the sea.'],
        ] as $i => [$customer, $slug, $rating, $body]) {
            app(WriteReview::class)->handle(
                UserModel::where('email', "{$customer}@sharkyfy.test")->value('id'), $slug, $rating, $body,
            );
            $at = now()->subDays(10 - $i);
            ReviewModel::latest('id')->first()->forceFill(['created_at' => $at, 'updated_at' => $at])->save();
        }
    }
}
