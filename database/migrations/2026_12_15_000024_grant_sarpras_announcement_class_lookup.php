<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(
            'GRANT SELECT (id_kelas, nama_kelas, is_aktif) '
                .'ON TABLE public.kelas TO role_pks_sarpras'
        );
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(
            'REVOKE SELECT (id_kelas, nama_kelas, is_aktif) '
                .'ON TABLE public.kelas FROM role_pks_sarpras'
        );
    }
};
