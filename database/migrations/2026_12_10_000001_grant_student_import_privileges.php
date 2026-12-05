<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Hak impor data siswa hanya dapat diberikan pada PostgreSQL.');
        }

        $migrationDatabase = DB::connection('pgsql_owner')
            ->selectOne('SELECT current_database() AS database_name')->database_name;
        $maintenance = DB::connection('pgsql_maintenance');
        $maintenanceDatabase = $maintenance
            ->selectOne('SELECT current_database() AS database_name')->database_name;

        if ($maintenanceDatabase !== $migrationDatabase) {
            throw new RuntimeException('Koneksi maintenance harus menunjuk ke database migrasi yang sama.');
        }

        $maintenance->statement('GRANT INSERT ON TABLE public.siswa TO app_owner');
        $maintenance->statement('GRANT SELECT (id_siswa, nis, nisn, nik) ON TABLE public.siswa TO role_admin');
    }

    public function down(): void
    {
        throw new RuntimeException('Hak akses impor identitas siswa dipertahankan untuk prosedur impor.');
    }
};
