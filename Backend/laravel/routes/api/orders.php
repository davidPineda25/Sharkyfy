<?php

use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

Route::post('cart/quote', [CartController::class, 'quote']);
Route::post('orders/track', [OrderController::class, 'track'])->middleware('throttle:10,1,track');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('orders', [OrderController::class, 'index']);
    Route::post('orders', [OrderController::class, 'store'])->middleware('throttle:20,1,order');
    Route::get('orders/{number}', [OrderController::class, 'show']);
    Route::post('orders/{number}/pay', [OrderController::class, 'pay'])->middleware('throttle:20,1,pay');
    Route::post('orders/{number}/cancel', [OrderController::class, 'cancel']);

    Route::prefix('admin')->group(function () {
        Route::get('orders', [AdminOrderController::class, 'index'])->middleware('can:orders.view');
        Route::get('orders/{number}', [AdminOrderController::class, 'show'])->middleware('can:orders.view');
        Route::put('orders/{number}/status', [AdminOrderController::class, 'advance'])->middleware('can:orders.manage');
        Route::post('orders/{number}/cancel', [AdminOrderController::class, 'cancel'])->middleware('can:orders.manage');
        Route::post('orders/{number}/refund', [AdminOrderController::class, 'refund'])->middleware('can:payments.refund');
        Route::get('payments', [PaymentController::class, 'index'])->middleware('can:payments.view');
    });
});
