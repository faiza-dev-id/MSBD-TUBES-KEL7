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
            GRANT SELECT (id_mata_pelajaran, nama_mapel)
                ON public.mata_pelajaran TO role_pks_kesiswaan;
            GRANT SELECT (id_keanggotaan, id_siswa, id_kelas, id_semester, status)
                ON public.keanggotaan_kelas TO role_pks_kesiswaan;
            GRANT SELECT (nis)
                ON public.siswa TO role_pks_kesiswaan;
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
            REVOKE SELECT (nis)
                ON public.siswa FROM role_pks_kesiswaan;
            REVOKE SELECT (id_keanggotaan, id_siswa, id_kelas, id_semester, status)
                ON public.keanggotaan_kelas FROM role_pks_kesiswaan;
            REVOKE SELECT (id_mata_pelajaran, nama_mapel)
                ON public.mata_pelajaran FROM role_pks_kesiswaan;
            SQL);
    }
};
