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

        $migrationDatabase = DB::connection()->getDatabaseName();
        $maintenance = DB::connection('pgsql_maintenance');
        if ($maintenance->getDatabaseName() !== $migrationDatabase) {
            throw new RuntimeException(
                'Koneksi pgsql_maintenance harus menunjuk ke database yang sama dengan koneksi migrasi.'
            );
        }

        $maintenance->statement('GRANT DELETE ON TABLE public.pengguna TO role_admin');
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        $migrationDatabase = DB::connection()->getDatabaseName();
        $maintenance = DB::connection('pgsql_maintenance');
        if ($maintenance->getDatabaseName() !== $migrationDatabase) {
            throw new RuntimeException(
                'Koneksi pgsql_maintenance harus menunjuk ke database yang sama dengan koneksi migrasi.'
            );
        }

        $maintenance->statement('REVOKE DELETE ON TABLE public.pengguna FROM role_admin');
    }
};
