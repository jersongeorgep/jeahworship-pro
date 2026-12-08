<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Currency & Locale
    |--------------------------------------------------------------------------
    |
    | Every amount in the marketplace is stored as a decimal in the currency
    | configured here. Keep this aligned with the payment gateway so the
    | settlement reports reconcile without a conversion step.
    |
    */

    'currency' => env('MARKETPLACE_CURRENCY', 'INR'),
    'currency_symbol' => env('MARKETPLACE_CURRENCY_SYMBOL', '₹'),

    /*
    |--------------------------------------------------------------------------
    | Buyer Platform Fee
    |--------------------------------------------------------------------------
    |
    | The service fee the buyer pays on top of the product price. It may be a
    | flat amount or a percentage of the payable subtotal. The minimum and
    | maximum clamp the calculated fee.
    |
    */

    'buyer_fee' => [
        'type' => env('MARKETPLACE_BUYER_FEE_TYPE', 'percentage'),
        'value' => (float) env('MARKETPLACE_BUYER_FEE_VALUE', 2.0),
        'min' => (float) env('MARKETPLACE_BUYER_FEE_MIN', 0),
        'max' => (float) env('MARKETPLACE_BUYER_FEE_MAX', 0),
        'tax_percent' => (float) env('MARKETPLACE_BUYER_FEE_TAX', 18),
    ],

    /*
    |--------------------------------------------------------------------------
    | Seller Platform Fee
    |--------------------------------------------------------------------------
    |
    | Deducted from the seller's earnings before they become withdrawable.
    | The same rules apply as for the buyer fee.
    |
    */

    'seller_fee' => [
        'type' => env('MARKETPLACE_SELLER_FEE_TYPE', 'percentage'),
        'value' => (float) env('MARKETPLACE_SELLER_FEE_VALUE', 5.0),
        'min' => (float) env('MARKETPLACE_SELLER_FEE_MIN', 0),
        'max' => (float) env('MARKETPLACE_SELLER_FEE_MAX', 0),
        'tax_percent' => (float) env('MARKETPLACE_SELLER_FEE_TAX', 18),
    ],

    /*
    |--------------------------------------------------------------------------
    | Fees are resolved from the database first
    |--------------------------------------------------------------------------
    |
    | When enabled the platform_fee_rules table overrides the defaults above,
    | which lets an administrator configure per-category rates from the admin
    | panel without a deploy. Set to false to always use the config values.
    |
    */

    'use_fee_rules_table' => (bool) env('MARKETPLACE_USE_FEE_RULES', true),

    /*
    |--------------------------------------------------------------------------
    | Order Settlement
    |--------------------------------------------------------------------------
    |
    | Earnings stay in the pending bucket until the settlement conditions are
    | met. Delivery confirmation (or the end of the return window) moves the
    | money into the available balance.
    |
    */

    'settlement' => [
        // Days after delivery before the pending balance is released.
        'release_delay_days' => (int) env('MARKETPLACE_SETTLEMENT_DELAY_DAYS', 3),
        // Release pending earnings automatically when the delay elapses.
        'auto_release' => (bool) env('MARKETPLACE_SETTLEMENT_AUTO_RELEASE', true),
        // Hours a buyer has to raise a return request after delivery.
        'return_window_days' => (int) env('MARKETPLACE_RETURN_WINDOW_DAYS', 7),
        // Hours a buyer has to cancel an order before the seller accepts it.
        'cancellation_window_hours' => (int) env('MARKETPLACE_CANCELLATION_WINDOW_HOURS', 24),
    ],

    /*
    |--------------------------------------------------------------------------
    | Withdrawals
    |--------------------------------------------------------------------------
    */

    'withdrawal' => [
        'min_amount' => (float) env('MARKETPLACE_WITHDRAWAL_MIN', 500),
        'max_amount' => (float) env('MARKETPLACE_WITHDRAWAL_MAX', 0),
        'methods' => ['bank', 'upi'],
        // A seller must have a verified payout account before withdrawing.
        'require_verified_payout_account' => (bool) env('MARKETPLACE_WITHDRAWAL_REQUIRE_VERIFIED', true),
        // Days before a pending withdrawal is considered stale.
        'processing_days' => (int) env('MARKETPLACE_WITHDRAWAL_PROCESSING_DAYS', 3),
    ],

    /*
    |--------------------------------------------------------------------------
    | Payment Gateway
    |--------------------------------------------------------------------------
    |
    | Drivers live in App\Services\Payment\Drivers. The "fake" driver is a
    | local/test driver that marks payments captured without contacting a
    | gateway — use it for development, never in production.
    |
    */

    'payment' => [
        'driver' => env('MARKETPLACE_PAYMENT_DRIVER', 'upi'),
        'currency' => env('MARKETPLACE_PAYMENT_CURRENCY', 'INR'),
        'capture_method' => env('MARKETPLACE_PAYMENT_CAPTURE', 'automatic'),

        'drivers' => [
            'upi' => [
                'class' => App\Services\Payment\Drivers\UpiDirectPaymentGateway::class,
                'upi_id' => env('UPI_VPA', ''),
                'payee_name' => env('UPI_PAYEE_NAME', env('APP_NAME', 'Jeah Worship')),
                'merchant_code' => env('UPI_MERCHANT_CODE', ''),
            ],
            'fake' => [
                'class' => App\Services\Payment\Drivers\FakePaymentGateway::class,
            ],
            'razorpay' => [
                'class' => App\Services\Payment\Drivers\RazorpayPaymentGateway::class,
                'key_id' => env('RAZORPAY_KEY_ID', ''),
                'key_secret' => env('RAZORPAY_KEY_SECRET', ''),
                'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET', ''),
                'payout_account_id' => env('RAZORPAY_X_PAYOUT_ACCOUNT_ID', ''),
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Product Rules
    |--------------------------------------------------------------------------
    */

    'products' => [
        // New listings wait for an administrator before they go live.
        'require_approval' => (bool) env('MARKETPLACE_REQUIRE_APPROVAL', true),
        'max_images' => (int) env('MARKETPLACE_MAX_PRODUCT_IMAGES', 6),
        'max_image_size_kb' => (int) env('MARKETPLACE_MAX_IMAGE_SIZE_KB', 4096),
        // Stock below this number flags the listing as low stock.
        'low_stock_threshold' => (int) env('MARKETPLACE_LOW_STOCK_THRESHOLD', 3),
        // Buyers may review a product once per delivered order.
        'reviews_require_delivery' => (bool) env('MARKETPLACE_REVIEWS_REQUIRE_DELIVERY', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Coupons
    |--------------------------------------------------------------------------
    */

    'coupons' => [
        'max_discount_percent' => (float) env('MARKETPLACE_COUPON_MAX_PERCENT', 90),
    ],

    /*
    |--------------------------------------------------------------------------
    | Checkout
    |--------------------------------------------------------------------------
    */

    'checkout' => [
        // Reserve stock at checkout and release it when the order is cancelled.
        'reserve_stock_on_checkout' => (bool) env('MARKETPLACE_RESERVE_STOCK', true),
        // Free delivery above this order value (0 disables it).
        'free_shipping_threshold' => (float) env('MARKETPLACE_FREE_SHIPPING_THRESHOLD', 0),
        'default_shipping_fee' => (float) env('MARKETPLACE_DEFAULT_SHIPPING_FEE', 49),
        // Maximum quantity a buyer can put in the cart for one product.
        'max_quantity_per_item' => (int) env('MARKETPLACE_MAX_QTY', 20),
        // Minutes a buyer has to pay for a checkout before it expires.
        'expiry_minutes' => (int) env('MARKETPLACE_CHECKOUT_EXPIRY_MINUTES', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Seller Onboarding
    |--------------------------------------------------------------------------
    */

    'seller' => [
        // Sellers must be approved by an administrator before listing.
        'require_approval' => (bool) env('MARKETPLACE_SELLER_REQUIRE_APPROVAL', true),
        // GSTIN is optional unless the seller crosses this turnover.
        'gstin_required_above' => (float) env('MARKETPLACE_GSTIN_REQUIRED_ABOVE', 0),
    ],

    /*
    |--------------------------------------------------------------------------
    | Platform Store
    |--------------------------------------------------------------------------
    |
    | Jeah Worship also sells its own products. The platform store is a seller
    | profile that is created on demand, always approved and flagged as
    | official so buyers can recognise it and admins can manage its listings
    | directly from the admin panel.
    |
    */

    'platform' => [
        'email' => env('MARKETPLACE_PLATFORM_SELLER_EMAIL', 'store@jeahworship.com'),
        'name' => env('MARKETPLACE_PLATFORM_SELLER_NAME', 'Jeah Worship Official'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Notifications
    |--------------------------------------------------------------------------
    |
    | Marketplace events are delivered through the notification service. Each
    | channel can be switched off independently; members must have opted in
    | to the matching consent purpose.
    |
    */

    'notifications' => [
        'channels' => ['database', 'mail', 'whatsapp'],
        'send_mail' => (bool) env('MARKETPLACE_MAIL_NOTIFICATIONS', true),
        'send_whatsapp' => (bool) env('MARKETPLACE_WHATSAPP_NOTIFICATIONS', false),
    ],
];
