<?php

use Illuminate\Http\Request;

$projectRoot = dirname(__DIR__, 3);
$publicPath = $projectRoot.'/public';
$uri = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
$staticFile = realpath($publicPath.$uri);

if ($uri !== '/' && $staticFile && str_starts_with($staticFile, realpath($publicPath).DIRECTORY_SEPARATOR) && is_file($staticFile)) {
    return false;
}

define('LARAVEL_START', microtime(true));

require $projectRoot.'/vendor/autoload.php';

if (file_exists($maintenance = getenv('LARAVEL_STORAGE_PATH').'/framework/maintenance.php')) {
    require $maintenance;
}

$app = require __DIR__.'/e2e-bootstrap.php';
$app->handleRequest(Request::capture());
