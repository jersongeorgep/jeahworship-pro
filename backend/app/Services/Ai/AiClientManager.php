<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Log;

class AiClientManager
{
    /**
     * Resolve the configured AI driver. New drivers only need a config entry
     * in config/ai.php -> drivers.
     */
    public function driver(): AiClientInterface
    {
        return $this->resolve(config('ai.driver', 'openai'));
    }

    /**
     * Resolve the driver used for OCR. Falls back to the main driver when
     * AI_OCR_DRIVER is not set, so an OCR-only driver (e.g. ocrspace) can
     * run next to OpenAI translations.
     */
    public function ocrDriver(): AiClientInterface
    {
        return $this->resolve(config('ai.ocr_driver') ?: config('ai.driver', 'openai'));
    }

    public function ocrConfigured(): bool
    {
        try {
            return $this->ocrDriver()->configured();
        } catch (AiException) {
            return false;
        }
    }

    private function resolve(string $name): AiClientInterface
    {
        $config = config("ai.drivers.{$name}");

        if (! is_array($config) || empty($config['class'])) {
            throw new AiException("AI driver [{$name}] is not configured.");
        }

        $client = app($config['class']);

        if (! $client instanceof AiClientInterface) {
            throw new AiException("AI driver [{$name}] must implement AiClientInterface.");
        }

        if (! $client->configured()) {
            Log::warning('AI driver is not configured.', ['driver' => $name]);
        }

        return $client;
    }

    public function configured(): bool
    {
        try {
            return $this->driver()->configured();
        } catch (AiException) {
            return false;
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function available(): array
    {
        $drivers = [];

        foreach (config('ai.drivers', []) as $name => $config) {
            $configured = false;

            try {
                $class = $config['class'] ?? null;
                $client = $class ? app($class) : null;
                $configured = $client instanceof AiClientInterface && $client->configured();
            } catch (\Throwable) {
                $configured = false;
            }

            $drivers[] = [
                'name' => $name,
                'class' => $config['class'] ?? null,
                'configured' => $configured,
            ];
        }

        return $drivers;
    }
}
