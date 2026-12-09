<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const HISTORY_COLUMNS = [
        'public.mutasi_siswa' => 'id_pengaju',
        'public.nilai_siswa' => 'id_penginput',
        'public.rapor' => 'id_penyusun',
        'public.verifikasi_pendaftaran' => 'id_petugas',
    ];

    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        $connection = DB::connection('pgsql_maintenance');
        if ($connection->getDatabaseName() !== DB::connection()->getDatabaseName()) {
            throw new RuntimeException(
                'Koneksi pgsql_maintenance harus menunjuk ke database yang sama dengan koneksi migrasi.'
            );
        }

        foreach (self::HISTORY_COLUMNS as $table => $column) {
            $connection->statement(
                "GRANT SELECT ({$column}) ON TABLE {$table} TO role_admin"
            );
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        $connection = DB::connection('pgsql_maintenance');
        if ($connection->getDatabaseName() !== DB::connection()->getDatabaseName()) {
            throw new RuntimeException(
                'Koneksi pgsql_maintenance harus menunjuk ke database yang sama dengan koneksi migrasi.'
            );
        }

        foreach (self::HISTORY_COLUMNS as $table => $column) {
            $connection->statement(
                "REVOKE SELECT ({$column}) ON TABLE {$table} FROM role_admin"
            );
        }
    }
};
