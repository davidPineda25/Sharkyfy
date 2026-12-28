<?php

namespace App\Http\Controllers\Admin;

use App\Application\Catalog\CatalogQueries;
use App\Application\Catalog\DeleteProduct;
use App\Application\Catalog\ProductFilter;
use App\Application\Catalog\SaveProduct;
use App\Domain\Shared\NotFound;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\ProductRequest;
use App\Http\Requests\ListRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class ProductController extends Controller
{
    public function __construct(private readonly CatalogQueries $catalog) {}

    public function index(ListRequest $request): JsonResponse
    {
        return $this->page($this->catalog->products(new ProductFilter(
            search: $request->text('search'),
            sort: 'newest',
            page: $request->pageNumber(),
            perPage: 20,
            status: $request->text('status'),
        )));
    }

    public function show(int $id): JsonResponse
    {
        return $this->data($this->catalog->productById($id) ?? throw new NotFound('Product not found.'));
    }

    public function store(ProductRequest $request, SaveProduct $save): JsonResponse
    {
        return $this->data($this->catalog->productById($save->handle(null, $request->validated())), 201);
    }

    public function update(ProductRequest $request, int $id, SaveProduct $save): JsonResponse
    {
        return $this->data($this->catalog->productById($save->handle($id, $request->validated())));
    }

    public function destroy(int $id, DeleteProduct $delete): Response
    {
        $delete->handle($id);

        return response()->noContent();
    }
}
