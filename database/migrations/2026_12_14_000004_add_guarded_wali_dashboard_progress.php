<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Progres dashboard wali kelas hanya dapat dipasang pada PostgreSQL.');
        }

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.fn_dashboard_progres_wali(p_id_pengguna bigint)
            RETURNS SETOF public.vw_progres_nilai
            LANGUAGE sql
            STABLE
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
                SELECT progres.*
                FROM public.vw_progres_nilai AS progres
                WHERE p_id_pengguna = public.app_user_id()
                  AND public.app_role_aktif() = 'wali_kelas'
                  AND progres.id_kelas IN (
                      SELECT public.fn_kelas_perwalian_pengguna(p_id_pengguna)
                  )
            $function$;
            ALTER FUNCTION public.fn_dashboard_progres_wali(bigint) OWNER TO app_owner;
            GRANT SELECT ON public.vw_progres_nilai TO app_owner;
            REVOKE ALL ON FUNCTION public.fn_dashboard_progres_wali(bigint) FROM PUBLIC;
            GRANT EXECUTE ON FUNCTION public.fn_dashboard_progres_wali(bigint) TO role_wali_kelas;
            CREATE OR REPLACE FUNCTION public.fn_dashboard_progres_guru(p_id_pengguna bigint)
            RETURNS SETOF public.vw_progres_nilai
            LANGUAGE sql
            STABLE
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
                SELECT progres.*
                FROM public.vw_progres_nilai AS progres
                WHERE p_id_pengguna = public.app_user_id()
                  AND public.app_role_aktif() = 'guru_mapel'
                  AND progres.id_guru = public.fn_id_guru_pengguna(p_id_pengguna)
            $function$;
            ALTER FUNCTION public.fn_dashboard_progres_guru(bigint) OWNER TO app_owner;
            REVOKE ALL ON FUNCTION public.fn_dashboard_progres_guru(bigint) FROM PUBLIC;
            GRANT EXECUTE ON FUNCTION public.fn_dashboard_progres_guru(bigint) TO role_guru_mapel;
            SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP FUNCTION IF EXISTS public.fn_dashboard_progres_wali(bigint)');
            DB::statement('DROP FUNCTION IF EXISTS public.fn_dashboard_progres_guru(bigint)');
            DB::statement('REVOKE SELECT ON public.vw_progres_nilai FROM app_owner');
        }
    }
};
