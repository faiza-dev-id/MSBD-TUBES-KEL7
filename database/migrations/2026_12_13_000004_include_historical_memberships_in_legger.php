<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Legger historis hanya dapat dipasang pada PostgreSQL.');
        }

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.fn_legger_data(
                p_id_kelas bigint,
                p_id_periode bigint
            )
            RETURNS TABLE(
                id_siswa bigint,
                nis varchar,
                nama_siswa varchar,
                nama_mapel varchar,
                nilai_pengetahuan numeric,
                nilai_tugas numeric,
                nilai_praktikum numeric
            )
            LANGUAGE plpgsql
            STABLE
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
            DECLARE
                v_id_semester bigint;
            BEGIN
                IF public.app_user_id() IS NULL
                   OR public.app_role_aktif() NOT IN ('kepsek', 'pks_kurikulum', 'tu', 'wali_kelas') THEN
                    RAISE EXCEPTION 'Anda tidak berwenang melihat legger.';
                END IF;

                SELECT pp.id_semester INTO v_id_semester
                FROM public.periode_penilaian AS pp
                WHERE pp.id_periode_penilaian = p_id_periode;
                IF v_id_semester IS NULL THEN
                    RAISE EXCEPTION 'Periode penilaian tidak ditemukan.';
                END IF;

                IF public.app_role_aktif() = 'wali_kelas'
                   AND NOT EXISTS (
                       SELECT 1
                       FROM public.penugasan_wali_kelas AS pw
                       JOIN public.guru AS g ON g.id_guru = pw.id_guru
                       WHERE pw.id_kelas = p_id_kelas
                         AND pw.id_semester = v_id_semester
                         AND g.id_pengguna = public.app_user_id()
                         AND g.is_aktif
                   ) THEN
                    RAISE EXCEPTION 'Wali kelas hanya dapat melihat legger kelas perwaliannya.';
                END IF;

                RETURN QUERY
                SELECT
                    s.id_siswa,
                    s.nis::varchar,
                    s.nama_lengkap::varchar,
                    m.nama_mapel::varchar,
                    pm.nilai_pengetahuan,
                    pm.nilai_tugas,
                    pm.nilai_praktikum
                FROM public.keanggotaan_kelas AS kk
                JOIN public.siswa AS s ON s.id_siswa = kk.id_siswa
                JOIN public.penugasan_mengajar AS tugas
                  ON tugas.id_kelas = kk.id_kelas
                 AND tugas.id_semester = v_id_semester
                JOIN public.mata_pelajaran AS m ON m.id_mata_pelajaran = tugas.id_mata_pelajaran
                LEFT JOIN public.penilaian_mapel AS pm
                  ON pm.id_keanggotaan = kk.id_keanggotaan
                 AND pm.id_penugasan_mengajar = tugas.id_penugasan_mengajar
                 AND pm.id_periode_penilaian = p_id_periode
                WHERE kk.id_kelas = p_id_kelas
                  AND kk.id_semester = v_id_semester
                ORDER BY s.nama_lengkap, s.id_siswa, m.urutan_tampil, m.nama_mapel;
            END
            $function$;
            SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.fn_legger_data(
                p_id_kelas bigint,
                p_id_periode bigint
            )
            RETURNS TABLE(
                id_siswa bigint,
                nis varchar,
                nama_siswa varchar,
                nama_mapel varchar,
                nilai_pengetahuan numeric,
                nilai_tugas numeric,
                nilai_praktikum numeric
            )
            LANGUAGE plpgsql
            STABLE
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
            DECLARE
                v_id_semester bigint;
            BEGIN
                IF public.app_user_id() IS NULL
                   OR public.app_role_aktif() NOT IN ('kepsek', 'pks_kurikulum', 'tu', 'wali_kelas') THEN
                    RAISE EXCEPTION 'Anda tidak berwenang melihat legger.';
                END IF;

                SELECT pp.id_semester INTO v_id_semester
                FROM public.periode_penilaian AS pp
                WHERE pp.id_periode_penilaian = p_id_periode;
                IF v_id_semester IS NULL THEN
                    RAISE EXCEPTION 'Periode penilaian tidak ditemukan.';
                END IF;

                IF public.app_role_aktif() = 'wali_kelas'
                   AND NOT EXISTS (
                       SELECT 1
                       FROM public.penugasan_wali_kelas AS pw
                       JOIN public.guru AS g ON g.id_guru = pw.id_guru
                       WHERE pw.id_kelas = p_id_kelas
                         AND pw.id_semester = v_id_semester
                         AND g.id_pengguna = public.app_user_id()
                         AND g.is_aktif
                   ) THEN
                    RAISE EXCEPTION 'Wali kelas hanya dapat melihat legger kelas perwaliannya.';
                END IF;

                RETURN QUERY
                SELECT
                    s.id_siswa,
                    s.nis::varchar,
                    s.nama_lengkap::varchar,
                    m.nama_mapel::varchar,
                    pm.nilai_pengetahuan,
                    pm.nilai_tugas,
                    pm.nilai_praktikum
                FROM public.keanggotaan_kelas AS kk
                JOIN public.siswa AS s ON s.id_siswa = kk.id_siswa
                JOIN public.penugasan_mengajar AS tugas
                  ON tugas.id_kelas = kk.id_kelas
                 AND tugas.id_semester = v_id_semester
                JOIN public.mata_pelajaran AS m ON m.id_mata_pelajaran = tugas.id_mata_pelajaran
                LEFT JOIN public.penilaian_mapel AS pm
                  ON pm.id_keanggotaan = kk.id_keanggotaan
                 AND pm.id_penugasan_mengajar = tugas.id_penugasan_mengajar
                 AND pm.id_periode_penilaian = p_id_periode
                WHERE kk.id_kelas = p_id_kelas
                  AND kk.id_semester = v_id_semester
                  AND kk.status = 'aktif'
                ORDER BY s.nama_lengkap, s.id_siswa, m.urutan_tampil, m.nama_mapel;
            END
            $function$;
            SQL);
    }
};
