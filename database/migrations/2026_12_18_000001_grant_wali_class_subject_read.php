<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            $database = DB::connection()->selectOne('SELECT current_database() AS name')->name;
            $maintenance = DB::connection('pgsql_maintenance');
            if ($maintenance->selectOne('SELECT current_database() AS name')->name !== $database) {
                throw new RuntimeException('Koneksi maintenance harus menunjuk ke database migrasi yang sama.');
            }

            $maintenance->statement('GRANT SELECT ON TABLE public.kelas_mapel TO role_wali_kelas');
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            $database = DB::connection()->selectOne('SELECT current_database() AS name')->name;
            $maintenance = DB::connection('pgsql_maintenance');
            if ($maintenance->selectOne('SELECT current_database() AS name')->name !== $database) {
                throw new RuntimeException('Koneksi maintenance harus menunjuk ke database migrasi yang sama.');
            }

            $maintenance->statement('REVOKE SELECT ON TABLE public.kelas_mapel FROM role_wali_kelas');
        }
    }
};
