<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\CenterFaithhomeApiController;
use App\Http\Controllers\API\LocalFhApiController;
use App\Http\Controllers\API\CompleteProfileController;
use App\Http\Controllers\API\JeahCategoryApiController;
use App\Http\Controllers\API\JeahBookApiController;
use App\Http\Controllers\API\JeahChapterApiController;

// AUTH ROUTES
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:api');
    Route::post('refresh', [AuthController::class, 'refresh']);
    Route::post('forgot-password', [AuthController::class, 'forgotPassword'])->middleware('auth:api');
    Route::get('me', [AuthController::class, 'me'])->middleware('auth:api');
});

// Center Faithhome API
Route::apiResource('center-faithhome', CenterFaithhomeApiController::class);
Route::get('center-faithhome/{id}/local-faithhomes', [CenterFaithhomeApiController::class, 'localFaithhomes']);
Route::apiResource('local-faithhome', LocalFhApiController::class);

// Jeah Category API
Route::apiResource('jeah-category', JeahCategoryApiController::class);

// Jeah Books API
Route::apiResource('jeah-books', JeahBookApiController::class);

// Jeah Chapters API
Route::apiResource('jeah-chapters', JeahChapterApiController::class);

// NEW MODULES
Route::get('products', [App\Http\Controllers\API\ProductApiController::class, 'index']);

Route::middleware('auth:api')->group(function () {
    // Favorites
    Route::get('favorites', [App\Http\Controllers\API\FavoriteApiController::class, 'index']);
    Route::post('favorites/toggle', [App\Http\Controllers\API\FavoriteApiController::class, 'toggle']);

    // Orders
    Route::get('orders', [App\Http\Controllers\API\OrderApiController::class, 'index']);
    Route::post('orders', [App\Http\Controllers\API\OrderApiController::class, 'store']);

    // Cart
    Route::get('cart', [App\Http\Controllers\API\CartItemController::class, 'index']);
    Route::post('cart', [App\Http\Controllers\API\CartItemController::class, 'store']);
    Route::delete('cart/{id}', [App\Http\Controllers\API\CartItemController::class, 'destroy']);
    Route::delete('cart', [App\Http\Controllers\API\CartItemController::class, 'clear']);

    // Admin Specific
    Route::middleware('is_admin')->prefix('admin')->group(function () {
        Route::get('dashboard', [App\Http\Controllers\API\Admin\DashboardController::class, 'index']);
        Route::get('categories-with-books', [App\Http\Controllers\API\Admin\DashboardController::class, 'categoriesWithBooks']);
        
        // Modules CRUD
        Route::apiResource('categories', App\Http\Controllers\API\Admin\WorshipCategoryApiController::class);
    });

    // Vendor Specific
    Route::middleware('is_vendor')->group(function () {
        Route::get('vendor/products', [App\Http\Controllers\API\ProductApiController::class, 'vendorProducts']);
        Route::post('vendor/products', [App\Http\Controllers\API\ProductApiController::class, 'store']);
        Route::put('vendor/products/{id}', [App\Http\Controllers\API\ProductApiController::class, 'update']);
        Route::delete('vendor/products/{id}', [App\Http\Controllers\API\ProductApiController::class, 'destroy']);
        Route::get('vendor/orders', [App\Http\Controllers\API\OrderApiController::class, 'vendorOrders']);
    });

    // Subscriptions
    Route::post('subscriptions/subscribe', [App\Http\Controllers\API\SubscriptionApiController::class, 'subscribe']);
    Route::get('subscriptions/status', [App\Http\Controllers\API\SubscriptionApiController::class, 'status']);
});

// Admin Specifically for Products
Route::prefix('admin')->middleware(['auth:api', 'is_admin'])->group(function () {
    Route::get('products', [App\Http\Controllers\API\ProductApiController::class, 'adminProducts']);
    Route::patch('products/{id}/status', [App\Http\Controllers\API\ProductApiController::class, 'updateStatus']);
});

// Social Login
Route::get('social/{provider}/redirect', [AuthController::class, 'socialRedirect']);
Route::get('social/{provider}/callback', [AuthController::class, 'socialCallback']);

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::middleware('auth:api')->group(function () {
    Route::post('auth/complete-profile', [CompleteProfileController::class, 'store']);
});

// Admin Vendor Routes
Route::prefix('admin')->middleware(['auth:api'])->group(function () {
    Route::get('vendors/pending', [App\Http\Controllers\API\AdminVendorController::class, 'index']);
    Route::post('vendors/{id}/approve', [App\Http\Controllers\API\AdminVendorController::class, 'approve']);
    Route::post('vendors/{id}/reject', [App\Http\Controllers\API\AdminVendorController::class, 'reject']);
    
    // User CRUD
    Route::apiResource('users', App\Http\Controllers\API\UserController::class);
});
