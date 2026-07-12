<?php

use App\Http\Controllers\RedirectController;
use Illuminate\Support\Facades\Route;

Route::get('/r/{code}', RedirectController::class)
    ->where('code', '[0-9A-Za-z]+')
    ->name('shortlink.redirect');

// SPA shell: Vue Router owns everything that is not an API route, a short
// link redirect, the health endpoint or the generated API docs.
Route::view('/', 'app')->name('spa');
Route::view('/{any}', 'app')->where('any', '^(?!api/|r/|up$|docs).*$');
