<?php

$projectRoot = dirname(__DIR__, 3);
$storagePath = getenv('LARAVEL_STORAGE_PATH');

if (! $storagePath || ! is_dir($storagePath)) {
    throw new RuntimeException('LARAVEL_STORAGE_PATH must point to the cloned storage directory.');
}

$app = require $projectRoot.'/bootstrap/app.php';
$app->useStoragePath($storagePath);

return $app;
