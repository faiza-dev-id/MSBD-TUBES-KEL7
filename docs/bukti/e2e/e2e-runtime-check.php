<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__, 3).'/vendor/autoload.php';

$app = require __DIR__.'/e2e-bootstrap.php';
$app->make(Kernel::class)->bootstrap();

$connection = DB::connection('pgsql_maintenance');
$database = $connection->selectOne('SELECT current_database() AS database_name')->database_name;
$expected = getenv('E2E_EXPECTED_DATABASE');

echo 'DB_DATABASE='.getenv('DB_DATABASE').PHP_EOL;
echo 'connection=pgsql_maintenance'.PHP_EOL;
echo 'configured_database='.config('database.connections.pgsql_maintenance.database').PHP_EOL;
echo 'current_database='.$database.PHP_EOL;
echo 'storage_path='.$app->storagePath().PHP_EOL;

if ($database !== $expected || $app->storagePath() !== getenv('LARAVEL_STORAGE_PATH')) {
    exit(1);
}
