<?php

namespace App\Http\Controllers\Admin;

use App\Application\Payment\PaymentQueries;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListRequest;
use Illuminate\Http\JsonResponse;

class PaymentController extends Controller
{
    public function index(ListRequest $request, PaymentQueries $payments): JsonResponse
    {
        return $this->page($payments->all($request->text('search'), $request->text('status'), $request->pageNumber()));
    }
}
