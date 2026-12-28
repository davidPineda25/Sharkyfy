<?php

namespace App\Http\Controllers;

use App\Application\Review\ReviewQueries;
use App\Application\Review\WriteReview;
use App\Domain\Catalog\ProductRepository;
use App\Domain\Review\ReviewRepository;
use App\Domain\Shared\NotFound;
use App\Http\Requests\ListRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReviewController extends Controller
{
    public function index(ListRequest $request, string $slug, ProductRepository $products, ReviewQueries $reviews): JsonResponse
    {
        $productId = $products->idOfActive($slug) ?? throw new NotFound('Product not found.');

        return $this->page($reviews->ofProduct($productId, $request->pageNumber(), auth('sanctum')->id()));
    }

    public function store(Request $request, string $slug, WriteReview $write): Response
    {
        $input = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'body' => ['required', 'string', 'max:2000'],
        ]);
        $write->handle($request->user()->id, $slug, (int) $input['rating'], $input['body']);

        return response()->noContent(201);
    }

    public function destroy(Request $request, int $id, ReviewRepository $reviews): Response
    {
        if (! $reviews->deleteOwned($id, $request->user()->id)) {
            throw new NotFound('Review not found.');
        }

        return response()->noContent();
    }
}
