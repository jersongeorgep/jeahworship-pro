<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin SPA routes
|--------------------------------------------------------------------------
|
| Serves the Vue 3 admin panel. The SPA handles its own client side
| routing under /admin/*, so every path falls through to the shell view.
|
*/

Route::view('/', 'welcome')->name('home');

Route::view('/admin', 'admin.spa')->name('admin.spa');
Route::view('/admin/{any}', 'admin.spa')
    ->where('any', '.*')
    ->name('admin.spa.catchall');
