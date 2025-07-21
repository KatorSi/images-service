<?php

use App\Http\v1\Controllers\ImagesController;
use App\Http\v1\Controllers\ProductsController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('v1.')->group(function () {
    Route::controller(ProductsController::class)->name('products.')->group(function () {
        Route::get('products', 'list')->name('list');
        Route::post('products', 'create')->name('create');
        Route::patch('products/{id}', 'update')->name('update');
        Route::get('products/{id}', 'get')->name('get');
        Route::delete('products/{id}', 'delete')->name('delete');
    });
});

Route::controller(ImagesController::class)->group(function () {
    Route::get('images/{uuid}', 'get');
    Route::get('images/{productUuid}/{typeId}', 'getAll');
    Route::post('images', 'create');
    Route::patch('images/{uuid}', 'update');
    Route::put('images/{productId}/{type}', 'updateAll');
    Route::delete('images/{uuid}', 'delete');
    Route::delete('images/{productUuid}/{typeId}', 'deleteAll');
});

// Route::get('cards', [\App\Http\v1\Controllers\CardsApiController::class, 'cards'])->middleware('auth.restapi');
