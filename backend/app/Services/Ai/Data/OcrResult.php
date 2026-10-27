<?php

namespace App\Services\Ai\Data;

class OcrResult
{
    public function __construct(
        public readonly string $text,
        public readonly string $model,
        public readonly array $meta = [],
    ) {
    }
}
