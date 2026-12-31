<?php

use App\Http\Controllers\HostTaskController;
use Illuminate\Support\Facades\Route;

Route::post('host/prepare', [HostTaskController::class, 'prepare']);
Route::get('host/release-unpaid', [HostTaskController::class, 'releaseUnpaid']);
