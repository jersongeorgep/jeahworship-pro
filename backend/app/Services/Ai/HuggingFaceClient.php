<?php

namespace App\Services\Ai;

use App\Services\Ai\Data\OcrResult;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Hugging Face Inference Providers driver.
 *
 * Uses the OpenAI-compatible router endpoint
 * (https://router.huggingface.co/v1) so it can serve chat / translation /
 * romanization / script-conversion tasks with any hosted model.
 *
 * Note: the router only exposes chat-completion tasks, so OCR is not
 * supported here — pair it with AI_OCR_DRIVER=openai|ocrspace if document
 * extraction is needed.
 */
class HuggingFaceClient implements AiClientInterface
{
    private array $config;

    private ?Client $http = null;

    public function __construct()
    {
        $this->config = config('ai.drivers.huggingface', []);
    }

    public function driver(): string
    {
        return 'huggingface';
    }

    public function configured(): bool
    {
        return ! empty($this->config['api_key']);
    }

    public function ocrModel(): string
    {
        return (string) ($this->config['ocr_model'] ?? '');
    }

    public function chatModel(): string
    {
        return (string) ($this->config['chat_model'] ?? 'openai/gpt-oss-120b');
    }

    public function extractText(string $path, string $mimeType, string $originalName): OcrResult
    {
        throw new AiException('Hugging Face Inference Providers do not support OCR. Set AI_OCR_DRIVER to openai or ocrspace.');
    }

    public function complete(string $systemPrompt, string $userPrompt, array $options = []): string
    {
        $payload = [
            'model' => $this->chatModel(),
            'messages' => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $userPrompt],
            ],
            'temperature' => $options['temperature'] ?? 0.4,
        ];

        if (! empty($options['json'])) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        if (isset($options['max_tokens'])) {
            $payload['max_tokens'] = (int) $options['max_tokens'];
        }

        $response = $this->post('/chat/completions', $payload);
        $text = $response['choices'][0]['message']['content'] ?? '';

        if (trim((string) $text) === '') {
            throw new AiException('The Hugging Face model returned an empty response.');
        }

        return (string) $text;
    }

    /**
     * @return array<string, mixed>
     */
    private function post(string $endpoint, array $payload): array
    {
        if (! $this->configured()) {
            throw new AiException('HF_TOKEN is not configured. Add it to your .env file.');
        }

        try {
            $response = $this->http()->post(ltrim($endpoint, '/'), [
                'json' => $payload,
                'http_errors' => true,
            ]);

            return json_decode((string) $response->getBody(), true) ?: [];
        } catch (ClientException $e) {
            $body = json_decode((string) $e->getResponse()->getBody(), true);
            $message = $body['error']['message'] ?? $body['error'] ?? $e->getMessage();

            if (is_array($message)) {
                $message = json_encode($message);
            }

            throw new AiException('Hugging Face API error: '.$message, $e->getCode());
        } catch (GuzzleException $e) {
            throw new AiException('Hugging Face API request failed: '.$e->getMessage(), $e->getCode());
        }
    }

    private function http(): Client
    {
        if ($this->http === null) {
            $baseUrl = rtrim((string) ($this->config['base_url'] ?? 'https://router.huggingface.co/v1'), '/');
            $this->http = new Client([
                'base_uri' => $baseUrl.'/',
                'timeout' => (int) ($this->config['timeout'] ?? 120),
                'headers' => [
                    'Authorization' => 'Bearer '.($this->config['api_key'] ?? ''),
                    'Content-Type' => 'application/json',
                ],
            ]);
        }

        return $this->http;
    }
}
