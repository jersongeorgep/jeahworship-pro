<?php

namespace App\Services\Payment;

use App\Models\MarketplaceSetting;
use Illuminate\Support\Facades\Schema;

/**
 * Resolves payment gateway configuration from the database (marketplace_settings)
 * first, falling back to config/marketplace.php (.env).
 */
class PaymentConfig
{
    public const KEY_DRIVER = 'payment.driver';
    public const KEY_CURRENCY = 'payment.currency';
    public const KEY_CAPTURE_METHOD = 'payment.capture_method';
    public const KEY_UPI_ID = 'payment.upi_id';
    public const KEY_UPI_PAYEE_NAME = 'payment.upi_payee_name';
    public const KEY_UPI_MERCHANT_CODE = 'payment.upi_merchant_code';
    public const KEY_RAZORPAY_KEY_ID = 'payment.razorpay_key_id';
    public const KEY_RAZORPAY_KEY_SECRET = 'payment.razorpay_key_secret';
    public const KEY_RAZORPAY_WEBHOOK_SECRET = 'payment.razorpay_webhook_secret';

    private static ?bool $hasTable = null;

    public static function driver(): string
    {
        $val = self::getString(self::KEY_DRIVER, (string) config('marketplace.payment.driver', 'upi'));

        return in_array($val, ['upi', 'fake', 'razorpay'], true) ? $val : 'upi';
    }

    public static function currency(): string
    {
        $val = self::getString(self::KEY_CURRENCY, (string) config('marketplace.payment.currency', 'INR'));

        return strtoupper($val ?: 'INR');
    }

    public static function captureMethod(): string
    {
        $val = self::getString(self::KEY_CAPTURE_METHOD, (string) config('marketplace.payment.capture_method', 'automatic'));

        return in_array($val, ['automatic', 'manual'], true) ? $val : 'automatic';
    }

    public static function upiId(): string
    {
        return self::getString(
            self::KEY_UPI_ID,
            (string) config('marketplace.payment.drivers.upi.upi_id', env('UPI_VPA', '')),
        );
    }

    public static function upiPayeeName(): string
    {
        return self::getString(
            self::KEY_UPI_PAYEE_NAME,
            (string) config('marketplace.payment.drivers.upi.payee_name', env('UPI_PAYEE_NAME', config('app.name', 'Jeah Worship'))),
        );
    }

    public static function upiMerchantCode(): string
    {
        return self::getString(
            self::KEY_UPI_MERCHANT_CODE,
            (string) config('marketplace.payment.drivers.upi.merchant_code', env('UPI_MERCHANT_CODE', '')),
        );
    }

    public static function isUpiConfigured(): bool
    {
        return str_contains(self::upiId(), '@');
    }

    /**
     * Build a standard NPCI UPI deep-link URI (opens GPay, PhonePe, Paytm, BHIM, etc.).
     */
    public static function buildUpiUri(float $amount, string $reference, string $note = 'Jeah Worship'): ?string
    {
        $vpa = self::upiId();
        if ($vpa === '' || ! str_contains($vpa, '@')) {
            return null;
        }

        $params = [
            'pa' => $vpa,
            'pn' => self::upiPayeeName() ?: 'Jeah Worship',
            'am' => number_format($amount, 2, '.', ''),
            'cu' => self::currency(),
            'tr' => preg_replace('/[^A-Za-z0-9._-]/', '', $reference) ?: ('JW' . time()),
            'tn' => substr(trim($note) ?: 'Jeah Worship Payment', 0, 80),
        ];

        $mc = self::upiMerchantCode();
        if ($mc !== '') {
            $params['mc'] = $mc;
        }

        return 'upi://pay?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    public static function razorpayKeyId(): string
    {
        return self::getString(
            self::KEY_RAZORPAY_KEY_ID,
            (string) config('marketplace.payment.drivers.razorpay.key_id', ''),
        );
    }

    public static function razorpayKeySecret(): string
    {
        return self::getString(
            self::KEY_RAZORPAY_KEY_SECRET,
            (string) config('marketplace.payment.drivers.razorpay.key_secret', ''),
        );
    }

    public static function razorpayWebhookSecret(): string
    {
        return self::getString(
            self::KEY_RAZORPAY_WEBHOOK_SECRET,
            (string) config('marketplace.payment.drivers.razorpay.webhook_secret', ''),
        );
    }

    public static function isRazorpayConfigured(): bool
    {
        return self::razorpayKeyId() !== '' && self::razorpayKeySecret() !== '';
    }

    public static function isLiveKey(): bool
    {
        return str_starts_with(self::razorpayKeyId(), 'rzp_live_');
    }

    public static function publicSummary(): array
    {
        $driver = self::driver();
        $configured = match ($driver) {
            'upi' => self::isUpiConfigured(),
            'razorpay' => self::isRazorpayConfigured(),
            default => true,
        };

        return [
            'driver' => $driver,
            'configured' => $configured,
            'currency' => self::currency(),
            'upi_id' => $driver === 'upi' ? self::upiId() : null,
            'upi_payee_name' => $driver === 'upi' ? self::upiPayeeName() : null,
            'upi_configured' => self::isUpiConfigured(),
            'razorpay_key_id' => $driver === 'razorpay' ? self::razorpayKeyId() : null,
            'is_live' => $driver === 'razorpay' && self::isLiveKey(),
        ];
    }

    public static function save(string $key, ?string $value, string $label, ?int $updatedBy = null, string $description = ''): void
    {
        MarketplaceSetting::updateOrCreate(
            ['key' => $key],
            [
                'value' => (string) ($value ?? ''),
                'type' => 'string',
                'label' => $label,
                'group' => 'payment',
                'description' => $description,
                'updated_by' => $updatedBy,
            ],
        );
    }

    private static function getString(string $key, string $fallback): string
    {
        try {
            if (self::$hasTable === null) {
                self::$hasTable = Schema::hasTable('marketplace_settings');
            }

            if (self::$hasTable) {
                $dbVal = MarketplaceSetting::value($key);
                if (is_string($dbVal) && trim($dbVal) !== '') {
                    return trim($dbVal);
                }
            }
        } catch (\Throwable) {
            // Fall back to config/.env when DB is unavailable (e.g. during boot/migrate).
        }

        return trim($fallback);
    }
}
