<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const REFERENCE_COLUMNS = [
        'public.cetak_dokumen' => ['id_pencetak'],
        'public.kartu_cetak_ulang' => ['id_pengaju', 'id_penyetuju'],
        'public.koreksi_nilai' => ['id_pemutus', 'id_pengaju'],
        'public.mutasi_siswa' => ['id_pengaju', 'id_perekomendasi'],
        'public.nilai_siswa' => ['id_penginput'],
        'public.notifikasi' => ['id_pengguna'],
        'public.pengguna_role' => ['id_pengguna'],
        'public.prestasi_siswa' => ['id_pencatat'],
        'public.verifikasi_pendaftaran' => ['id_petugas'],
    ];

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

        foreach (self::REFERENCE_COLUMNS as $table => $columns) {
            $maintenance->statement(
                'GRANT UPDATE ('.implode(', ', $columns).") ON TABLE {$table} TO app_owner"
            );
        }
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

        foreach (self::REFERENCE_COLUMNS as $table => $columns) {
            $maintenance->statement(
                'REVOKE UPDATE ('.implode(', ', $columns).") ON TABLE {$table} FROM app_owner"
            );
        }
    }
};
