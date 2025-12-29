<?php

use App\Http\Controllers\VarQLController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('landing');
});

Route::match(['get', 'post'], '/varql', [VarQLController::class, 'handle']);

