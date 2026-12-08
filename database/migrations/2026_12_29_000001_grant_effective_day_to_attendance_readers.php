<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const GRANTEE_ROLES = 'role_guru_mapel, role_wali_kelas, role_pks_kesiswaan, role_pks_kurikulum, role_kepsek';

    public function up(): void
    {
        $migrationConnection = DB::connection();

        if ($migrationConnection->getDriverName() !== 'pgsql') {
            return;
        }

        $maintenance = $migrationConnection->pretending()
            ? $migrationConnection
            : DB::connection('pgsql_maintenance');

        $migrationDatabase = $migrationConnection
            ->selectOne('SELECT current_database() AS database_name')->database_name;
        $maintenanceDatabase = $maintenance
            ->selectOne('SELECT current_database() AS database_name')->database_name;

        if ($migrationDatabase !== $maintenanceDatabase) {
            throw new RuntimeException('Koneksi maintenance harus menunjuk ke database migrasi yang sama.');
        }

        $maintenance->statement(
            'GRANT EXECUTE ON FUNCTION public.fn_hari_efektif(date) TO '.self::GRANTEE_ROLES
        );
    }

    public function down(): void
    {
        $migrationConnection = DB::connection();

        if ($migrationConnection->getDriverName() !== 'pgsql') {
            return;
        }

        $maintenance = $migrationConnection->pretending()
            ? $migrationConnection
            : DB::connection('pgsql_maintenance');

        $migrationDatabase = $migrationConnection
            ->selectOne('SELECT current_database() AS database_name')->database_name;
        $maintenanceDatabase = $maintenance
            ->selectOne('SELECT current_database() AS database_name')->database_name;

        if ($migrationDatabase !== $maintenanceDatabase) {
            throw new RuntimeException('Koneksi maintenance harus menunjuk ke database migrasi yang sama.');
        }

        $maintenance->statement(
            'REVOKE EXECUTE ON FUNCTION public.fn_hari_efektif(date) FROM '.self::GRANTEE_ROLES
        );
    }
};
