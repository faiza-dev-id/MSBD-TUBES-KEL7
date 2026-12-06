<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Timestamp kesegaran draf rapor hanya dapat dipasang pada PostgreSQL.');
        }

        DB::unprepared(<<<'SQL'
            ALTER TABLE public.rapor
                ADD COLUMN draf_diperbarui_pada timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP;

            UPDATE public.rapor
            SET draf_diperbarui_pada = tgl_dibuat;

            ALTER TABLE public.penilaian_kepribadian
                ADD COLUMN diperbarui_pada timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP;

            CREATE OR REPLACE PROCEDURE public.sp_tandai_draf_rapor_diperbarui(
                p_id_kelas bigint,
                p_id_periode bigint,
                p_id_pengguna bigint
            )
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $procedure$
            DECLARE
                v_id_semester bigint;
            BEGIN
                IF public.app_user_id() IS DISTINCT FROM p_id_pengguna
                   OR public.app_role_aktif() NOT IN ('wali_kelas', 'pks_kurikulum') THEN
                    RAISE EXCEPTION 'Anda tidak berwenang memperbarui waktu draf rapor.';
                END IF;

                SELECT id_semester
                INTO v_id_semester
                FROM public.periode_penilaian
                WHERE id_periode_penilaian = p_id_periode;
                IF NOT FOUND THEN
                    RAISE EXCEPTION 'Periode penilaian tidak ditemukan.';
                END IF;

                IF public.app_role_aktif() = 'wali_kelas' AND NOT EXISTS (
                    SELECT 1
                    FROM public.guru AS g
                    JOIN public.penugasan_wali_kelas AS pw ON pw.id_guru = g.id_guru
                    WHERE g.id_pengguna = p_id_pengguna
                      AND g.is_aktif
                      AND pw.id_kelas = p_id_kelas
                      AND pw.id_semester = v_id_semester
                ) THEN
                    RAISE EXCEPTION 'Anda bukan wali kelas untuk kelas dan periode ini.';
                END IF;

                UPDATE public.rapor AS r
                SET draf_diperbarui_pada = clock_timestamp()
                FROM public.keanggotaan_kelas AS kk
                WHERE kk.id_keanggotaan = r.id_keanggotaan
                  AND kk.id_kelas = p_id_kelas
                  AND kk.id_semester = v_id_semester
                  AND kk.status = 'aktif'
                  AND r.id_periode_penilaian = p_id_periode
                  AND r.status = 'draf';
            END
            $procedure$;

            CREATE OR REPLACE FUNCTION public.fn_penilaian_kepribadian_tandai_pembaruan()
            RETURNS trigger
            LANGUAGE plpgsql
            SET search_path = pg_catalog, public
            AS $function$
            BEGIN
                NEW.diperbarui_pada := clock_timestamp();
                RETURN NEW;
            END
            $function$;

            CREATE TRIGGER trg_penilaian_kepribadian_tandai_pembaruan
                BEFORE UPDATE ON public.penilaian_kepribadian
                FOR EACH ROW EXECUTE FUNCTION public.fn_penilaian_kepribadian_tandai_pembaruan();

            ALTER FUNCTION public.fn_penilaian_kepribadian_tandai_pembaruan() OWNER TO app_owner;
            ALTER PROCEDURE public.sp_tandai_draf_rapor_diperbarui(bigint, bigint, bigint)
                OWNER TO app_owner;
            GRANT SELECT (draf_diperbarui_pada) ON public.rapor
                TO role_wali_kelas, role_pks_kurikulum, role_tu, role_kepsek, role_siswa;
            GRANT SELECT (diperbarui_pada) ON public.penilaian_kepribadian
                TO role_wali_kelas, role_pks_kurikulum, role_kepsek;
            GRANT UPDATE (draf_diperbarui_pada) ON public.rapor TO app_owner;

            REVOKE ALL ON PROCEDURE public.sp_tandai_draf_rapor_diperbarui(bigint, bigint, bigint) FROM PUBLIC;
            GRANT EXECUTE ON PROCEDURE public.sp_tandai_draf_rapor_diperbarui(bigint, bigint, bigint)
                TO role_wali_kelas, role_pks_kurikulum;
            REVOKE ALL ON FUNCTION public.fn_penilaian_kepribadian_tandai_pembaruan() FROM PUBLIC;
            SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            DROP TRIGGER IF EXISTS trg_penilaian_kepribadian_tandai_pembaruan
                ON public.penilaian_kepribadian;
            DROP FUNCTION IF EXISTS public.fn_penilaian_kepribadian_tandai_pembaruan();
            DROP PROCEDURE IF EXISTS public.sp_tandai_draf_rapor_diperbarui(bigint, bigint, bigint);
            ALTER TABLE public.penilaian_kepribadian DROP COLUMN IF EXISTS diperbarui_pada;
            ALTER TABLE public.rapor DROP COLUMN IF EXISTS draf_diperbarui_pada;
            SQL);
    }
};
