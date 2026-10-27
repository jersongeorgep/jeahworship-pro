<?php

namespace App\Services\Ai;

use App\Services\Ai\Data\OcrResult;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\GuzzleException;

class OpenAiClient implements AiClientInterface
{
    private array $config;

    private ?Client $http = null;

    public function __construct()
    {
        $this->config = config('ai.drivers.openai', []);
    }

    public function driver(): string
    {
        return 'openai';
    }

    public function configured(): bool
    {
        return ! empty($this->config['api_key']);
    }

    public function ocrModel(): string
    {
        return (string) ($this->config['ocr_model'] ?? 'gpt-4o');
    }

    public function chatModel(): string
    {
        return (string) ($this->config['chat_model'] ?? 'gpt-4o-mini');
    }

    public function extractText(string $path, string $mimeType, string $originalName): OcrResult
    {
        if (! is_file($path)) {
            throw new AiException('File not found for OCR processing.');
        }

        $base64 = base64_encode((string) file_get_contents($path));
        $isPdf = str_contains($mimeType, 'pdf') || str_ends_with(strtolower($originalName), '.pdf');

        $content = $isPdf
            ? [
                [
                    'type' => 'file',
                    'file' => [
                        'filename' => $originalName,
                        'file_data' => 'data:application/pdf;base64,'.$base64,
                    ],
                ],
                ['type' => 'text', 'text' => $this->ocrPrompt()],
            ]
            : [
                [
                    'type' => 'image_url',
                    'image_url' => ['url' => 'data:'.$mimeType.';base64,'.$base64],
                ],
                ['type' => 'text', 'text' => $this->ocrPrompt()],
            ];

        $payload = [
            'model' => $this->config['ocr_model'] ?? 'gpt-4o',
            'messages' => [
                ['role' => 'user', 'content' => $content],
            ],
            'temperature' => 0,
        ];

        $response = $this->post('/chat/completions', $payload);
        $text = $response['choices'][0]['message']['content'] ?? '';

        if (trim($text) === '') {
            throw new AiException('The AI model returned no text for this document.');
        }

        return new OcrResult($text, (string) ($payload['model']), [
            'usage' => $response['usage'] ?? null,
            'filename' => $originalName,
        ]);
    }

    public function complete(string $systemPrompt, string $userPrompt, array $options = []): string
    {
        $payload = [
            'model' => $this->config['chat_model'] ?? 'gpt-4o-mini',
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

        if (trim($text) === '') {
            throw new AiException('The AI model returned an empty response.');
        }

        return $text;
    }

    private function ocrPrompt(): string
    {
        return (string) config('ai.ocr.prompt');
    }

    /**
     * @return array<string, mixed>
     */
    private function post(string $endpoint, array $payload): array
    {
        if (! $this->configured()) {
            throw new AiException('OPENAI_API_KEY is not configured. Add it to your .env file.');
        }

        try {
            $response = $this->http()->post(ltrim($endpoint, '/'), [
                'json' => $payload,
                'http_errors' => true,
            ]);

            return json_decode((string) $response->getBody(), true) ?: [];
        } catch (ClientException $e) {
            $body = json_decode((string) $e->getResponse()->getBody(), true);
            $message = $body['error']['message'] ?? $e->getMessage();

            throw new AiException('OpenAI API error: '.$message, $e->getCode());
        } catch (GuzzleException $e) {
            throw new AiException('OpenAI API request failed: '.$e->getMessage(), $e->getCode());
        }
    }

    private function http(): Client
    {
        if ($this->http === null) {
            $baseUrl = rtrim((string) ($this->config['base_url'] ?? 'https://api.openai.com/v1'), '/');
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
