<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE public.status_kehadiran ADD COLUMN dihitung_hadir boolean NOT NULL DEFAULT false');
        DB::unprepared(<<<'SQL'
            INSERT INTO public.status_kehadiran (kode, nama_status, dihitung_hadir)
            VALUES ('T', 'Terlambat', true)
            ON CONFLICT (kode) DO UPDATE
            SET nama_status = EXCLUDED.nama_status,
                dihitung_hadir = EXCLUDED.dihitung_hadir;

            UPDATE public.status_kehadiran
            SET dihitung_hadir = (kode IN ('H', 'T'));

            ALTER TABLE public.status_kehadiran
                ADD CONSTRAINT status_kehadiran_dihitung_hadir_ck
                CHECK (dihitung_hadir = (kode IN ('H', 'T')));
            SQL);

        DB::statement('ALTER TABLE public.detail_absensi ADD COLUMN waktu_tiba time NULL');
        DB::statement('ALTER TABLE public.detail_absensi ADD COLUMN tanggal date NULL');
        DB::statement(<<<'SQL'
            UPDATE public.detail_absensi AS da
            SET tanggal = sa.tanggal
            FROM public.sesi_absensi AS sa
            WHERE sa.id_sesi = da.id_sesi
              AND da.tanggal IS NULL
            SQL);
        DB::statement('ALTER TABLE public.detail_absensi ALTER COLUMN tanggal SET NOT NULL');
        DB::statement('CREATE INDEX detail_absensi_siswa_tanggal_p4_idx ON public.detail_absensi (id_siswa, tanggal)');
        DB::statement(<<<'SQL'
            ALTER TABLE public.sesi_absensi
                ADD CONSTRAINT sesi_absensi_status_p4_ck
                CHECK (status_sesi IN ('dibuka', 'selesai'))
            SQL);

        DB::unprepared(<<<'SQL'
            CREATE TABLE public.izin_hari_penuh (
                id_izin bigserial PRIMARY KEY,
                id_siswa bigint NOT NULL REFERENCES public.siswa (id_siswa) ON DELETE RESTRICT,
                tanggal date NOT NULL,
                status character varying(1) NOT NULL CHECK (status IN ('S', 'I')),
                keterangan text NOT NULL CHECK (length(btrim(keterangan)) > 0),
                id_pencatat bigint NOT NULL REFERENCES public.guru (id_guru) ON DELETE RESTRICT,
                CONSTRAINT izin_hari_penuh_siswa_tanggal_uq UNIQUE (id_siswa, tanggal)
            );

            CREATE INDEX izin_hari_penuh_tanggal_p4_idx
                ON public.izin_hari_penuh (tanggal, id_siswa);
            SQL);

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.fn_guru_memiliki_jadwal(p_id_jadwal bigint, p_id_pengguna bigint)
            RETURNS boolean
            LANGUAGE sql
            STABLE
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
                SELECT EXISTS (
                    SELECT 1
                    FROM public.jadwal_pelajaran AS j
                    JOIN public.mata_pelajaran AS m
                      ON m.id_mata_pelajaran = j.id_mata_pelajaran
                    WHERE j.id_jadwal = p_id_jadwal
                      AND j.id_guru = public.fn_id_guru_pengguna(p_id_pengguna)
                      AND m.jenis = 'akademik'
                )
            $function$;

            DROP POLICY sesi_absensi_guru_mapel_all ON public.sesi_absensi;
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

            CREATE OR REPLACE FUNCTION public.fn_wali_memiliki_izin(
                p_id_siswa bigint,
                p_id_pengguna bigint,
                p_tanggal date
            )
            RETURNS boolean
            LANGUAGE sql
            STABLE
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
                SELECT EXISTS (
                    SELECT 1
                    FROM public.guru AS g
                    JOIN public.penugasan_wali_kelas AS pw
                      ON pw.id_guru = g.id_guru
                    JOIN public.keanggotaan_kelas AS kk
                      ON kk.id_kelas = pw.id_kelas
                     AND kk.id_semester = pw.id_semester
                    WHERE g.id_pengguna = p_id_pengguna
                      AND g.is_aktif
                      AND kk.id_siswa = p_id_siswa
                      AND kk.status = 'aktif'
                      AND (kk.tanggal_mulai IS NULL OR kk.tanggal_mulai <= p_tanggal)
                      AND (kk.tanggal_selesai IS NULL OR kk.tanggal_selesai >= p_tanggal)
                )
            $function$;

            ALTER TABLE public.izin_hari_penuh ENABLE ROW LEVEL SECURITY;

            CREATE POLICY izin_hari_penuh_wali_all
                ON public.izin_hari_penuh
                FOR ALL TO role_wali_kelas
                USING (
                    public.app_user_id() IS NOT NULL
                    AND public.fn_wali_memiliki_izin(id_siswa, public.app_user_id(), tanggal)
                )
                WITH CHECK (
                    public.app_user_id() IS NOT NULL
                    AND id_pencatat = public.fn_id_guru_pengguna(public.app_user_id())
                    AND public.fn_wali_memiliki_izin(id_siswa, public.app_user_id(), tanggal)
                );

            CREATE POLICY izin_hari_penuh_pks_select
                ON public.izin_hari_penuh
                FOR SELECT TO role_pks_kesiswaan
                USING (public.app_user_id() IS NOT NULL);

            CREATE POLICY izin_hari_penuh_siswa_select
                ON public.izin_hari_penuh
                FOR SELECT TO role_siswa
                USING (
                    public.app_user_id() IS NOT NULL
                    AND id_siswa = public.fn_id_siswa_pengguna(public.app_user_id())
                );

            CREATE POLICY izin_hari_penuh_guru_select
                ON public.izin_hari_penuh
                FOR SELECT TO role_guru_mapel
                USING (
                    public.app_user_id() IS NOT NULL
                    AND EXISTS (
                        SELECT 1
                        FROM public.keanggotaan_kelas AS kk
                        JOIN public.jadwal_pelajaran AS j
                          ON j.id_kelas = kk.id_kelas
                         AND j.id_semester = kk.id_semester
                         AND j.id_guru = public.fn_id_guru_pengguna(public.app_user_id())
                         AND j.hari = EXTRACT(ISODOW FROM izin_hari_penuh.tanggal)::integer
                        JOIN public.mata_pelajaran AS m
                          ON m.id_mata_pelajaran = j.id_mata_pelajaran
                         AND m.jenis = 'akademik'
                        WHERE kk.id_siswa = izin_hari_penuh.id_siswa
                          AND kk.status = 'aktif'
                          AND (kk.tanggal_mulai IS NULL OR kk.tanggal_mulai <= izin_hari_penuh.tanggal)
                          AND (kk.tanggal_selesai IS NULL OR kk.tanggal_selesai >= izin_hari_penuh.tanggal)
                    )
                );
            SQL);

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.fn_absensi_validasi_sesi()
            RETURNS trigger
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
            DECLARE
                v_jadwal public.jadwal_pelajaran%ROWTYPE;
                v_batas integer := COALESCE(
                    NULLIF(current_setting('app.absensi_batas_edit_hari', true), ''),
                    '7'
                )::integer;
            BEGIN
                IF NEW.id_jadwal IS NULL THEN
                    RAISE EXCEPTION 'Sesi absensi harus terhubung ke slot jadwal';
                END IF;

                IF NEW.tanggal > CURRENT_DATE THEN
                    RAISE EXCEPTION 'Absensi tidak dapat dicatat untuk tanggal mendatang';
                END IF;

                SELECT j.*
                INTO v_jadwal
                FROM public.jadwal_pelajaran AS j
                JOIN public.mata_pelajaran AS m
                  ON m.id_mata_pelajaran = j.id_mata_pelajaran
                WHERE j.id_jadwal = NEW.id_jadwal
                  AND m.jenis = 'akademik';

                IF NOT FOUND THEN
                    RAISE EXCEPTION 'Hanya jadwal akademik yang memiliki sesi absensi';
                END IF;

                IF NEW.id_kelas <> v_jadwal.id_kelas
                   OR NEW.id_semester <> v_jadwal.id_semester
                   OR NEW.id_guru_pencatat <> v_jadwal.id_guru
                   OR EXTRACT(ISODOW FROM NEW.tanggal)::integer <> v_jadwal.hari
                   OR NOT public.fn_hari_efektif(NEW.tanggal) THEN
                    RAISE EXCEPTION 'Sesi absensi tidak sesuai dengan jadwal akademik';
                END IF;

                IF v_batas < 0 THEN
                    RAISE EXCEPTION 'Batas edit absensi tidak boleh negatif';
                END IF;

                IF public.app_user_id() IS NOT NULL THEN
                    IF public.app_role_aktif() = 'guru_mapel'
                       AND public.fn_guru_memiliki_jadwal(NEW.id_jadwal, public.app_user_id()) IS NOT TRUE THEN
                        RAISE EXCEPTION 'Guru hanya dapat mengisi jadwal miliknya';
                    END IF;

                    IF NEW.tanggal < CURRENT_DATE - v_batas
                       AND COALESCE(public.app_role_aktif(), '') NOT IN ('wali_kelas', 'pks_kesiswaan') THEN
                        RAISE EXCEPTION 'Batas waktu edit absensi telah lewat';
                    END IF;
                END IF;

                IF NEW.status_sesi NOT IN ('dibuka', 'selesai') THEN
                    RAISE EXCEPTION 'Status sesi absensi tidak valid';
                END IF;

                RETURN NEW;
            END
            $function$;

            CREATE TRIGGER trg_absensi_validasi_sesi
                BEFORE INSERT OR UPDATE ON public.sesi_absensi
                FOR EACH ROW EXECUTE FUNCTION public.fn_absensi_validasi_sesi();

            CREATE OR REPLACE FUNCTION public.fn_absensi_validasi_detail()
            RETURNS trigger
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
            DECLARE
                v_tanggal date;
                v_kelas bigint;
                v_semester bigint;
                v_kode text;
                v_batas integer := COALESCE(
                    NULLIF(current_setting('app.absensi_batas_edit_hari', true), ''),
                    '7'
                )::integer;
            BEGIN
                SELECT sa.tanggal, sa.id_kelas, sa.id_semester
                INTO v_tanggal, v_kelas, v_semester
                FROM public.sesi_absensi AS sa
                WHERE sa.id_sesi = NEW.id_sesi;

                IF NOT FOUND THEN
                    RAISE EXCEPTION 'Sesi absensi tidak ditemukan';
                END IF;

                NEW.tanggal := v_tanggal;

                IF NOT EXISTS (
                    SELECT 1
                    FROM public.keanggotaan_kelas AS kk
                    WHERE kk.id_siswa = NEW.id_siswa
                      AND kk.id_kelas = v_kelas
                      AND kk.id_semester = v_semester
                      AND kk.status = 'aktif'
                      AND (kk.tanggal_mulai IS NULL OR kk.tanggal_mulai <= v_tanggal)
                      AND (kk.tanggal_selesai IS NULL OR kk.tanggal_selesai >= v_tanggal)
                ) THEN
                    RAISE EXCEPTION 'Siswa bukan anggota aktif kelas pada sesi absensi ini';
                END IF;

                SELECT sh.kode INTO v_kode
                FROM public.status_kehadiran AS sh
                WHERE sh.id_status_hadir = NEW.id_status_hadir;

                IF NOT FOUND THEN
                    RAISE EXCEPTION 'Status kehadiran tidak ditemukan';
                END IF;

                IF v_kode = 'T' AND NEW.waktu_tiba IS NULL THEN
                    RAISE EXCEPTION 'Waktu tiba wajib diisi untuk status terlambat';
                ELSIF v_kode <> 'T' AND NEW.waktu_tiba IS NOT NULL THEN
                    RAISE EXCEPTION 'Waktu tiba hanya boleh diisi untuk status terlambat';
                END IF;

                IF TG_OP = 'UPDATE'
                   AND v_tanggal < CURRENT_DATE - v_batas
                   AND (
                       NEW.id_status_hadir IS DISTINCT FROM OLD.id_status_hadir
                       OR NEW.waktu_tiba IS DISTINCT FROM OLD.waktu_tiba
                       OR NEW.keterangan IS DISTINCT FROM OLD.keterangan
                   ) THEN
                    IF COALESCE(public.app_role_aktif(), '') NOT IN ('wali_kelas', 'pks_kesiswaan')
                       OR NULLIF(btrim(NEW.keterangan), '') IS NULL THEN
                        RAISE EXCEPTION 'Koreksi absensi lewat batas waktu memerlukan kewenangan dan keterangan';
                    END IF;
                END IF;

                RETURN NEW;
            END
            $function$;

            CREATE TRIGGER trg_absensi_validasi_detail
                BEFORE INSERT OR UPDATE ON public.detail_absensi
                FOR EACH ROW EXECUTE FUNCTION public.fn_absensi_validasi_detail();

            CREATE OR REPLACE FUNCTION public.fn_absensi_validasi_izin()
            RETURNS trigger
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
            BEGIN
                IF NEW.tanggal > CURRENT_DATE THEN
                    RAISE EXCEPTION 'Izin/sakit tidak dapat dicatat untuk tanggal mendatang';
                END IF;

                IF NULLIF(btrim(NEW.keterangan), '') IS NULL THEN
                    RAISE EXCEPTION 'Keterangan izin/sakit wajib diisi';
                END IF;

                IF public.app_user_id() IS NOT NULL
                   AND public.app_role_aktif() = 'wali_kelas'
                   AND (
                       NEW.id_pencatat <> public.fn_id_guru_pengguna(public.app_user_id())
                       OR public.fn_wali_memiliki_izin(NEW.id_siswa, public.app_user_id(), NEW.tanggal) IS NOT TRUE
                   ) THEN
                    RAISE EXCEPTION 'Wali kelas hanya dapat mencatat izin siswa kelas perwaliannya';
                END IF;

                RETURN NEW;
            END
            $function$;

            CREATE TRIGGER trg_absensi_validasi_izin
                BEFORE INSERT OR UPDATE ON public.izin_hari_penuh
                FOR EACH ROW EXECUTE FUNCTION public.fn_absensi_validasi_izin();
            SQL);

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.fn_audit_absensi_trail()
            RETURNS trigger
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public, pg_temp
            AS $function$
            DECLARE
                v_id_data text;
                v_old jsonb;
                v_new jsonb;
            BEGIN
                IF TG_OP IN ('UPDATE', 'DELETE') THEN
                    v_old := to_jsonb(OLD);
                END IF;
                IF TG_OP IN ('INSERT', 'UPDATE') THEN
                    v_new := to_jsonb(NEW);
                END IF;

                v_id_data := CASE TG_TABLE_NAME
                    WHEN 'sesi_absensi' THEN COALESCE(v_new, v_old)->>'id_sesi'
                    WHEN 'detail_absensi' THEN COALESCE(v_new, v_old)->>'id_detail_absensi'
                    WHEN 'izin_hari_penuh' THEN COALESCE(v_new, v_old)->>'id_izin'
                    ELSE NULL
                END;

                INSERT INTO public.log_audit (
                    nama_tabel, operasi, id_data, nilai_lama, nilai_baru,
                    id_pengguna_pengubah, username_pengubah, waktu
                )
                VALUES (
                    TG_TABLE_NAME, TG_OP, v_id_data, v_old, v_new,
                    NULLIF(current_setting('app.user_id', true), '')::bigint,
                    NULLIF(current_setting('app.username', true), ''),
                    CURRENT_TIMESTAMP
                );

                IF TG_OP = 'DELETE' THEN
                    RETURN OLD;
                END IF;
                RETURN NEW;
            END
            $function$;

            CREATE TRIGGER audit_sesi_absensi_p4
                AFTER INSERT OR UPDATE OR DELETE ON public.sesi_absensi
                FOR EACH ROW EXECUTE FUNCTION public.fn_audit_absensi_trail();
            CREATE TRIGGER audit_detail_absensi_p4
                AFTER INSERT OR UPDATE OR DELETE ON public.detail_absensi
                FOR EACH ROW EXECUTE FUNCTION public.fn_audit_absensi_trail();
            CREATE TRIGGER audit_izin_hari_penuh_p4
                AFTER INSERT OR UPDATE OR DELETE ON public.izin_hari_penuh
                FOR EACH ROW EXECUTE FUNCTION public.fn_audit_absensi_trail();
            SQL);

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.fn_rekap_kehadiran(
                p_id_siswa bigint,
                p_dari date,
                p_sampai date
            )
            RETURNS TABLE(sakit integer, izin integer, alpa integer, terlambat integer)
            LANGUAGE sql
            STABLE
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
                WITH rentang AS (
                    SELECT d::date AS tanggal
                    FROM generate_series(p_dari::timestamp, p_sampai::timestamp, interval '1 day') AS d
                    WHERE p_dari IS NOT NULL
                      AND p_sampai IS NOT NULL
                      AND p_dari <= p_sampai
                      AND public.fn_hari_efektif(d::date)
                ),
                jadwal_harian AS (
                    SELECT r.tanggal, kk.id_kelas, j.id_semester, j.id_jadwal, j.jam_ke
                    FROM rentang AS r
                    JOIN public.keanggotaan_kelas AS kk
                      ON kk.id_siswa = p_id_siswa
                     AND kk.status = 'aktif'
                     AND (kk.tanggal_mulai IS NULL OR kk.tanggal_mulai <= r.tanggal)
                     AND (kk.tanggal_selesai IS NULL OR kk.tanggal_selesai >= r.tanggal)
                    JOIN public.semester AS sm
                      ON sm.id_semester = kk.id_semester
                     AND r.tanggal BETWEEN sm.tanggal_mulai AND COALESCE(sm.tanggal_selesai, p_sampai)
                    JOIN public.jadwal_pelajaran AS j
                      ON j.id_kelas = kk.id_kelas
                     AND j.id_semester = kk.id_semester
                     AND j.hari = EXTRACT(ISODOW FROM r.tanggal)::integer
                    JOIN public.mata_pelajaran AS m
                      ON m.id_mata_pelajaran = j.id_mata_pelajaran
                     AND m.jenis = 'akademik'
                    WHERE (
                        (
                            SESSION_USER = 'app_owner'
                            AND public.app_user_id() IS NULL
                        )
                        OR public.app_role_aktif() IN ('pks_kesiswaan', 'pks_kurikulum', 'kepsek')
                        OR (
                            public.app_role_aktif() = 'wali_kelas'
                            AND EXISTS (
                                SELECT 1
                                FROM public.penugasan_wali_kelas AS pw
                                WHERE pw.id_kelas = kk.id_kelas
                                  AND pw.id_semester = kk.id_semester
                                  AND pw.id_guru = public.fn_id_guru_pengguna(public.app_user_id())
                            )
                        )
                        OR (
                            public.app_role_aktif() = 'guru_mapel'
                            AND EXISTS (
                                SELECT 1
                                FROM public.jadwal_pelajaran AS own_j
                                JOIN public.mata_pelajaran AS own_m
                                  ON own_m.id_mata_pelajaran = own_j.id_mata_pelajaran
                                WHERE own_j.id_kelas = kk.id_kelas
                                  AND own_j.id_semester = kk.id_semester
                                  AND own_j.id_guru = public.fn_id_guru_pengguna(public.app_user_id())
                                  AND own_m.jenis = 'akademik'
                            )
                        )
                        OR (
                            public.app_role_aktif() = 'siswa'
                            AND kk.id_siswa = public.fn_id_siswa_pengguna(public.app_user_id())
                        )
                    )
                ),
                expected AS (
                    SELECT tanggal, COUNT(*)::integer AS jumlah
                    FROM jadwal_harian
                    GROUP BY tanggal
                ),
                catatan AS (
                    SELECT jh.tanggal, jh.id_jadwal, jh.jam_ke, sh.kode
                    FROM jadwal_harian AS jh
                    JOIN public.sesi_absensi AS sa
                      ON sa.id_jadwal = jh.id_jadwal
                     AND sa.tanggal = jh.tanggal
                     AND sa.status_sesi = 'selesai'
                    JOIN public.detail_absensi AS da
                      ON da.id_sesi = sa.id_sesi
                     AND da.id_siswa = p_id_siswa
                    JOIN public.status_kehadiran AS sh
                      ON sh.id_status_hadir = da.id_status_hadir
                ),
                sesi_pertama AS (
                    SELECT DISTINCT ON (jh.tanggal)
                           jh.tanggal, sa.id_sesi
                    FROM jadwal_harian AS jh
                    JOIN public.sesi_absensi AS sa
                      ON sa.id_jadwal = jh.id_jadwal
                     AND sa.tanggal = jh.tanggal
                    ORDER BY jh.tanggal, jh.jam_ke
                ),
                terlambat_harian AS (
                    SELECT sp.tanggal
                    FROM sesi_pertama AS sp
                    JOIN public.detail_absensi AS da
                      ON da.id_sesi = sp.id_sesi
                     AND da.id_siswa = p_id_siswa
                    JOIN public.status_kehadiran AS sh
                      ON sh.id_status_hadir = da.id_status_hadir
                    WHERE sh.kode = 'T'
                ),
                per_hari AS (
                    SELECT c.tanggal,
                           COUNT(*)::integer AS tercatat,
                           COUNT(*) FILTER (WHERE c.kode = 'S')::integer AS jumlah_sakit,
                           COUNT(*) FILTER (WHERE c.kode = 'I')::integer AS jumlah_izin,
                           COUNT(*) FILTER (WHERE c.kode = 'A')::integer AS jumlah_alpa,
                           COUNT(*) FILTER (WHERE c.kode IN ('H', 'T'))::integer AS jumlah_hadir
                    FROM catatan AS c
                    GROUP BY c.tanggal
                ),
                harian_lengkap AS (
                    SELECT e.tanggal,
                           h.jumlah_sakit,
                           h.jumlah_izin,
                           h.jumlah_alpa,
                           CASE
                               WHEN h.tercatat = e.jumlah
                                AND h.jumlah_hadir = 0
                                AND h.jumlah_sakit + h.jumlah_izin + h.jumlah_alpa = e.jumlah
                               THEN CASE
                                   WHEN h.jumlah_sakit >= h.jumlah_izin AND h.jumlah_sakit >= h.jumlah_alpa THEN 'S'
                                   WHEN h.jumlah_izin >= h.jumlah_alpa THEN 'I'
                                   ELSE 'A'
                               END
                               ELSE NULL
                           END AS status_harian
                    FROM expected AS e
                    LEFT JOIN per_hari AS h ON h.tanggal = e.tanggal
                )
                SELECT
                    COUNT(*) FILTER (WHERE status_harian = 'S')::integer AS sakit,
                    COUNT(*) FILTER (WHERE status_harian = 'I')::integer AS izin,
                    COUNT(*) FILTER (WHERE status_harian = 'A')::integer AS alpa,
                    (SELECT COUNT(*)::integer FROM terlambat_harian) AS terlambat
                FROM harian_lengkap
            $function$;

            CREATE OR REPLACE FUNCTION public.fn_persen_kehadiran(p_id_siswa bigint)
            RETURNS numeric
            LANGUAGE sql
            STABLE
            SET search_path = pg_catalog, public
            AS $function$
                WITH kehadiran AS (
                    SELECT COUNT(*) AS total,
                           COUNT(*) FILTER (WHERE sh.dihitung_hadir) AS hadir
                    FROM public.detail_absensi AS da
                    JOIN public.status_kehadiran AS sh
                      ON sh.id_status_hadir = da.id_status_hadir
                    WHERE da.id_siswa = p_id_siswa
                )
                SELECT CASE
                    WHEN total = 0 THEN 0
                    ELSE ROUND((hadir::numeric / total::numeric) * 100, 2)
                END
                FROM kehadiran
            $function$;

            CREATE OR REPLACE VIEW public.vw_rekap_absensi_siswa
                WITH (security_invoker = true)
            AS
            SELECT da.id_siswa,
                   da.tanggal,
                   COUNT(*) FILTER (WHERE sh.kode = 'H') AS hadir,
                   COUNT(*) FILTER (WHERE sh.kode = 'S') AS sakit,
                   COUNT(*) FILTER (WHERE sh.kode = 'I') AS izin,
                   COUNT(*) FILTER (WHERE sh.kode = 'A') AS alpa,
                   COUNT(*) FILTER (WHERE sh.kode = 'T') AS terlambat
            FROM public.detail_absensi AS da
            JOIN public.status_kehadiran AS sh
              ON sh.id_status_hadir = da.id_status_hadir
            GROUP BY da.id_siswa, da.tanggal;

            CREATE OR REPLACE VIEW public.vw_ringkasan_sesi_absensi
            AS
            SELECT sa.id_sesi, sa.id_kelas, k.nama_kelas, sa.id_semester,
                   j.id_mata_pelajaran, m.nama_mapel, j.id_guru, g.nama_guru,
                   sa.tanggal, j.jam_ke, sa.status_sesi,
                   COUNT(da.id_siswa) AS jumlah_siswa,
                   COUNT(*) FILTER (WHERE sh.kode = 'H') AS hadir,
                   COUNT(*) FILTER (WHERE sh.kode = 'S') AS sakit,
                   COUNT(*) FILTER (WHERE sh.kode = 'I') AS izin,
                   COUNT(*) FILTER (WHERE sh.kode = 'A') AS alpa,
                   COUNT(*) FILTER (WHERE sh.kode = 'T') AS terlambat,
                   GREATEST(
                       (SELECT COUNT(*) FROM public.keanggotaan_kelas AS kk
                        WHERE kk.id_kelas = sa.id_kelas
                          AND kk.id_semester = sa.id_semester
                          AND kk.status = 'aktif')
                       - COUNT(da.id_siswa),
                       0
                   ) AS belum_dicatat
            FROM public.sesi_absensi AS sa
            JOIN public.kelas AS k ON k.id_kelas = sa.id_kelas
            JOIN public.jadwal_pelajaran AS j ON j.id_jadwal = sa.id_jadwal
            JOIN public.mata_pelajaran AS m ON m.id_mata_pelajaran = j.id_mata_pelajaran
            JOIN public.guru AS g ON g.id_guru = j.id_guru
            LEFT JOIN public.detail_absensi AS da ON da.id_sesi = sa.id_sesi
            LEFT JOIN public.status_kehadiran AS sh ON sh.id_status_hadir = da.id_status_hadir
            WHERE public.app_user_id() IS NOT NULL
              AND (
                  public.app_role_aktif() IN ('pks_kesiswaan', 'pks_kurikulum', 'kepsek')
                  OR (
                      public.app_role_aktif() = 'wali_kelas'
                      AND EXISTS (
                          SELECT 1 FROM public.penugasan_wali_kelas AS pw
                          WHERE pw.id_kelas = sa.id_kelas
                            AND pw.id_semester = sa.id_semester
                            AND pw.id_guru = public.fn_id_guru_pengguna(public.app_user_id())
                      )
                  )
                  OR (
                      public.app_role_aktif() = 'guru_mapel'
                      AND j.id_guru = public.fn_id_guru_pengguna(public.app_user_id())
                  )
              )
            GROUP BY sa.id_sesi, sa.id_kelas, k.nama_kelas, sa.id_semester,
                     j.id_mata_pelajaran, m.nama_mapel, j.id_guru, g.nama_guru,
                     sa.tanggal, j.jam_ke, sa.status_sesi;

            CREATE OR REPLACE VIEW public.vw_anomali_absensi_harian
            AS
            SELECT DISTINCT later.id_siswa, s.nama_lengkap, later.tanggal,
                   earlier.jam_ke AS jam_hadir_atau_terlambat,
                   earlier.kode AS status_sebelumnya,
                   later.jam_ke AS jam_status_berikutnya,
                   later.kode AS status_berikutnya,
                   later.id_kelas
            FROM (
                SELECT da.id_siswa, sa.tanggal, sa.id_kelas, sa.id_semester, j.jam_ke, sh.kode
                FROM public.detail_absensi AS da
                JOIN public.sesi_absensi AS sa ON sa.id_sesi = da.id_sesi
                JOIN public.jadwal_pelajaran AS j ON j.id_jadwal = sa.id_jadwal
                JOIN public.mata_pelajaran AS m ON m.id_mata_pelajaran = j.id_mata_pelajaran
                JOIN public.status_kehadiran AS sh ON sh.id_status_hadir = da.id_status_hadir
                WHERE m.jenis = 'akademik' AND sh.kode IN ('S', 'I', 'A')
            ) AS later
            JOIN (
                SELECT da.id_siswa, sa.tanggal, sa.id_kelas, j.jam_ke, sh.kode
                FROM public.detail_absensi AS da
                JOIN public.sesi_absensi AS sa ON sa.id_sesi = da.id_sesi
                JOIN public.jadwal_pelajaran AS j ON j.id_jadwal = sa.id_jadwal
                JOIN public.mata_pelajaran AS m ON m.id_mata_pelajaran = j.id_mata_pelajaran
                JOIN public.status_kehadiran AS sh ON sh.id_status_hadir = da.id_status_hadir
                WHERE m.jenis = 'akademik' AND sh.kode IN ('H', 'T')
            ) AS earlier
              ON earlier.id_siswa = later.id_siswa
             AND earlier.tanggal = later.tanggal
             AND earlier.id_kelas = later.id_kelas
             AND earlier.jam_ke < later.jam_ke
            JOIN public.siswa AS s ON s.id_siswa = later.id_siswa
            WHERE public.app_user_id() IS NOT NULL
              AND (
                  public.app_role_aktif() IN ('pks_kesiswaan', 'pks_kurikulum', 'kepsek')
                  OR (
                      public.app_role_aktif() = 'wali_kelas'
                      AND EXISTS (
                          SELECT 1 FROM public.penugasan_wali_kelas AS pw
                          WHERE pw.id_kelas = later.id_kelas
                            AND pw.id_semester = later.id_semester
                            AND pw.id_guru = public.fn_id_guru_pengguna(public.app_user_id())
                      )
                  )
                  OR (
                      public.app_role_aktif() = 'guru_mapel'
                      AND EXISTS (
                          SELECT 1 FROM public.jadwal_pelajaran AS own_j
                          WHERE own_j.id_kelas = later.id_kelas
                            AND own_j.id_semester = later.id_semester
                            AND own_j.id_guru = public.fn_id_guru_pengguna(public.app_user_id())
                      )
                  )
              );

            CREATE OR REPLACE VIEW public.vw_sesi_belum_diabsen
            AS
            SELECT j.id_jadwal, j.id_kelas, k.nama_kelas, j.id_semester,
                   j.id_mata_pelajaran, m.nama_mapel, j.id_guru, g.nama_guru,
                   j.hari, j.jam_ke, j.jam_mulai, j.jam_selesai,
                   CURRENT_DATE AS tanggal
            FROM public.jadwal_pelajaran AS j
            JOIN public.kelas AS k ON k.id_kelas = j.id_kelas
            JOIN public.mata_pelajaran AS m ON m.id_mata_pelajaran = j.id_mata_pelajaran
            JOIN public.guru AS g ON g.id_guru = j.id_guru
            JOIN public.semester AS sm ON sm.id_semester = j.id_semester AND sm.is_aktif
            WHERE public.app_user_id() IS NOT NULL
              AND m.jenis = 'akademik'
              AND j.hari = EXTRACT(ISODOW FROM CURRENT_DATE)::integer
              AND public.fn_hari_efektif(CURRENT_DATE)
              AND j.jam_mulai <= LOCALTIME
              AND NOT EXISTS (
                  SELECT 1 FROM public.sesi_absensi AS sa
                  WHERE sa.id_jadwal = j.id_jadwal
                    AND sa.tanggal = CURRENT_DATE
                    AND sa.status_sesi = 'selesai'
              )
              AND (
                  (public.app_role_aktif() = 'guru_mapel'
                   AND j.id_guru = public.fn_id_guru_pengguna(public.app_user_id()))
                  OR public.app_role_aktif() IN ('pks_kesiswaan', 'pks_kurikulum', 'kepsek')
                  OR (
                      public.app_role_aktif() = 'wali_kelas'
                      AND EXISTS (
                          SELECT 1 FROM public.penugasan_wali_kelas AS pw
                          WHERE pw.id_kelas = j.id_kelas
                            AND pw.id_semester = j.id_semester
                            AND pw.id_guru = public.fn_id_guru_pengguna(public.app_user_id())
                      )
                  )
              );

            CREATE OR REPLACE VIEW public.vw_rekap_kehadiran_siswa
            AS
            SELECT kk.id_siswa, kk.id_kelas, kk.id_semester,
                   COALESCE(r.sakit, 0) AS sakit,
                   COALESCE(r.izin, 0) AS izin,
                   COALESCE(r.alpa, 0) AS alpa,
                   COALESCE(r.terlambat, 0) AS terlambat
            FROM public.keanggotaan_kelas AS kk
            JOIN public.semester AS sm ON sm.id_semester = kk.id_semester
            CROSS JOIN LATERAL public.fn_rekap_kehadiran(
                kk.id_siswa, sm.tanggal_mulai, COALESCE(sm.tanggal_selesai, CURRENT_DATE)
            ) AS r
            WHERE kk.status = 'aktif'
              AND public.app_user_id() IS NOT NULL
              AND (
                  public.app_role_aktif() IN ('pks_kesiswaan', 'pks_kurikulum', 'kepsek')
                  OR (
                      public.app_role_aktif() = 'wali_kelas'
                      AND EXISTS (
                          SELECT 1 FROM public.penugasan_wali_kelas AS pw
                          WHERE pw.id_kelas = kk.id_kelas
                            AND pw.id_semester = kk.id_semester
                            AND pw.id_guru = public.fn_id_guru_pengguna(public.app_user_id())
                      )
                  )
                  OR (
                      public.app_role_aktif() = 'guru_mapel'
                      AND EXISTS (
                          SELECT 1 FROM public.jadwal_pelajaran AS own_j
                          JOIN public.mata_pelajaran AS own_m
                            ON own_m.id_mata_pelajaran = own_j.id_mata_pelajaran
                          WHERE own_j.id_kelas = kk.id_kelas
                            AND own_j.id_semester = kk.id_semester
                            AND own_j.id_guru = public.fn_id_guru_pengguna(public.app_user_id())
                            AND own_m.jenis = 'akademik'
                      )
                  )
              );
            SQL);

        DB::unprepared(<<<'SQL'
            CREATE MATERIALIZED VIEW public.mv_rekap_kehadiran_harian AS
            SELECT d.id_siswa, d.tanggal, r.sakit, r.izin, r.alpa, r.terlambat
            FROM (
                SELECT DISTINCT id_siswa, tanggal
                FROM public.detail_absensi
            ) AS d
            CROSS JOIN LATERAL public.fn_rekap_kehadiran(d.id_siswa, d.tanggal, d.tanggal) AS r
            WITH DATA;

            CREATE UNIQUE INDEX mv_rekap_kehadiran_harian_siswa_tanggal_uq
                ON public.mv_rekap_kehadiran_harian (id_siswa, tanggal);
            SQL);

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.sp_koreksi_absensi(
                p_id_detail bigint,
                p_kode_status character varying,
                p_waktu_tiba time,
                p_keterangan text
            )
            RETURNS void
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
            DECLARE
                v_id_status bigint;
            BEGIN
                IF public.app_user_id() IS NULL
                   OR COALESCE(public.app_role_aktif(), '') <> 'pks_kesiswaan'
                   OR NULLIF(btrim(p_keterangan), '') IS NULL THEN
                    RAISE EXCEPTION 'Koreksi absensi memerlukan PKS Kesiswaan, konteks pengguna, dan alasan';
                END IF;

                SELECT id_status_hadir INTO v_id_status
                FROM public.status_kehadiran
                WHERE kode = p_kode_status;

                IF v_id_status IS NULL THEN
                    RAISE EXCEPTION 'Status kehadiran tidak dikenal';
                END IF;

                UPDATE public.detail_absensi
                SET id_status_hadir = v_id_status,
                    waktu_tiba = p_waktu_tiba,
                    keterangan = p_keterangan,
                    waktu_dicatat = CURRENT_TIMESTAMP
                WHERE id_detail_absensi = p_id_detail;

                IF NOT FOUND THEN
                    RAISE EXCEPTION 'Detail absensi tidak ditemukan';
                END IF;
            END
            $function$;

            CREATE OR REPLACE FUNCTION public.sp_simpan_detail_absensi(
                p_id_sesi bigint,
                p_id_siswa bigint,
                p_kode_status character varying,
                p_waktu_tiba time,
                p_keterangan text
            )
            RETURNS void
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
            DECLARE
                v_id_status bigint;
                v_id_pengguna bigint := public.app_user_id();
                v_role text := public.app_role_aktif();
            BEGIN
                IF v_id_pengguna IS NULL THEN
                    RAISE EXCEPTION 'Penyimpanan absensi memerlukan konteks pengguna';
                END IF;

                IF v_role = 'guru_mapel' THEN
                    IF public.fn_guru_memiliki_sesi(p_id_sesi, v_id_pengguna) IS NOT TRUE THEN
                        RAISE EXCEPTION 'Guru hanya dapat mengisi jadwal miliknya';
                    END IF;
                ELSIF v_role = 'wali_kelas' THEN
                    IF public.fn_wali_memiliki_sesi(p_id_sesi, v_id_pengguna) IS NOT TRUE THEN
                        RAISE EXCEPTION 'Wali kelas hanya dapat mengubah absensi kelas perwaliannya';
                    END IF;
                ELSE
                    RAISE EXCEPTION 'Role tidak berwenang menyimpan detail absensi';
                END IF;

                SELECT id_status_hadir INTO v_id_status
                FROM public.status_kehadiran
                WHERE kode = p_kode_status;

                IF v_id_status IS NULL THEN
                    RAISE EXCEPTION 'Status kehadiran tidak dikenal';
                END IF;

                INSERT INTO public.detail_absensi (
                    id_sesi, id_siswa, id_status_hadir, waktu_tiba, keterangan, waktu_dicatat
                )
                VALUES (
                    p_id_sesi, p_id_siswa, v_id_status, p_waktu_tiba, p_keterangan, CURRENT_TIMESTAMP
                )
                ON CONFLICT (id_sesi, id_siswa)
                DO UPDATE SET
                    id_status_hadir = EXCLUDED.id_status_hadir,
                    waktu_tiba = EXCLUDED.waktu_tiba,
                    keterangan = EXCLUDED.keterangan,
                    waktu_dicatat = EXCLUDED.waktu_dicatat;
            END
            $function$;

            REVOKE ALL ON FUNCTION public.sp_koreksi_absensi(bigint, character varying, time, text) FROM PUBLIC;
            REVOKE ALL ON FUNCTION public.sp_simpan_detail_absensi(bigint, bigint, character varying, time, text) FROM PUBLIC;
            REVOKE ALL ON FUNCTION public.fn_rekap_kehadiran(bigint, date, date) FROM PUBLIC;
            REVOKE ALL ON FUNCTION public.fn_guru_memiliki_jadwal(bigint, bigint) FROM PUBLIC;
            REVOKE ALL ON FUNCTION public.fn_wali_memiliki_izin(bigint, bigint, date) FROM PUBLIC;
            REVOKE ALL ON FUNCTION public.fn_absensi_validasi_sesi() FROM PUBLIC;
            REVOKE ALL ON FUNCTION public.fn_absensi_validasi_detail() FROM PUBLIC;
            REVOKE ALL ON FUNCTION public.fn_absensi_validasi_izin() FROM PUBLIC;
            REVOKE ALL ON FUNCTION public.fn_audit_absensi_trail() FROM PUBLIC;
            GRANT EXECUTE ON FUNCTION public.sp_koreksi_absensi(bigint, character varying, time, text) TO role_pks_kesiswaan;
            GRANT EXECUTE ON FUNCTION public.sp_simpan_detail_absensi(bigint, bigint, character varying, time, text)
                TO role_guru_mapel, role_wali_kelas;
            GRANT EXECUTE ON FUNCTION public.fn_rekap_kehadiran(bigint, date, date)
                TO role_guru_mapel, role_wali_kelas, role_pks_kesiswaan, role_pks_kurikulum, role_kepsek, role_siswa;
            GRANT EXECUTE ON FUNCTION public.fn_guru_memiliki_jadwal(bigint, bigint)
                TO role_guru_mapel, role_wali_kelas, role_pks_kesiswaan;
            GRANT EXECUTE ON FUNCTION public.fn_wali_memiliki_izin(bigint, bigint, date)
                TO role_wali_kelas;
            SQL);

        DB::unprepared(<<<'SQL'
            GRANT SELECT ON public.status_kehadiran
                TO role_guru_mapel, role_pks_kesiswaan, role_pks_kurikulum, role_kepsek, role_siswa, role_wali_kelas;
            GRANT SELECT (tanggal) ON public.detail_absensi TO role_siswa;
            REVOKE INSERT, UPDATE, DELETE ON public.detail_absensi FROM role_guru_mapel, role_wali_kelas;
            GRANT SELECT, INSERT, UPDATE, DELETE ON public.izin_hari_penuh TO role_wali_kelas;
            GRANT SELECT ON public.izin_hari_penuh TO role_guru_mapel, role_pks_kesiswaan, role_siswa;
            GRANT USAGE, SELECT ON SEQUENCE public.izin_hari_penuh_id_izin_seq TO role_wali_kelas;

            GRANT SELECT ON public.vw_rekap_absensi_siswa
                TO role_guru_mapel, role_wali_kelas, role_pks_kesiswaan, role_pks_kurikulum, role_kepsek, role_siswa;
            GRANT SELECT ON public.vw_ringkasan_sesi_absensi, public.vw_anomali_absensi_harian,
                public.vw_sesi_belum_diabsen, public.vw_rekap_kehadiran_siswa
                TO role_guru_mapel, role_wali_kelas, role_pks_kesiswaan, role_pks_kurikulum, role_kepsek;

            GRANT SELECT ON public.guru, public.penugasan_wali_kelas, public.keanggotaan_kelas,
                public.semester, public.jadwal_pelajaran, public.mata_pelajaran
                TO app_owner;
            GRANT SELECT, INSERT, UPDATE ON public.detail_absensi TO app_owner;
            GRANT SELECT ON public.status_kehadiran TO app_owner;
            GRANT UPDATE (id_status_hadir) ON public.status_kehadiran TO app_owner;

            ALTER TABLE public.status_kehadiran OWNER TO app_owner;
            ALTER TABLE public.sesi_absensi OWNER TO app_owner;
            ALTER TABLE public.detail_absensi OWNER TO app_owner;
            ALTER TABLE public.izin_hari_penuh OWNER TO app_owner;
            ALTER SEQUENCE public.izin_hari_penuh_id_izin_seq OWNER TO app_owner;
            ALTER MATERIALIZED VIEW public.mv_rekap_kehadiran_harian OWNER TO app_owner;

            ALTER VIEW public.vw_rekap_absensi_siswa OWNER TO app_owner;
            ALTER VIEW public.vw_ringkasan_sesi_absensi OWNER TO app_owner;
            ALTER VIEW public.vw_anomali_absensi_harian OWNER TO app_owner;
            ALTER VIEW public.vw_sesi_belum_diabsen OWNER TO app_owner;
            ALTER VIEW public.vw_rekap_kehadiran_siswa OWNER TO app_owner;

            ALTER FUNCTION public.fn_guru_memiliki_jadwal(bigint, bigint) OWNER TO app_owner;
            ALTER FUNCTION public.fn_wali_memiliki_izin(bigint, bigint, date) OWNER TO app_owner;
            ALTER FUNCTION public.fn_absensi_validasi_sesi() OWNER TO app_owner;
            ALTER FUNCTION public.fn_absensi_validasi_detail() OWNER TO app_owner;
            ALTER FUNCTION public.fn_absensi_validasi_izin() OWNER TO app_owner;
            ALTER FUNCTION public.fn_audit_absensi_trail() OWNER TO app_owner;
            ALTER FUNCTION public.fn_rekap_kehadiran(bigint, date, date) OWNER TO app_owner;
            ALTER FUNCTION public.fn_persen_kehadiran(bigint) OWNER TO app_owner;
            ALTER FUNCTION public.sp_koreksi_absensi(bigint, character varying, time, text) OWNER TO app_owner;
            ALTER FUNCTION public.sp_simpan_detail_absensi(bigint, bigint, character varying, time, text) OWNER TO app_owner;
            SQL);
    }

    public function down(): void
    {
        throw new RuntimeException('Migration P4 bersifat forward-only untuk menjaga data absensi.');
    }
};
