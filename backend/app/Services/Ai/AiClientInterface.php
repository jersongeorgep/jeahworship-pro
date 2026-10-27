<?php

namespace App\Services\Ai;

use App\Services\Ai\Data\OcrResult;

interface AiClientInterface
{
    /**
     * Driver identifier, e.g. "openai".
     */
    public function driver(): string;

    /**
     * Extract raw text from a PDF or image file located at $path.
     *
     * @throws AiException
     */
    public function extractText(string $path, string $mimeType, string $originalName): OcrResult;

    /**
     * Run a chat completion and return the raw assistant message content.
     *
     * @param array{json?: bool, temperature?: float, max_tokens?: int} $options
     *
     * @throws AiException
     */
    public function complete(string $systemPrompt, string $userPrompt, array $options = []): string;

    /**
     * Whether the driver is configured (has an API key, etc).
     */
    public function configured(): bool;

    /**
     * Model used for OCR / document understanding.
     */
    public function ocrModel(): string;

    /**
     * Model used for chat / translation tasks.
     */
    public function chatModel(): string;
}
