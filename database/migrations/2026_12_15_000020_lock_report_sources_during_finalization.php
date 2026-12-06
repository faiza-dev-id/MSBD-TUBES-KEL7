<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.fn_kunci_sumber_rapor()
            RETURNS trigger
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
            DECLARE
                v_id_rapor bigint;
                v_id_keanggotaan bigint;
                v_id_periode bigint;
                v_id_siswa bigint;
                v_id_semester bigint;
            BEGIN
                IF TG_TABLE_NAME = 'detail_rapor' THEN
                    IF TG_OP = 'UPDATE' THEN
                        PERFORM r.id_rapor
                        FROM public.rapor AS r
                        WHERE r.id_rapor IN (OLD.id_rapor, NEW.id_rapor)
                        ORDER BY r.id_rapor
                        FOR SHARE OF r;

                        IF EXISTS (
                            SELECT 1 FROM public.rapor AS r
                            WHERE r.id_rapor = OLD.id_rapor AND r.status <> 'draf'
                        ) THEN
                            RAISE EXCEPTION 'Data sumber rapor yang sudah difinalisasi tidak dapat diubah; ajukan buka kembali kepada PKS Kurikulum.';
                        END IF;
                    ELSE
                        v_id_rapor := CASE WHEN TG_OP = 'DELETE' THEN OLD.id_rapor ELSE NEW.id_rapor END;
                        PERFORM r.id_rapor
                        FROM public.rapor AS r
                        WHERE r.id_rapor = v_id_rapor
                        FOR SHARE OF r;
                    END IF;
                ELSIF TG_TABLE_NAME IN ('penilaian_mapel', 'penilaian_kepribadian') THEN
                    IF TG_OP = 'UPDATE' THEN
                        PERFORM r.id_rapor
                        FROM public.rapor AS r
                        WHERE (
                            r.id_keanggotaan = OLD.id_keanggotaan
                            AND r.id_periode_penilaian = OLD.id_periode_penilaian
                        ) OR (
                            r.id_keanggotaan = NEW.id_keanggotaan
                            AND r.id_periode_penilaian = NEW.id_periode_penilaian
                        )
                        ORDER BY r.id_rapor
                        FOR SHARE OF r;

                        IF EXISTS (
                            SELECT 1 FROM public.rapor AS r
                            WHERE r.id_keanggotaan = OLD.id_keanggotaan
                              AND r.id_periode_penilaian = OLD.id_periode_penilaian
                              AND r.status <> 'draf'
                        ) THEN
                            RAISE EXCEPTION 'Data sumber rapor yang sudah difinalisasi tidak dapat diubah; ajukan buka kembali kepada PKS Kurikulum.';
                        END IF;
                    ELSE
                        v_id_keanggotaan := CASE WHEN TG_OP = 'DELETE' THEN OLD.id_keanggotaan ELSE NEW.id_keanggotaan END;
                        v_id_periode := CASE WHEN TG_OP = 'DELETE' THEN OLD.id_periode_penilaian ELSE NEW.id_periode_penilaian END;
                        PERFORM r.id_rapor
                        FROM public.rapor AS r
                        WHERE r.id_keanggotaan = v_id_keanggotaan
                          AND r.id_periode_penilaian = v_id_periode
                        FOR SHARE OF r;
                    END IF;
                ELSIF TG_TABLE_NAME = 'nilai_ekskul' THEN
                    IF TG_OP = 'UPDATE' THEN
                        PERFORM r.id_rapor
                        FROM public.rapor AS r
                        JOIN public.keanggotaan_kelas AS kk ON kk.id_keanggotaan = r.id_keanggotaan
                        WHERE (
                            kk.id_siswa = OLD.id_siswa AND r.id_semester = OLD.id_semester
                        ) OR (
                            kk.id_siswa = NEW.id_siswa AND r.id_semester = NEW.id_semester
                        )
                        ORDER BY r.id_rapor
                        FOR SHARE OF r;

                        IF EXISTS (
                            SELECT 1
                            FROM public.rapor AS r
                            JOIN public.keanggotaan_kelas AS kk ON kk.id_keanggotaan = r.id_keanggotaan
                            WHERE kk.id_siswa = OLD.id_siswa
                              AND r.id_semester = OLD.id_semester
                              AND r.status <> 'draf'
                        ) THEN
                            RAISE EXCEPTION 'Data sumber rapor yang sudah difinalisasi tidak dapat diubah; ajukan buka kembali kepada PKS Kurikulum.';
                        END IF;
                    ELSE
                        v_id_siswa := CASE WHEN TG_OP = 'DELETE' THEN OLD.id_siswa ELSE NEW.id_siswa END;
                        v_id_semester := CASE WHEN TG_OP = 'DELETE' THEN OLD.id_semester ELSE NEW.id_semester END;
                        PERFORM r.id_rapor
                        FROM public.rapor AS r
                        JOIN public.keanggotaan_kelas AS kk ON kk.id_keanggotaan = r.id_keanggotaan
                        WHERE kk.id_siswa = v_id_siswa
                          AND r.id_semester = v_id_semester
                        FOR SHARE OF r;
                    END IF;
                END IF;

                IF TG_OP = 'DELETE' THEN
                    RETURN OLD;
                END IF;
                RETURN NEW;
            END;
            $function$;

            ALTER FUNCTION public.fn_kunci_sumber_rapor() OWNER TO app_owner;
            REVOKE ALL ON FUNCTION public.fn_kunci_sumber_rapor() FROM PUBLIC;

            -- PostgreSQL menjalankan trigger BEFORE menurut nama; kunci harus didapat sebelum validasi P6.
            CREATE TRIGGER trg_00_kunci_sumber_rapor_detail_p9
                BEFORE INSERT OR UPDATE OR DELETE ON public.detail_rapor
                FOR EACH ROW EXECUTE FUNCTION public.fn_kunci_sumber_rapor();
            CREATE TRIGGER trg_00_kunci_sumber_rapor_mapel_p9
                BEFORE INSERT OR UPDATE OR DELETE ON public.penilaian_mapel
                FOR EACH ROW EXECUTE FUNCTION public.fn_kunci_sumber_rapor();
            CREATE TRIGGER trg_00_kunci_sumber_rapor_kepribadian_p9
                BEFORE INSERT OR UPDATE OR DELETE ON public.penilaian_kepribadian
                FOR EACH ROW EXECUTE FUNCTION public.fn_kunci_sumber_rapor();
            CREATE TRIGGER trg_00_kunci_sumber_rapor_ekskul_p9
                BEFORE INSERT OR UPDATE OR DELETE ON public.nilai_ekskul
                FOR EACH ROW EXECUTE FUNCTION public.fn_kunci_sumber_rapor();
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP TRIGGER IF EXISTS trg_00_kunci_sumber_rapor_detail_p9 ON public.detail_rapor;
            DROP TRIGGER IF EXISTS trg_00_kunci_sumber_rapor_mapel_p9 ON public.penilaian_mapel;
            DROP TRIGGER IF EXISTS trg_00_kunci_sumber_rapor_kepribadian_p9 ON public.penilaian_kepribadian;
            DROP TRIGGER IF EXISTS trg_00_kunci_sumber_rapor_ekskul_p9 ON public.nilai_ekskul;
            DROP FUNCTION IF EXISTS public.fn_kunci_sumber_rapor();
            SQL);
    }
};
