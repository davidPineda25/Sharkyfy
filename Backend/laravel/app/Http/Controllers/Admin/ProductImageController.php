<?php

namespace App\Http\Controllers\Admin;

use App\Application\Catalog\CatalogQueries;
use App\Domain\Catalog\ProductImageStore;
use App\Domain\Catalog\ProductRepository;
use App\Domain\Shared\NotFound;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ProductImageController extends Controller
{
    public function __construct(private readonly ProductImageStore $images) {}

    public function store(Request $request, int $id, ProductRepository $products, CatalogQueries $catalog): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'alt' => ['nullable', 'string', 'max:160'],
            'color' => ['nullable', 'string', 'max:40'],
        ]);
        if (! $products->exists($id)) {
            throw new NotFound('Product not found.');
        }

        // The extension comes from the file's content, never from the name the browser sent.
        $file = $request->file('image');
        $this->images->add($id, $file->getRealPath(), $file->extension(), $request->input('alt'), $request->input('color'));

        return $this->data($catalog->productById($id)['images'], 201);
    }

    public function destroy(int $id, int $imageId): Response
    {
        $this->images->remove($id, $imageId);

        return response()->noContent();
    }
}
