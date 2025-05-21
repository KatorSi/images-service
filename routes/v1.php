<?php

use Illuminate\Support\Facades\Route;

Route::get('/', [\App\Http\v1\Controllers\Controller::class, 'welcome']);

//Route::get('cards', [\App\Http\v1\Controllers\CardsApiController::class, 'cards'])->middleware('auth.restapi');
