<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Admin panel settings
    |--------------------------------------------------------------------------
    */

    // Role assigned to users who self-register through the admin panel API.
    'registration_role' => env('ADMIN_REGISTRATION_ROLE', 'user'),

    // Guard used for all Spatie roles & permissions. Pinned explicitly so the
    // permissions layer stays stable regardless of the guard Sanctum selects
    // at runtime (which mutates auth.defaults.guard per request).
    'guard' => env('ADMIN_GUARD', 'api'),

    // Role assigned to administrators created through the UI seeders.
    'super_admin_role' => 'super-admin',

    'per_page' => [
        'default' => 15,
        'max' => 100,
    ],

    // Where the SPA redirects after login.
    'home' => '/admin/dashboard',

    // Upload targets the OCR "apply" action may write into, with the
    // fields each target accepts. Add new targets here to extend.
    'ocr_targets' => [
        'song' => [
            'model' => App\Models\JeahChapter::class,
            'fields' => ['chapter', 'chapter_title'],
        ],
        'book' => [
            'model' => App\Models\JeahBook::class,
            'fields' => ['description'],
        ],
    ],

    // Optional audio attachments for songs. Files are stored on the "public"
    // disk under songs/audio and served through /storage/...
    'audio' => [
        'allowed_types' => ['mp3', 'm4a', 'aac', 'wav', 'ogg', 'oga', 'opus', 'flac', 'webm'],
        'max_size_kb' => env('ADMIN_AUDIO_MAX_SIZE_KB', 51200),
    ],

];
