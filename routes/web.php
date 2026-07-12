<?php

use App\Http\Controllers\RedirectController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/r/{code}', RedirectController::class)
    ->where('code', '[0-9A-Za-z]+')
    ->name('shortlink.redirect');
