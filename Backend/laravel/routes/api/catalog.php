<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ProductImageController;
use App\Http\Controllers\CatalogController;
use Illuminate\Support\Facades\Route;

Route::get('categories', [CatalogController::class, 'categories']);
Route::get('products', [CatalogController::class, 'products']);
Route::get('products/{slug}', [CatalogController::class, 'product']);

Route::prefix('admin')->middleware('auth:sanctum')->group(function () {
    Route::middleware('can:catalog.manage')->group(function () {
        Route::get('categories', [AdminCategoryController::class, 'index']);
        Route::post('categories', [AdminCategoryController::class, 'store']);
        Route::put('categories/{id}', [AdminCategoryController::class, 'update'])->whereNumber('id');
        Route::delete('categories/{id}', [AdminCategoryController::class, 'destroy'])->whereNumber('id');
        Route::post('categories/{id}/image', [AdminCategoryController::class, 'image'])->whereNumber('id');

        Route::get('products', [AdminProductController::class, 'index']);
        Route::post('products', [AdminProductController::class, 'store']);
        Route::get('products/{id}', [AdminProductController::class, 'show'])->whereNumber('id');
        Route::put('products/{id}', [AdminProductController::class, 'update'])->whereNumber('id');
        Route::delete('products/{id}', [AdminProductController::class, 'destroy'])->whereNumber('id');
        Route::post('products/{id}/images', [ProductImageController::class, 'store'])->whereNumber('id');
        Route::delete('products/{id}/images/{imageId}', [ProductImageController::class, 'destroy'])->whereNumber(['id', 'imageId']);
    });

    Route::middleware('can:stock.manage')->group(function () {
        Route::get('inventory', [InventoryController::class, 'index']);
        Route::get('inventory/{variantId}/movements', [InventoryController::class, 'movements'])->whereNumber('variantId');
        Route::post('inventory/{variantId}/movements', [InventoryController::class, 'adjust'])->whereNumber('variantId');
    });
});
