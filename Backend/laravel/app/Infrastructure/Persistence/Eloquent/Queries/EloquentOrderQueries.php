<?php

namespace App\Infrastructure\Persistence\Eloquent\Queries;

use App\Application\Order\OrderQueries;
use App\Application\Shared\Page;
use App\Domain\Order\OrderStatus;
use App\Infrastructure\Persistence\Eloquent\Models\OrderItemModel;
use App\Infrastructure\Persistence\Eloquent\Models\OrderModel;
use App\Infrastructure\Persistence\Eloquent\Models\OrderStatusChangeModel;
use App\Infrastructure\Persistence\Eloquent\Models\PaymentModel;

final class EloquentOrderQueries implements OrderQueries
{
    use BuildsPages, LinksMedia;

    public function ofCustomer(int $userId, int $page): Page
    {
        $query = OrderModel::with(['items.product.images', 'items.variant'])->where('user_id', $userId)
            ->latest('placed_at')->latest('id');

        return $this->page($query, $page, 10, fn (OrderModel $o) => $this->summary($o) + [
            'items' => $o->items->map($this->item(...))->all(),
        ]);
    }

    public function detail(string $number, ?int $ownerId = null): ?array
    {
        $order = OrderModel::with(['items.product.images', 'items.variant', 'payments', 'statusChanges.user', 'user'])
            ->where('number', $number)
            ->when($ownerId !== null, fn ($q) => $q->where('user_id', $ownerId))->first();

        if ($order === null) {
            return null;
        }

        return $this->summary($order) + [
            'subtotal_cents' => $order->subtotal_cents,
            'coupon_code' => $order->coupon_code,
            'discount_cents' => $order->discount_cents,
            'shipping_cents' => $order->shipping_cents,
            'shipping_address' => $order->shipping_address,
            'notes' => $order->notes,
            'customer' => ['name' => $order->user->name, 'email' => $order->user->email],
            'next_statuses' => array_values(array_map(
                fn (OrderStatus $s) => $s->value,
                array_filter(OrderStatus::from($order->status)->next(), fn (OrderStatus $s) => $s->isFulfilmentStep()),
            )),
            'items' => $order->items->map($this->item(...))->all(),
            'payments' => $order->payments->map(fn (PaymentModel $p) => [
                'reference' => $p->reference,
                'method' => $p->method,
                'status' => $p->status,
                'amount_cents' => $p->amount_cents,
                'failure_reason' => $p->failure_reason,
                'created_at' => $p->created_at->toIso8601String(),
            ])->all(),
            'history' => $order->statusChanges->map(fn (OrderStatusChangeModel $c) => [
                'status' => $c->status,
                'at' => $c->created_at->toIso8601String(),
            ] + ($ownerId === null ? ['by' => $c->user?->name] : []))->all(),
        ];
    }

    public function tracking(string $number, string $email): ?array
    {
        $order = OrderModel::with(['items.product.images', 'items.variant', 'statusChanges'])
            ->where('number', mb_strtoupper(trim($number)))
            ->whereHas('user', fn ($q) => $q->where('email', mb_strtolower(trim($email))))->first();

        return $order === null ? null : [
            'number' => $order->number,
            'status' => $order->status,
            'placed_at' => $order->placed_at->toIso8601String(),
            'city' => $order->shipping_address['city'] ?? null,
            'items' => $order->items->map(fn (OrderItemModel $i) => [
                'product_name' => $i->product_name,
                'variant_label' => $i->variant_label,
                'quantity' => $i->quantity,
                'image' => $this->photoOf($i->product, $i->variant->color_name),
            ])->all(),
            'history' => $order->statusChanges->map(fn (OrderStatusChangeModel $c) => [
                'status' => $c->status, 'at' => $c->created_at->toIso8601String(),
            ])->all(),
        ];
    }

    public function all(?string $search, ?string $status, int $page): Page
    {
        $query = OrderModel::with('user')->withSum('items', 'quantity')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search, fn ($q) => $q->where(fn ($q) => $this->contains($q, ['number'], $search)
                ->orWhereHas('user', fn ($q) => $this->contains($q, ['name', 'email'], $search))))
            ->latest('placed_at')->latest('id');

        return $this->page($query, $page, 20, fn (OrderModel $o) => $this->summary($o) + [
            'customer' => ['name' => $o->user->name, 'email' => $o->user->email],
            'units' => (int) $o->items_sum_quantity,
        ]);
    }

    /** @return array<string, mixed> */
    private function summary(OrderModel $o): array
    {
        return [
            'number' => $o->number,
            'status' => $o->status,
            'total_cents' => $o->total_cents,
            'currency' => $o->currency,
            'placed_at' => $o->placed_at->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> */
    private function item(OrderItemModel $i): array
    {
        return [
            'product_name' => $i->product_name,
            'product_slug' => $i->product->slug,
            'image' => $this->photoOf($i->product, $i->variant->color_name),
            'variant_label' => $i->variant_label,
            'sku' => $i->sku,
            'unit_price_cents' => $i->unit_price_cents,
            'quantity' => $i->quantity,
        ];
    }
}
