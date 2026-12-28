<?php

namespace App\Application\Review;

use App\Application\Shared\Page;

interface ReviewQueries
{
    public function ofProduct(int $productId, int $page, ?int $viewerId = null): Page;

    public function all(?bool $isVisible, int $page): Page;
}
