<?php

namespace App\Http\Controllers\Admin;

use App\Application\Catalog\AdjustStock;
use App\Application\Catalog\CatalogQueries;
use App\Domain\Catalog\StockReason;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\StockMovementRequest;
use App\Http\Requests\ListRequest;
use Illuminate\Http\JsonResponse;

class InventoryController extends Controller
{
    public function __construct(private readonly CatalogQueries $catalog) {}

    public function index(ListRequest $request): JsonResponse
    {
        return $this->page($this->catalog->inventory(
            $request->text('search'), $request->boolean('low'), $request->pageNumber(),
        ));
    }

    public function movements(int $variantId): JsonResponse
    {
        return $this->data($this->catalog->movements($variantId));
    }

    public function adjust(StockMovementRequest $request, int $variantId, AdjustStock $adjust): JsonResponse
    {
        $stock = $adjust->handle(
            $variantId, $request->integer('quantity'), StockReason::from($request->input('reason')),
            $request->user()->id, $request->input('note'),
        );

        return $this->data(['stock' => $stock], 201);
    }
}
