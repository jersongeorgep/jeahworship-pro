<?php

namespace App\Services\Otp;

use App\Contracts\Services\OtpChannelInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Delivers OTPs over WhatsApp using the Meta WhatsApp Business Cloud API.
 *
 * Configuration (see config/member.php -> otp.channels.whatsapp):
 *   MEMBER_WHATSAPP_TOKEN        permanent access token from Meta
 *   MEMBER_WHATSAPP_PHONE_ID     business phone number id
 *   MEMBER_WHATSAPP_TEMPLATE     template name (must be an approved template)
 *
 * When the token or phone id is missing the channel degrades to the log stub
 * so the registration flow stays testable in every environment. WhatsApp
 * Business requires pre-approved message templates for outbound messages, so
 * the template language must contain a single {{1}} placeholder for the code.
 */
class WhatsAppOtpChannel implements OtpChannelInterface
{
    public function name(): string
    {
        return 'whatsapp';
    }

    public function isConfigured(): bool
    {
        return $this->token() !== '' && $this->phoneId() !== '';
    }

    public function send(string $destination, string $code, array $context = []): array
    {
        $destination = $this->normalise($destination);

        if ($destination === '') {
            return ['ok' => false, 'message' => 'A valid mobile number is required to send a WhatsApp code.'];
        }

        $minutes = (int) ($context['expiry_minutes'] ?? 10);

        if (! $this->isConfigured()) {
            return $this->fallback($destination, $code, $minutes);
        }

        $template = (string) config('member.otp.channels.whatsapp.template', 'jeahworship_otp');

        try {
            $response = Http::withToken($this->token())
                ->asJson()
                ->post($this->endpoint(), [
                    'messaging_product' => 'whatsapp',
                    'to' => $destination,
                    'type' => 'template',
                    'template' => [
                        'name' => $template,
                        'language' => ['code' => 'en'],
                        'components' => [
                            [
                                'type' => 'body',
                                'parameters' => [['type' => 'text', 'text' => $code]],
                            ],
                        ],
                    ],
                ]);

            if ($response->failed()) {
                Log::warning('[OTP:whatsapp] provider rejected the message', [
                    'status' => $response->status(),
                    'body' => $response->json(),
                ]);

                return $this->fallback($destination, $code, $minutes, 'WhatsApp delivery failed; the code was logged instead.');
            }

            $payload = $response->json();

            return [
                'ok' => true,
                'message' => 'Verification code sent over WhatsApp.',
                'provider_id' => $payload['messages'][0]['id'] ?? null,
            ];
        } catch (\Throwable $e) {
            Log::warning('[OTP:whatsapp] transport error, falling back to log mode', ['error' => $e->getMessage()]);

            return $this->fallback($destination, $code, $minutes, 'WhatsApp delivery failed; the code was logged instead.');
        }
    }

    /**
     * Log the code when the provider is unavailable. The flow stays usable in
     * development and on staging without burning WhatsApp conversation credits.
     */
    private function fallback(string $destination, string $code, int $minutes, string $message = 'WhatsApp channel is running in stub/log mode (no provider configured).'): array
    {
        Log::info('[OTP:whatsapp] outbound', [
            'to' => $destination,
            'message' => "Your verification code is {$code}. It expires in {$minutes} minutes.",
        ]);

        return ['ok' => true, 'message' => $message];
    }

    /**
     * Strip formatting and turn an Indian mobile number into 91XXXXXXXXXX.
     */
    private function normalise(string $mobile): string
    {
        $digits = preg_replace('/\D+/', '', $mobile) ?? '';

        if (strlen($digits) === 10) {
            return '91'.$digits;
        }

        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            return $digits;
        }

        return $digits;
    }

    private function token(): string
    {
        return (string) config('member.otp.channels.whatsapp.token', '');
    }

    private function phoneId(): string
    {
        return (string) config('member.otp.channels.whatsapp.phone_id', '');
    }

    private function endpoint(): string
    {
        return 'https://graph.facebook.com/v21.0/'.$this->phoneId().'/messages';
    }
}
