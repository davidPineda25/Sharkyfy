<?php

namespace App\Application\Promotion;

use App\Domain\Promotion\CouponRepository;

/** The coupon the store announces to every visitor, while a new customer can still use it. */
class WelcomeOffer
{
    public function __construct(private CouponRepository $coupons) {}

    /** @return array{code: string, kind: string, value: int, min_subtotal_cents: int}|null */
    public function handle(string $code): ?array
    {
        $coupon = $code === '' ? null : $this->coupons->find($code);
        if ($coupon === null) {
            return null;
        }
        $problem = $coupon->problem($coupon->minSubtotal, $this->coupons->uses($coupon->code), 0, new \DateTimeImmutable);

        return $problem !== null ? null : [
            'code' => $coupon->code,
            'kind' => $coupon->kind->value,
            'value' => $coupon->value,
            'min_subtotal_cents' => $coupon->minSubtotal->cents,
        ];
    }
}
