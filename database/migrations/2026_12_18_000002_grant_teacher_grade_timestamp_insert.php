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

        $migrationConnection = DB::connection();
        $maintenance = DB::connection('pgsql_maintenance');
        if ($maintenance->getDatabaseName() !== $migrationConnection->getDatabaseName()) {
            throw new RuntimeException(
                'Koneksi pgsql_maintenance harus menunjuk ke database yang sama dengan koneksi migrasi.'
            );
        }

        $maintenance->statement(
            'GRANT INSERT (diperbarui_pada) ON public.penilaian_mapel TO role_guru_mapel'
        );
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        $migrationConnection = DB::connection();
        $maintenance = DB::connection('pgsql_maintenance');
        if ($maintenance->getDatabaseName() !== $migrationConnection->getDatabaseName()) {
            throw new RuntimeException(
                'Koneksi pgsql_maintenance harus menunjuk ke database yang sama dengan koneksi migrasi.'
            );
        }

        $maintenance->statement(
            'REVOKE INSERT (diperbarui_pada) ON public.penilaian_mapel FROM role_guru_mapel'
        );
    }
};
