<?php

namespace App\Application\Catalog;

use App\Domain\Catalog\ProductRepository;
use App\Domain\Shared\NotFound;

final readonly class DeleteProduct
{
    public function __construct(private ProductRepository $products) {}

    public function handle(int $id): void
    {
        if (! $this->products->exists($id)) {
            throw new NotFound('Product not found.');
        }
        $this->products->delete($id);
    }
}
