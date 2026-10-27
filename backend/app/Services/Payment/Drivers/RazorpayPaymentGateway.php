<?php

namespace App\Services\Payment\Drivers;

use App\Services\Payment\PaymentException;
use App\Services\Payment\PaymentGateway;
use App\Services\Payment\PaymentResult;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Razorpay driver.
 *
 * The SDK is not installed, so the REST API is called directly over the
 * Laravel HTTP client. Set RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET to enable
 * it.
 */
class RazorpayPaymentGateway implements PaymentGateway
{
    private const BASE_URL = 'https://api.razorpay.com/v1';

    public function createOrder(float $amount, string $currency, string $reference, array $meta = []): PaymentResult
    {
        $response = $this->request('post', '/orders', [
            'amount' => (int) round($amount * 100),
            'currency' => $currency,
            'receipt' => $reference,
            'notes' => array_map('strval', $meta),
        ]);

        return new PaymentResult(
            status: 'created',
            gateway: 'razorpay',
            amount: $amount,
            currency: $currency,
            gatewayOrderId: (string) ($response['id'] ?? ''),
            payload: $response,
        );
    }

    public function capture(string $gatewayOrderId, float $amount, array $payload = []): PaymentResult
    {
        $paymentId = (string) ($payload['razorpay_payment_id'] ?? $payload['payment_id'] ?? '');

        if ($paymentId === '') {
            throw new PaymentException('A razorpay payment id is required to capture a payment.');
        }

        $response = $this->request('post', "/payments/{$paymentId}/capture", [
            'amount' => (int) round($amount * 100),
            'currency' => (string) ($payload['currency'] ?? config('marketplace.payment.currency', 'INR')),
        ]);

        return new PaymentResult(
            status: 'captured',
            gateway: 'razorpay',
            amount: $amount,
            currency: (string) ($payload['currency'] ?? config('marketplace.payment.currency', 'INR')),
            gatewayOrderId: $gatewayOrderId,
            gatewayPaymentId: $paymentId,
            signature: (string) ($payload['razorpay_signature'] ?? ''),
            method: (string) ($payload['method'] ?? ''),
            payload: $response,
        );
    }

    public function verifySignature(array $payload, string $signature): bool
    {
        $orderId = (string) ($payload['razorpay_order_id'] ?? $payload['order_id'] ?? '');
        $paymentId = (string) ($payload['razorpay_payment_id'] ?? $payload['payment_id'] ?? '');

        if ($orderId === '' || $paymentId === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $orderId.'|'.$paymentId, $this->secret());

        return hash_equals($expected, $signature);
    }

    public function refund(string $gatewayPaymentId, float $amount, array $meta = []): PaymentResult
    {
        $response = $this->request('post', '/payments/'.$gatewayPaymentId.'/refund', [
            'amount' => (int) round($amount * 100),
        ]);

        return new PaymentResult(
            status: 'refunded',
            gateway: 'razorpay',
            amount: $amount,
            currency: (string) config('marketplace.payment.currency', 'INR'),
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
            throw new PaymentException('The razorpay driver is not configured.');
        }

        try {
            $response = Http::withBasicAuth($this->keyId(), $this->secret())
                ->acceptJson()
                ->asJson()
                ->{$method}(self::BASE_URL.$path, $body);
        } catch (\Throwable $e) {
            Log::error('Razorpay request failed: '.$e->getMessage());

            throw new PaymentException('Could not reach the payment gateway.', 0, $e);
        }

        if (! $response->successful()) {
            Log::error('Razorpay responded with '.$response->status().': '.$response->body());

            throw new PaymentException('The payment gateway rejected the request.');
        }

        return (array) $response->json();
    }

    private function keyId(): string
    {
        return (string) config('marketplace.payment.drivers.razorpay.key_id', '');
    }

    private function secret(): string
    {
        return (string) config('marketplace.payment.drivers.razorpay.key_secret', '');
    }
}
