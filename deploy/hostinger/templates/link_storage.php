<?php
/**
 * One-time storage symlink helper for worship.jeahtech.in (no SSH required).
 * Visit: https://worship.jeahtech.in/link_storage.php?token=CREATE_STORAGE_LINK_NOW
 * DELETE THIS FILE IMMEDIATELY AFTER RUNNING!
 */

if (($_GET['token'] ?? '') !== 'CREATE_STORAGE_LINK_NOW') {
    http_response_code(403);
    exit('Forbidden.');
}

$candidates = [
    __DIR__ . '/../../worship_laravel/storage/app/public',
    __DIR__ . '/../../laravel_app/storage/app/public',
    __DIR__ . '/../worship_laravel/storage/app/public',
    __DIR__ . '/../laravel_app/storage/app/public',
];

$target = null;
foreach ($candidates as $path) {
    if (is_dir($path)) {
        $target = realpath($path);
        break;
    }
}

$link = __DIR__ . '/storage';

if (! $target) {
    http_response_code(500);
    exit('Could not find worship_laravel/storage/app/public. Make sure laravel_app.zip is extracted into /domains/jeahtech.in/worship_laravel/.');
}

if (file_exists($link) || is_link($link)) {
    exit('Storage link already exists! Please DELETE link_storage.php now.');
}

if (@symlink($target, $link)) {
    echo 'Success! Storage symlink created: ' . htmlspecialchars($link) . ' -> ' . htmlspecialchars($target) . '.<br><strong>IMPORTANT: Delete link_storage.php immediately!</strong>';
} else {
    http_response_code(500);
    echo 'Failed to create symlink via PHP. Run via Hostinger SSH: ln -s ' . htmlspecialchars($target) . ' ' . htmlspecialchars($link);
}
