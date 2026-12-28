<?php

use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::get('products/{slug}/reviews', [ReviewController::class, 'index']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('products/{slug}/reviews', [ReviewController::class, 'store'])->middleware('throttle:20,1,review');
    Route::delete('reviews/{id}', [ReviewController::class, 'destroy'])->whereNumber('id');

    Route::prefix('admin')->middleware('can:reviews.moderate')->group(function () {
        Route::get('reviews', [AdminReviewController::class, 'index']);
        Route::put('reviews/{id}/visibility', [AdminReviewController::class, 'visibility'])->whereNumber('id');
    });
});
