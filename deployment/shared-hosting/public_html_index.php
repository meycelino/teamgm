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
| placed beside public_html as ../gunungmedia-laravel.
|
*/

$appBasePath = __DIR__.'/../gunungmedia-laravel';

if (file_exists($maintenance = $appBasePath.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $appBasePath.'/vendor/autoload.php';

/** @var Application $app */
$app = require_once $appBasePath.'/bootstrap/app.php';

$app->handleRequest(Request::capture());
