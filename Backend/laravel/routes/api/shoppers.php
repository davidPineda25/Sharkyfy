<?php

use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Route;

Route::post('newsletter', NewsletterController::class)->middleware('throttle:6,1,newsletter');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('wishlist', [WishlistController::class, 'index']);
    Route::post('wishlist', [WishlistController::class, 'store']);
    Route::delete('wishlist/{slug}', [WishlistController::class, 'destroy']);
});
