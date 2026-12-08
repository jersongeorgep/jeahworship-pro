<?php

use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\CenterFaithhomeApiController;
use App\Http\Controllers\API\CompleteProfileController;
use App\Http\Controllers\API\JeahBookApiController;
use App\Http\Controllers\API\JeahCategoryApiController;
use App\Http\Controllers\API\JeahChapterApiController;
use App\Http\Controllers\API\LocalFhApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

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

Route::middleware('auth:sanctum,api')->group(function () {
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

// =========================================================================
// API V1 - REDESIGN (Sanctum)
// =========================================================================
Route::prefix('v1')->group(function () {
    // PUBLIC
    Route::post('auth/register', [App\Http\Controllers\Api\v1\AuthController::class, 'register']);
    Route::post('auth/login', [App\Http\Controllers\Api\v1\AuthController::class, 'login']);

    // PROTECTED
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('auth/logout', [App\Http\Controllers\Api\v1\AuthController::class, 'logout']);
        Route::get('auth/me', [App\Http\Controllers\Api\v1\AuthController::class, 'me']);

        // Content
        Route::get('contents', [App\Http\Controllers\Api\v1\ContentController::class, 'index']);
        Route::get('contents/sync', [App\Http\Controllers\Api\v1\ContentController::class, 'sync']);
        Route::get('contents/{id}', [App\Http\Controllers\Api\v1\ContentController::class, 'show']);

        // Products
        Route::prefix('products')->group(function () {
            Route::get('/', [App\Http\Controllers\Api\v1\ProductController::class, 'index']);
            Route::post('/', [App\Http\Controllers\Api\v1\ProductController::class, 'store']);
            Route::put('{id}', [App\Http\Controllers\Api\v1\ProductController::class, 'update']);
            Route::delete('{id}', [App\Http\Controllers\Api\v1\ProductController::class, 'destroy']);
        });
    });
});

// =========================================================================
// MEMBER ONBOARDING & DATA PRINCIPAL RIGHTS (Sanctum)
// =========================================================================
Route::prefix('v1/members')->group(function () {
    // Registration is public but heavily throttled to prevent OTP abuse.
    Route::post('register', [App\Http\Controllers\Api\v1\MemberAuthController::class, 'register'])
        ->middleware('throttle:10,1');

    // The registration token is short-lived and only unlocks verification.
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('verify', [App\Http\Controllers\Api\v1\MemberAuthController::class, 'verify'])
            ->middleware('throttle:20,1');
        Route::post('resend', [App\Http\Controllers\Api\v1\MemberAuthController::class, 'resend'])
            ->middleware('throttle:10,1');
        Route::get('status', [App\Http\Controllers\Api\v1\MemberAuthController::class, 'status']);
        Route::post('logout', [App\Http\Controllers\Api\v1\MemberAuthController::class, 'logout']);
    });

    // Everything else needs a fully verified member.
    Route::middleware(['auth:sanctum', 'member.verified'])->group(function () {
        Route::get('me', [App\Http\Controllers\Api\v1\MemberController::class, 'me']);
        Route::put('profile', [App\Http\Controllers\Api\v1\MemberController::class, 'updateProfile']);
        Route::get('consents', [App\Http\Controllers\Api\v1\MemberController::class, 'consents']);
        Route::post('consents/{purpose}/withdraw', [App\Http\Controllers\Api\v1\MemberController::class, 'withdrawConsent']);

        // DPDP rights
        Route::get('data-export', [App\Http\Controllers\Api\v1\MemberController::class, 'dataExport']);
        Route::get('data-requests', [App\Http\Controllers\Api\v1\MemberController::class, 'dataRequests']);
        Route::post('erasure-request', [App\Http\Controllers\Api\v1\MemberController::class, 'erasureRequest']);
        Route::post('grievance', [App\Http\Controllers\Api\v1\MemberController::class, 'grievance']);
    });
});

// =========================================================================
// PRODUCT MARKETPLACE (Sanctum)
// =========================================================================
Route::prefix('v1/marketplace')->group(function () {
    // PUBLIC CATALOGUE
    Route::get('categories', [App\Http\Controllers\Api\v1\Marketplace\ProductController::class, 'categories']);
    Route::get('products', [App\Http\Controllers\Api\v1\Marketplace\ProductController::class, 'index']);
    Route::get('products/{product}', [App\Http\Controllers\Api\v1\Marketplace\ProductController::class, 'show']);
    Route::get('products/{product}/related', [App\Http\Controllers\Api\v1\Marketplace\ProductController::class, 'related']);
    Route::get('sellers/{seller}', [App\Http\Controllers\Api\v1\Marketplace\SellerController::class, 'showPublic']);

    Route::middleware('auth:sanctum,api')->group(function () {
        // BUYER: CART
        Route::get('cart', [App\Http\Controllers\Api\v1\Marketplace\CartController::class, 'show']);
        Route::post('cart', [App\Http\Controllers\Api\v1\Marketplace\CartController::class, 'store']);
        Route::patch('cart/{item}', [App\Http\Controllers\Api\v1\Marketplace\CartController::class, 'update']);
        Route::delete('cart/{item}', [App\Http\Controllers\Api\v1\Marketplace\CartController::class, 'destroy']);
        Route::delete('cart', [App\Http\Controllers\Api\v1\Marketplace\CartController::class, 'clear']);

        // BUYER: CHECKOUT & PAYMENT
        Route::get('checkouts', [App\Http\Controllers\Api\v1\Marketplace\CheckoutController::class, 'index']);
        Route::post('checkouts', [App\Http\Controllers\Api\v1\Marketplace\CheckoutController::class, 'store']);
        Route::get('checkouts/{checkout}', [App\Http\Controllers\Api\v1\Marketplace\CheckoutController::class, 'show']);
        Route::post('checkouts/{checkout}/pay', [App\Http\Controllers\Api\v1\Marketplace\CheckoutController::class, 'pay']);
        Route::post('checkouts/{checkout}/cancel', [App\Http\Controllers\Api\v1\Marketplace\CheckoutController::class, 'cancel']);

        // BUYER: ORDERS
        Route::get('orders', [App\Http\Controllers\Api\v1\Marketplace\OrderController::class, 'index']);
        Route::get('orders/{order}', [App\Http\Controllers\Api\v1\Marketplace\OrderController::class, 'show']);
        Route::post('orders/{order}/cancel', [App\Http\Controllers\Api\v1\Marketplace\OrderController::class, 'cancel']);
        Route::post('orders/{order}/return', [App\Http\Controllers\Api\v1\Marketplace\OrderController::class, 'return']);

        // BUYER: FEEDBACK
        Route::post('products/{product}/reviews', [App\Http\Controllers\Api\v1\Marketplace\ProductFeedbackController::class, 'storeReview']);
        Route::post('products/{product}/reports', [App\Http\Controllers\Api\v1\Marketplace\ProductFeedbackController::class, 'storeReport']);

        // BUYER: ADDRESSES
        Route::get('addresses', [App\Http\Controllers\Api\v1\Marketplace\AddressController::class, 'index']);
        Route::post('addresses', [App\Http\Controllers\Api\v1\Marketplace\AddressController::class, 'store']);
        Route::put('addresses/{address}', [App\Http\Controllers\Api\v1\Marketplace\AddressController::class, 'update']);
        Route::delete('addresses/{address}', [App\Http\Controllers\Api\v1\Marketplace\AddressController::class, 'destroy']);

        // SELLER: ONBOARDING & LISTINGS
        Route::get('seller/profile', [App\Http\Controllers\Api\v1\Marketplace\SellerController::class, 'show']);
        Route::post('seller/apply', [App\Http\Controllers\Api\v1\Marketplace\SellerController::class, 'apply']);
        Route::get('seller/products', [App\Http\Controllers\Api\v1\Marketplace\SellerProductController::class, 'index']);
        Route::post('seller/products', [App\Http\Controllers\Api\v1\Marketplace\SellerProductController::class, 'store']);
        Route::patch('seller/products/{product}', [App\Http\Controllers\Api\v1\Marketplace\SellerProductController::class, 'update']);
        Route::delete('seller/products/{product}', [App\Http\Controllers\Api\v1\Marketplace\SellerProductController::class, 'destroy']);

        // SELLER: ORDERS
        Route::get('seller/orders', [App\Http\Controllers\Api\v1\Marketplace\SellerOrderController::class, 'index']);
        Route::get('seller/orders/{order}', [App\Http\Controllers\Api\v1\Marketplace\SellerOrderController::class, 'show']);
        Route::post('seller/orders/{order}/accept', [App\Http\Controllers\Api\v1\Marketplace\SellerOrderController::class, 'accept']);
        Route::post('seller/orders/{order}/reject', [App\Http\Controllers\Api\v1\Marketplace\SellerOrderController::class, 'reject']);
        Route::post('seller/orders/{order}/process', [App\Http\Controllers\Api\v1\Marketplace\SellerOrderController::class, 'process']);
        Route::post('seller/orders/{order}/ship', [App\Http\Controllers\Api\v1\Marketplace\SellerOrderController::class, 'ship']);
        Route::post('seller/orders/{order}/deliver', [App\Http\Controllers\Api\v1\Marketplace\SellerOrderController::class, 'deliver']);

        // SELLER: WALLET, PAYOUT ACCOUNTS & WITHDRAWALS
        Route::get('wallet', [App\Http\Controllers\Api\v1\Marketplace\WalletController::class, 'show']);
        Route::get('wallet/transactions', [App\Http\Controllers\Api\v1\Marketplace\WalletController::class, 'transactions']);
        Route::get('payout-accounts', [App\Http\Controllers\Api\v1\Marketplace\WalletController::class, 'payoutAccounts']);
        Route::post('payout-accounts', [App\Http\Controllers\Api\v1\Marketplace\WalletController::class, 'storePayoutAccount']);
        Route::delete('payout-accounts/{payoutAccount}', [App\Http\Controllers\Api\v1\Marketplace\WalletController::class, 'destroyPayoutAccount']);
        Route::get('withdrawals', [App\Http\Controllers\Api\v1\Marketplace\WalletController::class, 'withdrawals']);
        Route::post('withdrawals', [App\Http\Controllers\Api\v1\Marketplace\WalletController::class, 'storeWithdrawal']);
    });
});

// Notification Routes
Route::middleware('auth:sanctum,api')->group(function () {
    Route::apiResource('notifications', App\Http\Controllers\API\NotificationController::class);
    Route::post('notifications/{id}/send', [App\Http\Controllers\API\NotificationController::class, 'sendNow']);
    Route::get('notifications/{id}/comments', [App\Http\Controllers\API\NotificationController::class, 'comments']);
    Route::post('notifications/{id}/comments', [App\Http\Controllers\API\NotificationController::class, 'storeComment']);
    Route::delete('notifications/{id}/comments/{commentId}', [App\Http\Controllers\API\NotificationController::class, 'destroyComment']);
    Route::post('notifications/device/register', [App\Http\Controllers\API\NotificationController::class, 'registerDevice']);
    Route::get('notification-templates', [App\Http\Controllers\API\NotificationController::class, 'templates']);

    // Donations & Receipts
    Route::get('donations', [App\Http\Controllers\API\DonationController::class, 'index']);
    Route::post('donations', [App\Http\Controllers\API\DonationController::class, 'store']);
    Route::post('donations/initiate', [App\Http\Controllers\API\DonationController::class, 'initiate']);
    Route::post('donations/{id}/verify', [App\Http\Controllers\API\DonationController::class, 'verify']);
    Route::get('donations/{id}', [App\Http\Controllers\API\DonationController::class, 'show']);
});

// Public Payment Gateway config & Razorpay Webhook
Route::get('payments/config', [App\Http\Controllers\API\PaymentGatewayController::class, 'config']);
Route::post('webhooks/razorpay', [App\Http\Controllers\API\PaymentGatewayController::class, 'razorpayWebhook']);

// Admin Notification Routes
Route::prefix('admin')->middleware(['auth:api'])->group(function () {
    Route::apiResource('notifications', App\Http\Controllers\Admin\Api\NotificationController::class);
    Route::post('notifications/{id}/send', [App\Http\Controllers\Admin\Api\NotificationController::class, 'sendNow']);
    Route::get('notification-templates', [App\Http\Controllers\Admin\Api\NotificationController::class, 'templates']);
    Route::post('notification-templates', [App\Http\Controllers\Admin\Api\NotificationController::class, 'storeTemplate']);
});
