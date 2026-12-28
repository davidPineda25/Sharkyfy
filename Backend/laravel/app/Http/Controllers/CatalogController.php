<?php

namespace App\Http\Controllers;

use App\Application\Catalog\CatalogQueries;
use App\Domain\Shared\NotFound;
use App\Http\Requests\Catalog\BrowseProductsRequest;
use Illuminate\Http\JsonResponse;

class CatalogController extends Controller
{
    public function __construct(private readonly CatalogQueries $catalog) {}

    public function categories(): JsonResponse
    {
        return $this->data($this->catalog->categories());
    }

    public function products(BrowseProductsRequest $request): JsonResponse
    {
        return $this->page($this->catalog->products($request->filter()));
    }

    public function product(string $slug): JsonResponse
    {
        return $this->data($this->catalog->productBySlug($slug) ?? throw new NotFound('Product not found.'));
    }
}
