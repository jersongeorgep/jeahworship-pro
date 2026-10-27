<?php

namespace App\Services\Otp;

use App\Contracts\Services\OtpChannelInterface;
use App\Services\Ai\AiException;

/**
 * Resolves OTP delivery channels by name from config/member.php.
 */
class OtpChannelManager
{
    /** @var array<string, OtpChannelInterface> */
    private array $resolved = [];

    public function channel(string $name): OtpChannelInterface
    {
        if (isset($this->resolved[$name])) {
            return $this->resolved[$name];
        }

        $config = config("member.otp.channels.{$name}");

        if (! is_array($config) || empty($config['class'])) {
            throw new AiException("OTP channel [{$name}] is not configured.");
        }

        $instance = app()->make($config['class'], $config['arguments'] ?? []);

        if (! $instance instanceof OtpChannelInterface) {
            throw new AiException("OTP channel [{$name}] must implement OtpChannelInterface.");
        }

        return $this->resolved[$name] = $instance;
    }

    public function email(): OtpChannelInterface
    {
        return $this->channel('email');
    }

    public function mobile(): OtpChannelInterface
    {
        return $this->channel(config('member.otp.mobile_channel', 'whatsapp'));
    }
}
