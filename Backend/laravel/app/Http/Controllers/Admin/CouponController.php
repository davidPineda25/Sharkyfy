<?php

namespace App\Http\Controllers\Admin;

use App\Application\Promotion\CouponQueries;
use App\Application\Promotion\SaveCoupon;
use App\Domain\Promotion\CouponRepository;
use App\Http\Controllers\Controller;
use App\Http\Requests\Promotion\CouponRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class CouponController extends Controller
{
    public function index(CouponQueries $coupons): JsonResponse
    {
        return $this->data($coupons->all());
    }

    public function store(CouponRequest $request, SaveCoupon $save): JsonResponse
    {
        return $this->data(['id' => $save->handle(null, $request->validated())], 201);
    }

    public function update(CouponRequest $request, int $id, SaveCoupon $save): JsonResponse
    {
        return $this->data(['id' => $save->handle($id, $request->validated())]);
    }

    public function destroy(int $id, CouponRepository $coupons): Response
    {
        $coupons->delete($id);

        return response()->noContent();
    }
}
