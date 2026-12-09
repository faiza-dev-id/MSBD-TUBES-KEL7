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
ALTER TABLE public.log_audit DROP CONSTRAINT log_audit_id_pengguna_pengubah_fkey;
ALTER TABLE public.log_audit ADD CONSTRAINT log_audit_id_pengguna_pengubah_fkey
    FOREIGN KEY (id_pengguna_pengubah) REFERENCES public.pengguna(id_pengguna) ON DELETE RESTRICT;
ALTER TABLE public.log_login DROP CONSTRAINT log_login_id_pengguna_fkey;
ALTER TABLE public.log_login ADD CONSTRAINT log_login_id_pengguna_fkey
    FOREIGN KEY (id_pengguna) REFERENCES public.pengguna(id_pengguna) ON DELETE RESTRICT;
ALTER TABLE public.mutasi_siswa DROP CONSTRAINT mutasi_siswa_id_penyetuju_fkey;
ALTER TABLE public.mutasi_siswa ADD CONSTRAINT mutasi_siswa_id_penyetuju_fkey
    FOREIGN KEY (id_penyetuju) REFERENCES public.pengguna(id_pengguna) ON DELETE RESTRICT;
ALTER TABLE public.pengaturan_sistem DROP CONSTRAINT pengaturan_sistem_id_pengguna_pengubah_fkey;
ALTER TABLE public.pengaturan_sistem ADD CONSTRAINT pengaturan_sistem_id_pengguna_pengubah_fkey
    FOREIGN KEY (id_pengguna_pengubah) REFERENCES public.pengguna(id_pengguna) ON DELETE RESTRICT;
ALTER TABLE public.staf DROP CONSTRAINT staf_id_pengguna_fkey;
ALTER TABLE public.staf ADD CONSTRAINT staf_id_pengguna_fkey
    FOREIGN KEY (id_pengguna) REFERENCES public.pengguna(id_pengguna) ON DELETE RESTRICT;
SQL);

        $maintenance->unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION public.sp_hapus_pengguna(p_id_pengguna bigint)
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

    UPDATE public.log_audit
       SET id_pengguna_pengubah = NULL
     WHERE id_pengguna_pengubah = p_id_pengguna;
    UPDATE public.log_login
       SET id_pengguna = NULL
     WHERE id_pengguna = p_id_pengguna;
    UPDATE public.mutasi_siswa
       SET id_penyetuju = NULL
     WHERE id_penyetuju = p_id_pengguna;
    UPDATE public.pengaturan_sistem
       SET id_pengguna_pengubah = NULL
     WHERE id_pengguna_pengubah = p_id_pengguna;
    UPDATE public.staf
       SET id_pengguna = NULL
     WHERE id_pengguna = p_id_pengguna;

    DELETE FROM public.personal_access_tokens
     WHERE tokenable_type = 'App' || chr(92) || 'Models' || chr(92) || 'Pengguna'
       AND tokenable_id = p_id_pengguna;

    DELETE FROM public.pengguna
     WHERE id_pengguna = p_id_pengguna;
END
$function$;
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

        $maintenance->unprepared(<<<'SQL'
ALTER TABLE public.log_audit DROP CONSTRAINT log_audit_id_pengguna_pengubah_fkey;
ALTER TABLE public.log_audit ADD CONSTRAINT log_audit_id_pengguna_pengubah_fkey
    FOREIGN KEY (id_pengguna_pengubah) REFERENCES public.pengguna(id_pengguna) ON DELETE SET NULL;
ALTER TABLE public.log_login DROP CONSTRAINT log_login_id_pengguna_fkey;
ALTER TABLE public.log_login ADD CONSTRAINT log_login_id_pengguna_fkey
    FOREIGN KEY (id_pengguna) REFERENCES public.pengguna(id_pengguna) ON DELETE SET NULL;
ALTER TABLE public.mutasi_siswa DROP CONSTRAINT mutasi_siswa_id_penyetuju_fkey;
ALTER TABLE public.mutasi_siswa ADD CONSTRAINT mutasi_siswa_id_penyetuju_fkey
    FOREIGN KEY (id_penyetuju) REFERENCES public.pengguna(id_pengguna) ON DELETE SET NULL;
ALTER TABLE public.pengaturan_sistem DROP CONSTRAINT pengaturan_sistem_id_pengguna_pengubah_fkey;
ALTER TABLE public.pengaturan_sistem ADD CONSTRAINT pengaturan_sistem_id_pengguna_pengubah_fkey
    FOREIGN KEY (id_pengguna_pengubah) REFERENCES public.pengguna(id_pengguna) ON DELETE SET NULL;
ALTER TABLE public.staf DROP CONSTRAINT staf_id_pengguna_fkey;
ALTER TABLE public.staf ADD CONSTRAINT staf_id_pengguna_fkey
    FOREIGN KEY (id_pengguna) REFERENCES public.pengguna(id_pengguna) ON DELETE SET NULL;
SQL);
    }
};
