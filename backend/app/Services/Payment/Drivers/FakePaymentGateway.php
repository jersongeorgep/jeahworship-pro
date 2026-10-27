<?php

namespace App\Services\Payment\Drivers;

use App\Services\Payment\PaymentGateway;
use App\Services\Payment\PaymentResult;
use Illuminate\Support\Str;

/**
 * A local driver that marks payments as captured without contacting a
 * gateway. It is meant for local development and the test suite, never for
 * production.
 */
class FakePaymentGateway implements PaymentGateway
{
    public function createOrder(float $amount, string $currency, string $reference, array $meta = []): PaymentResult
    {
        return new PaymentResult(
            status: 'created',
            gateway: 'fake',
            amount: $amount,
            currency: $currency,
            gatewayOrderId: 'fake_order_'.Str::random(16),
            method: $meta['method'] ?? 'fake',
            payload: ['reference' => $reference] + $meta,
        );
    }

    public function capture(string $gatewayOrderId, float $amount, array $payload = []): PaymentResult
    {
        $failed = ($payload['simulate'] ?? null) === 'failure';

        if ($failed) {
            return new PaymentResult(
                status: 'failed',
                gateway: 'fake',
                amount: $amount,
                currency: (string) config('marketplace.payment.currency', 'INR'),
                gatewayOrderId: $gatewayOrderId,
                errorMessage: 'Simulated payment failure.',
                payload: $payload,
            );
        }

        return new PaymentResult(
            status: 'captured',
            gateway: 'fake',
            amount: $amount,
            currency: (string) config('marketplace.payment.currency', 'INR'),
            gatewayOrderId: $gatewayOrderId,
            gatewayPaymentId: 'fake_pay_'.Str::random(16),
            signature: hash_hmac('sha256', $gatewayOrderId, 'fake-secret'),
            method: $payload['method'] ?? 'fake',
            payload: $payload,
        );
    }

    public function verifySignature(array $payload, string $signature): bool
    {
        $orderId = (string) ($payload['gateway_order_id'] ?? $payload['order_id'] ?? '');

        return hash_equals(hash_hmac('sha256', $orderId, 'fake-secret'), $signature);
    }

    public function refund(string $gatewayPaymentId, float $amount, array $meta = []): PaymentResult
    {
        return new PaymentResult(
            status: 'refunded',
            gateway: 'fake',
            amount: $amount,
            currency: (string) config('marketplace.payment.currency', 'INR'),
            gatewayPaymentId: $gatewayPaymentId,
            gatewayOrderId: 'fake_refund_'.Str::random(16),
            payload: $meta,
        );
    }

    public function configured(): bool
    {
        return true;
    }
}
