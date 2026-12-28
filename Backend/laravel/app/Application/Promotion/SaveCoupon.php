<?php

namespace App\Application\Promotion;

use App\Domain\Promotion\Coupon;
use App\Domain\Promotion\CouponKind;
use App\Domain\Promotion\CouponRepository;
use App\Domain\Shared\Money;
use App\Domain\Shared\NotFound;

final readonly class SaveCoupon
{
    public function __construct(private CouponRepository $coupons, private string $currency) {}

    /** @param array<string, mixed> $data */
    public function handle(?int $id, array $data): int
    {
        if ($id !== null && ! $this->coupons->exists($id)) {
            throw new NotFound('Coupon not found.');
        }

        return $this->coupons->save(new Coupon(
            id: $id,
            code: $data['code'],
            kind: CouponKind::from($data['kind']),
            value: (int) $data['value'],
            minSubtotal: new Money((int) ($data['min_subtotal_cents'] ?? 0), $this->currency),
            maxUses: isset($data['max_uses']) ? (int) $data['max_uses'] : null,
            oncePerCustomer: (bool) ($data['once_per_customer'] ?? true),
            endsAt: isset($data['ends_at']) ? new \DateTimeImmutable($data['ends_at']) : null,
            isActive: (bool) ($data['is_active'] ?? true),
        ));
    }
}
