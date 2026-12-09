<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__, 3).'/vendor/autoload.php';

$app = require dirname(__DIR__, 3).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$expectedDatabase = getenv('E2E_EXPECTED_DATABASE') ?: 'msbd_tubes_kel7';
$connectionName = 'pgsql_maintenance';
$connection = DB::connection($connectionName);
$configuredDatabase = config('database.connections.'.$connectionName.'.database');

$connection->beginTransaction();

try {
    $connection->statement('SET TRANSACTION READ ONLY');
    $actualDatabase = $connection->selectOne('SELECT current_database() AS database_name')->database_name;

    echo 'DB_DATABASE='.getenv('DB_DATABASE').PHP_EOL;
    echo 'connection='.$connectionName.PHP_EOL;
    echo 'configured_database='.$configuredDatabase.PHP_EOL;
    echo 'current_database='.$actualDatabase.PHP_EOL;
    echo 'server_version='.$connection->selectOne('SHOW server_version')->server_version.PHP_EOL;

    if (getenv('DB_DATABASE') !== $expectedDatabase
        || $configuredDatabase !== $expectedDatabase
        || $actualDatabase !== $expectedDatabase) {
        throw new RuntimeException('Koneksi tidak menuju database yang direncanakan.');
    }

    $databaseInfo = $connection->selectOne(
        'SELECT pg_get_userbyid(d.datdba) AS owner,
                pg_size_pretty(pg_database_size(d.datname)) AS size,
                (SELECT count(*) FROM pg_stat_activity a
                 WHERE a.datname = d.datname AND a.pid <> pg_backend_pid()) AS other_connections
         FROM pg_database d
         WHERE d.datname = current_database()'
    );
    echo 'database_owner='.$databaseInfo->owner.PHP_EOL;
    echo 'database_size='.$databaseInfo->size.PHP_EOL;
    echo 'other_active_connections='.$databaseInfo->other_connections.PHP_EOL;

    $tables = $connection->select(
        "SELECT table_name FROM information_schema.tables
         WHERE table_schema = 'public' AND table_type = 'BASE TABLE'
         ORDER BY table_name"
    );

    echo 'public_base_tables='.count($tables).PHP_EOL;

    foreach ($tables as $table) {
        $count = $connection->table($table->table_name)->count();
        echo $table->table_name.'='.$count.PHP_EOL;
    }

    $objects = $connection->selectOne(
        "SELECT
            count(*) FILTER (WHERE relkind = 'v') AS views,
            count(*) FILTER (WHERE relkind = 'm') AS materialized_views
         FROM pg_class c
         JOIN pg_namespace n ON n.oid = c.relnamespace
         WHERE n.nspname = 'public'"
    );
    $routines = $connection->selectOne(
        "SELECT count(*) AS routines
         FROM pg_proc p
         JOIN pg_namespace n ON n.oid = p.pronamespace
         WHERE n.nspname = 'public'"
    );
    $applicationRoutines = $connection->selectOne(
        "SELECT count(*) AS routines
         FROM pg_proc p
         JOIN pg_namespace n ON n.oid = p.pronamespace
         WHERE n.nspname = 'public'
           AND NOT EXISTS (
               SELECT 1
               FROM pg_depend d
               JOIN pg_extension e ON e.oid = d.refobjid
               WHERE d.classid = 'pg_proc'::regclass
                 AND d.objid = p.oid
                 AND d.refclassid = 'pg_extension'::regclass
                 AND d.deptype = 'e'
                 AND e.extname = 'btree_gist'
           )"
    );
    $triggers = $connection->selectOne(
        "SELECT count(*) AS triggers
         FROM pg_trigger t
         JOIN pg_class c ON c.oid = t.tgrelid
         JOIN pg_namespace n ON n.oid = c.relnamespace
         WHERE n.nspname = 'public' AND NOT t.tgisinternal"
    );
    $policies = $connection->selectOne(
        "SELECT count(*) AS policies
         FROM pg_policies
         WHERE schemaname = 'public'"
    );
    $extensions = $connection->select(
        'SELECT extname FROM pg_extension ORDER BY extname'
    );
    $applicationRoles = $connection->select(
        "SELECT rolname FROM pg_roles
         WHERE rolname IN (
            'role_admin', 'role_kepsek', 'role_pks_kurikulum',
            'role_pks_kesiswaan', 'role_pks_sarpras', 'role_tu',
            'role_wali_kelas', 'role_guru_mapel', 'role_siswa'
         )
         ORDER BY rolname"
    );

    echo 'views='.$objects->views.PHP_EOL;
    echo 'materialized_views='.$objects->materialized_views.PHP_EOL;
    echo 'routines='.$routines->routines.PHP_EOL;
    echo 'application_routines_excluding_btree_gist='.$applicationRoutines->routines.PHP_EOL;
    echo 'noninternal_triggers='.$triggers->triggers.PHP_EOL;
    echo 'policies='.$policies->policies.PHP_EOL;
    echo 'extensions='.implode(',', array_map(fn ($extension) => $extension->extname, $extensions)).PHP_EOL;
    echo 'application_roles='.implode(',', array_map(fn ($role) => $role->rolname, $applicationRoles)).PHP_EOL;

    $hasMigrationTable = $connection->selectOne(
        "SELECT to_regclass('public.migrations') AS migration_table"
    )->migration_table;
    $lastMigration = $hasMigrationTable
        ? $connection->selectOne('SELECT migration FROM migrations ORDER BY migration DESC LIMIT 1')
        : null;
    echo 'latest_migration='.($lastMigration->migration ?? 'none').PHP_EOL;

    $connection->commit();
} catch (Throwable $exception) {
    if ($connection->transactionLevel() > 0) {
        $connection->rollBack();
    }

    throw $exception;
}
