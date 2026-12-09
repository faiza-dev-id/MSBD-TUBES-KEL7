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

        $owner = DB::connection('pgsql_owner');
        $maintenance = DB::connection('pgsql_maintenance');
        $ownerIdentity = $owner->selectOne('SELECT current_database() AS database_name, current_user AS role_name');
        $maintenanceDatabase = $maintenance->selectOne('SELECT current_database() AS database_name')->database_name;

        if ($ownerIdentity->database_name !== $maintenanceDatabase || $ownerIdentity->role_name !== 'app_owner') {
            throw new RuntimeException(
                'Koneksi migrasi harus memakai app_owner dan pgsql_maintenance harus menunjuk ke database yang sama.'
            );
        }

        $maintenance->unprepared(<<<'SQL'
REVOKE DELETE, SELECT (tokenable_type, tokenable_id) ON TABLE public.personal_access_tokens FROM role_admin;
REVOKE DELETE ON TABLE public.pengguna FROM role_admin;
GRANT DELETE, SELECT (tokenable_type, tokenable_id) ON TABLE public.personal_access_tokens TO app_owner;
GRANT SELECT (id_pengguna), UPDATE (id_pengguna) ON TABLE public.guru, public.siswa, public.staf TO app_owner;
GRANT SELECT (id_pengguna_pengubah), UPDATE (id_pengguna_pengubah) ON TABLE public.log_audit, public.pengaturan_sistem TO app_owner;
GRANT SELECT (id_pengguna), UPDATE (id_pengguna) ON TABLE public.log_login TO app_owner;
GRANT SELECT (id_penyetuju), UPDATE (id_penyetuju) ON TABLE public.mutasi_siswa TO app_owner;
GRANT SELECT (id_pengguna_pemeriksa), UPDATE (id_pengguna_pemeriksa) ON TABLE public.pendaftaran_ppdb TO app_owner;
GRANT SELECT (id_pemeriksa), UPDATE (id_pemeriksa) ON TABLE public.pengajuan_perubahan TO app_owner;
GRANT SELECT (dibuat_oleh), UPDATE (dibuat_oleh) ON TABLE public.periode_update TO app_owner;
SQL);

        $owner->unprepared(<<<'SQL'
CREATE FUNCTION public.sp_hapus_pengguna(p_id_pengguna bigint)
RETURNS void
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, public, pg_temp
AS $function$
DECLARE
    v_role text;
    v_aktif boolean;
    v_pengguna_aktif bigint;
BEGIN
    IF NULLIF(current_setting('app.user_id', true), '') IS NULL
       OR NULLIF(current_setting('app.role', true), '') IS DISTINCT FROM 'admin' THEN
        RAISE EXCEPTION 'Aksi hanya diizinkan untuk Administrator yang terautentikasi.'
            USING ERRCODE = '42501';
    END IF;

    v_pengguna_aktif := NULLIF(current_setting('app.user_id', true), '')::bigint;
    IF p_id_pengguna = v_pengguna_aktif THEN
        RAISE EXCEPTION 'Administrator tidak dapat menghapus akunnya sendiri.'
            USING ERRCODE = '42501';
    END IF;

    SELECT r.nama_role, p.is_aktif
      INTO v_role, v_aktif
      FROM public.pengguna AS p
      JOIN public.role AS r ON r.id_role = p.id_role
     WHERE p.id_pengguna = p_id_pengguna;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Akun pengguna tidak ditemukan.'
            USING ERRCODE = 'P0002';
    END IF;

    IF v_aktif AND v_role = 'kepsek' AND NOT EXISTS (
        SELECT 1
          FROM public.pengguna AS p
          JOIN public.role AS r ON r.id_role = p.id_role
         WHERE p.is_aktif
           AND r.nama_role = 'kepsek'
           AND p.id_pengguna <> p_id_pengguna
    ) THEN
        RAISE EXCEPTION 'Harus tersisa minimal satu Kepala Sekolah aktif.'
            USING ERRCODE = '23514';
    END IF;

    DELETE FROM public.personal_access_tokens
     WHERE tokenable_type = 'App' || chr(92) || 'Models' || chr(92) || 'Pengguna'
       AND tokenable_id = p_id_pengguna;

    DELETE FROM public.pengguna
     WHERE id_pengguna = p_id_pengguna;
END
$function$;

REVOKE ALL ON FUNCTION public.sp_hapus_pengguna(bigint) FROM PUBLIC;
GRANT EXECUTE ON FUNCTION public.sp_hapus_pengguna(bigint) TO role_admin;
SQL);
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

        $owner->unprepared(<<<'SQL'
REVOKE ALL ON FUNCTION public.sp_hapus_pengguna(bigint) FROM PUBLIC, role_admin;
DROP FUNCTION public.sp_hapus_pengguna(bigint);
SQL);

        $maintenance->unprepared(<<<'SQL'
REVOKE DELETE, SELECT (tokenable_type, tokenable_id) ON TABLE public.personal_access_tokens FROM app_owner;
REVOKE SELECT (id_pengguna), UPDATE (id_pengguna) ON TABLE public.guru, public.siswa, public.staf FROM app_owner;
REVOKE SELECT (id_pengguna_pengubah), UPDATE (id_pengguna_pengubah) ON TABLE public.log_audit, public.pengaturan_sistem FROM app_owner;
REVOKE SELECT (id_pengguna), UPDATE (id_pengguna) ON TABLE public.log_login FROM app_owner;
REVOKE SELECT (id_penyetuju), UPDATE (id_penyetuju) ON TABLE public.mutasi_siswa FROM app_owner;
REVOKE SELECT (id_pengguna_pemeriksa), UPDATE (id_pengguna_pemeriksa) ON TABLE public.pendaftaran_ppdb FROM app_owner;
REVOKE SELECT (id_pemeriksa), UPDATE (id_pemeriksa) ON TABLE public.pengajuan_perubahan FROM app_owner;
REVOKE SELECT (dibuat_oleh), UPDATE (dibuat_oleh) ON TABLE public.periode_update FROM app_owner;
GRANT DELETE, SELECT (tokenable_type, tokenable_id) ON TABLE public.personal_access_tokens TO role_admin;
GRANT DELETE ON TABLE public.pengguna TO role_admin;
SQL);
    }
};
