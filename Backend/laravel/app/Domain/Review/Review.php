<?php

namespace App\Domain\Review;

use App\Domain\Shared\RuleViolation;

final readonly class Review
{
    public function __construct(
        public int $userId,
        public int $productId,
        public int $rating,
        public string $body,
    ) {
        if ($rating < 1 || $rating > 5) {
            throw new RuleViolation('The rating must be between 1 and 5.');
        }
        if (trim($body) === '') {
            throw new RuleViolation('Write a comment for your review.');
        }
    }
}
