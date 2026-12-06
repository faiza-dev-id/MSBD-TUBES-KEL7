<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $migrationConnection = DB::connection();
        if ($migrationConnection->getDriverName() !== 'pgsql') {
            return;
        }

        $connection = DB::connection('pgsql_maintenance');
        if ($connection->getDatabaseName() !== $migrationConnection->getDatabaseName()) {
            throw new RuntimeException(
                'Koneksi pgsql_maintenance harus menunjuk ke database yang sama dengan koneksi migrasi.'
            );
        }

        $connection->transaction(function () use ($connection): void {
            $connection->unprepared(<<<'SQL'
                GRANT INSERT ON TABLE public.cetak_dokumen
                    TO role_pks_kurikulum, role_wali_kelas;
                GRANT USAGE, SELECT ON SEQUENCE public.cetak_dokumen_id_cetak_seq
                    TO role_pks_kurikulum, role_wali_kelas;
                SQL);
        });
    }

    public function down(): void
    {
        $migrationConnection = DB::connection();
        if ($migrationConnection->getDriverName() !== 'pgsql') {
            return;
        }

        $connection = DB::connection('pgsql_maintenance');
        if ($connection->getDatabaseName() !== $migrationConnection->getDatabaseName()) {
            throw new RuntimeException(
                'Koneksi pgsql_maintenance harus menunjuk ke database yang sama dengan koneksi migrasi.'
            );
        }

        $connection->transaction(function () use ($connection): void {
            $connection->unprepared(<<<'SQL'
                REVOKE INSERT ON TABLE public.cetak_dokumen
                    FROM role_pks_kurikulum, role_wali_kelas;
                REVOKE USAGE, SELECT ON SEQUENCE public.cetak_dokumen_id_cetak_seq
                    FROM role_pks_kurikulum, role_wali_kelas;
                SQL);
        });
    }
};
