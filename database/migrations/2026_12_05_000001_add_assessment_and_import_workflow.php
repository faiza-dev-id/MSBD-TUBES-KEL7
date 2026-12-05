<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            DO $privileges$
            DECLARE
                v_owner name;
            BEGIN
                SELECT pg_get_userbyid(relowner)
                INTO v_owner
                FROM pg_class
                WHERE oid = 'public.keanggotaan_kelas'::regclass;

                IF v_owner = 'app_owner' THEN
                    EXECUTE 'GRANT REFERENCES ON TABLE public.keanggotaan_kelas TO app_owner';
                ELSIF NOT has_table_privilege('app_owner', 'public.keanggotaan_kelas', 'REFERENCES') THEN
                    RAISE EXCEPTION 'app_owner needs REFERENCES on keanggotaan_kelas; grant it using the database owner before applying P5';
                END IF;

                SELECT pg_get_userbyid(relowner)
                INTO v_owner
                FROM pg_class
                WHERE oid = 'public.siswa'::regclass;

                IF v_owner = 'app_owner' THEN
                    EXECUTE 'GRANT REFERENCES ON TABLE public.siswa TO app_owner';
                ELSIF NOT has_table_privilege('app_owner', 'public.siswa', 'REFERENCES') THEN
                    RAISE EXCEPTION 'app_owner needs REFERENCES on siswa; grant it using the database owner before applying P5';
                END IF;

                SELECT pg_get_userbyid(relowner)
                INTO v_owner
                FROM pg_class
                WHERE oid = 'public.rapor'::regclass;

                IF v_owner = 'app_owner' THEN
                    EXECUTE 'GRANT SELECT ON TABLE public.rapor TO app_owner';
                ELSIF NOT has_table_privilege('app_owner', 'public.rapor', 'SELECT') THEN
                    RAISE EXCEPTION 'app_owner needs SELECT on rapor; grant it using the database owner before applying P5';
                END IF;

                SELECT pg_get_userbyid(proowner)
                INTO v_owner
                FROM pg_proc
                WHERE oid = 'public.fn_audit_trail()'::regprocedure;

                IF v_owner = 'app_owner' THEN
                    EXECUTE 'GRANT EXECUTE ON FUNCTION public.fn_audit_trail() TO app_owner';
                ELSIF NOT has_function_privilege('app_owner', 'public.fn_audit_trail()', 'EXECUTE') THEN
                    RAISE EXCEPTION 'app_owner needs EXECUTE on fn_audit_trail; grant it using the database owner before applying P5';
                END IF;
            END
            $privileges$;
            SQL);

        DB::unprepared(<<<'SQL'
            CREATE TABLE public.skala_deskripsi_capaian (
                id_skala bigserial PRIMARY KEY,
                nilai_min numeric(5,2) NOT NULL,
                nilai_maks_eksklusif numeric(5,2) NOT NULL,
                deskripsi text NOT NULL CHECK (length(btrim(deskripsi)) > 0),
                CONSTRAINT skala_deskripsi_capaian_rentang_ck
                    CHECK (nilai_min >= 0 AND nilai_maks_eksklusif <= 100.01 AND nilai_min < nilai_maks_eksklusif),
                CONSTRAINT skala_deskripsi_capaian_min_uq UNIQUE (nilai_min),
                CONSTRAINT skala_deskripsi_capaian_tidak_tumpang_tindih
                    EXCLUDE USING gist (numrange(nilai_min, nilai_maks_eksklusif, '[)') WITH &&)
            );

            INSERT INTO public.skala_deskripsi_capaian (nilai_min, nilai_maks_eksklusif, deskripsi)
            VALUES
                (0, 75, 'Belum mencapai ketuntasan tujuan pembelajaran dan perlu bimbingan'),
                (75, 84, 'Baik dan sudah mencapai ketuntasan tujuan pembelajaran'),
                (84, 93, 'Baik dan sudah melebihi capaian tujuan pembelajaran'),
                (93, 100.01, 'Sangat baik dan melebihi capaian tujuan pembelajaran');

            CREATE TABLE public.periode_penilaian (
                id_periode_penilaian bigserial PRIMARY KEY,
                id_semester bigint NOT NULL REFERENCES public.semester (id_semester) ON DELETE RESTRICT,
                urutan smallint NOT NULL CHECK (urutan BETWEEN 1 AND 6),
                jenis varchar(10) NOT NULL CHECK (jenis IN ('harian', 'uts', 'uas')),
                paruh smallint NOT NULL CHECK (paruh IN (1, 2)),
                label varchar(60) NOT NULL,
                judul_rapor varchar(120) NOT NULL,
                templat varchar(10) NOT NULL CHECK (templat IN ('ringkas', 'lengkap')),
                tanggal_mulai_input date,
                tanggal_akhir_input date,
                tanggal_cutoff date,
                tanggal_rapor date,
                status varchar(20) NOT NULL DEFAULT 'belum_dibuka'
                    CHECK (status IN ('belum_dibuka', 'dibuka', 'ditutup')),
                CONSTRAINT periode_penilaian_urutan_uq UNIQUE (id_semester, urutan),
                CONSTRAINT periode_penilaian_tanggal_input_ck
                    CHECK (tanggal_mulai_input IS NULL OR tanggal_akhir_input IS NULL OR tanggal_mulai_input <= tanggal_akhir_input)
            );

            CREATE INDEX periode_penilaian_semester_status_idx
                ON public.periode_penilaian (id_semester, status, urutan);

            CREATE TABLE public.penilaian_mapel (
                id_penilaian bigserial PRIMARY KEY,
                id_keanggotaan bigint NOT NULL REFERENCES public.keanggotaan_kelas (id_keanggotaan) ON DELETE RESTRICT,
                id_penugasan_mengajar bigint NOT NULL REFERENCES public.penugasan_mengajar (id_penugasan_mengajar) ON DELETE RESTRICT,
                id_periode_penilaian bigint NOT NULL REFERENCES public.periode_penilaian (id_periode_penilaian) ON DELETE RESTRICT,
                nilai_pengetahuan numeric(5,2) CHECK (nilai_pengetahuan BETWEEN 0 AND 100),
                nilai_tugas numeric(5,2) CHECK (nilai_tugas BETWEEN 0 AND 100),
                nilai_praktikum numeric(5,2) CHECK (nilai_praktikum BETWEEN 0 AND 100),
                id_penginput bigint NOT NULL REFERENCES public.pengguna (id_pengguna) ON DELETE RESTRICT,
                diperbarui_pada timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT penilaian_mapel_kunci_uq
                    UNIQUE (id_keanggotaan, id_penugasan_mengajar, id_periode_penilaian)
            );

            CREATE INDEX penilaian_mapel_penugasan_periode_idx
                ON public.penilaian_mapel (id_penugasan_mengajar, id_periode_penilaian);
            CREATE INDEX penilaian_mapel_keanggotaan_periode_idx
                ON public.penilaian_mapel (id_keanggotaan, id_periode_penilaian);

            CREATE TABLE public.koreksi_nilai (
                id_koreksi bigserial PRIMARY KEY,
                id_penilaian bigint NOT NULL REFERENCES public.penilaian_mapel (id_penilaian) ON DELETE RESTRICT,
                nilai_lama jsonb NOT NULL CHECK (jsonb_typeof(nilai_lama) = 'object'),
                nilai_baru jsonb NOT NULL CHECK (jsonb_typeof(nilai_baru) = 'object'),
                alasan text NOT NULL CHECK (length(btrim(alasan)) > 0),
                id_pengaju bigint NOT NULL REFERENCES public.pengguna (id_pengguna) ON DELETE RESTRICT,
                status varchar(12) NOT NULL DEFAULT 'menunggu'
                    CHECK (status IN ('menunggu', 'disetujui', 'ditolak')),
                id_pemutus bigint REFERENCES public.pengguna (id_pengguna) ON DELETE RESTRICT,
                catatan_pemutus text,
                diajukan_pada timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
                diputuskan_pada timestamptz,
                CONSTRAINT koreksi_nilai_keputusan_ck CHECK (
                    (status = 'menunggu' AND id_pemutus IS NULL AND diputuskan_pada IS NULL)
                    OR (status <> 'menunggu' AND id_pemutus IS NOT NULL AND diputuskan_pada IS NOT NULL)
                )
            );

            CREATE UNIQUE INDEX koreksi_nilai_satu_menunggu_uq
                ON public.koreksi_nilai (id_penilaian)
                WHERE status = 'menunggu';

            CREATE TABLE public.penilaian_kepribadian (
                id_penilaian_kepribadian bigserial PRIMARY KEY,
                id_keanggotaan bigint NOT NULL REFERENCES public.keanggotaan_kelas (id_keanggotaan) ON DELETE RESTRICT,
                id_periode_penilaian bigint NOT NULL REFERENCES public.periode_penilaian (id_periode_penilaian) ON DELETE RESTRICT,
                perilaku char(1) CHECK (perilaku IN ('A', 'B', 'C', 'D')),
                kerajinan char(1) CHECK (kerajinan IN ('A', 'B', 'C', 'D')),
                kerapian char(1) CHECK (kerapian IN ('A', 'B', 'C', 'D')),
                kebersihan char(1) CHECK (kebersihan IN ('A', 'B', 'C', 'D')),
                id_penginput bigint NOT NULL REFERENCES public.pengguna (id_pengguna) ON DELETE RESTRICT,
                CONSTRAINT penilaian_kepribadian_kunci_uq UNIQUE (id_keanggotaan, id_periode_penilaian)
            );

            CREATE TABLE public.ekstrakurikuler (
                id_ekskul bigserial PRIMARY KEY,
                nama varchar(120) NOT NULL UNIQUE,
                is_aktif boolean NOT NULL DEFAULT true
            );

            CREATE TABLE public.impor_batch (
                id_impor_batch bigserial PRIMARY KEY,
                jenis varchar(20) NOT NULL CHECK (jenis IN ('nilai_mapel', 'nilai_ekskul', 'kepribadian', 'data_guru', 'data_siswa')),
                id_pengunggah bigint NOT NULL REFERENCES public.pengguna (id_pengguna) ON DELETE RESTRICT,
                role_saat_unggah varchar(32) NOT NULL,
                nama_file varchar(255) NOT NULL,
                sha256 char(64) NOT NULL CHECK (sha256 ~ '^[0-9a-f]{64}$'),
                total_baris integer NOT NULL DEFAULT 0 CHECK (total_baris >= 0),
                baris_valid integer NOT NULL DEFAULT 0 CHECK (baris_valid >= 0),
                baris_gagal integer NOT NULL DEFAULT 0 CHECK (baris_gagal >= 0),
                status varchar(12) NOT NULL DEFAULT 'pratinjau'
                    CHECK (status IN ('pratinjau', 'diterapkan', 'dibatalkan', 'gagal')),
                konteks jsonb NOT NULL DEFAULT '{}'::jsonb CHECK (jsonb_typeof(konteks) = 'object'),
                dibuat_pada timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
                diterapkan_pada timestamptz,
                CONSTRAINT impor_batch_jumlah_ck CHECK (baris_valid + baris_gagal <= total_baris)
            );

            CREATE TABLE public.impor_baris (
                id_impor_baris bigserial PRIMARY KEY,
                id_impor_batch bigint NOT NULL REFERENCES public.impor_batch (id_impor_batch) ON DELETE CASCADE,
                nomor_baris integer NOT NULL CHECK (nomor_baris > 0),
                data jsonb NOT NULL CHECK (jsonb_typeof(data) = 'object'),
                status varchar(10) NOT NULL CHECK (status IN ('valid', 'gagal', 'dilewati')),
                pesan text,
                CONSTRAINT impor_baris_batch_nomor_uq UNIQUE (id_impor_batch, nomor_baris)
            );

            CREATE INDEX impor_baris_batch_status_idx
                ON public.impor_baris (id_impor_batch, status, nomor_baris);

            CREATE TABLE public.nilai_ekskul (
                id_nilai_ekskul bigserial PRIMARY KEY,
                id_siswa bigint NOT NULL REFERENCES public.siswa (id_siswa) ON DELETE RESTRICT,
                id_ekskul bigint NOT NULL REFERENCES public.ekstrakurikuler (id_ekskul) ON DELETE RESTRICT,
                id_semester bigint NOT NULL REFERENCES public.semester (id_semester) ON DELETE RESTRICT,
                nilai char(1) NOT NULL CHECK (nilai IN ('A', 'B', 'C', 'D')),
                keterangan text,
                id_penginput bigint NOT NULL REFERENCES public.pengguna (id_pengguna) ON DELETE RESTRICT,
                id_impor_batch bigint REFERENCES public.impor_batch (id_impor_batch) ON DELETE SET NULL,
                CONSTRAINT nilai_ekskul_kunci_uq UNIQUE (id_siswa, id_ekskul, id_semester)
            );

            CREATE INDEX nilai_ekskul_semester_ekskul_idx
                ON public.nilai_ekskul (id_semester, id_ekskul);

            CREATE TABLE public.prestasi_siswa (
                id_prestasi bigserial PRIMARY KEY,
                id_siswa bigint NOT NULL REFERENCES public.siswa (id_siswa) ON DELETE RESTRICT,
                id_semester bigint NOT NULL REFERENCES public.semester (id_semester) ON DELETE RESTRICT,
                jenis_kegiatan varchar(120) NOT NULL,
                keterangan text NOT NULL,
                id_pencatat bigint NOT NULL REFERENCES public.pengguna (id_pengguna) ON DELETE RESTRICT,
                dibuat_pada timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP
            );

            CREATE INDEX prestasi_siswa_semester_siswa_idx
                ON public.prestasi_siswa (id_semester, id_siswa);
            SQL);

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.fn_deskripsi_capaian(p_nilai_pengetahuan numeric, p_nilai_tugas numeric)
            RETURNS text
            LANGUAGE sql
            STABLE
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
                SELECT s.deskripsi
                FROM public.skala_deskripsi_capaian AS s
                WHERE p_nilai_pengetahuan IS NOT NULL
                  AND p_nilai_tugas IS NOT NULL
                  AND (p_nilai_pengetahuan + p_nilai_tugas) / 2 >= s.nilai_min
                  AND (p_nilai_pengetahuan + p_nilai_tugas) / 2 < s.nilai_maks_eksklusif
                ORDER BY s.nilai_min DESC
                LIMIT 1
            $function$;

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
                VALUES
                    (p_id_semester, 1, 'harian', 1, 'Harian 1', 'Penilaian Sumatif 1', 'ringkas'),
                    (p_id_semester, 2, 'harian', 1, 'Harian 2', 'Penilaian Sumatif 2', 'ringkas'),
                    (p_id_semester, 3, 'uts', 1, 'UTS', 'Penilaian Tengah Semester', 'ringkas'),
                    (p_id_semester, 4, 'harian', 2, 'Harian 1', 'Penilaian Sumatif 3', 'ringkas'),
                    (p_id_semester, 5, 'harian', 2, 'Harian 2', 'Penilaian Sumatif 4', 'ringkas'),
                    (p_id_semester, 6, 'uas', 2, 'UAS', 'Penilaian Akhir Semester', 'lengkap')
                ON CONFLICT (id_semester, urutan) DO NOTHING;
            END
            $procedure$;

            CREATE OR REPLACE FUNCTION public.fn_penilaian_validasi()
            RETURNS trigger
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
            DECLARE
                v_assignment record;
                v_period public.periode_penilaian%ROWTYPE;
                v_user bigint := public.app_user_id();
                v_role text := public.app_role_aktif();
                v_bypass boolean := COALESCE(current_setting('app.bypass_periode', true), 'off') = 'on';
            BEGIN
                SELECT pm.id_kelas, pm.id_semester, pm.id_guru, pm.id_mata_pelajaran,
                       m.jenis, m.punya_praktikum,
                       kk.id_siswa, kk.id_kelas AS anggota_kelas, kk.id_semester AS anggota_semester, kk.status
                INTO v_assignment
                FROM public.penugasan_mengajar AS pm
                JOIN public.mata_pelajaran AS m ON m.id_mata_pelajaran = pm.id_mata_pelajaran
                JOIN public.keanggotaan_kelas AS kk ON kk.id_keanggotaan = NEW.id_keanggotaan
                WHERE pm.id_penugasan_mengajar = NEW.id_penugasan_mengajar;

                IF NOT FOUND
                   OR v_assignment.jenis <> 'akademik'
                   OR v_assignment.id_kelas <> v_assignment.anggota_kelas
                   OR v_assignment.id_semester <> v_assignment.anggota_semester
                   OR v_assignment.status <> 'aktif' THEN
                    RAISE EXCEPTION 'Penilaian harus sesuai dengan siswa dan penugasan akademik aktif';
                END IF;

                SELECT * INTO v_period
                FROM public.periode_penilaian
                WHERE id_periode_penilaian = NEW.id_periode_penilaian
                FOR SHARE;

                IF NOT FOUND OR v_period.id_semester <> v_assignment.id_semester THEN
                    RAISE EXCEPTION 'Periode penilaian tidak sesuai dengan semester penugasan';
                END IF;

                IF NEW.nilai_praktikum IS NOT NULL AND NOT v_assignment.punya_praktikum THEN
                    RAISE EXCEPTION 'Nilai praktikum hanya berlaku untuk mata pelajaran yang memiliki praktikum';
                END IF;

                IF v_user IS NULL AND SESSION_USER = 'app_owner' THEN
                    RETURN NEW;
                END IF;

                IF v_user IS NULL
                   OR (
                       NEW.id_penginput <> v_user
                       AND NOT (v_bypass AND v_role = 'pks_kurikulum')
                   ) THEN
                    RAISE EXCEPTION 'Konteks penginput nilai tidak valid';
                END IF;

                IF v_bypass AND v_role = 'pks_kurikulum' THEN
                    NEW.diperbarui_pada := CURRENT_TIMESTAMP;
                    RETURN NEW;
                END IF;

                IF v_role <> 'guru_mapel'
                   OR v_assignment.id_guru <> public.fn_id_guru_pengguna(v_user) THEN
                    RAISE EXCEPTION 'Guru hanya dapat menginput nilai untuk penugasan mengajarnya';
                END IF;

                IF v_period.status <> 'dibuka'
                   OR CURRENT_DATE < COALESCE(v_period.tanggal_mulai_input, CURRENT_DATE)
                   OR CURRENT_DATE > COALESCE(v_period.tanggal_akhir_input, CURRENT_DATE) THEN
                    RAISE EXCEPTION 'Periode penilaian tidak sedang terbuka untuk input';
                END IF;

                IF EXISTS (
                    SELECT 1
                    FROM public.rapor AS r
                    JOIN public.keanggotaan_kelas AS kk ON kk.id_keanggotaan = r.id_anggota
                    WHERE kk.id_keanggotaan = NEW.id_keanggotaan
                      AND r.id_semester = v_period.id_semester
                      AND r.status_rapor IN ('final', 'diajukan', 'disahkan', 'dirilis')
                ) THEN
                    RAISE EXCEPTION 'Nilai tidak dapat diubah karena rapor semester telah dikunci';
                END IF;

                NEW.diperbarui_pada := CURRENT_TIMESTAMP;
                RETURN NEW;
            END
            $function$;

            CREATE OR REPLACE FUNCTION public.fn_koreksi_nilai_validasi()
            RETURNS trigger
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
            DECLARE
                v_user bigint := public.app_user_id();
                v_role text := public.app_role_aktif();
                v_nilai_lama jsonb;
                v_status_periode text;
            BEGIN
                IF v_user IS NULL AND SESSION_USER = 'app_owner' THEN
                    RETURN NEW;
                END IF;

                IF TG_OP = 'INSERT' THEN
                    SELECT jsonb_build_object(
                               'nilai_pengetahuan', n.nilai_pengetahuan,
                               'nilai_tugas', n.nilai_tugas,
                               'nilai_praktikum', n.nilai_praktikum
                           ),
                           p.status
                    INTO v_nilai_lama, v_status_periode
                    FROM public.penilaian_mapel AS n
                    JOIN public.penugasan_mengajar AS pm
                      ON pm.id_penugasan_mengajar = n.id_penugasan_mengajar
                    JOIN public.periode_penilaian AS p
                      ON p.id_periode_penilaian = n.id_periode_penilaian
                    WHERE n.id_penilaian = NEW.id_penilaian
                      AND pm.id_guru = public.fn_id_guru_pengguna(v_user)
                    FOR SHARE OF n, p;

                    IF NOT FOUND
                       OR v_user IS NULL
                       OR v_role <> 'guru_mapel'
                       OR NEW.id_pengaju <> v_user
                       OR NEW.status <> 'menunggu'
                       OR NEW.id_pemutus IS NOT NULL
                       OR NEW.diputuskan_pada IS NOT NULL
                       OR v_nilai_lama IS DISTINCT FROM NEW.nilai_lama
                       OR NOT (NEW.nilai_baru ?& ARRAY[
                           'nilai_pengetahuan', 'nilai_tugas', 'nilai_praktikum'
                       ])
                       OR v_status_periode <> 'ditutup'
                          AND NOT EXISTS (
                              SELECT 1
                              FROM public.penilaian_mapel AS n
                              JOIN public.keanggotaan_kelas AS kk
                                ON kk.id_keanggotaan = n.id_keanggotaan
                              JOIN public.rapor AS r
                                ON r.id_anggota = kk.id_keanggotaan
                               AND r.id_semester = (
                                   SELECT p.id_semester
                                   FROM public.periode_penilaian AS p
                                   WHERE p.id_periode_penilaian = n.id_periode_penilaian
                               )
                              WHERE n.id_penilaian = NEW.id_penilaian
                                AND r.status_rapor IN (
                                    'final', 'diajukan', 'disahkan', 'dirilis',
                                    'disetujui', 'siap_cetak'
                                )
                          ) THEN
                        RAISE EXCEPTION 'Koreksi hanya dapat diajukan guru penugasan setelah periode ditutup atau rapor dikunci';
                    END IF;

                    RETURN NEW;
                END IF;

                IF v_user IS NULL
                   OR v_role <> 'pks_kurikulum'
                   OR OLD.status <> 'menunggu'
                   OR NEW.status NOT IN ('disetujui', 'ditolak')
                   OR NEW.id_pemutus IS DISTINCT FROM v_user
                   OR NEW.diputuskan_pada IS NULL THEN
                    RAISE EXCEPTION 'Keputusan koreksi harus dibuat PKS Kurikulum dan hanya sekali';
                END IF;

                RETURN NEW;
            END
            $function$;

            CREATE OR REPLACE FUNCTION public.fn_kepribadian_validasi()
            RETURNS trigger
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
            DECLARE
                v_anggota record;
                v_periode public.periode_penilaian%ROWTYPE;
                v_user bigint := public.app_user_id();
                v_role text := public.app_role_aktif();
            BEGIN
                SELECT kk.id_kelas, kk.id_semester, kk.status
                INTO v_anggota
                FROM public.keanggotaan_kelas AS kk
                WHERE kk.id_keanggotaan = NEW.id_keanggotaan;

                SELECT * INTO v_periode
                FROM public.periode_penilaian
                WHERE id_periode_penilaian = NEW.id_periode_penilaian
                FOR SHARE;

                IF NOT FOUND OR v_periode.id_semester <> v_anggota.id_semester OR v_anggota.status <> 'aktif' THEN
                    RAISE EXCEPTION 'Penilaian kepribadian tidak sesuai dengan keanggotaan dan semester';
                END IF;

                IF v_user IS NULL AND SESSION_USER = 'app_owner' THEN
                    RETURN NEW;
                END IF;

                IF v_user IS NULL
                   OR NEW.id_penginput <> v_user
                   OR v_role <> 'wali_kelas'
                   OR NOT EXISTS (
                       SELECT 1
                       FROM public.guru AS g
                       JOIN public.penugasan_wali_kelas AS pw ON pw.id_guru = g.id_guru
                       WHERE g.id_pengguna = v_user
                         AND g.is_aktif
                         AND pw.id_kelas = v_anggota.id_kelas
                         AND pw.id_semester = v_anggota.id_semester
                   ) THEN
                    RAISE EXCEPTION 'Wali kelas hanya dapat menginput kepribadian siswa kelas perwaliannya';
                END IF;

                IF v_periode.status <> 'dibuka'
                   OR CURRENT_DATE < COALESCE(v_periode.tanggal_mulai_input, CURRENT_DATE)
                   OR CURRENT_DATE > COALESCE(v_periode.tanggal_akhir_input, CURRENT_DATE) THEN
                    RAISE EXCEPTION 'Periode penilaian tidak sedang terbuka untuk input';
                END IF;

                RETURN NEW;
            END
            $function$;

            CREATE OR REPLACE FUNCTION public.fn_nilai_ekskul_validasi()
            RETURNS trigger
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
            DECLARE
                v_user bigint := public.app_user_id();
                v_role text := public.app_role_aktif();
            BEGIN
                IF v_user IS NULL AND SESSION_USER = 'app_owner' THEN
                    RETURN NEW;
                END IF;

                IF v_user IS NULL OR NEW.id_penginput <> v_user THEN
                    RAISE EXCEPTION 'Konteks penginput ekstrakurikuler tidak valid';
                END IF;

                IF v_role = 'pks_kesiswaan' THEN
                    RETURN NEW;
                END IF;

                IF v_role = 'wali_kelas' AND EXISTS (
                    SELECT 1
                    FROM public.guru AS g
                    JOIN public.penugasan_wali_kelas AS pw ON pw.id_guru = g.id_guru
                    JOIN public.keanggotaan_kelas AS kk
                      ON kk.id_kelas = pw.id_kelas
                     AND kk.id_semester = pw.id_semester
                     AND kk.id_siswa = NEW.id_siswa
                     AND kk.id_semester = NEW.id_semester
                     AND kk.status = 'aktif'
                    WHERE g.id_pengguna = v_user AND g.is_aktif
                ) THEN
                    RETURN NEW;
                END IF;

                RAISE EXCEPTION 'Pengguna tidak berwenang menginput nilai ekstrakurikuler siswa ini';
            END
            $function$;

            CREATE OR REPLACE FUNCTION public.fn_kunci_nilai_rapor()
            RETURNS trigger
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
            DECLARE
                v_id_anggota bigint;
                v_id_semester bigint;
                v_id_periode bigint;
                v_id_siswa bigint;
            BEGIN
                IF current_setting('app.bypass_periode', true) = 'on'
                   AND public.app_role_aktif() = 'pks_kurikulum' THEN
                    IF TG_OP = 'DELETE' THEN
                        RETURN OLD;
                    END IF;

                    RETURN NEW;
                END IF;

                IF TG_TABLE_NAME = 'penilaian_mapel' THEN
                    v_id_anggota := CASE WHEN TG_OP = 'DELETE' THEN OLD.id_keanggotaan ELSE NEW.id_keanggotaan END;
                    v_id_periode := CASE WHEN TG_OP = 'DELETE' THEN OLD.id_periode_penilaian ELSE NEW.id_periode_penilaian END;
                    SELECT kk.id_keanggotaan, p.id_semester
                    INTO v_id_anggota, v_id_semester
                    FROM public.keanggotaan_kelas AS kk
                    JOIN public.periode_penilaian AS p
                      ON p.id_periode_penilaian = v_id_periode
                    WHERE kk.id_keanggotaan = v_id_anggota;
                ELSIF TG_TABLE_NAME = 'penilaian_kepribadian' THEN
                    v_id_anggota := CASE WHEN TG_OP = 'DELETE' THEN OLD.id_keanggotaan ELSE NEW.id_keanggotaan END;
                    v_id_periode := CASE WHEN TG_OP = 'DELETE' THEN OLD.id_periode_penilaian ELSE NEW.id_periode_penilaian END;
                    SELECT kk.id_keanggotaan, p.id_semester
                    INTO v_id_anggota, v_id_semester
                    FROM public.keanggotaan_kelas AS kk
                    JOIN public.periode_penilaian AS p
                      ON p.id_periode_penilaian = v_id_periode
                    WHERE kk.id_keanggotaan = v_id_anggota;
                ELSE
                    v_id_siswa := CASE WHEN TG_OP = 'DELETE' THEN OLD.id_siswa ELSE NEW.id_siswa END;
                    v_id_semester := CASE WHEN TG_OP = 'DELETE' THEN OLD.id_semester ELSE NEW.id_semester END;
                    SELECT kk.id_keanggotaan, kk.id_semester
                    INTO v_id_anggota, v_id_semester
                    FROM public.keanggotaan_kelas AS kk
                    WHERE kk.id_siswa = v_id_siswa
                      AND kk.id_semester = v_id_semester
                    LIMIT 1;
                END IF;

                IF EXISTS (
                    SELECT 1
                    FROM public.rapor AS r
                    WHERE r.id_anggota = v_id_anggota
                      AND r.id_semester = v_id_semester
                      AND r.status_rapor IN (
                          'final', 'diajukan', 'disahkan', 'dirilis',
                          'disetujui', 'siap_cetak'
                      )
                ) THEN
                    RAISE EXCEPTION 'Nilai tidak dapat diubah karena rapor semester telah dikunci';
                END IF;

                IF TG_OP = 'DELETE' THEN
                    RETURN OLD;
                END IF;

                RETURN NEW;
            END
            $function$;

            CREATE OR REPLACE FUNCTION public.sp_terapkan_koreksi_nilai(
                p_id_koreksi bigint,
                p_id_pemutus bigint
            )
            RETURNS void
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
            DECLARE
                v_koreksi public.koreksi_nilai%ROWTYPE;
                v_penilaian public.penilaian_mapel%ROWTYPE;
                v_role text := public.app_role_aktif();
                v_user bigint := public.app_user_id();
                v_bypass_lama text := current_setting('app.bypass_periode', true);
                v_nilai_lama jsonb;
            BEGIN
                IF v_user IS NULL
                   OR v_role <> 'pks_kurikulum'
                   OR p_id_pemutus IS DISTINCT FROM v_user THEN
                    RAISE EXCEPTION 'Hanya PKS Kurikulum dengan konteks pengguna yang dapat menerapkan koreksi';
                END IF;

                SELECT * INTO v_koreksi
                FROM public.koreksi_nilai
                WHERE id_koreksi = p_id_koreksi
                FOR UPDATE;

                IF NOT FOUND OR v_koreksi.status <> 'disetujui' THEN
                    RAISE EXCEPTION 'Koreksi tidak ditemukan atau belum disetujui';
                END IF;

                SELECT * INTO v_penilaian
                FROM public.penilaian_mapel
                WHERE id_penilaian = v_koreksi.id_penilaian
                FOR UPDATE;

                v_nilai_lama := jsonb_build_object(
                    'nilai_pengetahuan', v_penilaian.nilai_pengetahuan,
                    'nilai_tugas', v_penilaian.nilai_tugas,
                    'nilai_praktikum', v_penilaian.nilai_praktikum
                );

                IF v_nilai_lama IS DISTINCT FROM v_koreksi.nilai_lama THEN
                    IF v_nilai_lama = v_koreksi.nilai_baru THEN
                        RETURN;
                    END IF;

                    RAISE EXCEPTION 'Nilai berubah sejak koreksi diajukan; koreksi harus diajukan ulang';
                END IF;

                PERFORM set_config('app.bypass_periode', 'on', true);
                UPDATE public.penilaian_mapel
                SET nilai_pengetahuan = NULLIF(v_koreksi.nilai_baru->>'nilai_pengetahuan', '')::numeric,
                    nilai_tugas = NULLIF(v_koreksi.nilai_baru->>'nilai_tugas', '')::numeric,
                    nilai_praktikum = NULLIF(v_koreksi.nilai_baru->>'nilai_praktikum', '')::numeric
                WHERE id_penilaian = v_penilaian.id_penilaian;
                PERFORM set_config('app.bypass_periode', COALESCE(v_bypass_lama, ''), true);
            EXCEPTION
                WHEN OTHERS THEN
                    PERFORM set_config('app.bypass_periode', COALESCE(v_bypass_lama, ''), true);
                    RAISE;
            END
            $function$;

            CREATE OR REPLACE PROCEDURE public.sp_salin_kepribadian(
                p_id_kelas bigint,
                p_dari_periode bigint,
                p_ke_periode bigint
            )
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $procedure$
            DECLARE
                v_user bigint := public.app_user_id();
                v_role text := public.app_role_aktif();
                v_dari public.periode_penilaian%ROWTYPE;
                v_ke public.periode_penilaian%ROWTYPE;
            BEGIN
                SELECT * INTO v_dari FROM public.periode_penilaian WHERE id_periode_penilaian = p_dari_periode;
                SELECT * INTO v_ke FROM public.periode_penilaian WHERE id_periode_penilaian = p_ke_periode FOR SHARE;

                IF v_role <> 'wali_kelas'
                   OR v_user IS NULL
                   OR v_dari.id_semester IS DISTINCT FROM v_ke.id_semester
                   OR v_ke.status <> 'dibuka'
                   OR NOT EXISTS (
                       SELECT 1
                       FROM public.guru AS g
                       JOIN public.penugasan_wali_kelas AS pw ON pw.id_guru = g.id_guru
                       WHERE g.id_pengguna = v_user
                         AND g.is_aktif
                         AND pw.id_kelas = p_id_kelas
                         AND pw.id_semester = v_ke.id_semester
                   ) THEN
                    RAISE EXCEPTION 'Wali kelas tidak berwenang menyalin kepribadian untuk periode ini';
                END IF;

                INSERT INTO public.penilaian_kepribadian
                    (id_keanggotaan, id_periode_penilaian, perilaku, kerajinan, kerapian, kebersihan, id_penginput)
                SELECT kk.id_keanggotaan, p_ke, pk.perilaku, pk.kerajinan, pk.kerapian, pk.kebersihan, v_user
                FROM public.keanggotaan_kelas AS kk
                JOIN public.penilaian_kepribadian AS pk
                  ON pk.id_keanggotaan = kk.id_keanggotaan
                 AND pk.id_periode_penilaian = p_dari_periode
                WHERE kk.id_kelas = p_id_kelas
                  AND kk.id_semester = v_ke.id_semester
                  AND kk.status = 'aktif'
                ON CONFLICT (id_keanggotaan, id_periode_penilaian) DO NOTHING;
            END
            $procedure$;

            CREATE OR REPLACE VIEW public.vw_progres_nilai
                WITH (security_invoker = true)
            AS
            SELECT pm.id_kelas,
                   k.nama_kelas,
                   pm.id_mata_pelajaran,
                   m.nama_mapel,
                   pm.id_guru,
                   g.nama_guru,
                   pp.id_periode_penilaian,
                   pp.label,
                   COUNT(DISTINCT kk.id_keanggotaan)::integer AS jumlah_siswa,
                   COUNT(DISTINCT n.id_keanggotaan) FILTER (
                       WHERE n.nilai_pengetahuan IS NOT NULL
                         AND n.nilai_tugas IS NOT NULL
                         AND (NOT m.punya_praktikum OR n.nilai_praktikum IS NOT NULL)
                   )::integer AS terisi,
                   CASE
                       WHEN COUNT(DISTINCT kk.id_keanggotaan) = 0 THEN 0
                       ELSE ROUND(
                           COUNT(DISTINCT n.id_keanggotaan) FILTER (
                               WHERE n.nilai_pengetahuan IS NOT NULL
                                 AND n.nilai_tugas IS NOT NULL
                                 AND (NOT m.punya_praktikum OR n.nilai_praktikum IS NOT NULL)
                           )::numeric * 100 / COUNT(DISTINCT kk.id_keanggotaan),
                           2
                       )
                   END AS persen
            FROM public.penugasan_mengajar AS pm
            JOIN public.kelas AS k ON k.id_kelas = pm.id_kelas
            JOIN public.mata_pelajaran AS m ON m.id_mata_pelajaran = pm.id_mata_pelajaran
            JOIN public.guru AS g ON g.id_guru = pm.id_guru
            JOIN public.periode_penilaian AS pp ON pp.id_semester = pm.id_semester
            LEFT JOIN public.keanggotaan_kelas AS kk
              ON kk.id_kelas = pm.id_kelas
             AND kk.id_semester = pm.id_semester
             AND kk.status = 'aktif'
            LEFT JOIN public.penilaian_mapel AS n
              ON n.id_keanggotaan = kk.id_keanggotaan
             AND n.id_penugasan_mengajar = pm.id_penugasan_mengajar
             AND n.id_periode_penilaian = pp.id_periode_penilaian
            WHERE public.app_user_id() IS NOT NULL
              AND public.app_role_aktif() IN ('guru_mapel', 'pks_kurikulum', 'kepsek', 'wali_kelas')
              AND (
                  public.app_role_aktif() IN ('pks_kurikulum', 'kepsek')
                  OR (
                      public.app_role_aktif() = 'guru_mapel'
                      AND pm.id_guru = public.fn_id_guru_pengguna(public.app_user_id())
                  )
                  OR (
                      public.app_role_aktif() = 'wali_kelas'
                      AND EXISTS (
                          SELECT 1
                          FROM public.penugasan_wali_kelas AS pw
                          WHERE pw.id_kelas = pm.id_kelas
                            AND pw.id_semester = pm.id_semester
                            AND pw.id_guru = public.fn_id_guru_pengguna(public.app_user_id())
                      )
                  )
              )
            GROUP BY pm.id_kelas, k.nama_kelas, pm.id_mata_pelajaran, m.nama_mapel,
                     pm.id_guru, g.nama_guru, pp.id_periode_penilaian, pp.label;

            CREATE TRIGGER trg_penilaian_mapel_validasi
                BEFORE INSERT OR UPDATE ON public.penilaian_mapel
                FOR EACH ROW EXECUTE FUNCTION public.fn_penilaian_validasi();
            CREATE TRIGGER trg_penilaian_mapel_kunci_rapor
                BEFORE UPDATE OR DELETE ON public.penilaian_mapel
                FOR EACH ROW EXECUTE FUNCTION public.fn_kunci_nilai_rapor();
            CREATE TRIGGER trg_koreksi_nilai_validasi
                BEFORE INSERT OR UPDATE ON public.koreksi_nilai
                FOR EACH ROW EXECUTE FUNCTION public.fn_koreksi_nilai_validasi();
            CREATE TRIGGER trg_penilaian_kepribadian_validasi
                BEFORE INSERT OR UPDATE ON public.penilaian_kepribadian
                FOR EACH ROW EXECUTE FUNCTION public.fn_kepribadian_validasi();
            CREATE TRIGGER trg_penilaian_kepribadian_kunci_rapor
                BEFORE UPDATE OR DELETE ON public.penilaian_kepribadian
                FOR EACH ROW EXECUTE FUNCTION public.fn_kunci_nilai_rapor();
            CREATE TRIGGER trg_nilai_ekskul_validasi
                BEFORE INSERT OR UPDATE ON public.nilai_ekskul
                FOR EACH ROW EXECUTE FUNCTION public.fn_nilai_ekskul_validasi();
            CREATE TRIGGER trg_nilai_ekskul_kunci_rapor
                BEFORE UPDATE OR DELETE ON public.nilai_ekskul
                FOR EACH ROW EXECUTE FUNCTION public.fn_kunci_nilai_rapor();

            CREATE TRIGGER trg_audit_penilaian_mapel
                AFTER INSERT OR UPDATE OR DELETE ON public.penilaian_mapel
                FOR EACH ROW EXECUTE FUNCTION public.fn_audit_trail();
            CREATE TRIGGER trg_audit_koreksi_nilai
                AFTER INSERT OR UPDATE OR DELETE ON public.koreksi_nilai
                FOR EACH ROW EXECUTE FUNCTION public.fn_audit_trail();
            CREATE TRIGGER trg_audit_penilaian_kepribadian
                AFTER INSERT OR UPDATE OR DELETE ON public.penilaian_kepribadian
                FOR EACH ROW EXECUTE FUNCTION public.fn_audit_trail();
            CREATE TRIGGER trg_audit_ekstrakurikuler
                AFTER INSERT OR UPDATE OR DELETE ON public.ekstrakurikuler
                FOR EACH ROW EXECUTE FUNCTION public.fn_audit_trail();
            CREATE TRIGGER trg_audit_nilai_ekskul
                AFTER INSERT OR UPDATE OR DELETE ON public.nilai_ekskul
                FOR EACH ROW EXECUTE FUNCTION public.fn_audit_trail();
            CREATE TRIGGER trg_audit_prestasi_siswa
                AFTER INSERT OR UPDATE OR DELETE ON public.prestasi_siswa
                FOR EACH ROW EXECUTE FUNCTION public.fn_audit_trail();
            CREATE TRIGGER trg_audit_impor_batch
                AFTER INSERT OR UPDATE OR DELETE ON public.impor_batch
                FOR EACH ROW EXECUTE FUNCTION public.fn_audit_trail();
            SQL);

        DB::unprepared(<<<'SQL'
            ALTER TABLE public.skala_deskripsi_capaian ENABLE ROW LEVEL SECURITY;
            ALTER TABLE public.periode_penilaian ENABLE ROW LEVEL SECURITY;
            ALTER TABLE public.penilaian_mapel ENABLE ROW LEVEL SECURITY;
            ALTER TABLE public.koreksi_nilai ENABLE ROW LEVEL SECURITY;
            ALTER TABLE public.penilaian_kepribadian ENABLE ROW LEVEL SECURITY;
            ALTER TABLE public.ekstrakurikuler ENABLE ROW LEVEL SECURITY;
            ALTER TABLE public.nilai_ekskul ENABLE ROW LEVEL SECURITY;
            ALTER TABLE public.prestasi_siswa ENABLE ROW LEVEL SECURITY;
            ALTER TABLE public.impor_batch ENABLE ROW LEVEL SECURITY;
            ALTER TABLE public.impor_baris ENABLE ROW LEVEL SECURITY;

            CREATE POLICY skala_deskripsi_pks_all ON public.skala_deskripsi_capaian
                FOR ALL TO role_pks_kurikulum
                USING (public.app_user_id() IS NOT NULL)
                WITH CHECK (public.app_user_id() IS NOT NULL);
            CREATE POLICY skala_deskripsi_read ON public.skala_deskripsi_capaian
                FOR SELECT TO role_kepsek, role_guru_mapel, role_wali_kelas
                USING (public.app_user_id() IS NOT NULL);

            CREATE POLICY periode_pks_all ON public.periode_penilaian
                FOR ALL TO role_pks_kurikulum
                USING (public.app_user_id() IS NOT NULL)
                WITH CHECK (public.app_user_id() IS NOT NULL);
            CREATE POLICY periode_read ON public.periode_penilaian
                FOR SELECT TO role_kepsek, role_guru_mapel, role_wali_kelas, role_tu, role_siswa, role_pks_kesiswaan
                USING (public.app_user_id() IS NOT NULL);

            CREATE POLICY penilaian_guru_all ON public.penilaian_mapel
                FOR ALL TO role_guru_mapel
                USING (
                    public.app_user_id() IS NOT NULL
                    AND EXISTS (
                        SELECT 1 FROM public.penugasan_mengajar AS pm
                        WHERE pm.id_penugasan_mengajar = penilaian_mapel.id_penugasan_mengajar
                          AND pm.id_guru = public.fn_id_guru_pengguna(public.app_user_id())
                    )
                )
                WITH CHECK (
                    public.app_user_id() IS NOT NULL
                    AND id_penginput = public.app_user_id()
                    AND EXISTS (
                        SELECT 1 FROM public.penugasan_mengajar AS pm
                        WHERE pm.id_penugasan_mengajar = penilaian_mapel.id_penugasan_mengajar
                          AND pm.id_guru = public.fn_id_guru_pengguna(public.app_user_id())
                    )
                );
            CREATE POLICY penilaian_wali_select ON public.penilaian_mapel
                FOR SELECT TO role_wali_kelas
                USING (
                    public.app_user_id() IS NOT NULL
                    AND EXISTS (
                        SELECT 1
                        FROM public.keanggotaan_kelas AS kk
                        JOIN public.penugasan_wali_kelas AS pw
                          ON pw.id_kelas = kk.id_kelas AND pw.id_semester = kk.id_semester
                        WHERE kk.id_keanggotaan = penilaian_mapel.id_keanggotaan
                          AND kk.status = 'aktif'
                          AND pw.id_guru = public.fn_id_guru_pengguna(public.app_user_id())
                    )
                );
            CREATE POLICY penilaian_management_select ON public.penilaian_mapel
                FOR SELECT TO role_pks_kurikulum, role_kepsek
                USING (public.app_user_id() IS NOT NULL);

            CREATE POLICY koreksi_guru_select ON public.koreksi_nilai
                FOR SELECT TO role_guru_mapel
                USING (
                    public.app_user_id() IS NOT NULL
                    AND id_pengaju = public.app_user_id()
                );
            CREATE POLICY koreksi_guru_insert ON public.koreksi_nilai
                FOR INSERT TO role_guru_mapel
                WITH CHECK (
                    public.app_user_id() IS NOT NULL
                    AND id_pengaju = public.app_user_id()
                );
            CREATE POLICY koreksi_pks_select ON public.koreksi_nilai
                FOR SELECT TO role_pks_kurikulum
                USING (public.app_user_id() IS NOT NULL);
            CREATE POLICY koreksi_pks_update ON public.koreksi_nilai
                FOR UPDATE TO role_pks_kurikulum
                USING (public.app_user_id() IS NOT NULL)
                WITH CHECK (
                    public.app_user_id() IS NOT NULL
                    AND id_pemutus = public.app_user_id()
                );

            CREATE POLICY kepribadian_wali_all ON public.penilaian_kepribadian
                FOR ALL TO role_wali_kelas
                USING (
                    public.app_user_id() IS NOT NULL
                    AND EXISTS (
                        SELECT 1 FROM public.keanggotaan_kelas AS kk
                        JOIN public.penugasan_wali_kelas AS pw
                          ON pw.id_kelas = kk.id_kelas AND pw.id_semester = kk.id_semester
                        WHERE kk.id_keanggotaan = penilaian_kepribadian.id_keanggotaan
                          AND kk.status = 'aktif'
                          AND pw.id_guru = public.fn_id_guru_pengguna(public.app_user_id())
                    )
                )
                WITH CHECK (
                    public.app_user_id() IS NOT NULL
                    AND id_penginput = public.app_user_id()
                    AND EXISTS (
                        SELECT 1 FROM public.keanggotaan_kelas AS kk
                        JOIN public.penugasan_wali_kelas AS pw
                          ON pw.id_kelas = kk.id_kelas AND pw.id_semester = kk.id_semester
                        WHERE kk.id_keanggotaan = penilaian_kepribadian.id_keanggotaan
                          AND kk.status = 'aktif'
                          AND pw.id_guru = public.fn_id_guru_pengguna(public.app_user_id())
                    )
                );
            CREATE POLICY kepribadian_management_select ON public.penilaian_kepribadian
                FOR SELECT TO role_pks_kurikulum, role_kepsek
                USING (public.app_user_id() IS NOT NULL);

            CREATE POLICY ekskul_pks_all ON public.ekstrakurikuler
                FOR ALL TO role_pks_kesiswaan
                USING (public.app_user_id() IS NOT NULL)
                WITH CHECK (public.app_user_id() IS NOT NULL);
            CREATE POLICY ekskul_read ON public.ekstrakurikuler
                FOR SELECT TO role_kepsek, role_pks_kurikulum, role_wali_kelas
                USING (public.app_user_id() IS NOT NULL);

            CREATE POLICY nilai_ekskul_pks_all ON public.nilai_ekskul
                FOR ALL TO role_pks_kesiswaan
                USING (public.app_user_id() IS NOT NULL)
                WITH CHECK (public.app_user_id() IS NOT NULL AND id_penginput = public.app_user_id());
            CREATE POLICY nilai_ekskul_wali_all ON public.nilai_ekskul
                FOR ALL TO role_wali_kelas
                USING (
                    public.app_user_id() IS NOT NULL
                    AND EXISTS (
                        SELECT 1 FROM public.guru AS g
                        JOIN public.penugasan_wali_kelas AS pw ON pw.id_guru = g.id_guru
                        JOIN public.keanggotaan_kelas AS kk
                          ON kk.id_kelas = pw.id_kelas
                         AND kk.id_semester = pw.id_semester
                         AND kk.id_siswa = nilai_ekskul.id_siswa
                         AND kk.id_semester = nilai_ekskul.id_semester
                         AND kk.status = 'aktif'
                        WHERE g.id_pengguna = public.app_user_id() AND g.is_aktif
                    )
                )
                WITH CHECK (
                    public.app_user_id() IS NOT NULL
                    AND id_penginput = public.app_user_id()
                    AND EXISTS (
                        SELECT 1 FROM public.guru AS g
                        JOIN public.penugasan_wali_kelas AS pw ON pw.id_guru = g.id_guru
                        JOIN public.keanggotaan_kelas AS kk
                          ON kk.id_kelas = pw.id_kelas
                         AND kk.id_semester = pw.id_semester
                         AND kk.id_siswa = nilai_ekskul.id_siswa
                         AND kk.id_semester = nilai_ekskul.id_semester
                         AND kk.status = 'aktif'
                        WHERE g.id_pengguna = public.app_user_id() AND g.is_aktif
                    )
                );
            CREATE POLICY nilai_ekskul_read ON public.nilai_ekskul
                FOR SELECT TO role_kepsek, role_pks_kurikulum
                USING (public.app_user_id() IS NOT NULL);

            CREATE POLICY prestasi_pks_all ON public.prestasi_siswa
                FOR ALL TO role_pks_kesiswaan
                USING (public.app_user_id() IS NOT NULL)
                WITH CHECK (public.app_user_id() IS NOT NULL AND id_pencatat = public.app_user_id());
            CREATE POLICY prestasi_wali_select ON public.prestasi_siswa
                FOR SELECT TO role_wali_kelas
                USING (
                    public.app_user_id() IS NOT NULL
                    AND EXISTS (
                        SELECT 1 FROM public.keanggotaan_kelas AS kk
                        JOIN public.penugasan_wali_kelas AS pw
                          ON pw.id_kelas = kk.id_kelas AND pw.id_semester = kk.id_semester
                        WHERE kk.id_siswa = prestasi_siswa.id_siswa
                          AND kk.id_semester = prestasi_siswa.id_semester
                          AND kk.status = 'aktif'
                          AND pw.id_guru = public.fn_id_guru_pengguna(public.app_user_id())
                    )
                );
            CREATE POLICY prestasi_read ON public.prestasi_siswa
                FOR SELECT TO role_kepsek, role_pks_kurikulum
                USING (public.app_user_id() IS NOT NULL);

            CREATE POLICY impor_batch_owner_all ON public.impor_batch
                FOR ALL TO role_guru_mapel, role_wali_kelas, role_pks_kesiswaan, role_admin
                USING (public.app_user_id() IS NOT NULL AND id_pengunggah = public.app_user_id())
                WITH CHECK (public.app_user_id() IS NOT NULL AND id_pengunggah = public.app_user_id());
            CREATE POLICY impor_batch_pks_select ON public.impor_batch
                FOR SELECT TO role_pks_kurikulum
                USING (public.app_user_id() IS NOT NULL);
            CREATE POLICY impor_baris_batch_owner_all ON public.impor_baris
                FOR ALL TO role_guru_mapel, role_wali_kelas, role_pks_kesiswaan, role_admin
                USING (
                    public.app_user_id() IS NOT NULL
                    AND EXISTS (
                        SELECT 1 FROM public.impor_batch AS b
                        WHERE b.id_impor_batch = impor_baris.id_impor_batch
                          AND b.id_pengunggah = public.app_user_id()
                    )
                )
                WITH CHECK (
                    public.app_user_id() IS NOT NULL
                    AND EXISTS (
                        SELECT 1 FROM public.impor_batch AS b
                        WHERE b.id_impor_batch = impor_baris.id_impor_batch
                          AND b.id_pengunggah = public.app_user_id()
                    )
                );
            SQL);

        DB::unprepared(<<<'SQL'
            GRANT SELECT ON public.skala_deskripsi_capaian TO role_pks_kurikulum, role_guru_mapel, role_wali_kelas, role_kepsek;
            GRANT INSERT, UPDATE, DELETE ON public.skala_deskripsi_capaian TO role_pks_kurikulum;
            GRANT USAGE, SELECT ON SEQUENCE public.skala_deskripsi_capaian_id_skala_seq TO role_pks_kurikulum;
            GRANT SELECT ON public.periode_penilaian TO role_pks_kurikulum, role_guru_mapel, role_wali_kelas, role_kepsek, role_tu, role_siswa, role_pks_kesiswaan;
            GRANT INSERT, UPDATE, DELETE ON public.periode_penilaian TO role_pks_kurikulum;
            GRANT USAGE, SELECT ON SEQUENCE public.periode_penilaian_id_periode_penilaian_seq TO role_pks_kurikulum;
            GRANT EXECUTE ON PROCEDURE public.sp_buat_periode_standar(bigint) TO role_pks_kurikulum;

            GRANT SELECT ON public.penilaian_mapel TO role_guru_mapel, role_wali_kelas, role_pks_kurikulum, role_kepsek;
            GRANT INSERT (id_keanggotaan, id_penugasan_mengajar, id_periode_penilaian, nilai_pengetahuan, nilai_tugas, nilai_praktikum, id_penginput)
                ON public.penilaian_mapel TO role_guru_mapel;
            GRANT UPDATE (nilai_pengetahuan, nilai_tugas, nilai_praktikum, id_penginput, diperbarui_pada)
                ON public.penilaian_mapel TO role_guru_mapel;
            GRANT USAGE, SELECT ON SEQUENCE public.penilaian_mapel_id_penilaian_seq TO role_guru_mapel;

            GRANT SELECT ON public.koreksi_nilai TO role_guru_mapel, role_pks_kurikulum;
            GRANT INSERT (id_penilaian, nilai_lama, nilai_baru, alasan, id_pengaju)
                ON public.koreksi_nilai TO role_guru_mapel;
            GRANT UPDATE (status, id_pemutus, catatan_pemutus, diputuskan_pada)
                ON public.koreksi_nilai TO role_pks_kurikulum;
            GRANT USAGE, SELECT ON SEQUENCE public.koreksi_nilai_id_koreksi_seq TO role_guru_mapel;
            GRANT EXECUTE ON FUNCTION public.sp_terapkan_koreksi_nilai(bigint,bigint) TO role_pks_kurikulum;

            GRANT SELECT ON public.penilaian_kepribadian TO role_wali_kelas, role_pks_kurikulum, role_kepsek;
            GRANT INSERT (id_keanggotaan, id_periode_penilaian, perilaku, kerajinan, kerapian, kebersihan, id_penginput)
                ON public.penilaian_kepribadian TO role_wali_kelas;
            GRANT UPDATE (perilaku, kerajinan, kerapian, kebersihan, id_penginput)
                ON public.penilaian_kepribadian TO role_wali_kelas;
            GRANT USAGE, SELECT ON SEQUENCE public.penilaian_kepribadian_id_penilaian_kepribadian_seq TO role_wali_kelas;
            GRANT EXECUTE ON PROCEDURE public.sp_salin_kepribadian(bigint,bigint,bigint) TO role_wali_kelas;

            GRANT SELECT ON public.ekstrakurikuler TO role_pks_kesiswaan, role_kepsek, role_pks_kurikulum, role_wali_kelas;
            GRANT INSERT, UPDATE, DELETE ON public.ekstrakurikuler TO role_pks_kesiswaan;
            GRANT USAGE, SELECT ON SEQUENCE public.ekstrakurikuler_id_ekskul_seq TO role_pks_kesiswaan;
            GRANT SELECT ON public.nilai_ekskul TO role_pks_kesiswaan, role_wali_kelas, role_kepsek, role_pks_kurikulum;
            GRANT INSERT, UPDATE ON public.nilai_ekskul TO role_pks_kesiswaan, role_wali_kelas;
            GRANT USAGE, SELECT ON SEQUENCE public.nilai_ekskul_id_nilai_ekskul_seq TO role_pks_kesiswaan, role_wali_kelas;
            GRANT SELECT ON public.prestasi_siswa TO role_pks_kesiswaan, role_wali_kelas, role_kepsek, role_pks_kurikulum;
            GRANT INSERT, UPDATE, DELETE ON public.prestasi_siswa TO role_pks_kesiswaan;
            GRANT USAGE, SELECT ON SEQUENCE public.prestasi_siswa_id_prestasi_seq TO role_pks_kesiswaan;

            GRANT SELECT, INSERT, UPDATE ON public.impor_batch TO role_guru_mapel, role_wali_kelas, role_pks_kesiswaan, role_admin;
            GRANT USAGE, SELECT ON SEQUENCE public.impor_batch_id_impor_batch_seq TO role_guru_mapel, role_wali_kelas, role_pks_kesiswaan, role_admin;
            GRANT SELECT, INSERT, UPDATE, DELETE ON public.impor_baris TO role_guru_mapel, role_wali_kelas, role_pks_kesiswaan, role_admin;
            GRANT USAGE, SELECT ON SEQUENCE public.impor_baris_id_impor_baris_seq TO role_guru_mapel, role_wali_kelas, role_pks_kesiswaan, role_admin;

            GRANT SELECT ON public.vw_progres_nilai TO role_guru_mapel, role_wali_kelas, role_pks_kurikulum, role_kepsek;
            GRANT EXECUTE ON FUNCTION public.fn_deskripsi_capaian(numeric,numeric)
                TO role_guru_mapel, role_wali_kelas, role_pks_kurikulum, role_kepsek, role_tu, role_siswa;

            ALTER TABLE public.skala_deskripsi_capaian OWNER TO app_owner;
            ALTER SEQUENCE public.skala_deskripsi_capaian_id_skala_seq OWNER TO app_owner;
            ALTER TABLE public.periode_penilaian OWNER TO app_owner;
            ALTER SEQUENCE public.periode_penilaian_id_periode_penilaian_seq OWNER TO app_owner;
            ALTER TABLE public.penilaian_mapel OWNER TO app_owner;
            ALTER SEQUENCE public.penilaian_mapel_id_penilaian_seq OWNER TO app_owner;
            ALTER TABLE public.koreksi_nilai OWNER TO app_owner;
            ALTER SEQUENCE public.koreksi_nilai_id_koreksi_seq OWNER TO app_owner;
            ALTER TABLE public.penilaian_kepribadian OWNER TO app_owner;
            ALTER SEQUENCE public.penilaian_kepribadian_id_penilaian_kepribadian_seq OWNER TO app_owner;
            ALTER TABLE public.ekstrakurikuler OWNER TO app_owner;
            ALTER SEQUENCE public.ekstrakurikuler_id_ekskul_seq OWNER TO app_owner;
            ALTER TABLE public.nilai_ekskul OWNER TO app_owner;
            ALTER SEQUENCE public.nilai_ekskul_id_nilai_ekskul_seq OWNER TO app_owner;
            ALTER TABLE public.prestasi_siswa OWNER TO app_owner;
            ALTER SEQUENCE public.prestasi_siswa_id_prestasi_seq OWNER TO app_owner;
            ALTER TABLE public.impor_batch OWNER TO app_owner;
            ALTER SEQUENCE public.impor_batch_id_impor_batch_seq OWNER TO app_owner;
            ALTER TABLE public.impor_baris OWNER TO app_owner;
            ALTER SEQUENCE public.impor_baris_id_impor_baris_seq OWNER TO app_owner;

            REVOKE ALL ON FUNCTION public.fn_deskripsi_capaian(numeric,numeric) FROM PUBLIC;
            REVOKE ALL ON PROCEDURE public.sp_buat_periode_standar(bigint) FROM PUBLIC;
            REVOKE ALL ON FUNCTION public.fn_penilaian_validasi() FROM PUBLIC;
            REVOKE ALL ON FUNCTION public.fn_koreksi_nilai_validasi() FROM PUBLIC;
            REVOKE ALL ON FUNCTION public.fn_kepribadian_validasi() FROM PUBLIC;
            REVOKE ALL ON FUNCTION public.fn_nilai_ekskul_validasi() FROM PUBLIC;
            REVOKE ALL ON FUNCTION public.fn_kunci_nilai_rapor() FROM PUBLIC;
            REVOKE ALL ON FUNCTION public.sp_terapkan_koreksi_nilai(bigint,bigint) FROM PUBLIC;
            REVOKE ALL ON PROCEDURE public.sp_salin_kepribadian(bigint,bigint,bigint) FROM PUBLIC;

            ALTER FUNCTION public.fn_deskripsi_capaian(numeric,numeric) OWNER TO app_owner;
            ALTER PROCEDURE public.sp_buat_periode_standar(bigint) OWNER TO app_owner;
            ALTER FUNCTION public.fn_penilaian_validasi() OWNER TO app_owner;
            ALTER FUNCTION public.fn_koreksi_nilai_validasi() OWNER TO app_owner;
            ALTER FUNCTION public.fn_kepribadian_validasi() OWNER TO app_owner;
            ALTER FUNCTION public.fn_nilai_ekskul_validasi() OWNER TO app_owner;
            ALTER FUNCTION public.fn_kunci_nilai_rapor() OWNER TO app_owner;
            ALTER FUNCTION public.sp_terapkan_koreksi_nilai(bigint,bigint) OWNER TO app_owner;
            ALTER PROCEDURE public.sp_salin_kepribadian(bigint,bigint,bigint) OWNER TO app_owner;
            SQL);
    }

    public function down(): void
    {
        throw new RuntimeException('Migration P5 bersifat forward-only untuk menjaga data penilaian dan impor.');
    }
};
