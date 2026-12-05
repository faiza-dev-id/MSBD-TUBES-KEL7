<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement(
                'GRANT SELECT (tanggal_mulai, tanggal_selesai) '
                .'ON TABLE public.keanggotaan_kelas TO role_guru_mapel'
            );
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement(
                'REVOKE SELECT (tanggal_mulai, tanggal_selesai) '
                .'ON TABLE public.keanggotaan_kelas FROM role_guru_mapel'
            );
        }
    }
};
