<?php

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Domain\Order\OrderStatus;
use App\Domain\Promotion\Coupon;
use App\Domain\Promotion\CouponKind;
use App\Domain\Promotion\CouponRepository;
use App\Domain\Shared\Money;
use App\Infrastructure\Persistence\Eloquent\Models\CouponModel;
use App\Infrastructure\Persistence\Eloquent\Models\OrderModel;

final class EloquentCouponRepository implements CouponRepository
{
    public function find(string $code): ?Coupon
    {
        return $this->toDomain(CouponModel::where('code', Coupon::normalize($code))->first());
    }

    public function lock(string $code): ?Coupon
    {
        return $this->toDomain(CouponModel::where('code', Coupon::normalize($code))->lockForUpdate()->first());
    }

    public function exists(int $id): bool
    {
        return CouponModel::whereKey($id)->exists();
    }

    public function uses(string $code, ?int $userId = null): int
    {
        return OrderModel::where('coupon_code', $code)->where('status', '!=', OrderStatus::Cancelled->value)
            ->when($userId !== null, fn ($q) => $q->where('user_id', $userId))->count();
    }

    public function save(Coupon $coupon): int
    {
        return CouponModel::updateOrCreate(['id' => $coupon->id], [
            'code' => $coupon->code,
            'kind' => $coupon->kind->value,
            'value' => $coupon->value,
            'min_subtotal_cents' => $coupon->minSubtotal->cents,
            'max_uses' => $coupon->maxUses,
            'once_per_customer' => $coupon->oncePerCustomer,
            'ends_at' => $coupon->endsAt,
            'is_active' => $coupon->isActive,
        ])->id;
    }

    public function delete(int $id): void
    {
        CouponModel::whereKey($id)->delete();
    }

    private function toDomain(?CouponModel $m): ?Coupon
    {
        return $m === null ? null : new Coupon(
            $m->id, $m->code, CouponKind::from($m->kind), $m->value,
            new Money($m->min_subtotal_cents, config('store.currency')), $m->max_uses,
            $m->once_per_customer, $m->ends_at?->toDateTimeImmutable(), $m->is_active,
        );
    }
}
