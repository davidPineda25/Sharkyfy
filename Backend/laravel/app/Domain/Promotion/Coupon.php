<?php

namespace App\Domain\Promotion;

use App\Domain\Shared\Money;
use App\Domain\Shared\RuleViolation;

final readonly class Coupon
{
    public string $code;

    public function __construct(
        public ?int $id,
        string $code,
        public CouponKind $kind,
        /** A percentage from 1 to 100, or an amount in cents. */
        public int $value,
        public Money $minSubtotal,
        public ?int $maxUses,
        public bool $oncePerCustomer,
        public ?\DateTimeImmutable $endsAt,
        public bool $isActive,
    ) {
        $this->code = self::normalize($code);
        if ($value < 1 || ($kind === CouponKind::Percent && $value > 100)) {
            throw new RuleViolation('A percentage goes from 1 to 100 and an amount must be greater than zero.');
        }
    }

    public static function normalize(string $code): string
    {
        return mb_strtoupper(trim($code));
    }

    /**
     * Why this coupon does not apply, or null when it does.
     *
     * @param  int  $uses  orders that used it and were not cancelled
     * @param  int  $usesByCustomer  the same, by this customer
     */
    public function problem(Money $subtotal, int $uses, int $usesByCustomer, \DateTimeImmutable $now): ?string
    {
        return match (true) {
            ! $this->isActive || ($this->endsAt !== null && $this->endsAt < $now) => 'This coupon has expired.',
            $this->maxUses !== null && $uses >= $this->maxUses => 'This coupon has already been used up.',
            $this->oncePerCustomer && $usesByCustomer > 0 => 'You have already used this coupon.',
            ! $subtotal->isAtLeast($this->minSubtotal) => 'This coupon needs a minimum purchase of $'
                .number_format($this->minSubtotal->cents / 100, 0, ',', '.').'.',
            default => null,
        };
    }

    /** Never more than the subtotal. Percentages are rounded down to whole units of currency. */
    public function discountFor(Money $subtotal): Money
    {
        $cents = $this->kind === CouponKind::Percent
            ? intdiv($subtotal->cents * $this->value, 10000) * 100
            : $this->value;

        return new Money(min($cents, $subtotal->cents), $subtotal->currency);
    }
}
