<?php

use App\Http\v1\Controllers\ImagesController;
use App\Http\v1\Controllers\ProductsController;
use Illuminate\Support\Facades\Route;

Route::controller(ProductsController::class)->group(function () {
    Route::get('products', 'list');
    Route::post('products', 'create');
    Route::patch('products/{id}', 'update');
    Route::get('products/{id}', 'get');
    Route::delete('products/{id}', 'delete');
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

//Route::get('cards', [\App\Http\v1\Controllers\CardsApiController::class, 'cards'])->middleware('auth.restapi');
