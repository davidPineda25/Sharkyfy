<?php

namespace App\Http\Controllers\Admin;

use App\Application\Review\ReviewQueries;
use App\Domain\Review\ReviewRepository;
use App\Domain\Shared\NotFound;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReviewController extends Controller
{
    public function index(ListRequest $request, ReviewQueries $reviews): JsonResponse
    {
        $visible = $request->filled('visible') ? $request->boolean('visible') : null;

        return $this->page($reviews->all($visible, $request->pageNumber()));
    }

    public function visibility(Request $request, int $id, ReviewRepository $reviews): Response
    {
        $request->validate(['is_visible' => ['required', 'boolean']]);
        if (! $reviews->setVisible($id, $request->boolean('is_visible'))) {
            throw new NotFound('Review not found.');
        }

        return response()->noContent();
    }
}
