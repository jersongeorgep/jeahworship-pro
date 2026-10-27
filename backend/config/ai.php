<?php

return [

    /*
    |--------------------------------------------------------------------------
    | AI Driver
    |--------------------------------------------------------------------------
    | Supported drivers are resolved through App\Services\Ai\AiClientManager.
    | Adding a new driver only requires a class implementing AiClientInterface
    | plus an entry in the "drivers" array below — everything else (OCR,
    | translation, romanization) keeps working without changes.
    */

    'driver' => env('AI_DRIVER', 'openai'),

    // Driver used for OCR only. Falls back to "driver" when empty, so an
    // OCR-only driver (e.g. free OCR.space) can run next to OpenAI chat.
    'ocr_driver' => env('AI_OCR_DRIVER', ''),

    'drivers' => [
        'openai' => [
            'class' => App\Services\Ai\OpenAiClient::class,
            'api_key' => env('OPENAI_API_KEY'),
            'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
            'ocr_model' => env('OPENAI_OCR_MODEL', 'gpt-4o'),
            'chat_model' => env('OPENAI_CHAT_MODEL', 'gpt-4o-mini'),
            'timeout' => (int) env('OPENAI_TIMEOUT', 120),
        ],
        'ocrspace' => [
            'class' => App\Services\Ai\OcrSpaceClient::class,
            'api_key' => env('OCR_SPACE_API_KEY'),
            'base_url' => env('OCR_SPACE_BASE_URL', 'https://api.ocr.space'),
            // Engine 3: 200+ languages incl. Malayalam/Tamil, ~1000 free calls/month.
            // Engine 2: faster, 33 languages (no Malayalam/Tamil), 25000 free/month.
            'engine' => (int) env('OCR_SPACE_ENGINE', 3),
            'language' => env('OCR_SPACE_LANGUAGE', 'auto'),
            // Free tier upload cap is 1 MB; larger photos are downscaled to fit.
            'max_bytes' => (int) env('OCR_SPACE_MAX_BYTES', 950_000),
            'timeout' => (int) env('OCR_SPACE_TIMEOUT', 90),
        ],
        'huggingface' => [
            'class' => App\Services\Ai\HuggingFaceClient::class,
            // Fine-grained token with "Make calls to Inference Providers".
            'api_key' => env('HF_TOKEN'),
            // OpenAI-compatible router; append :cheapest / :fastest / :preferred
            // to the model id to steer provider selection.
            'base_url' => env('HF_BASE_URL', 'https://router.huggingface.co/v1'),
            'chat_model' => env('HF_CHAT_MODEL', 'openai/gpt-oss-120b'),
            'timeout' => (int) env('HF_TIMEOUT', 120),
        ],
    ],

    'ocr' => [
        // pdf, png, jpg, jpeg, webp, gif, tiff
        'allowed_types' => ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'tiff', 'bmp'],
        'max_size_kb' => (int) env('AI_OCR_MAX_SIZE_KB', 20480),
        'prompt' => env(
            'AI_OCR_PROMPT',
            'Extract all readable text from this document exactly as it appears, preserving line breaks, stanzas and structure. Output only the extracted text with no commentary.'
        ),
    ],

    'translation' => [
        'prompt' => env(
            'AI_TRANSLATION_PROMPT',
            'You are a professional Indian-language hymn translator. Translate the given song lyrics into {language} ({native_name}). Keep the original stanza structure and line count, use natural devotional phrasing suitable for congregational singing, and reply with JSON only.'
        ),
        'romanization_prompt' => env(
            'AI_ROMANIZATION_PROMPT',
            'Transliterate the given song lyrics written in {script} script into Latin (English) letters, keeping the original line and stanza structure. The result should be phonetically accurate so it can be sung. Reply with JSON only.'
        ),
        'script_conversion_prompt' => env(
            'AI_SCRIPT_CONVERSION_PROMPT',
            'You are an expert in Indian language scripts and phonetics. Rewrite the given song lyrics by changing ONLY the script/characters to {script} ({native_name}) while keeping the exact same sounds, words, line breaks and stanza structure. This is a transliteration (script change), NOT a translation or meaning change. Preserve every consonant, vowel and sound as closely as {native_name} allows. Do not translate the meaning into another language. Reply with JSON only: {"title": "...", "body": "..."}.'
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Languages offered for song translation / romanization
    |--------------------------------------------------------------------------
    */

    'languages' => [
        ['code' => 'ml', 'name' => 'Malayalam', 'native_name' => 'മലയാളം', 'script' => 'Malayalam', 'direction' => 'ltr'],
        ['code' => 'hi', 'name' => 'Hindi', 'native_name' => 'हिन्दी', 'script' => 'Devanagari', 'direction' => 'ltr'],
        ['code' => 'ta', 'name' => 'Tamil', 'native_name' => 'தமிழ்', 'script' => 'Tamil', 'direction' => 'ltr'],
        ['code' => 'te', 'name' => 'Telugu', 'native_name' => 'తెలుగు', 'script' => 'Telugu', 'direction' => 'ltr'],
        ['code' => 'kn', 'name' => 'Kannada', 'native_name' => 'ಕನ್ನಡ', 'script' => 'Kannada', 'direction' => 'ltr'],
        ['code' => 'bn', 'name' => 'Bengali', 'native_name' => 'বাংলা', 'script' => 'Bengali', 'direction' => 'ltr'],
        ['code' => 'mr', 'name' => 'Marathi', 'native_name' => 'मराठी', 'script' => 'Devanagari', 'direction' => 'ltr'],
        ['code' => 'gu', 'name' => 'Gujarati', 'native_name' => 'ગુજરાતી', 'script' => 'Gujarati', 'direction' => 'ltr'],
        ['code' => 'pa', 'name' => 'Punjabi', 'native_name' => 'ਪੰਜਾਬੀ', 'script' => 'Gurmukhi', 'direction' => 'ltr'],
        ['code' => 'or', 'name' => 'Odia', 'native_name' => 'ଓଡ଼ିଆ', 'script' => 'Odia', 'direction' => 'ltr'],
        ['code' => 'ur', 'name' => 'Urdu', 'native_name' => 'اردو', 'script' => 'Perso-Arabic', 'direction' => 'rtl'],
        ['code' => 'en', 'name' => 'English', 'native_name' => 'English', 'script' => 'Latin', 'direction' => 'ltr'],
    ],

];
