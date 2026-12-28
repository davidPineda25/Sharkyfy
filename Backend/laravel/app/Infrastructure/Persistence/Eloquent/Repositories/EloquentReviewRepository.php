<?php

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Domain\Review\Review;
use App\Domain\Review\ReviewRepository;
use App\Infrastructure\Persistence\Eloquent\Models\ReviewModel;

final class EloquentReviewRepository implements ReviewRepository
{
    public function save(Review $review): void
    {
        // Visibility is left alone: rewriting a hidden review does not publish it again.
        ReviewModel::updateOrCreate(
            ['user_id' => $review->userId, 'product_id' => $review->productId],
            ['rating' => $review->rating, 'body' => $review->body],
        );
    }

    public function deleteOwned(int $reviewId, int $userId): bool
    {
        return ReviewModel::whereKey($reviewId)->where('user_id', $userId)->delete() > 0;
    }

    public function setVisible(int $reviewId, bool $isVisible): bool
    {
        $review = ReviewModel::find($reviewId);
        $review?->update(['is_visible' => $isVisible]);

        return $review !== null;
    }
}
