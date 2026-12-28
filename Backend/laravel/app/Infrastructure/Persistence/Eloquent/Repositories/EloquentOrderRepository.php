<?php

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Domain\Order\Order;
use App\Domain\Order\OrderItem;
use App\Domain\Order\OrderRepository;
use App\Domain\Order\OrderStatus;
use App\Domain\Shared\Money;
use App\Infrastructure\Persistence\Eloquent\Models\OrderItemModel;
use App\Infrastructure\Persistence\Eloquent\Models\OrderModel;
use App\Infrastructure\Persistence\Eloquent\Models\OrderStatusChangeModel;

final class EloquentOrderRepository implements OrderRepository
{
    public function nextNumber(): string
    {
        // No 0/O or 1/I, so a customer can read it over the phone.
        $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

        do {
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $number = 'SHK-'.now()->format('ymd').'-'.$code;
        } while (OrderModel::where('number', $number)->exists());

        return $number;
    }

    public function idFor(string $number, string $email): ?int
    {
        return OrderModel::where('number', mb_strtoupper(trim($number)))
            ->whereHas('user', fn ($q) => $q->where('email', mb_strtolower(trim($email))))->value('id');
    }

    public function add(Order $order): Order
    {
        $model = OrderModel::create([
            'number' => $order->number,
            'user_id' => $order->userId,
            'address_id' => $order->addressId,
            'status' => $order->status()->value,
            'currency' => $order->total()->currency,
            'subtotal_cents' => $order->subtotal()->cents,
            'coupon_code' => $order->couponCode,
            'discount_cents' => $order->discount?->cents ?? 0,
            'shipping_cents' => $order->shipping->cents,
            'total_cents' => $order->total()->cents,
            'shipping_address' => $order->shippingAddress,
            'notes' => $order->notes,
            'placed_at' => $order->placedAt,
        ]);

        foreach ($order->items as $item) {
            $model->items()->create([
                'product_id' => $item->productId,
                'product_variant_id' => $item->variantId,
                'product_name' => $item->productName,
                'variant_label' => $item->variantLabel,
                'sku' => $item->sku,
                'unit_price_cents' => $item->unitPrice->cents,
                'quantity' => $item->quantity,
            ]);
        }
        $this->recordStatus($model->id, $order->status(), $order->userId);

        return $this->toDomain($model->load('items'));
    }

    public function lock(string $number): ?Order
    {
        $model = OrderModel::with('items')->where('number', $number)->lockForUpdate()->first();

        return $model ? $this->toDomain($model) : null;
    }

    public function saveStatus(Order $order, ?int $changedByUserId = null): void
    {
        OrderModel::whereKey($order->id)->update(['status' => $order->status()->value]);
        $this->recordStatus($order->id, $order->status(), $changedByUserId);
    }

    public function unpaidSince(\DateTimeImmutable $before): array
    {
        return OrderModel::where('status', OrderStatus::Pending->value)
            ->where('placed_at', '<', $before)->pluck('number')->all();
    }

    private function recordStatus(int $orderId, OrderStatus $status, ?int $userId): void
    {
        OrderStatusChangeModel::create(['order_id' => $orderId, 'user_id' => $userId, 'status' => $status->value]);
    }

    private function toDomain(OrderModel $m): Order
    {
        return new Order(
            $m->id, $m->number, $m->user_id, $m->address_id, $m->shipping_address,
            $m->items->map(fn (OrderItemModel $i) => new OrderItem(
                $i->product_id, $i->product_variant_id, $i->product_name, $i->variant_label,
                $i->sku, new Money($i->unit_price_cents, $m->currency), $i->quantity,
            ))->all(),
            new Money($m->shipping_cents, $m->currency), $m->notes,
            $m->placed_at->toDateTimeImmutable(), OrderStatus::from($m->status),
            $m->coupon_code, new Money($m->discount_cents ?? 0, $m->currency),
        );
    }
}
