<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

Route::get('/phpinfo', function (Request $req) {
    phpinfo();
    return "";
});
