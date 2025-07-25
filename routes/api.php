<?php

use App\Http\v1\Controllers\ImagesController;
use App\Http\v1\Controllers\ProductsController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('v1.')->group(function () {
    Route::controller(ProductsController::class)->name('products.')->group(function () {
        Route::get('products', 'list')->name('list');
        Route::post('products', 'create')->name('create');
        Route::patch('products/{uuid}', 'update')->name('update');
        Route::get('products/{uuid}', 'get')->name('get');
        Route::delete('products/{uuid}', 'delete')->name('delete');
    });

    Route::controller(ImagesController::class)->name('images.')->group(function () {
        Route::get('images/{uuid}', 'get')->name('get');
        Route::get('images/{productUuid}/{typeId}', 'getAll')->name('getAll');
        Route::post('images', 'create')->name('create');
        Route::patch('images/{uuid}', 'update')->name('update');
        Route::put('images/{productId}/{type}', 'updateAll')->name('updateAll');
        Route::delete('images/{uuid}', 'delete')->name('delete');
        Route::delete('images/{productUuid}/{typeId}', 'deleteAll')->name('deleteAll');
    });
});

// Route::get('cards', [\App\Http\v1\Controllers\CardsApiController::class, 'cards'])->middleware('auth.restapi');
