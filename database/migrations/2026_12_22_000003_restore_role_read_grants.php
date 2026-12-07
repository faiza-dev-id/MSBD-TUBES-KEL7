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
            GRANT SELECT ON public.log_audit TO role_admin;
            GRANT SELECT (id_pengguna, id_role, username, is_aktif, terakhir_login, dibuat_pada, diubah_pada)
                ON public.pengguna TO role_admin;
            GRANT SELECT (id_pengguna, nama_lengkap) ON public.siswa TO role_admin;
            GRANT SELECT ON public.staf, public.guru TO role_admin;
            SQL);
        DB::statement(
            'GRANT SELECT ON public.sesi_absensi, public.detail_absensi TO role_pks_kurikulum, role_pks_kesiswaan, role_kepsek'
        );
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            REVOKE SELECT ON public.log_audit FROM role_admin;
            REVOKE SELECT (id_pengguna, id_role, username, is_aktif, terakhir_login, dibuat_pada, diubah_pada)
                ON public.pengguna FROM role_admin;
            REVOKE SELECT (id_pengguna, nama_lengkap) ON public.siswa FROM role_admin;
            REVOKE SELECT ON public.staf, public.guru FROM role_admin;
            SQL);
        DB::statement(
            'REVOKE SELECT ON public.sesi_absensi, public.detail_absensi FROM role_pks_kurikulum, role_pks_kesiswaan, role_kepsek'
        );
    }
};
