<?php

namespace App\Infrastructure\Persistence\Eloquent\Queries;

use App\Application\Promotion\CouponQueries;
use App\Domain\Order\OrderStatus;
use App\Infrastructure\Persistence\Eloquent\Models\CouponModel;
use App\Infrastructure\Persistence\Eloquent\Models\OrderModel;

final class EloquentCouponQueries implements CouponQueries
{
    public function all(): array
    {
        $uses = OrderModel::whereNotNull('coupon_code')->where('status', '!=', OrderStatus::Cancelled->value)
            ->selectRaw('coupon_code, COUNT(*) as uses, SUM(discount_cents) as cents')
            ->groupBy('coupon_code')->get()->keyBy('coupon_code');

        return CouponModel::latest('id')->get()->map(fn (CouponModel $c) => $c->only([
            'id', 'code', 'kind', 'value', 'min_subtotal_cents', 'max_uses', 'once_per_customer', 'is_active',
        ]) + [
            'ends_at' => $c->ends_at?->toIso8601String(),
            'uses' => (int) ($uses[$c->code]->uses ?? 0),
            'discounted_cents' => (int) ($uses[$c->code]->cents ?? 0),
        ])->all();
    }
}
