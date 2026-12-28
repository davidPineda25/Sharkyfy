<?php

namespace App\Http\Controllers\Admin;

use App\Application\Catalog\CatalogQueries;
use App\Application\Catalog\DeleteCategory;
use App\Application\Catalog\SaveCategory;
use App\Domain\Catalog\CategoryImageStore;
use App\Domain\Catalog\CategoryRepository;
use App\Domain\Shared\NotFound;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\CategoryRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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

    public function image(Request $request, int $id, CategoryRepository $categories, CategoryImageStore $images): Response
    {
        $request->validate(['image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']]);
        if (! $categories->exists($id)) {
            throw new NotFound('Category not found.');
        }
        $file = $request->file('image');
        $images->replace($id, $file->getRealPath(), $file->extension());

        return response()->noContent();
    }

    public function destroy(int $id, DeleteCategory $delete): Response
    {
        $delete->handle($id);

        return response()->noContent();
    }
}
