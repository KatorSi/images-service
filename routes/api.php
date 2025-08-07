<?php

use App\Http\v1\Controllers\ImagesController;
use App\Http\v1\Controllers\ProductsController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('v1.')->group(function () {
    Route::controller(ProductsController::class)->name('products.')->prefix('products')->group(function () {
        Route::get('/', 'list')->name('list');
        Route::post('/', 'create')->name('create');
        Route::patch('/{uuid}', 'update')->name('update');
        Route::get('/{uuid}', 'get')->name('get');
        Route::delete('/{uuid}', 'delete')->name('delete');
    });

    Route::controller(ImagesController::class)->name('images.')->prefix('images')->group(function () {
        Route::get('/{uuid}', 'get')->name('get');
        Route::get('/{productUuid}/{typeId}', 'getAll')->name('getAll');
        Route::post('/', 'create')->name('create');
        Route::patch('/{uuid}', 'update')->name('update');
        Route::put('/{productId}/{typeId}', 'updateAll')->name('updateAll');
        Route::patch('/{productId}/{typeId}', 'updateAll')->name('updateAll.patch');
        Route::delete('/{uuid}', 'delete')->name('delete');
        Route::delete('/{productUuid}/{typeId}', 'deleteAll')->name('deleteAll');
    });
});

// Route::get('cards', [\App\Http\v1\Controllers\CardsApiController::class, 'cards'])->middleware('auth.restapi');
