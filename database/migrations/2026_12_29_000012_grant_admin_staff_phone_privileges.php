<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        $owner = DB::connection('pgsql_owner');
        $maintenance = DB::connection('pgsql_maintenance');
        $ownerIdentity = $owner->selectOne('SELECT current_database() AS database_name, current_user AS role_name');
        $maintenanceDatabase = $maintenance->selectOne('SELECT current_database() AS database_name')->database_name;

        if ($ownerIdentity->database_name !== $maintenanceDatabase || $ownerIdentity->role_name !== 'app_owner') {
            throw new RuntimeException(
                'Koneksi migrasi harus memakai app_owner dan pgsql_maintenance harus menunjuk ke database yang sama.'
            );
        }

        $maintenance->statement(
            'GRANT INSERT (no_telepon), UPDATE (no_telepon) ON TABLE public.staf TO role_admin'
        );
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        $owner = DB::connection('pgsql_owner');
        $maintenance = DB::connection('pgsql_maintenance');
        $ownerIdentity = $owner->selectOne('SELECT current_database() AS database_name, current_user AS role_name');
        $maintenanceDatabase = $maintenance->selectOne('SELECT current_database() AS database_name')->database_name;

        if ($ownerIdentity->database_name !== $maintenanceDatabase || $ownerIdentity->role_name !== 'app_owner') {
            throw new RuntimeException(
                'Koneksi migrasi harus memakai app_owner dan pgsql_maintenance harus menunjuk ke database yang sama.'
            );
        }

        $maintenance->statement(
            'REVOKE INSERT (no_telepon), UPDATE (no_telepon) ON TABLE public.staf FROM role_admin'
        );
    }
};
