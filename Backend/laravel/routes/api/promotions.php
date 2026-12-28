<?php

use App\Http\Controllers\Admin\CouponController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/coupons')->middleware(['auth:sanctum', 'can:coupons.manage'])->group(function () {
    Route::get('/', [CouponController::class, 'index']);
    Route::post('/', [CouponController::class, 'store']);
    Route::put('{id}', [CouponController::class, 'update'])->whereNumber('id');
    Route::delete('{id}', [CouponController::class, 'destroy'])->whereNumber('id');
});
