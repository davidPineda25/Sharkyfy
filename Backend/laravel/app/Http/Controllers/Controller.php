<?php

namespace App\Http\Controllers;

use App\Application\Shared\Page;
use Illuminate\Http\JsonResponse;

abstract class Controller
{
    protected function data(mixed $data, int $status = 200): JsonResponse
    {
        return response()->json(['data' => $data], $status);
    }

    protected function page(Page $page): JsonResponse
    {
        return response()->json([
            'data' => $page->items,
            'meta' => [
                'total' => $page->total,
                'page' => $page->page,
                'per_page' => $page->perPage,
                'last_page' => max(1, (int) ceil($page->total / $page->perPage)),
            ],
        ]);
    }
}
