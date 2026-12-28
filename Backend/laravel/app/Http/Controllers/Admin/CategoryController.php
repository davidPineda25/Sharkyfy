<?php

namespace App\Http\Controllers\Admin;

use App\Application\Catalog\CatalogQueries;
use App\Application\Catalog\DeleteCategory;
use App\Application\Catalog\SaveCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\CategoryRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class CategoryController extends Controller
{
    public function index(CatalogQueries $catalog): JsonResponse
    {
        return $this->data($catalog->categories(onlyActive: false));
    }

    public function store(CategoryRequest $request, SaveCategory $save): JsonResponse
    {
        return $this->data(['id' => $save->handle(null, $request->validated())], 201);
    }

    public function update(CategoryRequest $request, int $id, SaveCategory $save): JsonResponse
    {
        return $this->data(['id' => $save->handle($id, $request->validated())]);
    }

    public function destroy(int $id, DeleteCategory $delete): Response
    {
        $delete->handle($id);

        return response()->noContent();
    }
}
