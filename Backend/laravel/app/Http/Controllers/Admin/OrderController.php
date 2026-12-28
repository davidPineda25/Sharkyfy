<?php

namespace App\Http\Controllers\Admin;

use App\Application\Order\AdvanceOrder;
use App\Application\Order\CancelOrder;
use App\Application\Order\OrderQueries;
use App\Application\Payment\RefundOrder;
use App\Domain\Order\OrderStatus;
use App\Domain\Shared\NotFound;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function __construct(private readonly OrderQueries $orders) {}

    public function index(ListRequest $request): JsonResponse
    {
        return $this->page($this->orders->all($request->text('search'), $request->text('status'), $request->pageNumber()));
    }

    public function show(string $number): JsonResponse
    {
        return $this->data($this->orders->detail($number) ?? throw new NotFound('Order not found.'));
    }

    public function advance(Request $request, string $number, AdvanceOrder $advance): JsonResponse
    {
        $input = $request->validate(['status' => ['required', Rule::enum(OrderStatus::class)]]);
        $advance->handle($number, OrderStatus::from($input['status']), $request->user()->id);

        return $this->show($number);
    }

    public function cancel(Request $request, string $number, CancelOrder $cancel): JsonResponse
    {
        $cancel->handle($number, $request->user()->id);

        return $this->show($number);
    }

    public function refund(Request $request, string $number, RefundOrder $refund): JsonResponse
    {
        $refund->handle($number, $request->user()->id);

        return $this->show($number);
    }
}
