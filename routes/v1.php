<?php

use App\Http\v1\Controllers\ProductsController;
use Illuminate\Support\Facades\Route;

Route::controller(ProductsController::class)->group(function () {
    Route::get('products', 'list');
    Route::post('products', 'create');
    Route::patch('products/{id}', 'update');
    Route::get('products/{id}', 'get');
    Route::delete('products/{id}', 'delete');
});

//Route::get('cards', [\App\Http\v1\Controllers\CardsApiController::class, 'cards'])->middleware('auth.restapi');
