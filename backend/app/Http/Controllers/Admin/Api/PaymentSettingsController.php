<?php

namespace App\Http\Controllers\Admin\Api;

use App\Http\Controllers\Controller;
use App\Services\Payment\Drivers\RazorpayPaymentGateway;
use App\Services\Payment\PaymentConfig;
use App\Services\Payment\PaymentException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentSettingsController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json($this->payload($request));
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'driver' => 'required|in:upi,razorpay,fake',
            'currency' => 'required|string|size:3',
            'capture_method' => 'nullable|in:automatic,manual',
            'upi_id' => ['nullable', 'string', 'max:120', 'regex:/^$|^[a-zA-Z0-9._-]+@[a-zA-Z0-9.-]+$/'],
            'upi_payee_name' => 'nullable|string|max:120',
            'upi_merchant_code' => 'nullable|string|max:20',
            'razorpay_key_id' => 'nullable|string|max:191',
            'razorpay_key_secret' => 'nullable|string|max:255',
            'razorpay_webhook_secret' => 'nullable|string|max:255',
        ], [
            'upi_id.regex' => 'Enter a valid UPI ID such as yourchurch@sbi or name@okaxis.',
        ]);

        if ($validated['driver'] === 'upi' && empty(trim((string) ($validated['upi_id'] ?? PaymentConfig::upiId())))) {
            return response()->json([
                'message' => 'Please enter your UPI ID (e.g. yourname@sbi) when Direct UPI mode is active.',
            ], 422);
        }

        $userId = $request->user()?->getKey();

        PaymentConfig::save(
            PaymentConfig::KEY_DRIVER,
            $validated['driver'],
            'Active Payment Driver',
            $userId,
            'upi for Direct UPI apps, razorpay for Razorpay checkout, fake for local test mode',
        );
        PaymentConfig::save(
            PaymentConfig::KEY_CURRENCY,
            strtoupper($validated['currency']),
            'Payment Currency',
            $userId,
        );
        if (! empty($validated['capture_method'])) {
            PaymentConfig::save(
                PaymentConfig::KEY_CAPTURE_METHOD,
                $validated['capture_method'],
                'Payment Capture Method',
                $userId,
            );
        }

        if (array_key_exists('upi_id', $validated)) {
            PaymentConfig::save(
                PaymentConfig::KEY_UPI_ID,
                trim((string) ($validated['upi_id'] ?? '')),
                'Direct UPI ID (VPA)',
                $userId,
            );
        }

        if (array_key_exists('upi_payee_name', $validated)) {
            PaymentConfig::save(
                PaymentConfig::KEY_UPI_PAYEE_NAME,
                trim((string) ($validated['upi_payee_name'] ?? '')),
                'UPI Payee Name',
                $userId,
            );
        }

        if (array_key_exists('upi_merchant_code', $validated)) {
            PaymentConfig::save(
                PaymentConfig::KEY_UPI_MERCHANT_CODE,
                trim((string) ($validated['upi_merchant_code'] ?? '')),
                'UPI Merchant Code (Optional)',
                $userId,
            );
        }

        if (array_key_exists('razorpay_key_id', $validated) && $validated['razorpay_key_id'] !== null) {
            PaymentConfig::save(
                PaymentConfig::KEY_RAZORPAY_KEY_ID,
                trim($validated['razorpay_key_id']),
                'Razorpay Key ID',
                $userId,
            );
        }

        if (! empty(trim((string) ($validated['razorpay_key_secret'] ?? '')))) {
            PaymentConfig::save(
                PaymentConfig::KEY_RAZORPAY_KEY_SECRET,
                trim((string) $validated['razorpay_key_secret']),
                'Razorpay Key Secret',
                $userId,
            );
        }

        if (! empty(trim((string) ($validated['razorpay_webhook_secret'] ?? '')))) {
            PaymentConfig::save(
                PaymentConfig::KEY_RAZORPAY_WEBHOOK_SECRET,
                trim((string) $validated['razorpay_webhook_secret']),
                'Razorpay Webhook Secret',
                $userId,
            );
        }

        return response()->json([
            'message' => 'Payment settings saved.',
            'data' => $this->payload($request),
        ]);
    }

    public function test(Request $request, RazorpayPaymentGateway $razorpay): JsonResponse
    {
        $driver = (string) ($request->input('driver') ?: PaymentConfig::driver());

        if ($driver === 'upi') {
            $upiId = trim((string) ($request->input('upi_id') ?? ''));
            if ($upiId === '') {
                $upiId = PaymentConfig::upiId();
            }
            $payee = trim((string) ($request->input('upi_payee_name') ?? ''));
            if ($payee === '') {
                $payee = PaymentConfig::upiPayeeName() ?: 'Jeah Worship';
            }

            if ($upiId === '' || ! preg_match('/^[a-zA-Z0-9._-]+@[a-zA-Z0-9.-]+$/', $upiId)) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Please enter a valid UPI ID such as yourname@sbi or yourchurch@okaxis.',
                ], 422);
            }

            $isSaved = PaymentConfig::driver() === 'upi' && PaymentConfig::upiId() === $upiId;

            return response()->json([
                'ok' => true,
                'mode' => 'upi',
                'message' => $isSaved
                    ? "Direct UPI is active and ready for {$upiId} ({$payee})."
                    : "UPI ID {$upiId} ({$payee}) is valid! Click Save Payment Settings to activate it.",
            ]);
        }

        if ($driver === 'fake') {
            return response()->json([
                'ok' => true,
                'mode' => 'fake',
                'message' => 'Test / Fake Mode is ready for local development.',
            ]);
        }

        if (! $razorpay->configured()) {
            return response()->json([
                'ok' => false,
                'message' => 'Please enter and save both Razorpay Key ID (rzp_test_... or rzp_live_...) and Key Secret first.',
            ], 422);
        }

        try {
            $result = $razorpay->testConnection();

            return response()->json([
                'ok' => true,
                'mode' => $result['mode'],
                'message' => 'Connected to Razorpay (' . strtoupper($result['mode']) . ' mode) successfully!',
            ]);
        } catch (PaymentException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    private function payload(Request $request): array
    {
        $keySecret = PaymentConfig::razorpayKeySecret();
        $webhookSecret = PaymentConfig::razorpayWebhookSecret();

        return [
            'driver' => PaymentConfig::driver(),
            'currency' => PaymentConfig::currency(),
            'capture_method' => PaymentConfig::captureMethod(),
            'upi_id' => PaymentConfig::upiId(),
            'upi_payee_name' => PaymentConfig::upiPayeeName(),
            'upi_merchant_code' => PaymentConfig::upiMerchantCode(),
            'upi_configured' => PaymentConfig::isUpiConfigured(),
            'razorpay_key_id' => PaymentConfig::razorpayKeyId(),
            'razorpay_key_secret_set' => $keySecret !== '',
            'razorpay_key_secret_hint' => $keySecret !== '' ? '••••••••' . substr($keySecret, -4) : null,
            'razorpay_webhook_secret_set' => $webhookSecret !== '',
            'razorpay_webhook_secret_hint' => $webhookSecret !== '' ? '••••••••' . substr($webhookSecret, -4) : null,
            'razorpay_configured' => PaymentConfig::isRazorpayConfigured(),
            'is_live' => PaymentConfig::isLiveKey(),
            'webhook_url' => rtrim($request->getSchemeAndHttpHost(), '/') . '/api/webhooks/razorpay',
        ];
    }
}
