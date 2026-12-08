<?php

use App\Http\Controllers\PaymentCheckoutController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Hosted Payment Checkout (Signed temporary URLs for Mobile / Web)
|--------------------------------------------------------------------------
*/
Route::get('/payments/checkout/{type}/{id}', [PaymentCheckoutController::class, 'show'])
    ->whereIn('type', ['donation', 'checkout'])
    ->whereNumber('id')
    ->name('payments.checkout.show');

Route::post('/payments/checkout/{type}/{id}/complete', [PaymentCheckoutController::class, 'complete'])
    ->whereIn('type', ['donation', 'checkout'])
    ->whereNumber('id')
    ->name('payments.checkout.complete');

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
