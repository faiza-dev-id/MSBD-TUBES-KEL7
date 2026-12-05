<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Fitur kartu, pengumuman, dan legger hanya dapat dipasang pada PostgreSQL.');
        }

        DB::unprepared(<<<'SQL'
            CREATE TABLE public.kartu_pelajar (
                id_kartu bigserial PRIMARY KEY,
                id_siswa bigint NOT NULL REFERENCES public.siswa (id_siswa) ON DELETE RESTRICT,
                nomor_kartu varchar(32) NOT NULL UNIQUE,
                tahun_terbit integer NOT NULL CHECK (tahun_terbit BETWEEN 2000 AND 9999),
                berlaku_sampai date,
                status varchar(12) NOT NULL DEFAULT 'antrean'
                    CHECK (status IN ('antrean', 'tercetak', 'aktif', 'hilang', 'dicabut')),
                kode_verifikasi varchar(32) NOT NULL UNIQUE DEFAULT public.fn_kode_verifikasi(),
                jumlah_cetak integer NOT NULL DEFAULT 0 CHECK (jumlah_cetak >= 0),
                alasan_cetak_ulang text,
                id_penyetuju_cetak_ulang bigint REFERENCES public.pengguna (id_pengguna) ON DELETE RESTRICT,
                dicetak_oleh bigint REFERENCES public.pengguna (id_pengguna) ON DELETE RESTRICT,
                dicetak_pada timestamptz,
                dibuat_pada timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP
            );
            CREATE UNIQUE INDEX kartu_pelajar_siswa_aktif_uq
                ON public.kartu_pelajar (id_siswa)
                WHERE status IN ('antrean', 'tercetak', 'aktif');
            CREATE INDEX kartu_pelajar_status_tahun_idx
                ON public.kartu_pelajar (status, tahun_terbit, id_kartu);

            CREATE TABLE public.kartu_cetak_ulang (
                id_permintaan bigserial PRIMARY KEY,
                id_kartu bigint NOT NULL REFERENCES public.kartu_pelajar (id_kartu) ON DELETE RESTRICT,
                id_pengaju bigint NOT NULL REFERENCES public.pengguna (id_pengguna) ON DELETE RESTRICT,
                id_penyetuju bigint REFERENCES public.pengguna (id_pengguna) ON DELETE RESTRICT,
                kondisi varchar(20) NOT NULL DEFAULT 'rusak'
                    CHECK (kondisi IN ('hilang', 'rusak', 'perubahan_data')),
                alasan text NOT NULL CHECK (length(btrim(alasan)) > 0),
                status varchar(12) NOT NULL DEFAULT 'menunggu'
                    CHECK (status IN ('menunggu', 'disetujui', 'ditolak')),
                catatan_keputusan text,
                diajukan_pada timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
                diputuskan_pada timestamptz
            );
            CREATE UNIQUE INDEX kartu_cetak_ulang_menunggu_uq
                ON public.kartu_cetak_ulang (id_kartu)
                WHERE status = 'menunggu';
            CREATE INDEX kartu_cetak_ulang_status_idx
                ON public.kartu_cetak_ulang (status, diajukan_pada);

            CREATE TABLE public.pengumuman (
                id_pengumuman bigserial PRIMARY KEY,
                judul varchar(180) NOT NULL CHECK (length(btrim(judul)) > 0),
                isi text NOT NULL CHECK (length(btrim(isi)) > 0),
                id_pembuat bigint NOT NULL REFERENCES public.pengguna (id_pengguna) ON DELETE RESTRICT,
                status varchar(12) NOT NULL DEFAULT 'draf'
                    CHECK (status IN ('draf', 'tayang', 'arsip')),
                target_semua boolean NOT NULL DEFAULT false,
                mulai_tayang timestamptz NOT NULL,
                akhir_tayang timestamptz,
                dibuat_pada timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
                diubah_pada timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT pengumuman_masa_tayang_ck
                    CHECK (akhir_tayang IS NULL OR akhir_tayang > mulai_tayang)
            );
            CREATE INDEX pengumuman_status_tayang_idx
                ON public.pengumuman (status, mulai_tayang, akhir_tayang);

            CREATE TABLE public.pengumuman_sasaran_role (
                id_sasaran_role bigserial PRIMARY KEY,
                id_pengumuman bigint NOT NULL REFERENCES public.pengumuman (id_pengumuman) ON DELETE CASCADE,
                id_role bigint NOT NULL REFERENCES public.role (id_role) ON DELETE RESTRICT,
                UNIQUE (id_pengumuman, id_role)
            );
            CREATE TABLE public.pengumuman_sasaran_kelas (
                id_sasaran_kelas bigserial PRIMARY KEY,
                id_pengumuman bigint NOT NULL REFERENCES public.pengumuman (id_pengumuman) ON DELETE CASCADE,
                id_kelas bigint NOT NULL REFERENCES public.kelas (id_kelas) ON DELETE RESTRICT,
                UNIQUE (id_pengumuman, id_kelas)
            );
            CREATE INDEX pengumuman_sasaran_role_id_idx
                ON public.pengumuman_sasaran_role (id_role, id_pengumuman);
            CREATE INDEX pengumuman_sasaran_kelas_id_idx
                ON public.pengumuman_sasaran_kelas (id_kelas, id_pengumuman);

            CREATE OR REPLACE FUNCTION public.fn_pengumuman_terlihat(p_id_pengumuman bigint)
            RETURNS boolean
            LANGUAGE sql
            STABLE
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
                SELECT EXISTS (
                    SELECT 1
                    FROM public.pengumuman AS p
                    WHERE p.id_pengumuman = p_id_pengumuman
                      AND p.status = 'tayang'
                      AND p.mulai_tayang <= CURRENT_TIMESTAMP
                      AND (p.akhir_tayang IS NULL OR p.akhir_tayang > CURRENT_TIMESTAMP)
                      AND (
                          p.target_semua
                          OR EXISTS (
                              SELECT 1
                              FROM public.pengumuman_sasaran_role AS sr
                              JOIN public.role AS r ON r.id_role = sr.id_role
                              WHERE sr.id_pengumuman = p.id_pengumuman
                                AND r.nama_role = public.app_role_aktif()
                          )
                          OR EXISTS (
                              SELECT 1
                              FROM public.pengumuman_sasaran_kelas AS sk
                              JOIN public.keanggotaan_kelas AS kk
                                ON kk.id_kelas = sk.id_kelas AND kk.status = 'aktif'
                              JOIN public.siswa AS s
                                ON s.id_siswa = kk.id_siswa
                               AND s.id_pengguna = public.app_user_id()
                              WHERE sk.id_pengumuman = p.id_pengumuman
                          )
                          OR EXISTS (
                              SELECT 1
                              FROM public.pengumuman_sasaran_kelas AS sk
                              JOIN public.penugasan_wali_kelas AS pw
                                ON pw.id_kelas = sk.id_kelas
                              JOIN public.guru AS g
                                ON g.id_guru = pw.id_guru
                               AND g.id_pengguna = public.app_user_id()
                               AND g.is_aktif
                              JOIN public.semester AS sm
                                ON sm.id_semester = pw.id_semester
                               AND sm.is_aktif
                              WHERE sk.id_pengumuman = p.id_pengumuman
                          )
                          OR EXISTS (
                              SELECT 1
                              FROM public.pengumuman_sasaran_kelas AS sk
                              JOIN public.penugasan_mengajar AS pm
                                ON pm.id_kelas = sk.id_kelas
                              JOIN public.guru AS g
                                ON g.id_guru = pm.id_guru
                               AND g.id_pengguna = public.app_user_id()
                               AND g.is_aktif
                              JOIN public.semester AS sm
                                ON sm.id_semester = pm.id_semester
                               AND sm.is_aktif
                              WHERE sk.id_pengumuman = p.id_pengumuman
                          )
                      )
                )
            $function$;

            CREATE OR REPLACE FUNCTION public.fn_verifikasi_kartu(p_kode varchar)
            RETURNS varchar
            LANGUAGE sql
            STABLE
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
                SELECT CASE
                    WHEN k.status = 'aktif'
                         AND (k.berlaku_sampai IS NULL OR k.berlaku_sampai >= CURRENT_DATE)
                        THEN 'VALID'
                    WHEN k.status = 'aktif' THEN 'KEDALUWARSA'
                    WHEN k.status IN ('hilang', 'dicabut') THEN 'TIDAK BERLAKU'
                    WHEN k.status IN ('antrean', 'tercetak') THEN 'BELUM AKTIF'
                    ELSE 'TIDAK DITEMUKAN'
                END
                FROM public.kartu_pelajar AS k
                WHERE k.kode_verifikasi = p_kode
                UNION ALL
                SELECT 'TIDAK DITEMUKAN'
                WHERE NOT EXISTS (
                    SELECT 1 FROM public.kartu_pelajar AS k WHERE k.kode_verifikasi = p_kode
                )
                LIMIT 1
            $function$;

            CREATE OR REPLACE FUNCTION public.fn_verifikasi_dokumen(p_kode varchar)
            RETURNS TABLE(jenis_dokumen varchar, status varchar)
            LANGUAGE sql
            STABLE
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
                SELECT 'rapor'::varchar, public.fn_verifikasi_rapor(p_kode)
                WHERE EXISTS (SELECT 1 FROM public.rapor WHERE kode_verifikasi = p_kode)
                UNION ALL
                SELECT 'kartu_pelajar'::varchar, public.fn_verifikasi_kartu(p_kode)
                WHERE EXISTS (SELECT 1 FROM public.kartu_pelajar WHERE kode_verifikasi = p_kode)
                LIMIT 1
            $function$;

            CREATE OR REPLACE PROCEDURE public.sp_terbitkan_kartu(
                p_id_siswa bigint,
                p_id_pengguna bigint
            )
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $procedure$
            DECLARE
                v_tahun integer := EXTRACT(YEAR FROM CURRENT_DATE)::integer;
            BEGIN
                IF public.app_user_id() IS DISTINCT FROM p_id_pengguna
                   OR public.app_role_aktif() <> 'tu' THEN
                    RAISE EXCEPTION 'Anda tidak berwenang menerbitkan kartu pelajar.';
                END IF;

                PERFORM 1
                FROM public.siswa AS s
                JOIN public.status_siswa AS st ON st.id_status_siswa = s.id_status_siswa
                WHERE s.id_siswa = p_id_siswa
                  AND st.kode_status = 'aktif'
                FOR UPDATE OF s;
                IF NOT FOUND THEN
                    RAISE EXCEPTION 'Siswa tidak ditemukan atau tidak berstatus aktif.';
                END IF;

                IF EXISTS (
                    SELECT 1 FROM public.kartu_pelajar
                    WHERE id_siswa = p_id_siswa
                      AND status IN ('antrean', 'tercetak', 'aktif')
                ) THEN
                    RAISE EXCEPTION 'Siswa sudah memiliki kartu aktif atau dalam antrean.';
                END IF;

                INSERT INTO public.kartu_pelajar (id_siswa, nomor_kartu, tahun_terbit)
                VALUES (
                    p_id_siswa,
                    public.fn_nomor_dokumen('kartu_pelajar', v_tahun),
                    v_tahun
                );
            END
            $procedure$;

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

            ALTER TABLE public.kartu_pelajar ENABLE ROW LEVEL SECURITY;
            ALTER TABLE public.kartu_cetak_ulang ENABLE ROW LEVEL SECURITY;
            ALTER TABLE public.pengumuman ENABLE ROW LEVEL SECURITY;
            ALTER TABLE public.pengumuman_sasaran_role ENABLE ROW LEVEL SECURITY;
            ALTER TABLE public.pengumuman_sasaran_kelas ENABLE ROW LEVEL SECURITY;

            CREATE POLICY kartu_pelajar_tu_select_p7 ON public.kartu_pelajar
                FOR SELECT TO role_tu USING (public.app_user_id() IS NOT NULL);
            CREATE POLICY kartu_pelajar_tu_update_p7 ON public.kartu_pelajar
                FOR UPDATE TO role_tu
                USING (public.app_user_id() IS NOT NULL)
                WITH CHECK (public.app_user_id() IS NOT NULL);
            CREATE POLICY kartu_pelajar_pks_select_p7 ON public.kartu_pelajar
                FOR SELECT TO role_pks_kesiswaan USING (public.app_user_id() IS NOT NULL);
            CREATE POLICY kartu_pelajar_pks_update_p7 ON public.kartu_pelajar
                FOR UPDATE TO role_pks_kesiswaan
                USING (public.app_user_id() IS NOT NULL)
                WITH CHECK (public.app_user_id() IS NOT NULL);
            CREATE POLICY kartu_pelajar_siswa_select_p7 ON public.kartu_pelajar
                FOR SELECT TO role_siswa
                USING (id_siswa = public.fn_id_siswa_pengguna(public.app_user_id()));

            CREATE POLICY kartu_cetak_ulang_tu_select_p7 ON public.kartu_cetak_ulang
                FOR SELECT TO role_tu USING (public.app_user_id() IS NOT NULL);
            CREATE POLICY kartu_cetak_ulang_tu_insert_p7 ON public.kartu_cetak_ulang
                FOR INSERT TO role_tu
                WITH CHECK (id_pengaju = public.app_user_id());
            CREATE POLICY kartu_cetak_ulang_pks_select_p7 ON public.kartu_cetak_ulang
                FOR SELECT TO role_pks_kesiswaan USING (public.app_user_id() IS NOT NULL);
            CREATE POLICY kartu_cetak_ulang_pks_update_p7 ON public.kartu_cetak_ulang
                FOR UPDATE TO role_pks_kesiswaan
                USING (public.app_user_id() IS NOT NULL)
                WITH CHECK (id_penyetuju = public.app_user_id());

            CREATE POLICY pengumuman_visible_p7 ON public.pengumuman
                FOR SELECT TO role_admin, role_kepsek, role_pks_kurikulum, role_pks_kesiswaan,
                    role_pks_sarpras, role_tu, role_wali_kelas, role_guru_mapel, role_siswa
                USING (public.fn_pengumuman_terlihat(id_pengumuman));
            CREATE POLICY pengumuman_manage_p7 ON public.pengumuman
                FOR ALL TO role_kepsek, role_pks_sarpras
                USING (public.app_user_id() IS NOT NULL)
                WITH CHECK (public.app_user_id() IS NOT NULL);
            CREATE POLICY pengumuman_sasaran_role_visible_p7 ON public.pengumuman_sasaran_role
                FOR SELECT TO role_admin, role_kepsek, role_pks_kurikulum, role_pks_kesiswaan,
                    role_pks_sarpras, role_tu, role_wali_kelas, role_guru_mapel, role_siswa
                USING (public.fn_pengumuman_terlihat(id_pengumuman));
            CREATE POLICY pengumuman_sasaran_role_manage_p7 ON public.pengumuman_sasaran_role
                FOR ALL TO role_kepsek, role_pks_sarpras
                USING (public.app_user_id() IS NOT NULL)
                WITH CHECK (public.app_user_id() IS NOT NULL);
            CREATE POLICY pengumuman_sasaran_kelas_visible_p7 ON public.pengumuman_sasaran_kelas
                FOR SELECT TO role_admin, role_kepsek, role_pks_kurikulum, role_pks_kesiswaan,
                    role_pks_sarpras, role_tu, role_wali_kelas, role_guru_mapel, role_siswa
                USING (public.fn_pengumuman_terlihat(id_pengumuman));
            CREATE POLICY pengumuman_sasaran_kelas_manage_p7 ON public.pengumuman_sasaran_kelas
                FOR ALL TO role_kepsek, role_pks_sarpras
                USING (public.app_user_id() IS NOT NULL)
                WITH CHECK (public.app_user_id() IS NOT NULL);

            CREATE TRIGGER trg_audit_kartu_pelajar_p7
                AFTER INSERT OR UPDATE OR DELETE ON public.kartu_pelajar
                FOR EACH ROW EXECUTE FUNCTION public.fn_audit_trail();
            CREATE TRIGGER trg_audit_kartu_cetak_ulang_p7
                AFTER INSERT OR UPDATE OR DELETE ON public.kartu_cetak_ulang
                FOR EACH ROW EXECUTE FUNCTION public.fn_audit_trail();
            CREATE TRIGGER trg_audit_pengumuman_p7
                AFTER INSERT OR UPDATE OR DELETE ON public.pengumuman
                FOR EACH ROW EXECUTE FUNCTION public.fn_audit_trail();
            CREATE TRIGGER trg_audit_pengumuman_role_p7
                AFTER INSERT OR UPDATE OR DELETE ON public.pengumuman_sasaran_role
                FOR EACH ROW EXECUTE FUNCTION public.fn_audit_trail();
            CREATE TRIGGER trg_audit_pengumuman_kelas_p7
                AFTER INSERT OR UPDATE OR DELETE ON public.pengumuman_sasaran_kelas
                FOR EACH ROW EXECUTE FUNCTION public.fn_audit_trail();

            GRANT SELECT, UPDATE ON public.kartu_pelajar TO role_tu, role_pks_kesiswaan;
            GRANT SELECT ON public.kartu_pelajar TO role_siswa;
            GRANT USAGE, SELECT ON SEQUENCE public.kartu_pelajar_id_kartu_seq TO role_tu;
            GRANT SELECT, INSERT ON public.kartu_cetak_ulang TO role_tu;
            GRANT SELECT, UPDATE ON public.kartu_cetak_ulang TO role_pks_kesiswaan;
            GRANT USAGE, SELECT ON SEQUENCE public.kartu_cetak_ulang_id_permintaan_seq TO role_tu, role_pks_kesiswaan;
            GRANT SELECT ON public.pengumuman, public.pengumuman_sasaran_role, public.pengumuman_sasaran_kelas
                TO role_admin, role_kepsek, role_pks_kurikulum, role_pks_kesiswaan,
                   role_pks_sarpras, role_tu, role_wali_kelas, role_guru_mapel, role_siswa;
            GRANT INSERT, UPDATE ON public.pengumuman TO role_kepsek, role_pks_sarpras;
            GRANT USAGE, SELECT ON SEQUENCE public.pengumuman_id_pengumuman_seq TO role_kepsek, role_pks_sarpras;
            GRANT SELECT, INSERT, DELETE ON public.pengumuman_sasaran_role, public.pengumuman_sasaran_kelas
                TO role_kepsek, role_pks_sarpras;
            GRANT USAGE, SELECT ON SEQUENCE public.pengumuman_sasaran_role_id_sasaran_role_seq,
                public.pengumuman_sasaran_kelas_id_sasaran_kelas_seq TO role_kepsek, role_pks_sarpras;
            GRANT EXECUTE ON PROCEDURE public.sp_terbitkan_kartu(bigint, bigint) TO role_tu;
            GRANT EXECUTE ON FUNCTION public.fn_verifikasi_kartu(varchar),
                public.fn_verifikasi_dokumen(varchar) TO PUBLIC;
            GRANT EXECUTE ON FUNCTION public.fn_legger_data(bigint, bigint)
                TO role_kepsek, role_pks_kurikulum, role_tu, role_wali_kelas;
            GRANT EXECUTE ON FUNCTION public.fn_pengumuman_terlihat(bigint) TO
                role_admin, role_kepsek, role_pks_kurikulum, role_pks_kesiswaan,
                role_pks_sarpras, role_tu, role_wali_kelas, role_guru_mapel, role_siswa;
            REVOKE ALL ON PROCEDURE public.sp_terbitkan_kartu(bigint, bigint) FROM PUBLIC;
            REVOKE ALL ON FUNCTION public.fn_legger_data(bigint, bigint) FROM PUBLIC;

            ALTER TABLE public.kartu_pelajar OWNER TO app_owner;
            ALTER TABLE public.kartu_cetak_ulang OWNER TO app_owner;
            ALTER TABLE public.pengumuman OWNER TO app_owner;
            ALTER TABLE public.pengumuman_sasaran_role OWNER TO app_owner;
            ALTER TABLE public.pengumuman_sasaran_kelas OWNER TO app_owner;
            ALTER FUNCTION public.fn_pengumuman_terlihat(bigint) OWNER TO app_owner;
            ALTER FUNCTION public.fn_verifikasi_kartu(varchar) OWNER TO app_owner;
            ALTER FUNCTION public.fn_verifikasi_dokumen(varchar) OWNER TO app_owner;
            ALTER FUNCTION public.fn_legger_data(bigint, bigint) OWNER TO app_owner;
            ALTER PROCEDURE public.sp_terbitkan_kartu(bigint, bigint) OWNER TO app_owner;

            GRANT INSERT ON public.cetak_dokumen TO role_tu, role_siswa, role_kepsek,
                role_pks_kurikulum, role_wali_kelas;
            GRANT USAGE, SELECT ON SEQUENCE public.cetak_dokumen_id_cetak_seq TO
                role_kepsek, role_pks_kurikulum, role_wali_kelas;
            CREATE POLICY cetak_dokumen_staff_insert_p7
                ON public.cetak_dokumen FOR INSERT
                TO role_kepsek, role_pks_kurikulum, role_wali_kelas
                WITH CHECK (
                    id_pencetak = public.app_user_id()
                    AND role_saat_cetak = public.app_role_aktif()
                    AND jenis_dokumen = 'legger'
                );
            SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            DROP POLICY IF EXISTS cetak_dokumen_staff_insert_p7 ON public.cetak_dokumen;
            DROP TRIGGER IF EXISTS trg_audit_pengumuman_kelas_p7 ON public.pengumuman_sasaran_kelas;
            DROP TRIGGER IF EXISTS trg_audit_pengumuman_role_p7 ON public.pengumuman_sasaran_role;
            DROP TRIGGER IF EXISTS trg_audit_pengumuman_p7 ON public.pengumuman;
            DROP TRIGGER IF EXISTS trg_audit_kartu_cetak_ulang_p7 ON public.kartu_cetak_ulang;
            DROP TRIGGER IF EXISTS trg_audit_kartu_pelajar_p7 ON public.kartu_pelajar;
            DROP FUNCTION IF EXISTS public.fn_legger_data(bigint, bigint);
            DROP PROCEDURE IF EXISTS public.sp_terbitkan_kartu(bigint, bigint);
            DROP FUNCTION IF EXISTS public.fn_verifikasi_dokumen(varchar);
            DROP FUNCTION IF EXISTS public.fn_verifikasi_kartu(varchar);
            DROP FUNCTION IF EXISTS public.fn_pengumuman_terlihat(bigint);
            DROP TABLE IF EXISTS public.pengumuman_sasaran_kelas;
            DROP TABLE IF EXISTS public.pengumuman_sasaran_role;
            DROP TABLE IF EXISTS public.pengumuman;
            DROP TABLE IF EXISTS public.kartu_cetak_ulang;
            DROP TABLE IF EXISTS public.kartu_pelajar;
            SQL);
    }
};
