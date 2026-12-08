<?php

namespace App\Services\Payment\Drivers;

use App\Services\Payment\PaymentConfig;
use App\Services\Payment\PaymentException;
use App\Services\Payment\PaymentGateway;
use App\Services\Payment\PaymentResult;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Razorpay driver using Laravel's HTTP client directly against the REST API.
 * Configure RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET in .env or Admin Settings.
 */
class RazorpayPaymentGateway implements PaymentGateway
{
    private const BASE_URL = 'https://api.razorpay.com/v1';

    public function createOrder(float $amount, string $currency, string $reference, array $meta = []): PaymentResult
    {
        $captureFlag = PaymentConfig::captureMethod() === 'manual' ? 0 : 1;

        $response = $this->request('post', '/orders', [
            'amount' => (int) round($amount * 100),
            'currency' => strtoupper($currency ?: PaymentConfig::currency()),
            'receipt' => substr($reference, 0, 40),
            'payment_capture' => $captureFlag,
            'notes' => array_map(fn ($v) => substr((string) $v, 0, 250), $meta),
        ]);

        return new PaymentResult(
            status: 'created',
            gateway: 'razorpay',
            amount: $amount,
            currency: strtoupper($currency ?: PaymentConfig::currency()),
            gatewayOrderId: (string) ($response['id'] ?? ''),
            payload: $response,
        );
    }

    public function capture(string $gatewayOrderId, float $amount, array $payload = []): PaymentResult
    {
        $paymentId = (string) ($payload['razorpay_payment_id'] ?? $payload['gateway_payment_id'] ?? $payload['payment_id'] ?? '');
        $signature = (string) ($payload['razorpay_signature'] ?? $payload['signature'] ?? '');
        $orderId = (string) ($payload['razorpay_order_id'] ?? $payload['gateway_order_id'] ?? $gatewayOrderId);

        if ($paymentId === '') {
            throw new PaymentException('A Razorpay payment ID is required to verify the payment.');
        }

        if ($signature !== '') {
            $valid = $this->verifySignature([
                'razorpay_order_id' => $orderId,
                'razorpay_payment_id' => $paymentId,
            ], $signature);

            if (! $valid) {
                throw new PaymentException('Razorpay payment signature verification failed.');
            }
        }

        // Fetch current payment state first so auto-captured payments do not fail with "already captured".
        $payment = $this->request('get', "/payments/{$paymentId}");
        $status = (string) ($payment['status'] ?? '');
        $currency = strtoupper((string) ($payment['currency'] ?? $payload['currency'] ?? PaymentConfig::currency()));
        $method = (string) ($payment['method'] ?? $payload['method'] ?? 'online');

        if ($orderId !== '' && ! empty($payment['order_id']) && (string) $payment['order_id'] !== $orderId) {
            throw new PaymentException('Razorpay payment does not match this order.');
        }

        if ($status === 'authorized') {
            $payment = $this->request('post', "/payments/{$paymentId}/capture", [
                'amount' => (int) round($amount * 100),
                'currency' => $currency,
            ]);
            $status = (string) ($payment['status'] ?? 'captured');
        }

        if ($status !== 'captured') {
            return new PaymentResult(
                status: 'failed',
                gateway: 'razorpay',
                amount: $amount,
                currency: $currency,
                gatewayOrderId: $orderId,
                gatewayPaymentId: $paymentId,
                signature: $signature,
                method: $method,
                payload: $payment,
                errorMessage: (string) ($payment['error_description'] ?? "Payment is in [{$status}] state."),
            );
        }

        return new PaymentResult(
            status: 'captured',
            gateway: 'razorpay',
            amount: $amount,
            currency: $currency,
            gatewayOrderId: $orderId,
            gatewayPaymentId: $paymentId,
            signature: $signature,
            method: $method,
            payload: $payment,
        );
    }

    public function verifySignature(array $payload, string $signature): bool
    {
        $orderId = (string) ($payload['razorpay_order_id'] ?? $payload['gateway_order_id'] ?? $payload['order_id'] ?? '');
        $paymentId = (string) ($payload['razorpay_payment_id'] ?? $payload['gateway_payment_id'] ?? $payload['payment_id'] ?? '');

        if ($orderId === '' || $paymentId === '' || $signature === '' || $this->secret() === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $orderId.'|'.$paymentId, $this->secret());

        return hash_equals($expected, $signature);
    }

    public function verifyWebhookSignature(string $rawBody, string $signature): bool
    {
        $secret = PaymentConfig::razorpayWebhookSecret();

        if ($secret === '' || $signature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $rawBody, $secret);

        return hash_equals($expected, $signature);
    }

    public function testConnection(): array
    {
        $response = $this->request('get', '/orders', ['count' => 1]);

        return [
            'ok' => true,
            'mode' => PaymentConfig::isLiveKey() ? 'live' : 'test',
            'orders_checked' => count($response['items'] ?? []),
        ];
    }

    public function refund(string $gatewayPaymentId, float $amount, array $meta = []): PaymentResult
    {
        $response = $this->request('post', '/payments/'.$gatewayPaymentId.'/refund', [
            'amount' => (int) round($amount * 100),
            'notes' => array_map('strval', $meta),
        ]);

        return new PaymentResult(
            status: 'refunded',
            gateway: 'razorpay',
            amount: $amount,
            currency: PaymentConfig::currency(),
            gatewayPaymentId: $gatewayPaymentId,
            gatewayOrderId: (string) ($response['id'] ?? ''),
            payload: $response,
        );
    }

    public function configured(): bool
    {
        return $this->keyId() !== '' && $this->secret() !== '';
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, array $body = []): array
    {
        if (! $this->configured()) {
            throw new PaymentException('Razorpay API keys are not configured. Set Key ID and Key Secret in Admin Settings or .env.');
        }

        try {
            $client = Http::withBasicAuth($this->keyId(), $this->secret())
                ->timeout(20)
                ->acceptJson();

            $response = strtolower($method) === 'get'
                ? $client->get(self::BASE_URL.$path, $body)
                : $client->asJson()->{$method}(self::BASE_URL.$path, $body);
        } catch (\Throwable $e) {
            Log::error('Razorpay request failed: '.$e->getMessage());

            throw new PaymentException('Could not reach Razorpay. Please check your internet connection and try again.', 0, $e);
        }

        if (! $response->successful()) {
            $errorDesc = (string) data_get($response->json(), 'error.description', 'Razorpay rejected the request.');
            Log::error('Razorpay responded with '.$response->status().': '.$response->body());

            throw new PaymentException($errorDesc);
        }

        return (array) $response->json();
    }

    private function keyId(): string
    {
        return PaymentConfig::razorpayKeyId();
    }

    private function secret(): string
    {
        return PaymentConfig::razorpayKeySecret();
    }
}
