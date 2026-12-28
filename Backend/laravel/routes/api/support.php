<?php

use App\Http\Controllers\Admin\SupportController as AdminSupportController;
use App\Http\Controllers\SupportController;
use Illuminate\Support\Facades\Route;

Route::post('support/tickets', [SupportController::class, 'store'])->middleware('throttle:6,1,ticket');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('support/tickets', [SupportController::class, 'index']);
    Route::get('support/tickets/{number}', [SupportController::class, 'show']);
    Route::post('support/tickets/{number}/messages', [SupportController::class, 'reply'])->middleware('throttle:20,1,ticket-reply');

    Route::prefix('admin/support/tickets')->middleware('can:support.manage')->group(function () {
        Route::get('/', [AdminSupportController::class, 'index']);
        Route::get('{number}', [AdminSupportController::class, 'show']);
        Route::post('{number}/messages', [AdminSupportController::class, 'reply']);
        Route::post('{number}/close', [AdminSupportController::class, 'close']);
    });
});
