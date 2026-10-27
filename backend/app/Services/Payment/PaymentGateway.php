<?php

namespace App\Services\Payment;

interface PaymentGateway
{
    /**
     * Create a payment order/intention for the given amount.
     *
     * @param  array<string, mixed>  $meta
     */
    public function createOrder(float $amount, string $currency, string $reference, array $meta = []): PaymentResult;

    /**
     * Capture an authorised payment.
     *
     * @param  array<string, mixed>  $payload
     */
    public function capture(string $gatewayOrderId, float $amount, array $payload = []): PaymentResult;

    /**
     * Verify the signature a gateway sends along with its webhook/callback.
     *
     * @param  array<string, mixed>  $payload
     */
    public function verifySignature(array $payload, string $signature): bool;

    /**
     * Refund a captured payment.
     *
     * @param  array<string, mixed>  $meta
     */
    public function refund(string $gatewayPaymentId, float $amount, array $meta = []): PaymentResult;

    /**
     * Whether the driver has everything it needs to talk to the gateway.
     */
    public function configured(): bool;
}
