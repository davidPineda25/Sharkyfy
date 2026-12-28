<?php

namespace App\Http\Controllers;

use App\Application\Order\CancelOrder;
use App\Application\Order\OrderQueries;
use App\Application\Order\PlaceOrder;
use App\Application\Payment\PayOrder;
use App\Domain\Payment\PaymentMethod;
use App\Domain\Shared\NotFound;
use App\Http\Requests\ListRequest;
use App\Http\Requests\Order\PayOrderRequest;
use App\Http\Requests\Order\PlaceOrderRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private readonly OrderQueries $orders) {}

    public function index(ListRequest $request): JsonResponse
    {
        return $this->page($this->orders->ofCustomer($request->user()->id, $request->pageNumber()));
    }

    public function show(Request $request, string $number): JsonResponse
    {
        return $this->detail($request, $number);
    }

    public function store(PlaceOrderRequest $request, PlaceOrder $place): JsonResponse
    {
        $order = $place->handle(
            $request->user()->id, $request->integer('address_id'), $request->quantities(),
            $request->input('notes'), $request->coupon(),
        );

        return $this->detail($request, $order->number, 201);
    }

    /** Status of an order without signing in. It never shows the address or the payment. */
    public function track(Request $request): JsonResponse
    {
        $input = $request->validate([
            'number' => ['required', 'string', 'max:24'],
            'email' => ['required', 'email', 'max:190'],
        ]);

        return $this->data($this->orders->tracking($input['number'], $input['email'])
            ?? throw new NotFound('We could not find that order. Check the number and the email you bought with.'));
    }

    public function pay(PayOrderRequest $request, string $number, PayOrder $pay): JsonResponse
    {
        $pay->handle(
            $number, $request->user()->id, PaymentMethod::from($request->input('method')), $request->validated(),
        );

        return $this->detail($request, $number);
    }

    public function cancel(Request $request, string $number, CancelOrder $cancel): JsonResponse
    {
        $cancel->handle($number, $request->user()->id, $request->user()->id);

        return $this->detail($request, $number);
    }

    private function detail(Request $request, string $number, int $status = 200): JsonResponse
    {
        return $this->data(
            $this->orders->detail($number, $request->user()->id) ?? throw new NotFound('Order not found.'), $status,
        );
    }
}
