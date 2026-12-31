<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AddressController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:10,1,login')->group(function () {
    Route::post('auth/register', [AuthController::class, 'register']);
    Route::post('auth/login', [AuthController::class, 'login']);
});

Route::post('auth/recovery-code', [AuthController::class, 'sendCode'])->middleware('throttle:recovery');
Route::post('auth/recover', [AuthController::class, 'recover'])->middleware('throttle:10,1,recover');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('me', [AccountController::class, 'show']);
    Route::put('me', [AccountController::class, 'update']);
    Route::put('me/password', [AccountController::class, 'password'])->middleware('throttle:10,1,password');

    Route::get('addresses', [AddressController::class, 'index']);
    Route::post('addresses', [AddressController::class, 'store']);
    Route::put('addresses/{id}', [AddressController::class, 'update'])->whereNumber('id');
    Route::delete('addresses/{id}', [AddressController::class, 'destroy'])->whereNumber('id');

    Route::prefix('admin')->middleware('can:users.manage')->group(function () {
        Route::get('users', [UserController::class, 'index']);
        Route::put('users/{id}/access', [UserController::class, 'access'])->whereNumber('id');
    });
});
