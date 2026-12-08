<?php

use App\Http\Controllers\Admin\Api\AiController;
use App\Http\Controllers\Admin\Api\AuthController;
use App\Http\Controllers\Admin\Api\CategoryController;
use App\Http\Controllers\Admin\Api\DashboardController;
use App\Http\Controllers\Admin\Api\DataRequestController;
use App\Http\Controllers\Admin\Api\DonationController;
use App\Http\Controllers\Admin\Api\LanguageController;
use App\Http\Controllers\Admin\Api\Marketplace\FeeRuleController as MarketplaceFeeRuleController;
use App\Http\Controllers\Admin\Api\Marketplace\OrderController as MarketplaceOrderController;
use App\Http\Controllers\Admin\Api\Marketplace\ProductController as MarketplaceProductController;
use App\Http\Controllers\Admin\Api\Marketplace\ReportController as MarketplaceReportController;
use App\Http\Controllers\Admin\Api\Marketplace\SellerController as MarketplaceSellerController;
use App\Http\Controllers\Admin\Api\Marketplace\WithdrawalController as MarketplaceWithdrawalController;
use App\Http\Controllers\Admin\Api\MemberController;
use App\Http\Controllers\Admin\Api\NotificationController;
use App\Http\Controllers\Admin\Api\PaymentSettingsController;
use App\Http\Controllers\Admin\Api\PermissionController;
use App\Http\Controllers\Admin\Api\RoleController;
use App\Http\Controllers\Admin\Api\SongController;
use App\Http\Controllers\Admin\Api\SongbookController;
use App\Http\Controllers\Admin\Api\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin Panel API (/api/admin/v1/*)
|--------------------------------------------------------------------------
|
| Sanctum token auth + Spatie permission middleware. Every endpoint is
| permission gated so new modules can be secured per role. The v1 segment
| keeps this surface separate from the legacy /api/admin/* endpoints that
| the mobile app still uses.
|
*/

Route::prefix('admin/v1')->group(function () {

    /*
    | Auth (public)
    */
    Route::prefix('auth')->group(function () {
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');
        Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');
        Route::post('forgot-password', function () {
            return response()->json([
                'message' => 'Password reset links are not enabled yet. Contact an administrator.',
            ], 501);
        });
    });

    /*
    | Authenticated area
    */
    Route::middleware('auth:sanctum')->group(function () {

        Route::prefix('auth')->group(function () {
            Route::get('me', [AuthController::class, 'me']);
            Route::post('logout', [AuthController::class, 'logout']);
            Route::post('refresh', [AuthController::class, 'refresh']);
            Route::put('profile', [AuthController::class, 'updateProfile']);
            Route::put('password', [AuthController::class, 'changePassword']);
        });

        Route::get('dashboard', [DashboardController::class, 'index'])
            ->middleware('permission:dashboard.view');

        /*
        | Users
        */
        Route::middleware('permission:users.view')->group(function () {
            Route::get('users', [UserController::class, 'index']);
            Route::get('users/{id}', [UserController::class, 'show']);
        });
        Route::post('users', [UserController::class, 'store'])->middleware('permission:users.create');
        Route::put('users/{id}', [UserController::class, 'update'])->middleware('permission:users.update');
        Route::post('users/{id}/roles', [UserController::class, 'syncRoles'])->middleware('permission:users.manage_roles');
        Route::delete('users/{id}', [UserController::class, 'destroy'])->middleware('permission:users.delete');

        /* Members (mobile / tablet app registrations) */
        Route::middleware('permission:members.view')->group(function () {
            Route::get('members', [MemberController::class, 'index']);
            Route::get('members/stats', [MemberController::class, 'stats']);
            Route::get('members/config', [MemberController::class, 'config']);
            Route::get('members/export', [MemberController::class, 'export'])->middleware('permission:members.export');
            Route::get('members/{id}', [MemberController::class, 'show']);
            Route::get('members/{id}/audit-logs', [MemberController::class, 'auditLogs']);
        });

        Route::put('members/{id}', [MemberController::class, 'update'])->middleware('permission:members.update');
        Route::post('members/{id}/verify', [MemberController::class, 'verify'])->middleware('permission:members.verify');
        Route::post('members/{id}/revoke-verification', [MemberController::class, 'revokeVerification'])->middleware('permission:members.verify');
        Route::post('members/{id}/resend-otp', [MemberController::class, 'resendOtp'])->middleware('permission:members.verify');
        Route::post('members/{id}/activate', [MemberController::class, 'activate'])->middleware('permission:members.activate');
        Route::post('members/{id}/deactivate', [MemberController::class, 'deactivate'])->middleware('permission:members.deactivate');
        Route::post('members/{id}/consents/{purpose}/withdraw', [MemberController::class, 'withdrawConsent'])->middleware('permission:members.consents.manage');
        Route::delete('members/{id}', [MemberController::class, 'destroy'])->middleware('permission:members.delete');

        /* Data principal rights queue (DPDP S.11-13) */
        Route::middleware('permission:members.requests.view')->group(function () {
            Route::get('data-requests', [DataRequestController::class, 'index']);
            Route::get('data-requests/{id}', [DataRequestController::class, 'show']);
        });
        Route::put('data-requests/{id}', [DataRequestController::class, 'update'])->middleware('permission:members.requests.resolve');

        /*
        | Roles & permissions
        */
        Route::get('roles', [RoleController::class, 'index'])->middleware('permission:roles.view');
        Route::get('roles/{id}', [RoleController::class, 'show'])->middleware('permission:roles.view');
        Route::post('roles', [RoleController::class, 'store'])->middleware('permission:roles.manage');
        Route::put('roles/{id}', [RoleController::class, 'update'])->middleware('permission:roles.manage');
        Route::delete('roles/{id}', [RoleController::class, 'destroy'])->middleware('permission:roles.manage');
        Route::get('permissions', [PermissionController::class, 'index'])->middleware('permission:roles.view');

        /*
        | Songs, songbooks, categories, languages
        */
        Route::get('songs/next-number', [SongController::class, 'nextNumber'])->middleware('permission:songs.view');
        Route::get('songs', [SongController::class, 'index'])->middleware('permission:songs.view');
        Route::get('songs/{id}', [SongController::class, 'show'])->middleware('permission:songs.view');
        Route::post('songs', [SongController::class, 'store'])->middleware('permission:songs.create');
        Route::put('songs/{id}', [SongController::class, 'update'])->middleware('permission:songs.update');
        Route::delete('songs/{id}', [SongController::class, 'destroy'])->middleware('permission:songs.delete');

        /*
        | Optional song audio (upload, external URL, remove)
        */
        Route::post('songs/{id}/audio', [SongController::class, 'uploadAudio'])->middleware('permission:songs.update');
        Route::post('songs/{id}/audio-url', [SongController::class, 'attachAudioUrl'])->middleware('permission:songs.update');
        Route::delete('songs/{id}/audio', [SongController::class, 'destroyAudio'])->middleware('permission:songs.update');

        Route::get('songbooks/options', [SongbookController::class, 'options'])->middleware('permission:songs.view');
        Route::get('songbooks', [SongbookController::class, 'index'])->middleware('permission:books.view');
        Route::get('songbooks/{id}', [SongbookController::class, 'show'])->middleware('permission:books.view');
        Route::post('songbooks', [SongbookController::class, 'store'])->middleware('permission:books.manage');
        Route::put('songbooks/{id}', [SongbookController::class, 'update'])->middleware('permission:books.manage');
        Route::delete('songbooks/{id}', [SongbookController::class, 'destroy'])->middleware('permission:books.manage');

        Route::get('categories', [CategoryController::class, 'index'])->middleware('permission:categories.view');
        Route::post('categories', [CategoryController::class, 'store'])->middleware('permission:categories.manage');
        Route::put('categories/{id}', [CategoryController::class, 'update'])->middleware('permission:categories.manage');
        Route::delete('categories/{id}', [CategoryController::class, 'destroy'])->middleware('permission:categories.manage');

        Route::get('languages', [LanguageController::class, 'index'])->middleware('permission:categories.view');
        Route::post('languages', [LanguageController::class, 'store'])->middleware('permission:categories.manage');
        Route::put('languages/{id}', [LanguageController::class, 'update'])->middleware('permission:categories.manage');
        Route::delete('languages/{id}', [LanguageController::class, 'destroy'])->middleware('permission:categories.manage');

        /*
        | AI: OCR + song translation
        */
        Route::get('ai/status', [AiController::class, 'status'])->middleware('permission:dashboard.view');
        Route::get('ai/languages', [AiController::class, 'languages'])->middleware('permission:ai.translate');

        Route::post('ai/ocr', [AiController::class, 'uploadOcr'])->middleware('permission:ai.ocr');
        Route::get('ai/ocr', [AiController::class, 'documents'])->middleware('permission:ai.ocr');
        Route::get('ai/ocr/{id}', [AiController::class, 'document'])->middleware('permission:ai.ocr');
        Route::post('ai/ocr/{id}/apply', [AiController::class, 'applyDocument'])->middleware('permission:ai.ocr');
        Route::delete('ai/ocr/{id}', [AiController::class, 'destroyDocument'])->middleware('permission:ai.ocr');

        Route::post('ai/songs/{songId}/generate', [AiController::class, 'generate'])->middleware('permission:ai.translate');
        Route::post('ai/songs/{songId}/regenerate', [AiController::class, 'regenerate'])->middleware('permission:ai.translate');
        Route::post('ai/songs/{songId}/convert-scripts', [AiController::class, 'convertScripts'])->middleware('permission:ai.translate');
        Route::get('ai/songs/{songId}/translations', [AiController::class, 'songTranslations'])->middleware('permission:songs.view');
        Route::put('ai/songs/{songId}/translations/{translationId}', [AiController::class, 'updateTranslation'])->middleware('permission:songs.update');
        Route::delete('ai/songs/{songId}/translations/{translationId}', [AiController::class, 'deleteTranslation'])->middleware('permission:songs.delete');

        /*
        | Notifications
        */
        Route::get('notifications', [NotificationController::class, 'index'])->middleware('permission:notifications.view');
        Route::get('notifications/{id}', [NotificationController::class, 'show'])->middleware('permission:notifications.view');
        Route::get('notifications/{id}/preview', [NotificationController::class, 'preview'])->middleware('permission:notifications.view');
        Route::get('notifications/{id}/comments', [NotificationController::class, 'comments'])->middleware('permission:notifications.view');
        Route::delete('notifications/{id}/comments/{commentId}', [NotificationController::class, 'destroyComment'])->middleware('permission:notifications.update');
        Route::post('notifications', [NotificationController::class, 'store'])->middleware('permission:notifications.create');
        Route::put('notifications/{id}', [NotificationController::class, 'update'])->middleware('permission:notifications.update');
        Route::delete('notifications/{id}', [NotificationController::class, 'destroy'])->middleware('permission:notifications.delete');
        Route::post('notifications/{id}/send', [NotificationController::class, 'sendNow'])->middleware('permission:notifications.create');

        Route::get('notification-templates', [NotificationController::class, 'templates'])->middleware('permission:notifications.view');
        Route::post('notification-templates', [NotificationController::class, 'storeTemplate'])->middleware('permission:notifications.create');
        Route::put('notification-templates/{id}', [NotificationController::class, 'updateTemplate'])->middleware('permission:notifications.create');

        /*
        | Donations
        */
        Route::get('donations', [DonationController::class, 'index'])->middleware('permission:dashboard.view');
        Route::get('donations/export', [DonationController::class, 'export'])->middleware('permission:dashboard.view');
        Route::get('donations/{id}', [DonationController::class, 'show'])->middleware('permission:dashboard.view');
        Route::patch('donations/{id}/status', [DonationController::class, 'updateStatus'])->middleware('permission:dashboard.view');

        /*
        | Payment Gateway Settings
        */
        Route::get('payment-settings', [PaymentSettingsController::class, 'show'])->middleware('permission:dashboard.view');
        Route::put('payment-settings', [PaymentSettingsController::class, 'update'])->middleware('permission:dashboard.view');
        Route::post('payment-settings/test', [PaymentSettingsController::class, 'test'])->middleware('permission:dashboard.view');

        /*
        | Product Marketplace: catalogue moderation
        */
        Route::middleware('permission:marketplace.products.view')->group(function () {
            Route::get('marketplace/products', [MarketplaceProductController::class, 'index']);
            Route::get('marketplace/products/{product}', [MarketplaceProductController::class, 'show']);
            Route::get('marketplace/categories', [MarketplaceProductController::class, 'categories']);
        });

        Route::middleware('permission:marketplace.products.manage')->group(function () {
            Route::post('marketplace/products', [MarketplaceProductController::class, 'store']);
            Route::put('marketplace/products/{product}', [MarketplaceProductController::class, 'update']);
            Route::delete('marketplace/products/{product}', [MarketplaceProductController::class, 'destroy']);
            Route::post('marketplace/products/{product}/approve', [MarketplaceProductController::class, 'approve']);
            Route::post('marketplace/products/{product}/reject', [MarketplaceProductController::class, 'reject']);
            Route::post('marketplace/products/{product}/suspend', [MarketplaceProductController::class, 'suspend']);
            Route::post('marketplace/categories', [MarketplaceProductController::class, 'storeCategory']);
            Route::put('marketplace/categories/{category}', [MarketplaceProductController::class, 'updateCategory']);
            Route::delete('marketplace/categories/{category}', [MarketplaceProductController::class, 'destroyCategory']);
        });

        /*
        | Product Marketplace: sellers
        */
        Route::get('marketplace/sellers', [MarketplaceSellerController::class, 'index'])
            ->middleware('permission:marketplace.sellers.view');
        Route::post('marketplace/sellers/{seller}/approve', [MarketplaceSellerController::class, 'approve'])
            ->middleware('permission:marketplace.sellers.manage');
        Route::post('marketplace/sellers/{seller}/reject', [MarketplaceSellerController::class, 'reject'])
            ->middleware('permission:marketplace.sellers.manage');
        Route::post('marketplace/sellers/{seller}/suspend', [MarketplaceSellerController::class, 'suspend'])
            ->middleware('permission:marketplace.sellers.manage');

        /*
        | Product Marketplace: orders & settlement
        */
        Route::middleware('permission:marketplace.orders.view')->group(function () {
            Route::get('marketplace/orders', [MarketplaceOrderController::class, 'index']);
            Route::get('marketplace/orders/{order}', [MarketplaceOrderController::class, 'show']);
        });
        Route::post('marketplace/orders/{order}/release-settlement', [MarketplaceOrderController::class, 'releaseSettlement'])
            ->middleware('permission:marketplace.orders.manage');
        Route::post('marketplace/settlement/release-due', [MarketplaceOrderController::class, 'releaseDue'])
            ->middleware('permission:marketplace.orders.manage');

        /*
        | Product Marketplace: withdrawals & payout accounts
        */
        Route::middleware('permission:marketplace.withdrawals.view')->group(function () {
            Route::get('marketplace/withdrawals', [MarketplaceWithdrawalController::class, 'index']);
            Route::get('marketplace/payout-accounts', [MarketplaceWithdrawalController::class, 'payoutAccounts']);
        });
        Route::middleware('permission:marketplace.withdrawals.manage')->group(function () {
            Route::post('marketplace/withdrawals/{withdrawal}/approve', [MarketplaceWithdrawalController::class, 'approve']);
            Route::post('marketplace/withdrawals/{withdrawal}/reject', [MarketplaceWithdrawalController::class, 'reject']);
            Route::post('marketplace/withdrawals/{withdrawal}/complete', [MarketplaceWithdrawalController::class, 'complete']);
            Route::post('marketplace/payout-accounts/{payoutAccount}/verify', [MarketplaceWithdrawalController::class, 'verifyPayoutAccount']);
        });

        /*
        | Product Marketplace: reports & reviews
        */
        Route::middleware('permission:marketplace.reports.view')->group(function () {
            Route::get('marketplace/reports', [MarketplaceReportController::class, 'index']);
            Route::get('marketplace/reviews', [MarketplaceReportController::class, 'reviews']);
        });
        Route::post('marketplace/reports/{report}/resolve', [MarketplaceReportController::class, 'resolveReport'])
            ->middleware('permission:marketplace.reports.manage');
        Route::post('marketplace/reviews/{review}/moderate', [MarketplaceReportController::class, 'moderateReview'])
            ->middleware('permission:marketplace.reports.manage');

        /*
        | Product Marketplace: fee rules & settings
        */
        Route::get('marketplace/fee-rules', [MarketplaceFeeRuleController::class, 'index'])
            ->middleware('permission:marketplace.settings.view');
        Route::get('marketplace/settings', [MarketplaceFeeRuleController::class, 'settings'])
            ->middleware('permission:marketplace.settings.view');
        Route::middleware('permission:marketplace.settings.manage')->group(function () {
            Route::post('marketplace/fee-rules', [MarketplaceFeeRuleController::class, 'store']);
            Route::put('marketplace/fee-rules/{feeRule}', [MarketplaceFeeRuleController::class, 'update']);
            Route::delete('marketplace/fee-rules/{feeRule}', [MarketplaceFeeRuleController::class, 'destroy']);
            Route::put('marketplace/settings', [MarketplaceFeeRuleController::class, 'updateSettings']);
        });

        /*
        | Audience options for notification targeting
        */
        Route::get('audience/centers', function () {
            return response()->json(\App\Models\CenterFaithhome::orderBy('centerName')->get(['id', 'centerName']));
        })->middleware('permission:notifications.view');

        Route::get('audience/local-faithhomes', function () {
            return response()->json(\App\Models\LocalFh::with('center:id,centerName')->orderBy('localName')->get(['id', 'center_id', 'localName']));
        })->middleware('permission:notifications.view');
    });
});
