<?php

namespace App\Domain\Review;

interface ReviewRepository
{
    /** One review per customer and product: a second one replaces the first. */
    public function save(Review $review): void;

    public function deleteOwned(int $reviewId, int $userId): bool;

    public function setVisible(int $reviewId, bool $isVisible): bool;
}
