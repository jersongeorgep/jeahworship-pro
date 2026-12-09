<?php

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

/*
|--------------------------------------------------------------------------
| Hostinger Subdomain Entry Point (worship.jeahtech.in)
|--------------------------------------------------------------------------
|
| Auto-detects the Laravel backend folder placed securely outside public_html:
|   1) /domains/jeahtech.in/worship_laravel      (when web root is public_html/worship)
|   2) /domains/jeahtech.in/laravel_app          (when web root is public_html/worship)
|   3) ../worship_laravel or ../laravel_app      (when custom folder is used)
|
*/

$candidates = [
    __DIR__ . '/../../worship_laravel',
    __DIR__ . '/../../laravel_app',
    __DIR__ . '/../worship_laravel',
    __DIR__ . '/../laravel_app',
];

$laravelBase = null;
foreach ($candidates as $path) {
    if (file_exists($path . '/vendor/autoload.php')) {
        $laravelBase = realpath($path);
        break;
    }
}

if (! $laravelBase) {
    http_response_code(500);
    exit('Laravel backend folder (worship_laravel or laravel_app) was not found beside public_html.');
}

if (file_exists($maintenance = $laravelBase . '/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $laravelBase . '/vendor/autoload.php';

$app = require_once $laravelBase . '/bootstrap/app.php';

// Point Laravel's public_path() (Vite manifest, storage, uploads) to this subdomain's web root
$app->usePublicPath(__DIR__);

$kernel = $app->make(Kernel::class);

$response = $kernel->handle(
    $request = Request::capture()
)->send();

$kernel->terminate($request, $response);
