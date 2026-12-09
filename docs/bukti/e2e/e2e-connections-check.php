<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__, 3).'/vendor/autoload.php';

$app = require __DIR__.'/e2e-bootstrap.php';
$app->make(Kernel::class)->bootstrap();

$expectedDatabase = getenv('E2E_EXPECTED_DATABASE');
$storagePath = getenv('LARAVEL_STORAGE_PATH');

if (! is_string($expectedDatabase) || ! str_starts_with($expectedDatabase, 'msbd_scratch_')) {
    throw new RuntimeException('E2E_EXPECTED_DATABASE must name an msbd_scratch_ database.');
}

if (! is_string($storagePath) || $app->storagePath() !== $storagePath) {
    throw new RuntimeException('Laravel storage path does not match the isolated E2E clone.');
}

$connections = array_filter(
    array_keys(config('database.connections')),
    static fn (string $name): bool => str_starts_with($name, 'pgsql')
);
$connectionConfig = [];

foreach ($connections as $name) {
    $connectionConfig['database.connections.'.$name.'.database'] = $expectedDatabase;
}

config($connectionConfig);

foreach ($connections as $name) {
    DB::purge($name);
    $connection = DB::connection($name);
    $identity = $connection->selectOne(
        'SELECT current_database() AS database_name, current_user AS role_name'
    );
    $expectedRole = config('database.connections.'.$name.'.username');

    if ($identity->database_name !== $expectedDatabase || $identity->role_name !== $expectedRole) {
        throw new RuntimeException("Connection {$name} did not resolve to the expected scratch database and role.");
    }

    echo "connection={$name} database={$identity->database_name} role={$identity->role_name} result=PASS".PHP_EOL;
}

echo 'connections_verified='.count($connections).PHP_EOL;
echo 'storage_path='.$app->storagePath().PHP_EOL;
