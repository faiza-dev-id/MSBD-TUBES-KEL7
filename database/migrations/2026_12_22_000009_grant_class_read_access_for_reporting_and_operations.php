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

        DB::unprepared(<<<'SQL'
            GRANT SELECT ON TABLE public.kelas_mapel TO role_kepsek, role_tu;
            GRANT SELECT ON TABLE public.penugasan_mengajar TO role_tu, role_wali_kelas;
            SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            REVOKE SELECT ON TABLE public.kelas_mapel FROM role_kepsek, role_tu;
            REVOKE SELECT ON TABLE public.penugasan_mengajar FROM role_tu, role_wali_kelas;
            SQL);
    }
};
