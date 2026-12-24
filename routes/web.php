<?php

use Illuminate\Support\Facades\Route;

// This public GET renders a static shell before the session tables and admin login exist.
Route::view('/', 'dashboard')->withoutMiddleware('web')->name('dashboard');
