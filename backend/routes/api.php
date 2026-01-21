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
