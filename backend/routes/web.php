<?php

use Illuminate\Support\Facades\Route;

Route::get('/login', fn () => view('app'))->name('login');

Route::get('/{any?}', fn () => view('app'))
    ->where('any', '^(?!api|up|storage|build).*$');
