<?php

namespace App\Contracts\Services;

/**
 * A delivery channel for one-time passwords (email, WhatsApp, SMS...).
 * Implementations are resolved by name from config/member.php -> otp.channels,
 * so a real WhatsApp/SMS provider can be dropped in without touching callers.
 */
interface OtpChannelInterface
{
    /**
     * Machine name of the channel, e.g. "email", "whatsapp", "sms".
     */
    public function name(): string;

    /**
     * Whether the channel is configured and ready to send.
     */
    public function isConfigured(): bool;

    /**
     * Deliver the OTP to the destination (email address or mobile number).
     *
     * @return array{ok: bool, message: string, provider_id?: string|null}
     */
    public function send(string $destination, string $code, array $context = []): array;
}
