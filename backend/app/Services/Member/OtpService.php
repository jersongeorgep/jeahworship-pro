<?php

namespace App\Services\Member;

use App\Models\User;
use App\Models\VerificationCode;
use App\Services\Otp\OtpChannelManager;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Issues, delivers and validates one-time passwords for email & mobile
 * verification. Codes are random, hashed at rest, single-use, time-boxed and
 * rate limited.
 */
class OtpService
{
    public function __construct(
        private readonly OtpChannelManager $channels,
    ) {}

    /**
     * Generate and send a code to the given destination.
     *
     * @param  string  $channel  email | whatsapp | sms
     * @param  bool  $force  bypass the resend cool-down (admin-initiated only)
     * @return array{code: string, channel: string, destination: string, expires_at: \Carbon\CarbonInterface}
     */
    public function issue(string $destination, string $channel, string $purpose = VerificationCode::PURPOSE_REGISTRATION, ?User $user = null, array $context = [], bool $force = false): array
    {
        if (! $force) {
            $this->guardCooldown($destination, $channel, $purpose);
        }

        $length = (int) config('member.otp.length', 6);
        $ttl = (int) config('member.otp.ttl_minutes', 10);
        $code = $this->randomCode($length);

        // Invalidate any previous outstanding codes for this destination.
        VerificationCode::query()
            ->where('identifier', $destination)
            ->where('channel', $channel)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $record = VerificationCode::create([
            'user_id' => $user?->getKey(),
            'identifier' => $destination,
            'channel' => $channel,
            'purpose' => $purpose,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'max_attempts' => (int) config('member.otp.max_attempts', 5),
            'expires_at' => now()->addMinutes($ttl),
            'sent_at' => now(),
            'ip_address' => request()->ip(),
        ]);

        $driver = $this->channelFor($channel);

        $result = $driver->send($destination, $code, array_merge([
            'purpose' => $purpose,
            'name' => $user?->name,
            'user_id' => $user?->getKey(),
            'expiry_minutes' => $ttl,
        ], $context));

        if (! ($result['ok'] ?? false)) {
            throw ValidationException::withMessages([
                $channel => $result['message'] ?? 'Unable to send the verification code.',
            ]);
        }

        $record->forceFill(['sent_at' => now()])->save();

        return [
            'code' => $code,
            'channel' => $channel,
            'destination' => $destination,
            'expires_at' => $record->expires_at,
        ];
    }

    /**
     * Verify a submitted code. Throws when invalid, expired or exhausted.
     */
    public function verify(string $destination, string $channel, string $code, string $purpose = VerificationCode::PURPOSE_REGISTRATION): VerificationCode
    {
        $record = VerificationCode::query()
            ->where('identifier', $destination)
            ->where('channel', $channel)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();

        if ($record === null) {
            throw ValidationException::withMessages(['code' => 'No verification code was requested for this contact.']);
        }

        if ($record->isExpired()) {
            throw ValidationException::withMessages(['code' => 'This verification code has expired. Please request a new one.']);
        }

        if ($record->attempts >= $record->max_attempts) {
            throw ValidationException::withMessages(['code' => 'Too many incorrect attempts. Please request a new code.']);
        }

        if (! Hash::check($code, $record->code_hash)) {
            $record->increment('attempts');

            throw ValidationException::withMessages(['code' => 'The verification code is incorrect.']);
        }

        $record->forceFill(['consumed_at' => now()])->save();

        return $record;
    }

    private function channelFor(string $channel): \App\Contracts\Services\OtpChannelInterface
    {
        return $this->channels->channel($channel);
    }

    private function guardCooldown(string $destination, string $channel, string $purpose): void
    {
        $cooldown = (int) config('member.otp.resend_cooldown_seconds', 60);

        if ($cooldown <= 0) {
            return;
        }

        $recent = VerificationCode::query()
            ->where('identifier', $destination)
            ->where('channel', $channel)
            ->where('purpose', $purpose)
            ->where('sent_at', '>=', now()->subSeconds($cooldown))
            ->exists();

        if ($recent) {
            throw ValidationException::withMessages([
                $channel => "Please wait {$cooldown} seconds before requesting another code.",
            ]);
        }
    }

    private function randomCode(int $length): string
    {
        $max = (10 ** $length) - 1;

        return str_pad((string) random_int(0, $max), $length, '0', STR_PAD_LEFT);
    }
}
