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
            ALTER TABLE public.periode_penilaian
                DROP CONSTRAINT periode_penilaian_jenis_check,
                DROP CONSTRAINT periode_penilaian_urutan_uq;

            ALTER TABLE public.rapor
                DROP CONSTRAINT rapor_fase_p6_ck,
                ADD CONSTRAINT rapor_fase_p6_ck
                    CHECK (fase IS NULL OR fase IN ('A', 'B', 'C', 'D', 'E', 'F'));

            UPDATE public.periode_penilaian AS pp
            SET urutan = CASE pp.urutan
                    WHEN 6 THEN 3
                    WHEN 3 THEN 4
                    WHEN 4 THEN 5
                    WHEN 5 THEN 6
                    ELSE pp.urutan
                END,
                jenis = CASE pp.urutan
                    WHEN 1 THEN 'sumatif_1'
                    WHEN 2 THEN 'sumatif_2'
                    WHEN 6 THEN 'uas'
                    ELSE 'arsip'
                END,
                paruh = CASE WHEN pp.urutan = 6 THEN 2 ELSE pp.paruh END,
                label = CASE pp.urutan
                    WHEN 1 THEN 'Laporan Sumatif 1'
                    WHEN 2 THEN 'Laporan Sumatif 2'
                    WHEN 6 THEN CASE
                        WHEN sm.nama_semester = 'Ganjil' THEN 'UAS (Semester 1)'
                        ELSE 'UAS (Semester 2)'
                    END
                    ELSE 'Arsip periode sebelum perubahan'
                END,
                judul_rapor = CASE pp.urutan
                    WHEN 1 THEN 'Laporan Sumatif 1'
                    WHEN 2 THEN 'Laporan Sumatif 2'
                    WHEN 6 THEN CASE
                        WHEN sm.nama_semester = 'Ganjil' THEN 'UAS Semester 1'
                        ELSE 'UAS Semester 2'
                    END
                    ELSE 'Dokumen arsip'
                END,
                templat = CASE WHEN pp.urutan = 6 THEN 'lengkap' ELSE 'ringkas' END,
                status = CASE WHEN pp.urutan BETWEEN 3 AND 5 THEN 'ditutup' ELSE pp.status END
            FROM public.semester AS sm
            WHERE sm.id_semester = pp.id_semester;

            ALTER TABLE public.periode_penilaian
                ADD CONSTRAINT periode_penilaian_jenis_check
                    CHECK (jenis IN ('sumatif_1', 'sumatif_2', 'uas', 'arsip')),
                ADD CONSTRAINT periode_penilaian_urutan_uq
                    UNIQUE (id_semester, urutan);

            INSERT INTO public.periode_penilaian
                (id_semester, urutan, jenis, paruh, label, judul_rapor, templat)
            SELECT sm.id_semester,
                   standar.urutan,
                   standar.jenis,
                   standar.paruh,
                   CASE
                       WHEN standar.jenis = 'uas' AND sm.nama_semester = 'Ganjil' THEN 'UAS (Semester 1)'
                       WHEN standar.jenis = 'uas' THEN 'UAS (Semester 2)'
                       ELSE standar.label
                   END,
                   CASE
                       WHEN standar.jenis = 'uas' AND sm.nama_semester = 'Ganjil' THEN 'UAS (Semester 1)'
                       WHEN standar.jenis = 'uas' THEN 'UAS (Semester 2)'
                       ELSE standar.label
                   END,
                   standar.templat
            FROM public.semester AS sm
            CROSS JOIN (VALUES
                (1::smallint, 'sumatif_1', 1::smallint, 'Laporan Sumatif 1', 'ringkas'),
                (2::smallint, 'sumatif_2', 1::smallint, 'Laporan Sumatif 2', 'ringkas'),
                (3::smallint, 'uas', 2::smallint, 'UAS', 'lengkap')
            ) AS standar(urutan, jenis, paruh, label, templat)
            WHERE NOT EXISTS (
                SELECT 1
                FROM public.periode_penilaian AS pp
                WHERE pp.id_semester = sm.id_semester
                  AND pp.jenis = standar.jenis
            )
            ON CONFLICT (id_semester, urutan) DO NOTHING;
            SQL);

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE PROCEDURE public.sp_buat_periode_standar(p_id_semester bigint)
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $procedure$
            BEGIN
                IF NOT (
                    public.app_user_id() IS NOT NULL
                    AND public.app_role_aktif() = 'pks_kurikulum'
                ) AND SESSION_USER <> 'app_owner' THEN
                    RAISE EXCEPTION 'Hanya PKS Kurikulum yang dapat membuat periode penilaian';
                END IF;

                IF NOT EXISTS (SELECT 1 FROM public.semester WHERE id_semester = p_id_semester) THEN
                    RAISE EXCEPTION 'Semester tidak ditemukan';
                END IF;

                INSERT INTO public.periode_penilaian
                    (id_semester, urutan, jenis, paruh, label, judul_rapor, templat)
                SELECT p_id_semester, standar.urutan, standar.jenis, standar.paruh,
                       standar.label, standar.judul_rapor, standar.templat
                FROM public.semester AS sm
                CROSS JOIN LATERAL (VALUES
                    (1::smallint, 'sumatif_1', 1::smallint, 'Laporan Sumatif 1', 'Laporan Sumatif 1', 'ringkas'),
                    (2::smallint, 'sumatif_2', 1::smallint, 'Laporan Sumatif 2', 'Laporan Sumatif 2', 'ringkas'),
                    (3::smallint, 'uas', 2::smallint,
                     CASE WHEN sm.nama_semester = 'Ganjil' THEN 'UAS (Semester 1)' ELSE 'UAS (Semester 2)' END,
                     CASE WHEN sm.nama_semester = 'Ganjil' THEN 'UAS (Semester 1)' ELSE 'UAS (Semester 2)' END,
                     'lengkap')
                ) AS standar(urutan, jenis, paruh, label, judul_rapor, templat)
                WHERE sm.id_semester = p_id_semester
                ON CONFLICT (id_semester, urutan) DO NOTHING;
            END
            $procedure$;

            GRANT EXECUTE ON PROCEDURE public.sp_buat_periode_standar(bigint)
                TO role_pks_kurikulum;
            ALTER PROCEDURE public.sp_buat_periode_standar(bigint) OWNER TO app_owner;
            SQL);

        $this->replaceRoutineText(
            'public.fn_konten_kanonik_rapor(bigint)',
            '/JOIN public\\.kelas AS k ON k\\.id_kelas = kk\\.id_kelas/',
            "JOIN public.kelas AS k ON k.id_kelas = kk.id_kelas\n"
                ."                JOIN public.semester AS sm ON sm.id_semester = r.id_semester",
        );

        $this->replaceRoutineText(
            'public.fn_konten_kanonik_rapor(bigint)',
            "/CASE WHEN t\\.nama_tingkat IN \\('X', '10', '10\\.0'\\) THEN 'E' ELSE 'F' END/",
            "CASE\n"
                ."                            WHEN t.nama_tingkat IN ('X', '10', '10.0') AND sm.nama_semester = 'Ganjil' THEN 'A'\n"
                ."                            WHEN t.nama_tingkat IN ('X', '10', '10.0') AND sm.nama_semester = 'Genap' THEN 'B'\n"
                ."                            WHEN t.nama_tingkat IN ('XI', '11', '11.0') AND sm.nama_semester = 'Ganjil' THEN 'C'\n"
                ."                            WHEN t.nama_tingkat IN ('XI', '11', '11.0') AND sm.nama_semester = 'Genap' THEN 'D'\n"
                ."                            WHEN t.nama_tingkat IN ('XII', '12', '12.0') AND sm.nama_semester = 'Ganjil' THEN 'E'\n"
                ."                            WHEN t.nama_tingkat IN ('XII', '12', '12.0') AND sm.nama_semester = 'Genap' THEN 'F'\n"
                .'                            ELSE NULL END',
        );

        $this->replaceRoutineText(
            'public.sp_finalisasi_rapor(bigint,bigint,bigint)',
            "/fase = CASE WHEN t\\.nama_tingkat IN \\('X', '10', '10\\.0'\\) THEN 'E' ELSE 'F' END,/",
            "fase = CASE\n"
                ."                        WHEN t.nama_tingkat IN ('X', '10', '10.0') AND v_semester.nama_semester = 'Ganjil' THEN 'A'\n"
                ."                        WHEN t.nama_tingkat IN ('X', '10', '10.0') AND v_semester.nama_semester = 'Genap' THEN 'B'\n"
                ."                        WHEN t.nama_tingkat IN ('XI', '11', '11.0') AND v_semester.nama_semester = 'Ganjil' THEN 'C'\n"
                ."                        WHEN t.nama_tingkat IN ('XI', '11', '11.0') AND v_semester.nama_semester = 'Genap' THEN 'D'\n"
                ."                        WHEN t.nama_tingkat IN ('XII', '12', '12.0') AND v_semester.nama_semester = 'Ganjil' THEN 'E'\n"
                ."                        WHEN t.nama_tingkat IN ('XII', '12', '12.0') AND v_semester.nama_semester = 'Genap' THEN 'F'\n"
                ."                        ELSE NULL\n"
                ."                    END,",
        );
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Perubahan periode dan fase mempertahankan arsip serta snapshot rapor; rollback otomatis tidak aman.'
        );
    }

    private function replaceRoutineText(string $signature, string $pattern, string $replacement): void
    {
        $definition = DB::selectOne(
            'SELECT pg_get_functiondef(?::regprocedure) AS definition',
            [$signature],
        )?->definition;

        if (! is_string($definition)) {
            throw new RuntimeException("Routine {$signature} tidak ditemukan.");
        }

        $updated = preg_replace($pattern, $replacement, $definition, -1, $count);
        if (! is_string($updated) || $count !== 1) {
            throw new RuntimeException("Definisi {$signature} tidak sesuai dengan yang diharapkan.");
        }

        DB::unprepared($updated);
    }
};
