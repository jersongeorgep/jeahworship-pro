<?php

namespace App\Services\Ai;

use App\Services\Ai\Data\OcrResult;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\ServerException;

class OcrSpaceClient implements AiClientInterface
{
    private array $config;

    private ?Client $http = null;

    public function __construct()
    {
        $this->config = config('ai.drivers.ocrspace', []);
    }

    public function driver(): string
    {
        return 'ocrspace';
    }

    public function configured(): bool
    {
        return ! empty($this->config['api_key']);
    }

    public function ocrModel(): string
    {
        return 'ocr.space-engine-'.($this->config['engine'] ?? 3);
    }

    public function chatModel(): string
    {
        return 'n/a';
    }

    public function extractText(string $path, string $mimeType, string $originalName): OcrResult
    {
        if (! is_file($path)) {
            throw new AiException('File not found for OCR processing.');
        }

        if (! $this->configured()) {
            throw new AiException('OCR_SPACE_API_KEY is not configured. Add it to your .env file.');
        }

        [$sendPath, $tempPath, $sendMime] = $this->prepareFile($path, $mimeType, $originalName);

        $primary = (int) ($this->config['engine'] ?? 3);
        // Engine 3 (200+ languages) occasionally has outages on the free tier;
        // fall back to Engine 2 automatically when that happens.
        $engines = $primary === 2 ? [2] : array_unique([$primary, 2]);

        try {
            $lastError = null;

            foreach ($engines as $engine) {
                try {
                    return $this->callEngine($engine, $sendPath, $originalName);
                } catch (AiException $e) {
                    $lastError = $e;

                    if (! $this->isRetryable($e) || $engine === end($engines)) {
                        throw $e;
                    }
                }
            }

            throw $lastError ?? new AiException('OCR.space failed.');
        } finally {
            if ($tempPath !== null && is_file($tempPath)) {
                @unlink($tempPath);
            }
        }
    }

    private function callEngine(int $engine, string $sendPath, string $originalName): OcrResult
    {
        try {
            $response = $this->http()->post('parse/image', [
                'multipart' => [
                    [
                        'name' => 'file',
                        'contents' => fopen($sendPath, 'r'),
                        'filename' => $originalName,
                    ],
                    ['name' => 'OCREngine', 'contents' => (string) $engine],
                    ['name' => 'language', 'contents' => (string) ($this->config['language'] ?? 'auto')],
                    ['name' => 'detectOrientation', 'contents' => 'true'],
                    ['name' => 'scale', 'contents' => 'true'],
                    ['name' => 'isOverlayRequired', 'contents' => 'false'],
                ],
                'headers' => [
                    'apikey' => (string) $this->config['api_key'],
                ],
            ]);

            $body = json_decode((string) $response->getBody(), true) ?: [];
        } catch (ClientException|ServerException $e) {
            $payload = json_decode((string) $e->getResponse()->getBody(), true) ?: [];
            $message = trim(
                ($payload['ErrorMessage'] ?? '')
                .' '.($payload['error'] ?? '')
                .' '.($payload['details']['error'] ?? '')
            );

            throw new AiException('OCR.space API error: '.($message !== '' ? $message : $e->getMessage()), $e->getCode());
        } catch (GuzzleException $e) {
            throw new AiException('OCR.space request failed: '.$e->getMessage(), $e->getCode());
        }

        if (! empty($body['IsErroredOnProcessing'])) {
            $detail = trim(($body['ErrorMessage'] ?? '').' '.($body['ErrorDetails'] ?? ''));

            throw new AiException('OCR.space failed: '.($detail ?: 'unknown error'));
        }

        $texts = [];

        foreach ($body['ParsedResults'] ?? [] as $result) {
            $pageText = trim((string) ($result['ParsedText'] ?? ''));
            if ($pageText !== '') {
                $texts[] = $pageText;
            }
        }

        $text = trim(implode("\n\n", $texts));

        if ($text === '' || preg_match('/^\[?no text detected\]?$/i', $text)) {
            throw new AiException('OCR.space returned no text for this document.');
        }

        return new OcrResult($text, 'ocr.space-engine-'.$engine, [
            'filename' => $originalName,
            'engine' => $engine,
            'processing_time_ms' => $body['ProcessingTimeInMilliseconds'] ?? null,
        ]);
    }

    /**
     * Transient server-side / engine issues are worth retrying on Engine 2.
     */
    private function isRetryable(AiException $e): bool
    {
        $message = strtolower($e->getMessage());

        return str_contains($message, 'server error')
            || str_contains($message, 'has an issue')
            || str_contains($message, 'timeout')
            || str_contains($message, 'too many requests')
            || str_contains($message, 'e579');
    }

    public function complete(string $systemPrompt, string $userPrompt, array $options = []): string
    {
        throw new AiException(
            'OCR.space only supports OCR. Set AI_DRIVER=openai (or another chat driver) for AI translations.'
        );
    }

    /**
     * OCR.space free tier caps uploads at ~1 MB. Downscale large photos
     * so phone camera images still pass.
     *
     * @return array{0: string, 1: ?string, 2: string} [path to send, temp cleanup path, mime]
     */
    private function prepareFile(string $path, string $mimeType, string $originalName): array
    {
        $maxBytes = (int) ($this->config['max_bytes'] ?? 950_000);

        $isPdf = str_contains($mimeType, 'pdf') || str_ends_with(strtolower($originalName), '.pdf');

        if ($isPdf || filesize($path) <= $maxBytes) {
            return [$path, null, $mimeType];
        }

        $image = match (true) {
            str_contains($mimeType, 'png') => @imagecreatefrompng($path),
            str_contains($mimeType, 'webp') => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            str_contains($mimeType, 'gif') => @imagecreatefromgif($path),
            default => @imagecreatefromjpeg($path),
        };

        if (! $image) {
            return [$path, null, $mimeType];
        }

        $maxDim = 1800;
        $width = imagesx($image);
        $height = imagesy($image);
        $longest = max($width, $height);

        if ($longest > $maxDim) {
            $scale = $maxDim / $longest;
            $resized = imagescale($image, (int) round($width * $scale), (int) round($height * $scale));
            imagedestroy($image);
            $image = $resized;
        }

        if (! $image) {
            return [$path, null, $mimeType];
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'ocrspace_').'.jpg';

        foreach ([85, 70, 55] as $quality) {
            imagejpeg($image, $tempPath, $quality);
            if (filesize($tempPath) <= $maxBytes) {
                break;
            }
        }

        imagedestroy($image);

        return [$tempPath, $tempPath, 'image/jpeg'];
    }

    private function http(): Client
    {
        if ($this->http === null) {
            $baseUrl = rtrim((string) ($this->config['base_url'] ?? 'https://api.ocr.space'), '/');

            $this->http = new Client([
                'base_uri' => $baseUrl.'/',
                'timeout' => (int) ($this->config['timeout'] ?? 60),
            ]);
        }

        return $this->http;
    }
}
