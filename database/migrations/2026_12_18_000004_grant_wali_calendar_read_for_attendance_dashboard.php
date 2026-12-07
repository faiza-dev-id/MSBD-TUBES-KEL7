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

        $maintenance->unprepared(<<<'SQL'
            GRANT SELECT (tanggal, jenis)
                ON public.kalender_akademik TO role_wali_kelas;
            SQL);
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

        $maintenance->unprepared(<<<'SQL'
            REVOKE SELECT (tanggal, jenis)
                ON public.kalender_akademik FROM role_wali_kelas;
            SQL);
    }
};
