<?php

namespace App\Http\Controllers;

use App\Domain\Wishlist\WishlistRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WishlistController extends Controller
{
    public function __construct(private readonly WishlistRepository $wishlist) {}

    public function index(Request $request): JsonResponse
    {
        return $this->data($this->wishlist->slugsOf($request->user()->id));
    }

    /** Also receives everything a guest saved before signing in. */
    public function store(Request $request): JsonResponse
    {
        $input = $request->validate([
            'slugs' => ['required', 'array', 'max:200'],
            'slugs.*' => ['string', 'max:140'],
        ]);
        $this->wishlist->add($request->user()->id, $input['slugs']);

        return $this->index($request);
    }

    public function destroy(Request $request, string $slug): Response
    {
        $this->wishlist->remove($request->user()->id, $slug);

        return response()->noContent();
    }
}
