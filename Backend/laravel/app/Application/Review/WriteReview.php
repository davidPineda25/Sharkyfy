<?php

namespace App\Application\Review;

use App\Domain\Catalog\ProductRepository;
use App\Domain\Review\Review;
use App\Domain\Review\ReviewRepository;
use App\Domain\Shared\NotFound;

final readonly class WriteReview
{
    public function __construct(private ProductRepository $products, private ReviewRepository $reviews) {}

    public function handle(int $userId, string $productSlug, int $rating, string $body): void
    {
        $productId = $this->products->idOfActive($productSlug) ?? throw new NotFound('Product not found.');

        $this->reviews->save(new Review($userId, $productId, $rating, trim($body)));
    }
}
