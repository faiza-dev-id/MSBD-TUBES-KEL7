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

        DB::unprepared(<<<'SQL'
            DROP POLICY IF EXISTS sesi_absensi_guru_mapel_all ON public.sesi_absensi;

            CREATE POLICY sesi_absensi_guru_mapel_all
                ON public.sesi_absensi
                FOR ALL TO role_guru_mapel
                USING (
                    public.app_user_id() IS NOT NULL
                    AND (
                        public.fn_guru_memiliki_sesi(id_sesi, public.app_user_id())
                        OR public.fn_guru_memiliki_jadwal(id_jadwal, public.app_user_id())
                    )
                )
                WITH CHECK (
                    public.app_user_id() IS NOT NULL
                    AND id_guru_pencatat = public.fn_id_guru_pengguna(public.app_user_id())
                    AND public.fn_guru_memiliki_jadwal(id_jadwal, public.app_user_id())
                );
            SQL);
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            DROP POLICY IF EXISTS sesi_absensi_guru_mapel_all ON public.sesi_absensi;

            CREATE POLICY sesi_absensi_guru_mapel_all
                ON public.sesi_absensi
                FOR ALL TO role_guru_mapel
                USING (
                    public.app_user_id() IS NOT NULL
                    AND public.fn_guru_memiliki_sesi(id_sesi, public.app_user_id())
                )
                WITH CHECK (
                    public.app_user_id() IS NOT NULL
                    AND id_guru_pencatat = public.fn_id_guru_pengguna(public.app_user_id())
                    AND public.fn_guru_memiliki_jadwal(id_jadwal, public.app_user_id())
                );
            SQL);
    }
};
