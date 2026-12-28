<?php

namespace Database\Seeders;

use App\Application\Order\AdvanceOrder;
use App\Application\Order\CancelOrder;
use App\Application\Order\PlaceOrder;
use App\Application\Payment\PayOrder;
use App\Domain\Order\Order;
use App\Domain\Order\OrderNotifier;
use App\Domain\Order\OrderStatus;
use App\Domain\Payment\PaymentMethod;
use App\Infrastructure\Persistence\Eloquent\Models\OrderModel;
use App\Infrastructure\Persistence\Eloquent\Models\OrderStatusChangeModel;
use App\Infrastructure\Persistence\Eloquent\Models\PaymentModel;
use App\Infrastructure\Persistence\Eloquent\Models\ProductVariantModel;
use App\Infrastructure\Persistence\Eloquent\Models\UserModel;
use Illuminate\Database\Seeder;

/** Two weeks of sample orders, created through the real use cases. */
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
            [13, 'laura', ['SF1066-SPEWHI' => 2], 'nequi', [$P, $S, $D]],
            [12, 'andres', ['SF1079-BLACK' => 1], 'card', [$P, $S, $D]],
            [11, 'sofia', ['SF1060-BLUE' => 1, 'SF1119-CLEAR' => 1], 'pse', [$P, $S, $D]],
            [9, 'laura', ['SF1027-COBAL' => 1, 'SF1053-MIDNI' => 2], 'card', [$P, $S, $D]],
            [8, 'customer', ['SF1112-RED-CABIN55C' => 1], 'card', [$P, $S, $D]],
            [7, 'andres', ['SF1081-BLACK' => 1, 'SF1063-CLEAR' => 2], 'nequi', [$P, $S, $D]],
            [5, 'sofia', ['SF1003-DEETEA' => 1], 'card', [$P, $S]],
            [4, 'customer', ['SF1046-GREY' => 2, 'SF1043-SEAGRE' => 1], 'pse', [$P, $S]],
            [3, 'laura', ['SF1102-ORANG' => 1], 'card', [$P]],
            [2, 'andres', ['SF1135-BLACK' => 1, 'SF1143-BLACK-3639' => 2], 'nequi', [$P]],
            [1, 'customer', ['SF1037-BLACOR' => 1, 'SF1062-CLEAR' => 1], 'card', []],
            [0, 'andres', ['SF1075-WHITE' => 1], 'nequi', []],
            [5, 'sofia', ['SF1018-BLACK' => 1], null, []],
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
    }
}
