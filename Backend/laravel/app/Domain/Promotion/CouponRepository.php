<?php

namespace App\Domain\Promotion;

interface CouponRepository
{
    public function find(string $code): ?Coupon;

    /** Same as find, but nobody else can use the coupon until the transaction ends. */
    public function lock(string $code): ?Coupon;

    public function exists(int $id): bool;

    /** Orders that used the coupon and were not cancelled. */
    public function uses(string $code, ?int $userId = null): int;

    public function save(Coupon $coupon): int;

    public function delete(int $id): void;
}
