<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

/*
|--------------------------------------------------------------------------
| Shared Hosting Front Controller
|--------------------------------------------------------------------------
|
| Upload this file as public_html/index.php when the Laravel app directory is
| placed beside public_html as ../teamgm-app.
|
*/

// Nama folder aplikasi (diisi otomatis oleh scripts/build-shared-hosting-bundle.ps1).
$appFolder = 'teamgm-app';

// Cari folder aplikasi naik hingga 3 level (public_html, public_html/team, home/team.domain.com, dst).
$appBasePath = null;
foreach (['/../', '/../../', '/../../../'] as $up) {
    $candidate = $up.$appFolder;
    if (is_file(__DIR__.$candidate.'/vendor/autoload.php')) {
        $appBasePath = __DIR__.$candidate;
        break;
    }
}

if ($appBasePath === null) {
    http_response_code(500);
    exit("Folder {$appFolder} tidak ditemukan. Letakkan sejajar dengan folder public_html.");
}

if (file_exists($maintenance = $appBasePath.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $appBasePath.'/vendor/autoload.php';

/** @var Application $app */
$app = require_once $appBasePath.'/bootstrap/app.php';

$app->handleRequest(Request::capture());
