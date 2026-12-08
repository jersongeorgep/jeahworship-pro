<?php

namespace App\Services\Payment\Drivers;

use App\Services\Payment\PaymentConfig;
use App\Services\Payment\PaymentException;
use App\Services\Payment\PaymentGateway;
use App\Services\Payment\PaymentResult;
use Illuminate\Support\Str;

/**
 * Direct UPI Intent driver (upi://pay?pa=...&pn=...&am=...).
 * Opens installed UPI apps (GPay, PhonePe, Paytm, BHIM) directly with zero gateway fee.
 * User confirms with their 12-digit UTR / UPI transaction reference to get an instant receipt.
 */
class UpiDirectPaymentGateway implements PaymentGateway
{
    public function createOrder(float $amount, string $currency, string $reference, array $meta = []): PaymentResult
    {
        if (! $this->configured()) {
            throw new PaymentException('UPI ID is not configured yet. Please add your UPI ID in Admin Settings → Payment Gateway.');
        }

        $note = (string) ($meta['note'] ?? $meta['purpose'] ?? 'Jeah Worship Payment');
        $upiUri = PaymentConfig::buildUpiUri($amount, $reference, $note);
        $orderId = 'UPI-' . now()->format('ymdHis') . '-' . strtoupper(Str::random(5));

        return new PaymentResult(
            status: 'created',
            gateway: 'upi',
            amount: $amount,
            currency: strtoupper($currency ?: PaymentConfig::currency()),
            gatewayOrderId: $orderId,
            method: 'upi',
            payload: [
                'upi_id' => PaymentConfig::upiId(),
                'upi_payee_name' => PaymentConfig::upiPayeeName(),
                'upi_uri' => $upiUri,
                'reference' => $reference,
                'note' => $note,
            ] + $meta,
        );
    }

    public function capture(string $gatewayOrderId, float $amount, array $payload = []): PaymentResult
    {
        $utr = trim((string) (
            $payload['utr']
            ?? $payload['upi_reference']
            ?? $payload['payment_reference']
            ?? $payload['gateway_payment_id']
            ?? ''
        ));

        if ($utr === '' || strlen($utr) < 6) {
            throw new PaymentException('Please enter a valid UPI Transaction ID / UTR (at least 6 characters).');
        }

        return new PaymentResult(
            status: 'captured',
            gateway: 'upi',
            amount: $amount,
            currency: strtoupper((string) ($payload['currency'] ?? PaymentConfig::currency())),
            gatewayOrderId: $gatewayOrderId ?: ('UPI-' . strtoupper(Str::random(8))),
            gatewayPaymentId: $utr,
            method: 'upi',
            payload: [
                'utr' => $utr,
                'upi_id' => PaymentConfig::upiId(),
                'upi_payee_name' => PaymentConfig::upiPayeeName(),
                'verification' => 'user_submitted_utr',
            ],
        );
    }

    public function verifySignature(array $payload, string $signature): bool
    {
        return true;
    }

    public function refund(string $gatewayPaymentId, float $amount, array $meta = []): PaymentResult
    {
        return new PaymentResult(
            status: 'refunded',
            gateway: 'upi',
            amount: $amount,
            currency: PaymentConfig::currency(),
            gatewayPaymentId: $gatewayPaymentId,
            gatewayOrderId: 'UPI-REF-' . strtoupper(Str::random(8)),
            payload: $meta + ['note' => 'Manual UPI refund recorded'],
        );
    }

    public function configured(): bool
    {
        return PaymentConfig::isUpiConfigured();
    }
}
