<?php

namespace App\Services\Otp;

use App\Contracts\Services\OtpChannelInterface;
use App\Models\NotificationLog;
use Illuminate\Support\Facades\Log;

/**
 * Placeholder WhatsApp / SMS channel.
 *
 * The DPDP workflow needs a mobile verification step, but shipping a live
 * WhatsApp/SMS provider requires a paid account (Meta Cloud API, Twilio,
 * Gupshup...). Until one is wired up, this channel logs the code and records
 * a NotificationLog row so the flow is testable end-to-end in every
 * environment. Swap this class for a real driver in config/member.php.
 */
class LogOtpChannel implements OtpChannelInterface
{
    public function __construct(private readonly string $channel = 'whatsapp') {}

    public function name(): string
    {
        return $this->channel;
    }

    public function isConfigured(): bool
    {
        return true;
    }

    public function send(string $destination, string $code, array $context = []): array
    {
        $message = "Your verification code is {$code}. It expires in ".($context['expiry_minutes'] ?? 10).' minutes.';

        Log::info("[OTP:{$this->channel}] outbound", [
            'to' => $destination,
            'message' => $message,
        ]);

        try {
            NotificationLog::create([
                'user_id' => $context['user_id'] ?? null,
                'channel' => $this->channel === 'sms' ? 'sms' : 'sms',
                'status' => 'sent',
                'response' => "[stub {$this->channel}] {$destination}: {$message}",
            ]);
        } catch (\Throwable) {
            // Logging must never break verification.
        }

        return [
            'ok' => true,
            'message' => ucfirst($this->channel).' channel is running in stub/log mode (no provider configured).',
        ];
    }
}
