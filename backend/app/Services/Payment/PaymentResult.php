<?php

namespace App\Services\Payment;

class PaymentResult
{
    public function __construct(
        public readonly string $status,
        public readonly string $gateway,
        public readonly float $amount,
        public readonly string $currency,
        public readonly ?string $gatewayOrderId = null,
        public readonly ?string $gatewayPaymentId = null,
        public readonly ?string $signature = null,
        public readonly ?string $method = null,
        public readonly array $payload = [],
        public readonly ?string $errorMessage = null,
    ) {
    }

    public function isSuccessful(): bool
    {
        return in_array($this->status, ['authorized', 'captured', 'refunded'], true);
    }

    public function isFailed(): bool
    {
        return in_array($this->status, ['failed', 'cancelled'], true);
    }

    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'gateway' => $this->gateway,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'gateway_order_id' => $this->gatewayOrderId,
            'gateway_payment_id' => $this->gatewayPaymentId,
            'signature' => $this->signature,
            'method' => $this->method,
            'payload' => $this->payload,
            'error_message' => $this->errorMessage,
        ];
    }
}
