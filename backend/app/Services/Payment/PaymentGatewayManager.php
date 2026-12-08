<?php

namespace App\Services\Payment;

use Illuminate\Support\Facades\Log;

/**
 * Resolves the configured payment driver.
 *
 * New gateways only need a config entry in config/marketplace.php -> payment
 * -> drivers plus a class implementing PaymentGateway.
 */
class PaymentGatewayManager
{
    /** @var array<string, PaymentGateway> */
    private array $resolved = [];

    public function driver(?string $name = null): PaymentGateway
    {
        $name = $name ?: PaymentConfig::driver();

        if (isset($this->resolved[$name])) {
            return $this->resolved[$name];
        }

        $config = config("marketplace.payment.drivers.{$name}");

        if (! is_array($config) || empty($config['class'])) {
            throw new PaymentException("Payment driver [{$name}] is not configured.");
        }

        $gateway = app($config['class']);

        if (! $gateway instanceof PaymentGateway) {
            throw new PaymentException("Payment driver [{$name}] must implement PaymentGateway.");
        }

        if (! $gateway->configured()) {
            Log::warning('Payment driver is not configured.', ['driver' => $name]);
        }

        return $this->resolved[$name] = $gateway;
    }

    public function activeDriverName(): string
    {
        return PaymentConfig::driver();
    }

    public function configured(): bool
    {
        try {
            return $this->driver()->configured();
        } catch (PaymentException) {
            return false;
        }
    }
}
