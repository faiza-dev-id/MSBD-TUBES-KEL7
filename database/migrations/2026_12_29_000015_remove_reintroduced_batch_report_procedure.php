<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $migrationConnection = DB::connection();
        $maintenance = $migrationConnection->pretending()
            ? $migrationConnection
            : DB::connection('pgsql_maintenance');

        $migrationDatabase = $migrationConnection
            ->selectOne('SELECT current_database() AS database_name')->database_name;
        $maintenanceDatabase = $maintenance
            ->selectOne('SELECT current_database() AS database_name')->database_name;

        if ($maintenanceDatabase !== $migrationDatabase) {
            throw new RuntimeException('Koneksi maintenance harus menunjuk ke database migrasi yang sama.');
        }

        $maintenance->unprepared(
            'DROP PROCEDURE IF EXISTS public.sp_validasi_dan_sahkan_batch_rapor(bigint[], bigint, bigint)'
        );
    }

    public function down(): void
    {
        // Do not restore this procedure; the routine-hardening migration retired it.
    }
};
