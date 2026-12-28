<?php

namespace App\Http\Controllers;

use App\Application\Order\QuoteCart;
use App\Http\Requests\Order\CartRequest;
use Illuminate\Http\JsonResponse;

class CartController extends Controller
{
    public function quote(CartRequest $request, QuoteCart $quote): JsonResponse
    {
        return $this->data($quote->handle($request->quantities(), $request->coupon(), auth('sanctum')->id()));
    }
}
