<?php

namespace App\Services\Otp;

use App\Contracts\Services\OtpChannelInterface;
use Illuminate\Support\Facades\Mail;

/**
 * Real email OTP delivery using the configured Laravel mailer.
 */
class EmailOtpChannel implements OtpChannelInterface
{
    public function name(): string
    {
        return 'email';
    }

    public function isConfigured(): bool
    {
        return true;
    }

    public function send(string $destination, string $code, array $context = []): array
    {
        try {
            Mail::send('emails.otp', [
                'code' => $code,
                'purpose' => $context['purpose'] ?? 'registration',
                'name' => $context['name'] ?? null,
                'expiryMinutes' => $context['expiry_minutes'] ?? 10,
            ], function ($message) use ($destination, $context) {
                $message->to($destination)
                    ->subject($context['subject'] ?? 'Your verification code');
            });

            return ['ok' => true, 'message' => 'Verification code sent by email.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Email delivery failed: '.$e->getMessage()];
        }
    }
}
