<?php

namespace App\Application\Promotion;

use App\Domain\Promotion\Coupon;
use App\Domain\Promotion\CouponRepository;
use App\Domain\Shared\Money;
use App\Domain\Shared\RuleViolation;

final readonly class ApplyCoupon
{
    public function __construct(private CouponRepository $coupons) {}

    /**
     * @param  bool  $reserve  locks the coupon; only while placing an order
     * @return array{Coupon, Money} the coupon and what it takes off
     */
    public function handle(string $code, Money $subtotal, ?int $userId, bool $reserve = false): array
    {
        $coupon = ($reserve ? $this->coupons->lock($code) : $this->coupons->find($code))
            ?? throw new RuleViolation('We do not know this coupon. Check the code.');

        $problem = $coupon->problem(
            $subtotal,
            $this->coupons->uses($coupon->code),
            $userId === null ? 0 : $this->coupons->uses($coupon->code, $userId),
            new \DateTimeImmutable,
        );
        if ($problem !== null) {
            throw new RuleViolation($problem);
        }

        return [$coupon, $coupon->discountFor($subtotal)];
    }
}
