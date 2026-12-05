<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Alur rapor P6 hanya dapat dipasang pada PostgreSQL.');
        }

        $migrationDatabase = DB::connection()->selectOne('SELECT current_database() AS database_name')->database_name;
        $maintenance = DB::connection('pgsql_maintenance');
        $maintenanceDatabase = $maintenance->selectOne('SELECT current_database() AS database_name')->database_name;
        if ($maintenanceDatabase !== $migrationDatabase) {
            throw new RuntimeException('Koneksi maintenance harus menunjuk ke database migrasi yang sama.');
        }

        $maintenance->statement(
            'GRANT REFERENCES ON TABLE public.keanggotaan_kelas, public.periode_penilaian, public.mata_pelajaran, public.pengguna TO app_owner'
        );
        $maintenance->statement(
            'GRANT UPDATE (id_keanggotaan) ON TABLE public.keanggotaan_kelas TO app_owner'
        );
        $maintenance->statement('GRANT SELECT ON TABLE public.pengaturan_sistem TO app_owner');
        $maintenance->statement(
            'GRANT TRIGGER ON TABLE public.rapor, public.detail_rapor, public.penilaian_mapel, public.penilaian_kepribadian, public.nilai_ekskul TO app_owner'
        );
        $maintenance->statement('ALTER TABLE public.rapor OWNER TO app_owner');
        $maintenance->statement('ALTER TABLE public.detail_rapor OWNER TO app_owner');
        $maintenance->statement('ALTER SEQUENCE public.rapor_id_rapor_seq OWNER TO app_owner');
        $maintenance->statement('ALTER SEQUENCE public.detail_rapor_id_detail_rapor_seq OWNER TO app_owner');

        DB::unprepared(<<<'SQL'
            ALTER TABLE public.rapor
                DROP CONSTRAINT IF EXISTS rapor_id_anggota_id_semester_key;

            ALTER TABLE public.rapor
                ADD COLUMN id_keanggotaan bigint GENERATED ALWAYS AS (id_anggota) STORED,
                ADD COLUMN id_periode_penilaian bigint,
                ADD COLUMN nomor_urut smallint,
                ADD COLUMN fase char(1),
                ADD COLUMN status varchar(12) NOT NULL DEFAULT 'draf',
                ADD COLUMN jumlah_terlambat smallint NOT NULL DEFAULT 0,
                ADD COLUMN id_wali_kelas_snapshot bigint,
                ADD COLUMN nama_wali_snapshot varchar(180),
                ADD COLUMN nama_kelas_snapshot varchar(120),
                ADD COLUMN nis_snapshot varchar(30),
                ADD COLUMN nisn_snapshot varchar(30),
                ADD COLUMN nama_siswa_snapshot varchar(180),
                ADD COLUMN perilaku_snapshot char(1),
                ADD COLUMN kerajinan_snapshot char(1),
                ADD COLUMN kerapian_snapshot char(1),
                ADD COLUMN kebersihan_snapshot char(1),
                ADD COLUMN ekstrakurikuler_snapshot jsonb NOT NULL DEFAULT '[]'::jsonb,
                ADD COLUMN prestasi_snapshot jsonb NOT NULL DEFAULT '[]'::jsonb,
                ADD COLUMN difinalisasi_oleh bigint,
                ADD COLUMN difinalisasi_pada timestamptz,
                ADD COLUMN diajukan_oleh bigint,
                ADD COLUMN diajukan_pada timestamptz,
                ADD COLUMN disahkan_oleh bigint,
                ADD COLUMN disahkan_pada timestamptz,
                ADD COLUMN dirilis_oleh bigint,
                ADD COLUMN dirilis_pada timestamptz,
                ADD COLUMN nomor_dokumen varchar(60),
                ADD COLUMN kode_verifikasi varchar(32),
                ADD COLUMN hash_dokumen char(64),
                ADD CONSTRAINT rapor_id_keanggotaan_fkey
                    FOREIGN KEY (id_keanggotaan) REFERENCES public.keanggotaan_kelas (id_keanggotaan) ON DELETE RESTRICT,
                ADD CONSTRAINT rapor_id_periode_penilaian_fkey
                    FOREIGN KEY (id_periode_penilaian) REFERENCES public.periode_penilaian (id_periode_penilaian) ON DELETE RESTRICT,
                ADD CONSTRAINT rapor_status_p6_ck
                    CHECK (status IN ('draf', 'final', 'diajukan', 'disahkan', 'dirilis')),
                ADD CONSTRAINT rapor_fase_p6_ck
                    CHECK (fase IS NULL OR fase IN ('E', 'F')),
                ADD CONSTRAINT rapor_nomor_urut_p6_ck
                    CHECK (nomor_urut IS NULL OR nomor_urut > 0),
                ADD CONSTRAINT rapor_jumlah_terlambat_p6_ck
                    CHECK (jumlah_terlambat >= 0),
                ADD CONSTRAINT rapor_hash_dokumen_p6_ck
                    CHECK (hash_dokumen IS NULL OR hash_dokumen ~ '^[0-9a-f]{64}$');

            CREATE UNIQUE INDEX rapor_keanggotaan_periode_p6_uq
                ON public.rapor (id_keanggotaan, id_periode_penilaian)
                WHERE id_periode_penilaian IS NOT NULL;
            CREATE UNIQUE INDEX rapor_nomor_dokumen_p6_uq
                ON public.rapor (nomor_dokumen)
                WHERE nomor_dokumen IS NOT NULL;
            CREATE UNIQUE INDEX rapor_kode_verifikasi_p6_uq
                ON public.rapor (kode_verifikasi)
                WHERE kode_verifikasi IS NOT NULL;
            CREATE INDEX rapor_status_periode_p6_idx
                ON public.rapor (status, id_periode_penilaian, id_anggota);

            ALTER TABLE public.detail_rapor
                ADD COLUMN jenis_baris varchar(12) NOT NULL DEFAULT 'mapel',
                ADD COLUMN kelompok varchar(32) NOT NULL DEFAULT 'wajib',
                ADD COLUMN urutan smallint NOT NULL DEFAULT 1,
                ADD COLUMN id_mata_pelajaran bigint GENERATED ALWAYS AS (id_mapel) STORED,
                ADD COLUMN nama_mapel_snapshot varchar(180),
                ADD COLUMN kktp_snapshot numeric(5,2),
                ADD COLUMN nilai_pengetahuan numeric(5,2),
                ADD COLUMN nilai_tugas numeric(5,2),
                ADD COLUMN deskripsi_capaian text,
                ADD CONSTRAINT detail_rapor_jenis_baris_p6_ck
                    CHECK (jenis_baris IN ('mapel', 'praktikum')),
                ADD CONSTRAINT detail_rapor_nilai_pengetahuan_p6_ck
                    CHECK (nilai_pengetahuan IS NULL OR nilai_pengetahuan BETWEEN 0 AND 100),
                ADD CONSTRAINT detail_rapor_nilai_tugas_p6_ck
                    CHECK (nilai_tugas IS NULL OR nilai_tugas BETWEEN 0 AND 100),
                ADD CONSTRAINT detail_rapor_kktp_p6_ck
                    CHECK (kktp_snapshot IS NULL OR kktp_snapshot BETWEEN 0 AND 100);

            ALTER TABLE public.detail_rapor
                ADD CONSTRAINT detail_rapor_id_mata_pelajaran_p6_fkey
                    FOREIGN KEY (id_mata_pelajaran) REFERENCES public.mata_pelajaran (id_mata_pelajaran) ON DELETE RESTRICT;

            CREATE INDEX detail_rapor_urutan_p6_idx
                ON public.detail_rapor (id_rapor, jenis_baris, kelompok, urutan);

            CREATE TABLE public.tanda_tangan_pengguna (
                id_tanda_tangan bigserial PRIMARY KEY,
                id_pengguna bigint NOT NULL REFERENCES public.pengguna (id_pengguna) ON DELETE RESTRICT,
                metode varchar(10) NOT NULL CHECK (metode IN ('gambar', 'unggah')),
                path_berkas varchar(255) NOT NULL UNIQUE,
                mime varchar(80) NOT NULL CHECK (mime = 'image/png'),
                ukuran integer NOT NULL CHECK (ukuran BETWEEN 1 AND 2097152),
                sha256 char(64) NOT NULL CHECK (sha256 ~ '^[0-9a-f]{64}$'),
                is_aktif boolean NOT NULL DEFAULT true,
                dibuat_pada timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
                dicabut_pada timestamptz
            );
            CREATE UNIQUE INDEX tanda_tangan_pengguna_satu_aktif_p6_uq
                ON public.tanda_tangan_pengguna (id_pengguna)
                WHERE is_aktif;
            CREATE INDEX tanda_tangan_pengguna_riwayat_p6_idx
                ON public.tanda_tangan_pengguna (id_pengguna, dibuat_pada DESC);

            CREATE TABLE public.tanda_tangan_dokumen (
                id bigserial PRIMARY KEY,
                jenis_dokumen varchar(20) NOT NULL
                    CHECK (jenis_dokumen IN ('rapor', 'jadwal', 'kartu_pelajar')),
                id_dokumen bigint NOT NULL,
                peran varchar(12) NOT NULL CHECK (peran IN ('wali_kelas', 'kepsek')),
                id_pengguna bigint NOT NULL REFERENCES public.pengguna (id_pengguna) ON DELETE RESTRICT,
                nama_snapshot varchar(180) NOT NULL,
                jabatan_snapshot varchar(120) NOT NULL,
                path_berkas_salinan varchar(255) NOT NULL UNIQUE,
                ditandatangani_pada timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
                hash_dokumen char(64),
                status varchar(12) NOT NULL DEFAULT 'berlaku'
                    CHECK (status IN ('berlaku', 'dibatalkan')),
                alasan_batal text,
                dibatalkan_pada timestamptz,
                dibatalkan_oleh bigint REFERENCES public.pengguna (id_pengguna) ON DELETE RESTRICT,
                kode_verifikasi_snapshot varchar(32),
                nomor_dokumen_snapshot varchar(60),
                CONSTRAINT tanda_tangan_dokumen_pembatalan_p6_ck
                    CHECK (
                        (status = 'berlaku' AND dibatalkan_pada IS NULL AND dibatalkan_oleh IS NULL)
                        OR (status = 'dibatalkan' AND dibatalkan_pada IS NOT NULL AND dibatalkan_oleh IS NOT NULL)
                    ),
                CONSTRAINT tanda_tangan_dokumen_hash_p6_ck
                    CHECK (hash_dokumen IS NULL OR hash_dokumen ~ '^[0-9a-f]{64}$')
            );
            CREATE UNIQUE INDEX tanda_tangan_dokumen_satu_berlaku_p6_uq
                ON public.tanda_tangan_dokumen (jenis_dokumen, id_dokumen, peran)
                WHERE status = 'berlaku';
            CREATE INDEX tanda_tangan_dokumen_verifikasi_p6_idx
                ON public.tanda_tangan_dokumen (kode_verifikasi_snapshot)
                WHERE kode_verifikasi_snapshot IS NOT NULL;
            CREATE INDEX tanda_tangan_dokumen_dokumen_p6_idx
                ON public.tanda_tangan_dokumen (jenis_dokumen, id_dokumen, ditandatangani_pada DESC);

            CREATE TABLE public.cetak_dokumen (
                id_cetak bigserial PRIMARY KEY,
                jenis_dokumen varchar(20) NOT NULL
                    CHECK (jenis_dokumen IN ('rapor', 'kartu_pelajar', 'jadwal', 'legger')),
                id_dokumen bigint NOT NULL,
                id_pencetak bigint NOT NULL REFERENCES public.pengguna (id_pengguna) ON DELETE RESTRICT,
                role_saat_cetak varchar(32) NOT NULL,
                dicetak_pada timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
                jumlah_lembar smallint NOT NULL DEFAULT 1 CHECK (jumlah_lembar > 0),
                ip inet,
                hash_dokumen char(64) CHECK (hash_dokumen IS NULL OR hash_dokumen ~ '^[0-9a-f]{64}$')
            );
            CREATE INDEX cetak_dokumen_riwayat_p6_idx
                ON public.cetak_dokumen (jenis_dokumen, id_dokumen, dicetak_pada DESC);

            CREATE TABLE public.urutan_dokumen (
                jenis varchar(20) NOT NULL CHECK (jenis IN ('rapor', 'jadwal', 'kartu_pelajar', 'legger')),
                tahun integer NOT NULL CHECK (tahun BETWEEN 2000 AND 9999),
                terakhir integer NOT NULL DEFAULT 0 CHECK (terakhir >= 0),
                PRIMARY KEY (jenis, tahun)
            );

            CREATE VIEW public.vw_nomor_urut_kelas AS
            SELECT
                kk.id_keanggotaan,
                kk.id_kelas,
                kk.id_semester,
                row_number() OVER (
                    PARTITION BY kk.id_kelas, kk.id_semester
                    ORDER BY s.nama_lengkap, s.id_siswa
                )::smallint AS nomor_urut
            FROM public.keanggotaan_kelas AS kk
            JOIN public.siswa AS s ON s.id_siswa = kk.id_siswa
            WHERE kk.status = 'aktif';
            SQL);

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.fn_nomor_dokumen(p_jenis varchar, p_tahun integer)
            RETURNS varchar
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
            DECLARE
                v_terakhir integer;
                v_awalan varchar(3);
            BEGIN
                v_awalan := CASE p_jenis
                    WHEN 'rapor' THEN 'RPR'
                    WHEN 'jadwal' THEN 'JDL'
                    WHEN 'kartu_pelajar' THEN 'KRT'
                    WHEN 'legger' THEN 'LGR'
                    ELSE NULL
                END;
                IF v_awalan IS NULL OR p_tahun NOT BETWEEN 2000 AND 9999 THEN
                    RAISE EXCEPTION 'Jenis atau tahun dokumen tidak valid.';
                END IF;

                INSERT INTO public.urutan_dokumen (jenis, tahun, terakhir)
                VALUES (p_jenis, p_tahun, 1)
                ON CONFLICT (jenis, tahun)
                DO UPDATE SET terakhir = public.urutan_dokumen.terakhir + 1
                RETURNING terakhir INTO v_terakhir;

                RETURN format('%s/%s/%s', v_awalan, p_tahun, lpad(v_terakhir::text, 5, '0'));
            END
            $function$;

            CREATE OR REPLACE FUNCTION public.fn_kode_verifikasi()
            RETURNS varchar
            LANGUAGE sql
            VOLATILE
            SET search_path = pg_catalog
            AS $function$
                SELECT replace(gen_random_uuid()::text, '-', '')
            $function$;

            CREATE OR REPLACE FUNCTION public.fn_cek_kelengkapan_rapor(
                p_id_kelas bigint,
                p_id_periode bigint
            )
            RETURNS TABLE(id_siswa bigint, nama text, item_kurang text)
            LANGUAGE sql
            STABLE
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
                WITH period AS (
                    SELECT id_semester
                    FROM public.periode_penilaian
                    WHERE id_periode_penilaian = p_id_periode
                ),
                anggota AS (
                    SELECT kk.id_keanggotaan, kk.id_siswa, kk.id_kelas, kk.id_semester, s.nama_lengkap
                    FROM public.keanggotaan_kelas AS kk
                    JOIN public.siswa AS s ON s.id_siswa = kk.id_siswa
                    JOIN period AS p ON p.id_semester = kk.id_semester
                    WHERE kk.id_kelas = p_id_kelas
                      AND kk.status = 'aktif'
                ),
                kekurangan AS (
                    SELECT a.id_siswa, a.nama_lengkap,
                           format('Nilai %s belum lengkap', mp.nama_mapel) AS item
                    FROM anggota AS a
                    JOIN public.kelas_mapel AS cm ON cm.id_kelas = a.id_kelas
                    JOIN public.mata_pelajaran AS mp
                      ON mp.id_mata_pelajaran = cm.id_mata_pelajaran
                    LEFT JOIN LATERAL (
                        SELECT pm.id_penugasan_mengajar
                        FROM public.penugasan_mengajar AS pm
                        WHERE pm.id_kelas = a.id_kelas
                          AND pm.id_semester = a.id_semester
                          AND pm.id_mata_pelajaran = cm.id_mata_pelajaran
                        ORDER BY pm.id_penugasan_mengajar
                        LIMIT 1
                    ) AS tugas ON true
                    LEFT JOIN public.penilaian_mapel AS n
                      ON n.id_keanggotaan = a.id_keanggotaan
                     AND n.id_penugasan_mengajar = tugas.id_penugasan_mengajar
                     AND n.id_periode_penilaian = p_id_periode
                    WHERE tugas.id_penugasan_mengajar IS NULL
                       OR n.id_penilaian IS NULL
                       OR n.nilai_pengetahuan IS NULL
                       OR n.nilai_tugas IS NULL
                       OR (mp.punya_praktikum AND n.nilai_praktikum IS NULL)

                    UNION ALL

                    SELECT a.id_siswa, a.nama_lengkap, 'Kepribadian belum lengkap'::text
                    FROM anggota AS a
                    LEFT JOIN public.penilaian_kepribadian AS pk
                      ON pk.id_keanggotaan = a.id_keanggotaan
                     AND pk.id_periode_penilaian = p_id_periode
                    WHERE pk.id_penilaian_kepribadian IS NULL
                       OR pk.perilaku IS NULL
                       OR pk.kerajinan IS NULL
                       OR pk.kerapian IS NULL
                       OR pk.kebersihan IS NULL
                )
                SELECT k.id_siswa,
                       k.nama_lengkap::text,
                       string_agg(k.item, '; ' ORDER BY k.item)
                FROM kekurangan AS k
                GROUP BY k.id_siswa, k.nama_lengkap
            $function$;

            CREATE OR REPLACE FUNCTION public.fn_konten_kanonik_rapor(p_id_rapor bigint)
            RETURNS jsonb
            LANGUAGE sql
            STABLE
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
                SELECT jsonb_build_object(
                    'identitas', jsonb_build_object(
                        'nama_siswa', COALESCE(r.nama_siswa_snapshot, s.nama_lengkap),
                        'nis', COALESCE(r.nis_snapshot, s.nis),
                        'nisn', COALESCE(r.nisn_snapshot, s.nisn),
                        'nama_kelas', COALESCE(r.nama_kelas_snapshot, k.nama_kelas),
                        'nama_wali', COALESCE(r.nama_wali_snapshot, w.nama_guru),
                        'fase', COALESCE(
                            r.fase,
                            CASE WHEN t.nama_tingkat IN ('X', '10', '10.0') THEN 'E' ELSE 'F' END
                        ),
                        'nomor_urut', r.nomor_urut
                    ),
                    'periode', jsonb_build_object(
                        'judul', pp.judul_rapor,
                        'tanggal_rapor', pp.tanggal_rapor,
                        'id_semester', pp.id_semester
                    ),
                    'nilai', COALESCE((
                        SELECT jsonb_agg(
                            jsonb_build_object(
                                'jenis_baris', d.jenis_baris,
                                'kelompok', d.kelompok,
                                'urutan', d.urutan,
                                'nama_mapel', d.nama_mapel_snapshot,
                                'kktp', d.kktp_snapshot,
                                'nilai_pengetahuan', d.nilai_pengetahuan,
                                'nilai_tugas', d.nilai_tugas,
                                'deskripsi', d.deskripsi_capaian
                            )
                            ORDER BY d.jenis_baris, d.kelompok, d.urutan, d.id_detail_rapor
                        )
                        FROM public.detail_rapor AS d
                        WHERE d.id_rapor = r.id_rapor
                    ), '[]'::jsonb),
                    'kepribadian', jsonb_build_object(
                        'perilaku', r.perilaku_snapshot,
                        'kerajinan', r.kerajinan_snapshot,
                        'kerapian', r.kerapian_snapshot,
                        'kebersihan', r.kebersihan_snapshot
                    ),
                    'kehadiran', jsonb_build_object(
                        'sakit', r.jumlah_sakit,
                        'izin', r.jumlah_izin,
                        'alpa', r.jumlah_alpa,
                        'terlambat', r.jumlah_terlambat
                    ),
                    'ekstrakurikuler', r.ekstrakurikuler_snapshot,
                    'prestasi', r.prestasi_snapshot,
                    'catatan_wali', r.catatan_wali
                )
                FROM public.rapor AS r
                JOIN public.periode_penilaian AS pp
                  ON pp.id_periode_penilaian = r.id_periode_penilaian
                JOIN public.keanggotaan_kelas AS kk ON kk.id_keanggotaan = r.id_keanggotaan
                JOIN public.siswa AS s ON s.id_siswa = kk.id_siswa
                JOIN public.kelas AS k ON k.id_kelas = kk.id_kelas
                JOIN public.tingkat AS t ON t.id_tingkat = k.id_tingkat
                LEFT JOIN public.penugasan_wali_kelas AS pw
                  ON pw.id_kelas = kk.id_kelas AND pw.id_semester = kk.id_semester
                LEFT JOIN public.guru AS w
                  ON w.id_guru = COALESCE(r.id_wali_kelas_snapshot, pw.id_guru)
                WHERE r.id_rapor = p_id_rapor
                  AND CASE public.app_role_aktif()
                      WHEN 'wali_kelas' THEN
                          public.fn_wali_memiliki_rapor(r.id_anggota, r.id_semester, public.app_user_id())
                      WHEN 'tu' THEN r.status IN ('final', 'diajukan', 'disahkan', 'dirilis')
                      WHEN 'kepsek' THEN r.status IN ('diajukan', 'disahkan', 'dirilis')
                      WHEN 'pks_kurikulum' THEN true
                      WHEN 'siswa' THEN
                          r.status = 'dirilis'
                          AND s.id_siswa = public.fn_id_siswa_pengguna(public.app_user_id())
                      ELSE false
                  END
            $function$;

            CREATE OR REPLACE FUNCTION public.fn_verifikasi_rapor(p_kode varchar)
            RETURNS text
            LANGUAGE sql
            STABLE
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
                SELECT CASE
                    WHEN EXISTS (
                        SELECT 1
                        FROM public.rapor AS r
                        WHERE r.kode_verifikasi = p_kode
                          AND r.status IN ('disahkan', 'dirilis')
                          AND r.hash_dokumen IS NOT NULL
                          AND (
                              SELECT count(*)
                              FROM public.tanda_tangan_dokumen AS td
                              WHERE td.jenis_dokumen = 'rapor'
                                AND td.id_dokumen = r.id_rapor
                                AND td.status = 'berlaku'
                                AND td.hash_dokumen = r.hash_dokumen
                          ) = 2
                    ) THEN 'VALID'
                    WHEN EXISTS (
                        SELECT 1
                        FROM public.tanda_tangan_dokumen AS td
                        WHERE td.kode_verifikasi_snapshot = p_kode
                          AND td.status = 'dibatalkan'
                    ) THEN 'DIBATALKAN'
                    ELSE 'TIDAK DITEMUKAN'
                END
            $function$;

            CREATE OR REPLACE FUNCTION public.fn_path_dokumen(p_kunci varchar)
            RETURNS text
            LANGUAGE sql
            STABLE
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
                SELECT nilai
                FROM public.pengaturan_sistem
                WHERE kunci = p_kunci
                  AND p_kunci IN ('logo_path', 'stempel_path')
                LIMIT 1
            $function$;

            CREATE OR REPLACE FUNCTION public.fn_kunci_rapor_final()
            RETURNS trigger
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
            DECLARE
                v_id_keanggotaan bigint;
                v_id_periode bigint;
                v_id_siswa bigint;
                v_id_semester bigint;
                v_id_rapor bigint;
                v_terkunci boolean;
            BEGIN
                IF TG_TABLE_NAME = 'rapor' THEN
                    IF TG_OP = 'INSERT' AND NEW.status <> 'draf' THEN
                        RAISE EXCEPTION 'Rapor baru harus berstatus draf.';
                    END IF;

                    IF TG_OP = 'DELETE' THEN
                        IF OLD.status <> 'draf' THEN
                            RAISE EXCEPTION 'Rapor final atau terbit tidak dapat dihapus.';
                        END IF;
                        RETURN OLD;
                    END IF;

                    IF TG_OP = 'UPDATE' AND OLD.status <> 'draf' AND (
                        NEW.catatan_wali IS DISTINCT FROM OLD.catatan_wali
                        OR NEW.rata_rata IS DISTINCT FROM OLD.rata_rata
                        OR NEW.peringkat IS DISTINCT FROM OLD.peringkat
                        OR NEW.nomor_urut IS DISTINCT FROM OLD.nomor_urut
                        OR NEW.fase IS DISTINCT FROM OLD.fase
                        OR NEW.nama_wali_snapshot IS DISTINCT FROM OLD.nama_wali_snapshot
                        OR NEW.nama_kelas_snapshot IS DISTINCT FROM OLD.nama_kelas_snapshot
                        OR NEW.nis_snapshot IS DISTINCT FROM OLD.nis_snapshot
                        OR NEW.nisn_snapshot IS DISTINCT FROM OLD.nisn_snapshot
                        OR NEW.nama_siswa_snapshot IS DISTINCT FROM OLD.nama_siswa_snapshot
                        OR NEW.perilaku_snapshot IS DISTINCT FROM OLD.perilaku_snapshot
                        OR NEW.kerajinan_snapshot IS DISTINCT FROM OLD.kerajinan_snapshot
                        OR NEW.kerapian_snapshot IS DISTINCT FROM OLD.kerapian_snapshot
                        OR NEW.kebersihan_snapshot IS DISTINCT FROM OLD.kebersihan_snapshot
                        OR NEW.ekstrakurikuler_snapshot IS DISTINCT FROM OLD.ekstrakurikuler_snapshot
                        OR NEW.prestasi_snapshot IS DISTINCT FROM OLD.prestasi_snapshot
                        OR NEW.jumlah_sakit IS DISTINCT FROM OLD.jumlah_sakit
                        OR NEW.jumlah_izin IS DISTINCT FROM OLD.jumlah_izin
                        OR NEW.jumlah_alpa IS DISTINCT FROM OLD.jumlah_alpa
                        OR NEW.jumlah_terlambat IS DISTINCT FROM OLD.jumlah_terlambat
                    ) THEN
                        RAISE EXCEPTION 'Isi rapor yang sudah difinalisasi tidak dapat diubah; ajukan buka kembali kepada PKS Kurikulum.';
                    END IF;
                    RETURN NEW;
                END IF;

                IF TG_TABLE_NAME = 'detail_rapor' THEN
                    v_id_rapor := CASE WHEN TG_OP = 'DELETE' THEN OLD.id_rapor ELSE NEW.id_rapor END;
                    SELECT EXISTS (
                        SELECT 1 FROM public.rapor AS r
                        WHERE r.id_rapor = v_id_rapor AND r.status <> 'draf'
                    ) INTO v_terkunci;
                ELSIF TG_TABLE_NAME IN ('penilaian_mapel', 'penilaian_kepribadian') THEN
                    v_id_keanggotaan := CASE WHEN TG_OP = 'DELETE' THEN OLD.id_keanggotaan ELSE NEW.id_keanggotaan END;
                    v_id_periode := CASE WHEN TG_OP = 'DELETE' THEN OLD.id_periode_penilaian ELSE NEW.id_periode_penilaian END;
                    SELECT EXISTS (
                        SELECT 1 FROM public.rapor AS r
                        WHERE r.id_keanggotaan = v_id_keanggotaan
                          AND r.id_periode_penilaian = v_id_periode
                          AND r.status <> 'draf'
                    ) INTO v_terkunci;
                ELSIF TG_TABLE_NAME = 'nilai_ekskul' THEN
                    v_id_siswa := CASE WHEN TG_OP = 'DELETE' THEN OLD.id_siswa ELSE NEW.id_siswa END;
                    v_id_semester := CASE WHEN TG_OP = 'DELETE' THEN OLD.id_semester ELSE NEW.id_semester END;
                    SELECT EXISTS (
                        SELECT 1
                        FROM public.rapor AS r
                        JOIN public.keanggotaan_kelas AS kk ON kk.id_keanggotaan = r.id_keanggotaan
                        WHERE kk.id_siswa = v_id_siswa
                          AND r.id_semester = v_id_semester
                          AND r.status <> 'draf'
                    ) INTO v_terkunci;
                END IF;

                IF v_terkunci THEN
                    RAISE EXCEPTION 'Data sumber rapor yang sudah difinalisasi tidak dapat diubah; ajukan buka kembali kepada PKS Kurikulum.';
                END IF;

                IF TG_OP = 'DELETE' THEN
                    RETURN OLD;
                END IF;
                RETURN NEW;
            END
            $function$;

            SQL);

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE PROCEDURE public.sp_generate_rapor(
                p_id_kelas bigint,
                p_id_periode bigint
            )
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $procedure$
            DECLARE
                v_periode public.periode_penilaian%ROWTYPE;
                v_anggota record;
                v_rapor bigint;
            BEGIN
                IF public.app_role_aktif() NOT IN ('wali_kelas', 'pks_kurikulum') THEN
                    RAISE EXCEPTION 'Anda tidak berwenang membuat rapor.';
                END IF;
                IF public.app_user_id() IS NULL THEN
                    RAISE EXCEPTION 'Identitas pengguna tidak tersedia.';
                END IF;

                SELECT * INTO v_periode
                FROM public.periode_penilaian
                WHERE id_periode_penilaian = p_id_periode;
                IF NOT FOUND THEN
                    RAISE EXCEPTION 'Periode penilaian tidak ditemukan.';
                END IF;
                IF public.app_role_aktif() = 'wali_kelas' AND NOT EXISTS (
                    SELECT 1
                    FROM public.guru AS g
                    JOIN public.penugasan_wali_kelas AS pw ON pw.id_guru = g.id_guru
                    WHERE g.id_pengguna = public.app_user_id()
                      AND g.is_aktif
                      AND pw.id_kelas = p_id_kelas
                      AND pw.id_semester = v_periode.id_semester
                ) THEN
                    RAISE EXCEPTION 'Anda bukan wali kelas untuk kelas dan periode ini.';
                END IF;

                IF NOT EXISTS (
                    SELECT 1 FROM public.kelas
                    WHERE id_kelas = p_id_kelas
                      AND id_tahun_ajaran = (
                          SELECT id_tahun_ajaran FROM public.semester
                          WHERE id_semester = v_periode.id_semester
                      )
                ) THEN
                    RAISE EXCEPTION 'Kelas tidak sesuai dengan semester periode.';
                END IF;

                FOR v_anggota IN
                    SELECT kk.id_keanggotaan, kk.id_kelas, kk.id_semester, kk.id_siswa
                    FROM public.keanggotaan_kelas AS kk
                    WHERE kk.id_kelas = p_id_kelas
                      AND kk.id_semester = v_periode.id_semester
                      AND kk.status = 'aktif'
                    ORDER BY kk.id_keanggotaan
                LOOP
                    INSERT INTO public.rapor (
                        id_anggota, id_semester, id_penyusun,
                        id_periode_penilaian, status, status_rapor, tgl_dibuat
                    )
                    VALUES (
                        v_anggota.id_keanggotaan, v_anggota.id_semester, public.app_user_id(),
                        p_id_periode, 'draf', 'draft', CURRENT_TIMESTAMP
                    )
                    ON CONFLICT (id_keanggotaan, id_periode_penilaian)
                        WHERE id_periode_penilaian IS NOT NULL
                    DO NOTHING
                    RETURNING id_rapor INTO v_rapor;

                    IF v_rapor IS NULL THEN
                        SELECT id_rapor INTO v_rapor
                        FROM public.rapor
                        WHERE id_keanggotaan = v_anggota.id_keanggotaan
                          AND id_periode_penilaian = p_id_periode
                        FOR UPDATE;
                    END IF;

                    IF EXISTS (
                        SELECT 1 FROM public.rapor
                        WHERE id_rapor = v_rapor AND status <> 'draf'
                    ) THEN
                        v_rapor := NULL;
                        CONTINUE;
                    END IF;

                    DELETE FROM public.detail_rapor WHERE id_rapor = v_rapor;

                    INSERT INTO public.detail_rapor (
                        id_rapor, id_mapel, id_predikat, nilai_akhir,
                        jenis_baris, kelompok, urutan,
                        nama_mapel_snapshot, kktp_snapshot, nilai_pengetahuan,
                        nilai_tugas, deskripsi_capaian
                    )
                    SELECT
                        v_rapor,
                        mp.id_mata_pelajaran,
                        NULL,
                        COALESCE(
                            (n.nilai_pengetahuan + n.nilai_tugas) / 2,
                            n.nilai_pengetahuan,
                            n.nilai_tugas,
                            0
                        ),
                        'mapel',
                        COALESCE(mp.kelompok, 'wajib'),
                        row_number() OVER (
                            PARTITION BY COALESCE(mp.kelompok, 'wajib')
                            ORDER BY mp.urutan_tampil, mp.nama_mapel, mp.id_mata_pelajaran
                        )::smallint,
                        mp.nama_mapel,
                        mp.kktp,
                        n.nilai_pengetahuan,
                        n.nilai_tugas,
                        public.fn_deskripsi_capaian(n.nilai_pengetahuan, n.nilai_tugas)
                    FROM public.kelas_mapel AS cm
                    JOIN public.mata_pelajaran AS mp
                      ON mp.id_mata_pelajaran = cm.id_mata_pelajaran
                    LEFT JOIN LATERAL (
                        SELECT pm.id_penugasan_mengajar
                        FROM public.penugasan_mengajar AS pm
                        WHERE pm.id_kelas = p_id_kelas
                          AND pm.id_semester = v_periode.id_semester
                          AND pm.id_mata_pelajaran = cm.id_mata_pelajaran
                        ORDER BY pm.id_penugasan_mengajar
                        LIMIT 1
                    ) AS tugas ON true
                    LEFT JOIN public.penilaian_mapel AS n
                      ON n.id_keanggotaan = v_anggota.id_keanggotaan
                     AND n.id_penugasan_mengajar = tugas.id_penugasan_mengajar
                     AND n.id_periode_penilaian = p_id_periode
                    WHERE cm.id_kelas = p_id_kelas;

                    INSERT INTO public.detail_rapor (
                        id_rapor, id_mapel, id_predikat, nilai_akhir,
                        jenis_baris, kelompok, urutan,
                        nama_mapel_snapshot, kktp_snapshot, nilai_pengetahuan,
                        nilai_tugas, deskripsi_capaian
                    )
                    SELECT
                        v_rapor,
                        mp.id_mata_pelajaran,
                        NULL,
                        COALESCE(n.nilai_praktikum, 0),
                        'praktikum',
                        'praktikum',
                        row_number() OVER (
                            ORDER BY mp.urutan_tampil, mp.nama_mapel, mp.id_mata_pelajaran
                        )::smallint,
                        mp.nama_mapel,
                        mp.kktp,
                        n.nilai_praktikum,
                        NULL,
                        NULL
                    FROM public.kelas_mapel AS cm
                    JOIN public.mata_pelajaran AS mp
                      ON mp.id_mata_pelajaran = cm.id_mata_pelajaran
                     AND mp.punya_praktikum
                    LEFT JOIN LATERAL (
                        SELECT pm.id_penugasan_mengajar
                        FROM public.penugasan_mengajar AS pm
                        WHERE pm.id_kelas = p_id_kelas
                          AND pm.id_semester = v_periode.id_semester
                          AND pm.id_mata_pelajaran = cm.id_mata_pelajaran
                        ORDER BY pm.id_penugasan_mengajar
                        LIMIT 1
                    ) AS tugas ON true
                    LEFT JOIN public.penilaian_mapel AS n
                      ON n.id_keanggotaan = v_anggota.id_keanggotaan
                     AND n.id_penugasan_mengajar = tugas.id_penugasan_mengajar
                     AND n.id_periode_penilaian = p_id_periode
                    WHERE cm.id_kelas = p_id_kelas;

                    v_rapor := NULL;
                END LOOP;
            END
            $procedure$;

            CREATE OR REPLACE PROCEDURE public.sp_finalisasi_rapor(
                p_id_kelas bigint,
                p_id_periode bigint,
                p_id_pengguna bigint
            )
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $procedure$
            DECLARE
                v_periode public.periode_penilaian%ROWTYPE;
                v_semester public.semester%ROWTYPE;
                v_id_guru bigint;
                v_nama_wali varchar(180);
                v_nama_kelas varchar(120);
                v_missing text;
            BEGIN
                IF public.app_user_id() IS DISTINCT FROM p_id_pengguna
                   OR public.app_role_aktif() <> 'wali_kelas' THEN
                    RAISE EXCEPTION 'Anda tidak berwenang memfinalisasi rapor.';
                END IF;

                SELECT * INTO v_periode
                FROM public.periode_penilaian
                WHERE id_periode_penilaian = p_id_periode;
                IF NOT FOUND OR v_periode.tanggal_cutoff IS NULL THEN
                    RAISE EXCEPTION 'Periode rapor atau tanggal cutoff belum ditetapkan.';
                END IF;

                SELECT g.id_guru, g.nama_guru
                INTO v_id_guru, v_nama_wali
                FROM public.guru AS g
                JOIN public.penugasan_wali_kelas AS pw ON pw.id_guru = g.id_guru
                WHERE g.id_pengguna = p_id_pengguna
                  AND g.is_aktif
                  AND pw.id_kelas = p_id_kelas
                  AND pw.id_semester = v_periode.id_semester
                LIMIT 1;
                IF v_id_guru IS NULL THEN
                    RAISE EXCEPTION 'Pengguna bukan wali kelas untuk kelas dan periode ini.';
                END IF;
                IF NOT EXISTS (
                    SELECT 1 FROM public.tanda_tangan_pengguna
                    WHERE id_pengguna = p_id_pengguna AND is_aktif
                ) THEN
                    RAISE EXCEPTION 'Tanda tangan aktif belum tersedia. Tambahkan tanda tangan pada halaman Tanda Tangan Saya.';
                END IF;

                SELECT string_agg(format('%s: %s', c.nama, c.item_kurang), ' | ')
                INTO v_missing
                FROM public.fn_cek_kelengkapan_rapor(p_id_kelas, p_id_periode) AS c;
                IF v_missing IS NOT NULL THEN
                    RAISE EXCEPTION 'Rapor belum lengkap: %', v_missing;
                END IF;

                PERFORM r.id_rapor
                FROM public.rapor AS r
                JOIN public.keanggotaan_kelas AS kk ON kk.id_keanggotaan = r.id_keanggotaan
                WHERE kk.id_kelas = p_id_kelas
                  AND kk.id_semester = v_periode.id_semester
                  AND kk.status = 'aktif'
                  AND r.id_periode_penilaian = p_id_periode
                  AND r.status = 'draf'
                FOR UPDATE OF r;

                IF NOT FOUND OR (
                    SELECT count(*) FROM public.rapor AS r
                    JOIN public.keanggotaan_kelas AS kk ON kk.id_keanggotaan = r.id_keanggotaan
                    WHERE kk.id_kelas = p_id_kelas
                      AND kk.id_semester = v_periode.id_semester
                      AND kk.status = 'aktif'
                      AND r.id_periode_penilaian = p_id_periode
                ) <> (
                    SELECT count(*) FROM public.keanggotaan_kelas
                    WHERE id_kelas = p_id_kelas
                      AND id_semester = v_periode.id_semester
                      AND status = 'aktif'
                ) THEN
                    RAISE EXCEPTION 'Belum semua siswa memiliki rapor draf yang siap difinalisasi.';
                END IF;

                IF EXISTS (
                    SELECT 1
                    FROM public.rapor AS r
                    JOIN public.keanggotaan_kelas AS kk ON kk.id_keanggotaan = r.id_keanggotaan
                    WHERE kk.id_kelas = p_id_kelas
                      AND kk.id_semester = v_periode.id_semester
                      AND kk.status = 'aktif'
                      AND r.id_periode_penilaian = p_id_periode
                      AND NOT EXISTS (
                          SELECT 1 FROM public.tanda_tangan_dokumen AS td
                          WHERE td.jenis_dokumen = 'rapor'
                            AND td.id_dokumen = r.id_rapor
                            AND td.peran = 'wali_kelas'
                            AND td.id_pengguna = p_id_pengguna
                            AND td.status = 'berlaku'
                      )
                ) THEN
                    RAISE EXCEPTION 'Salinan tanda tangan wali kelas belum disiapkan.';
                END IF;

                SELECT nama_kelas INTO v_nama_kelas
                FROM public.kelas WHERE id_kelas = p_id_kelas;
                SELECT * INTO v_semester
                FROM public.semester WHERE id_semester = v_periode.id_semester;

                UPDATE public.rapor AS r
                SET nomor_urut = vn.nomor_urut,
                    fase = CASE WHEN t.nama_tingkat IN ('X', '10', '10.0') THEN 'E' ELSE 'F' END,
                    id_wali_kelas_snapshot = v_id_guru,
                    nama_wali_snapshot = v_nama_wali,
                    nama_kelas_snapshot = v_nama_kelas,
                    nis_snapshot = s.nis,
                    nisn_snapshot = s.nisn,
                    nama_siswa_snapshot = s.nama_lengkap,
                    perilaku_snapshot = pk.perilaku,
                    kerajinan_snapshot = pk.kerajinan,
                    kerapian_snapshot = pk.kerapian,
                    kebersihan_snapshot = pk.kebersihan,
                    ekstrakurikuler_snapshot = eks.snapshot,
                    prestasi_snapshot = ps.snapshot,
                    jumlah_sakit = rek.sakit,
                    jumlah_izin = rek.izin,
                    jumlah_alpa = rek.alpa,
                    jumlah_terlambat = rek.terlambat,
                    status = 'final',
                    status_rapor = 'final',
                    difinalisasi_oleh = p_id_pengguna,
                    difinalisasi_pada = CURRENT_TIMESTAMP
                FROM public.keanggotaan_kelas AS kk
                JOIN public.siswa AS s ON s.id_siswa = kk.id_siswa
                JOIN public.kelas AS k ON k.id_kelas = kk.id_kelas
                JOIN public.tingkat AS t ON t.id_tingkat = k.id_tingkat
                JOIN public.vw_nomor_urut_kelas AS vn
                  ON vn.id_keanggotaan = kk.id_keanggotaan
                 AND vn.id_semester = kk.id_semester
                JOIN public.penilaian_kepribadian AS pk
                  ON pk.id_keanggotaan = kk.id_keanggotaan
                 AND pk.id_periode_penilaian = p_id_periode
                CROSS JOIN LATERAL public.fn_rekap_kehadiran(
                    kk.id_siswa, v_semester.tanggal_mulai, v_periode.tanggal_cutoff
                ) AS rek
                CROSS JOIN LATERAL (
                    SELECT COALESCE(
                        jsonb_agg(
                            jsonb_build_object(
                                'nama', e.nama,
                                'nilai', ne.nilai,
                                'keterangan', ne.keterangan
                            )
                            ORDER BY e.nama
                        ),
                        '[]'::jsonb
                    ) AS snapshot
                    FROM public.nilai_ekskul AS ne
                    JOIN public.ekstrakurikuler AS e ON e.id_ekskul = ne.id_ekskul
                    WHERE ne.id_siswa = kk.id_siswa
                      AND ne.id_semester = v_periode.id_semester
                ) AS eks
                CROSS JOIN LATERAL (
                    SELECT COALESCE(
                        jsonb_agg(
                            jsonb_build_object(
                                'jenis', pr.jenis_kegiatan,
                                'keterangan', pr.keterangan
                            )
                            ORDER BY pr.dibuat_pada, pr.id_prestasi
                        ),
                        '[]'::jsonb
                    ) AS snapshot
                    FROM public.prestasi_siswa AS pr
                    WHERE pr.id_siswa = kk.id_siswa
                      AND pr.id_semester = v_periode.id_semester
                ) AS ps
                WHERE r.id_keanggotaan = kk.id_keanggotaan
                  AND kk.id_kelas = p_id_kelas
                  AND kk.id_semester = v_periode.id_semester
                  AND kk.status = 'aktif'
                  AND r.id_periode_penilaian = p_id_periode
                  AND r.status = 'draf';
            END
            $procedure$;

            CREATE OR REPLACE PROCEDURE public.sp_ajukan_rapor(
                p_id_kelas bigint,
                p_id_periode bigint,
                p_id_pengguna bigint
            )
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $procedure$
            DECLARE
                v_count integer;
            BEGIN
                IF public.app_user_id() IS DISTINCT FROM p_id_pengguna
                   OR public.app_role_aktif() <> 'tu' THEN
                    RAISE EXCEPTION 'Anda tidak berwenang mengajukan rapor.';
                END IF;
                UPDATE public.rapor AS r
                SET status = 'diajukan', status_rapor = 'diajukan',
                    diajukan_oleh = p_id_pengguna, diajukan_pada = CURRENT_TIMESTAMP
                FROM public.keanggotaan_kelas AS kk
                WHERE kk.id_keanggotaan = r.id_keanggotaan
                  AND kk.id_kelas = p_id_kelas
                  AND r.id_periode_penilaian = p_id_periode
                  AND r.status = 'final';
                GET DIAGNOSTICS v_count = ROW_COUNT;
                IF v_count = 0 THEN
                    RAISE EXCEPTION 'Tidak ada rapor final yang dapat diajukan.';
                END IF;
            END
            $procedure$;

            CREATE OR REPLACE PROCEDURE public.sp_sahkan_rapor(
                p_id_kelas bigint,
                p_id_periode bigint,
                p_id_pengesah bigint
            )
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $procedure$
            DECLARE
                v_count_kepsek integer;
                v_nama_kepsek varchar(180);
                v_report record;
                v_hash text;
                v_nomor varchar(60);
                v_kode varchar(32);
                v_tahun integer;
                v_count integer := 0;
            BEGIN
                IF public.app_user_id() IS DISTINCT FROM p_id_pengesah
                   OR public.app_role_aktif() <> 'kepsek' THEN
                    RAISE EXCEPTION 'Anda tidak berwenang mengesahkan rapor.';
                END IF;

                SELECT count(*), min(st.nama_staf)
                INTO v_count_kepsek, v_nama_kepsek
                FROM public.pengguna AS u
                JOIN public.pengguna_role AS ur ON ur.id_pengguna = u.id_pengguna
                JOIN public.role AS ro ON ro.id_role = ur.id_role AND ro.nama_role = 'kepsek'
                JOIN public.staf AS st ON st.id_pengguna = u.id_pengguna AND st.is_aktif
                WHERE u.is_aktif;
                IF v_count_kepsek <> 1 THEN
                    RAISE EXCEPTION 'Pengesahan diblokir: harus ada tepat satu Kepala Sekolah aktif.';
                END IF;
                IF NOT EXISTS (
                    SELECT 1 FROM public.pengguna AS u
                    JOIN public.pengguna_role AS ur ON ur.id_pengguna = u.id_pengguna
                    JOIN public.role AS ro ON ro.id_role = ur.id_role AND ro.nama_role = 'kepsek'
                    JOIN public.staf AS st ON st.id_pengguna = u.id_pengguna AND st.is_aktif
                    WHERE u.id_pengguna = p_id_pengesah AND u.is_aktif
                ) THEN
                    RAISE EXCEPTION 'Identitas Kepala Sekolah aktif tidak ditemukan.';
                END IF;
                IF NOT EXISTS (
                    SELECT 1 FROM public.tanda_tangan_pengguna
                    WHERE id_pengguna = p_id_pengesah AND is_aktif
                ) THEN
                    RAISE EXCEPTION 'Kepala Sekolah belum memiliki tanda tangan aktif.';
                END IF;

                FOR v_report IN
                    SELECT r.id_rapor, r.id_periode_penilaian
                    FROM public.rapor AS r
                    JOIN public.keanggotaan_kelas AS kk ON kk.id_keanggotaan = r.id_keanggotaan
                    WHERE kk.id_kelas = p_id_kelas
                      AND r.id_periode_penilaian = p_id_periode
                      AND r.status = 'diajukan'
                    ORDER BY r.id_rapor
                    FOR UPDATE OF r
                LOOP
                    v_hash := current_setting('app.rapor_hash_' || v_report.id_rapor::text, true);
                    IF v_hash IS NULL OR v_hash !~ '^[0-9a-f]{64}$' THEN
                        RAISE EXCEPTION 'Hash kanonik rapor % belum disiapkan.', v_report.id_rapor;
                    END IF;
                    IF NOT EXISTS (
                        SELECT 1 FROM public.tanda_tangan_dokumen AS td
                        WHERE td.jenis_dokumen = 'rapor'
                          AND td.id_dokumen = v_report.id_rapor
                          AND td.peran = 'kepsek'
                          AND td.id_pengguna = p_id_pengesah
                          AND td.status = 'berlaku'
                    ) THEN
                        RAISE EXCEPTION 'Salinan tanda tangan Kepala Sekolah belum disiapkan.';
                    END IF;

                    SELECT COALESCE(EXTRACT(YEAR FROM tanggal_rapor)::integer, EXTRACT(YEAR FROM CURRENT_DATE)::integer)
                    INTO v_tahun
                    FROM public.periode_penilaian
                    WHERE id_periode_penilaian = p_id_periode;
                    v_nomor := public.fn_nomor_dokumen('rapor', v_tahun);
                    v_kode := public.fn_kode_verifikasi();

                    UPDATE public.rapor
                    SET status = 'disahkan',
                        status_rapor = 'disahkan',
                        disahkan_oleh = p_id_pengesah,
                        disahkan_pada = CURRENT_TIMESTAMP,
                        nomor_dokumen = v_nomor,
                        kode_verifikasi = v_kode,
                        hash_dokumen = v_hash
                    WHERE id_rapor = v_report.id_rapor;

                    UPDATE public.tanda_tangan_dokumen
                    SET hash_dokumen = v_hash,
                        kode_verifikasi_snapshot = v_kode,
                        nomor_dokumen_snapshot = v_nomor,
                        nama_snapshot = v_nama_kepsek,
                        jabatan_snapshot = 'Kepala Sekolah'
                    WHERE jenis_dokumen = 'rapor'
                      AND id_dokumen = v_report.id_rapor
                      AND peran = 'kepsek'
                      AND status = 'berlaku';
                    UPDATE public.tanda_tangan_dokumen
                    SET hash_dokumen = v_hash,
                        kode_verifikasi_snapshot = v_kode,
                        nomor_dokumen_snapshot = v_nomor
                    WHERE jenis_dokumen = 'rapor'
                      AND id_dokumen = v_report.id_rapor
                      AND peran = 'wali_kelas'
                      AND status = 'berlaku';
                    v_count := v_count + 1;
                END LOOP;

                IF v_count = 0 THEN
                    RAISE EXCEPTION 'Tidak ada rapor yang diajukan untuk disahkan.';
                END IF;
            END
            $procedure$;

            CREATE OR REPLACE PROCEDURE public.sp_rilis_rapor(
                p_id_kelas bigint,
                p_id_periode bigint,
                p_id_pengguna bigint
            )
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $procedure$
            DECLARE
                v_count integer;
            BEGIN
                IF public.app_user_id() IS DISTINCT FROM p_id_pengguna
                   OR public.app_role_aktif() <> 'tu' THEN
                    RAISE EXCEPTION 'Anda tidak berwenang merilis rapor.';
                END IF;
                UPDATE public.rapor AS r
                SET status = 'dirilis', status_rapor = 'dirilis',
                    dirilis_oleh = p_id_pengguna, dirilis_pada = CURRENT_TIMESTAMP
                FROM public.keanggotaan_kelas AS kk
                WHERE kk.id_keanggotaan = r.id_keanggotaan
                  AND kk.id_kelas = p_id_kelas
                  AND r.id_periode_penilaian = p_id_periode
                  AND r.status = 'disahkan';
                GET DIAGNOSTICS v_count = ROW_COUNT;
                IF v_count = 0 THEN
                    RAISE EXCEPTION 'Tidak ada rapor disahkan yang dapat dirilis.';
                END IF;
            END
            $procedure$;

            CREATE OR REPLACE PROCEDURE public.sp_simpan_hash_rapor(
                p_id_rapor bigint,
                p_hash text,
                p_id_pengguna bigint
            )
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $procedure$
            DECLARE
                v_count integer;
            BEGIN
                IF public.app_user_id() IS DISTINCT FROM p_id_pengguna
                   OR public.app_role_aktif() NOT IN ('wali_kelas', 'kepsek')
                   OR p_hash !~ '^[0-9a-f]{64}$' THEN
                    RAISE EXCEPTION 'Hash kanonik atau identitas pengguna tidak valid.';
                END IF;

                UPDATE public.rapor AS r
                SET hash_dokumen = p_hash
                WHERE r.id_rapor = p_id_rapor
                  AND r.status IN ('final', 'diajukan', 'disahkan')
                  AND (
                      (public.app_role_aktif() = 'wali_kelas'
                       AND public.fn_wali_memiliki_rapor(r.id_anggota, r.id_semester, p_id_pengguna))
                      OR public.app_role_aktif() = 'kepsek'
                  );
                GET DIAGNOSTICS v_count = ROW_COUNT;
                IF v_count <> 1 THEN
                    RAISE EXCEPTION 'Rapor tidak ditemukan atau tidak dapat diberi hash.';
                END IF;

                UPDATE public.tanda_tangan_dokumen
                SET hash_dokumen = p_hash
                WHERE jenis_dokumen = 'rapor'
                  AND id_dokumen = p_id_rapor
                  AND status = 'berlaku';
            END
            $procedure$;

            CREATE OR REPLACE PROCEDURE public.sp_buka_kembali_rapor(
                p_id_kelas bigint,
                p_id_periode bigint,
                p_alasan text,
                p_id_pengguna bigint
            )
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $procedure$
            DECLARE
                v_count integer;
            BEGIN
                IF public.app_user_id() IS DISTINCT FROM p_id_pengguna
                   OR public.app_role_aktif() <> 'pks_kurikulum'
                   OR length(btrim(COALESCE(p_alasan, ''))) = 0 THEN
                    RAISE EXCEPTION 'Anda tidak berwenang atau alasan membuka kembali rapor tidak valid.';
                END IF;

                UPDATE public.tanda_tangan_dokumen AS td
                SET status = 'dibatalkan',
                    alasan_batal = p_alasan,
                    dibatalkan_pada = CURRENT_TIMESTAMP,
                    dibatalkan_oleh = p_id_pengguna
                FROM public.rapor AS r
                JOIN public.keanggotaan_kelas AS kk ON kk.id_keanggotaan = r.id_keanggotaan
                WHERE td.jenis_dokumen = 'rapor'
                  AND td.id_dokumen = r.id_rapor
                  AND td.status = 'berlaku'
                  AND kk.id_kelas = p_id_kelas
                  AND r.id_periode_penilaian = p_id_periode;

                UPDATE public.rapor AS r
                SET status = 'draf',
                    status_rapor = 'draft',
                    difinalisasi_oleh = NULL,
                    difinalisasi_pada = NULL,
                    diajukan_oleh = NULL,
                    diajukan_pada = NULL,
                    disahkan_oleh = NULL,
                    disahkan_pada = NULL,
                    dirilis_oleh = NULL,
                    dirilis_pada = NULL,
                    nomor_dokumen = NULL,
                    kode_verifikasi = NULL,
                    hash_dokumen = NULL
                FROM public.keanggotaan_kelas AS kk
                WHERE kk.id_keanggotaan = r.id_keanggotaan
                  AND kk.id_kelas = p_id_kelas
                  AND r.id_periode_penilaian = p_id_periode
                  AND r.status <> 'draf';
                GET DIAGNOSTICS v_count = ROW_COUNT;
                IF v_count = 0 THEN
                    RAISE EXCEPTION 'Tidak ada rapor yang dapat dibuka kembali.';
                END IF;
            END
            $procedure$;
            SQL);

        DB::unprepared(<<<'SQL'
            ALTER TABLE public.tanda_tangan_pengguna ENABLE ROW LEVEL SECURITY;
            ALTER TABLE public.tanda_tangan_dokumen ENABLE ROW LEVEL SECURITY;
            ALTER TABLE public.cetak_dokumen ENABLE ROW LEVEL SECURITY;
            ALTER TABLE public.urutan_dokumen ENABLE ROW LEVEL SECURITY;

            CREATE POLICY tanda_tangan_pengguna_self_select_p6
                ON public.tanda_tangan_pengguna FOR SELECT
                TO role_wali_kelas, role_kepsek
                USING (id_pengguna = public.app_user_id());
            CREATE POLICY tanda_tangan_pengguna_self_insert_p6
                ON public.tanda_tangan_pengguna FOR INSERT
                TO role_wali_kelas, role_kepsek
                WITH CHECK (
                    id_pengguna = public.app_user_id()
                    AND public.app_role_aktif() IN ('wali_kelas', 'kepsek')
                );
            CREATE POLICY tanda_tangan_pengguna_self_update_p6
                ON public.tanda_tangan_pengguna FOR UPDATE
                TO role_wali_kelas, role_kepsek
                USING (id_pengguna = public.app_user_id())
                WITH CHECK (
                    id_pengguna = public.app_user_id()
                    AND public.app_role_aktif() IN ('wali_kelas', 'kepsek')
                );

            CREATE POLICY tanda_tangan_dokumen_wali_p6
                ON public.tanda_tangan_dokumen FOR SELECT
                TO role_wali_kelas
                USING (
                    peran = 'wali_kelas'
                    AND public.app_user_id() IS NOT NULL
                    AND EXISTS (
                        SELECT 1
                        FROM public.rapor AS r
                        WHERE r.id_rapor = tanda_tangan_dokumen.id_dokumen
                          AND tanda_tangan_dokumen.jenis_dokumen = 'rapor'
                          AND public.fn_wali_memiliki_rapor(
                              r.id_anggota, r.id_semester, public.app_user_id()
                          )
                    )
                );
            CREATE POLICY tanda_tangan_dokumen_wali_insert_p6
                ON public.tanda_tangan_dokumen FOR INSERT
                TO role_wali_kelas
                WITH CHECK (
                    peran = 'wali_kelas'
                    AND id_pengguna = public.app_user_id()
                    AND jenis_dokumen = 'rapor'
                    AND EXISTS (
                        SELECT 1 FROM public.rapor AS r
                        WHERE r.id_rapor = tanda_tangan_dokumen.id_dokumen
                          AND public.fn_wali_memiliki_rapor(
                              r.id_anggota, r.id_semester, public.app_user_id()
                          )
                    )
                );
            CREATE POLICY tanda_tangan_dokumen_kepsek_p6
                ON public.tanda_tangan_dokumen FOR SELECT
                TO role_kepsek
                USING (public.app_user_id() IS NOT NULL);
            CREATE POLICY tanda_tangan_dokumen_kepsek_insert_p6
                ON public.tanda_tangan_dokumen FOR INSERT
                TO role_kepsek
                WITH CHECK (
                    peran = 'kepsek'
                    AND id_pengguna = public.app_user_id()
                    AND jenis_dokumen = 'rapor'
                );
            CREATE POLICY tanda_tangan_dokumen_tu_select_p6
                ON public.tanda_tangan_dokumen FOR SELECT
                TO role_tu
                USING (public.app_user_id() IS NOT NULL);
            CREATE POLICY tanda_tangan_dokumen_siswa_select_p6
                ON public.tanda_tangan_dokumen FOR SELECT
                TO role_siswa
                USING (
                    jenis_dokumen = 'rapor'
                    AND EXISTS (
                        SELECT 1
                        FROM public.rapor AS r
                        JOIN public.keanggotaan_kelas AS kk ON kk.id_keanggotaan = r.id_keanggotaan
                        WHERE r.id_rapor = tanda_tangan_dokumen.id_dokumen
                          AND r.status = 'dirilis'
                          AND kk.id_siswa = public.fn_id_siswa_pengguna(public.app_user_id())
                    )
                );

            CREATE POLICY cetak_dokumen_tu_insert_p6
                ON public.cetak_dokumen FOR INSERT
                TO role_tu
                WITH CHECK (
                    id_pencetak = public.app_user_id()
                    AND role_saat_cetak = 'tu'
                    AND public.app_role_aktif() = 'tu'
                );
            CREATE POLICY cetak_dokumen_siswa_insert_p6
                ON public.cetak_dokumen FOR INSERT
                TO role_siswa
                WITH CHECK (
                    id_pencetak = public.app_user_id()
                    AND role_saat_cetak = 'siswa'
                    AND public.app_role_aktif() = 'siswa'
                    AND jenis_dokumen = 'rapor'
                    AND EXISTS (
                        SELECT 1
                        FROM public.rapor AS r
                        JOIN public.keanggotaan_kelas AS kk ON kk.id_keanggotaan = r.id_keanggotaan
                        WHERE r.id_rapor = cetak_dokumen.id_dokumen
                          AND r.status = 'dirilis'
                          AND kk.id_siswa = public.fn_id_siswa_pengguna(public.app_user_id())
                    )
                );
            CREATE POLICY cetak_dokumen_admin_select_p6
                ON public.cetak_dokumen FOR SELECT
                TO role_admin
                USING (public.app_user_id() IS NOT NULL);

            CREATE TRIGGER trg_kunci_rapor_final_p6
                BEFORE INSERT OR UPDATE OR DELETE ON public.rapor
                FOR EACH ROW EXECUTE FUNCTION public.fn_kunci_rapor_final();
            CREATE TRIGGER trg_kunci_detail_rapor_final_p6
                BEFORE INSERT OR UPDATE OR DELETE ON public.detail_rapor
                FOR EACH ROW EXECUTE FUNCTION public.fn_kunci_rapor_final();
            CREATE TRIGGER trg_kunci_penilaian_mapel_rapor_p6
                BEFORE INSERT OR UPDATE OR DELETE ON public.penilaian_mapel
                FOR EACH ROW EXECUTE FUNCTION public.fn_kunci_rapor_final();
            CREATE TRIGGER trg_kunci_kepribadian_rapor_p6
                BEFORE INSERT OR UPDATE OR DELETE ON public.penilaian_kepribadian
                FOR EACH ROW EXECUTE FUNCTION public.fn_kunci_rapor_final();
            CREATE TRIGGER trg_kunci_ekskul_rapor_p6
                BEFORE INSERT OR UPDATE OR DELETE ON public.nilai_ekskul
                FOR EACH ROW EXECUTE FUNCTION public.fn_kunci_rapor_final();

            CREATE TRIGGER trg_audit_tanda_tangan_pengguna_p6
                AFTER INSERT OR UPDATE OR DELETE ON public.tanda_tangan_pengguna
                FOR EACH ROW EXECUTE FUNCTION public.fn_audit_trail();
            CREATE TRIGGER trg_audit_tanda_tangan_dokumen_p6
                AFTER INSERT OR UPDATE OR DELETE ON public.tanda_tangan_dokumen
                FOR EACH ROW EXECUTE FUNCTION public.fn_audit_trail();
            CREATE TRIGGER trg_audit_cetak_dokumen_p6
                AFTER INSERT OR UPDATE OR DELETE ON public.cetak_dokumen
                FOR EACH ROW EXECUTE FUNCTION public.fn_audit_trail();

            GRANT SELECT, INSERT, UPDATE ON public.tanda_tangan_pengguna TO role_wali_kelas, role_kepsek;
            GRANT USAGE, SELECT ON SEQUENCE public.tanda_tangan_pengguna_id_tanda_tangan_seq TO role_wali_kelas, role_kepsek;
            GRANT SELECT, INSERT ON public.tanda_tangan_dokumen TO role_wali_kelas, role_kepsek;
            GRANT USAGE, SELECT ON SEQUENCE public.tanda_tangan_dokumen_id_seq TO role_wali_kelas, role_kepsek;
            GRANT SELECT ON public.tanda_tangan_dokumen TO role_tu;
            GRANT SELECT ON public.tanda_tangan_dokumen TO role_siswa;
            GRANT INSERT ON public.cetak_dokumen TO role_tu;
            GRANT INSERT ON public.cetak_dokumen TO role_siswa;
            GRANT USAGE, SELECT ON SEQUENCE public.cetak_dokumen_id_cetak_seq TO role_tu;
            GRANT USAGE, SELECT ON SEQUENCE public.cetak_dokumen_id_cetak_seq TO role_siswa;
            GRANT SELECT ON public.cetak_dokumen TO role_admin;

            REVOKE ALL ON FUNCTION public.fn_nomor_dokumen(varchar, integer) FROM PUBLIC;
            REVOKE ALL ON FUNCTION public.fn_kode_verifikasi() FROM PUBLIC;
            REVOKE ALL ON FUNCTION public.fn_cek_kelengkapan_rapor(bigint, bigint) FROM PUBLIC;
            REVOKE ALL ON FUNCTION public.fn_konten_kanonik_rapor(bigint) FROM PUBLIC;
            REVOKE ALL ON FUNCTION public.fn_verifikasi_rapor(varchar) FROM PUBLIC;
            REVOKE ALL ON FUNCTION public.fn_path_dokumen(varchar) FROM PUBLIC;
            REVOKE ALL ON PROCEDURE public.sp_generate_rapor(bigint, bigint) FROM PUBLIC;
            REVOKE ALL ON PROCEDURE public.sp_finalisasi_rapor(bigint, bigint, bigint) FROM PUBLIC;
            REVOKE ALL ON PROCEDURE public.sp_ajukan_rapor(bigint, bigint, bigint) FROM PUBLIC;
            REVOKE ALL ON PROCEDURE public.sp_sahkan_rapor(bigint, bigint, bigint) FROM PUBLIC;
            REVOKE ALL ON PROCEDURE public.sp_rilis_rapor(bigint, bigint, bigint) FROM PUBLIC;
            REVOKE ALL ON PROCEDURE public.sp_simpan_hash_rapor(bigint, text, bigint) FROM PUBLIC;
            REVOKE ALL ON PROCEDURE public.sp_buka_kembali_rapor(bigint, bigint, text, bigint) FROM PUBLIC;
            GRANT EXECUTE ON FUNCTION public.fn_cek_kelengkapan_rapor(bigint, bigint)
                TO role_wali_kelas, role_pks_kurikulum, role_tu, role_kepsek;
            GRANT EXECUTE ON FUNCTION public.fn_konten_kanonik_rapor(bigint)
                TO role_wali_kelas, role_tu, role_kepsek, role_pks_kurikulum, role_siswa;
            GRANT EXECUTE ON FUNCTION public.fn_verifikasi_rapor(varchar) TO PUBLIC;
            GRANT EXECUTE ON FUNCTION public.fn_path_dokumen(varchar)
                TO role_wali_kelas, role_tu, role_kepsek, role_pks_kurikulum, role_siswa;
            REVOKE ALL ON FUNCTION public.fn_kunci_rapor_final() FROM PUBLIC;
            GRANT EXECUTE ON PROCEDURE public.sp_generate_rapor(bigint, bigint)
                TO role_wali_kelas, role_pks_kurikulum;
            GRANT EXECUTE ON PROCEDURE public.sp_finalisasi_rapor(bigint, bigint, bigint)
                TO role_wali_kelas;
            GRANT EXECUTE ON PROCEDURE public.sp_ajukan_rapor(bigint, bigint, bigint)
                TO role_tu;
            GRANT EXECUTE ON PROCEDURE public.sp_sahkan_rapor(bigint, bigint, bigint)
                TO role_kepsek;
            GRANT EXECUTE ON PROCEDURE public.sp_rilis_rapor(bigint, bigint, bigint)
                TO role_tu;
            GRANT EXECUTE ON PROCEDURE public.sp_simpan_hash_rapor(bigint, text, bigint)
                TO role_wali_kelas, role_kepsek;
            GRANT EXECUTE ON PROCEDURE public.sp_buka_kembali_rapor(bigint, bigint, text, bigint)
                TO role_pks_kurikulum;

            GRANT SELECT (
                id_rapor, id_anggota, id_keanggotaan, id_semester,
                id_periode_penilaian, nomor_urut, fase, status,
                jumlah_sakit, jumlah_izin, jumlah_alpa, jumlah_terlambat,
                catatan_wali, id_wali_kelas_snapshot, nama_wali_snapshot,
                nama_kelas_snapshot, nis_snapshot, nisn_snapshot, nama_siswa_snapshot,
                perilaku_snapshot, kerajinan_snapshot, kerapian_snapshot, kebersihan_snapshot,
                ekstrakurikuler_snapshot, prestasi_snapshot, difinalisasi_oleh,
                difinalisasi_pada, diajukan_oleh, diajukan_pada, disahkan_oleh,
                disahkan_pada, dirilis_oleh, dirilis_pada, nomor_dokumen,
                kode_verifikasi, hash_dokumen, status_rapor
            ) ON public.rapor TO role_wali_kelas, role_pks_kurikulum, role_tu, role_kepsek, role_siswa;
            GRANT SELECT (
                id_detail_rapor, id_rapor, id_mapel, id_mata_pelajaran,
                jenis_baris, kelompok, urutan, nama_mapel_snapshot, kktp_snapshot,
                nilai_pengetahuan, nilai_tugas, deskripsi_capaian
            ) ON public.detail_rapor TO role_wali_kelas, role_pks_kurikulum, role_tu, role_kepsek, role_siswa;

            ALTER TABLE public.rapor OWNER TO app_owner;
            ALTER TABLE public.detail_rapor OWNER TO app_owner;
            ALTER TABLE public.tanda_tangan_pengguna OWNER TO app_owner;
            ALTER TABLE public.tanda_tangan_dokumen OWNER TO app_owner;
            ALTER TABLE public.cetak_dokumen OWNER TO app_owner;
            ALTER TABLE public.urutan_dokumen OWNER TO app_owner;
            ALTER FUNCTION public.fn_nomor_dokumen(varchar, integer) OWNER TO app_owner;
            ALTER FUNCTION public.fn_kode_verifikasi() OWNER TO app_owner;
            ALTER FUNCTION public.fn_cek_kelengkapan_rapor(bigint, bigint) OWNER TO app_owner;
            ALTER FUNCTION public.fn_konten_kanonik_rapor(bigint) OWNER TO app_owner;
            ALTER FUNCTION public.fn_verifikasi_rapor(varchar) OWNER TO app_owner;
            ALTER FUNCTION public.fn_path_dokumen(varchar) OWNER TO app_owner;
            ALTER FUNCTION public.fn_kunci_rapor_final() OWNER TO app_owner;
            ALTER PROCEDURE public.sp_generate_rapor(bigint, bigint) OWNER TO app_owner;
            ALTER PROCEDURE public.sp_finalisasi_rapor(bigint, bigint, bigint) OWNER TO app_owner;
            ALTER PROCEDURE public.sp_ajukan_rapor(bigint, bigint, bigint) OWNER TO app_owner;
            ALTER PROCEDURE public.sp_sahkan_rapor(bigint, bigint, bigint) OWNER TO app_owner;
            ALTER PROCEDURE public.sp_rilis_rapor(bigint, bigint, bigint) OWNER TO app_owner;
            ALTER PROCEDURE public.sp_simpan_hash_rapor(bigint, text, bigint) OWNER TO app_owner;
            ALTER PROCEDURE public.sp_buka_kembali_rapor(bigint, bigint, text, bigint) OWNER TO app_owner;
            SQL);
    }

    public function down(): void
    {
        foreach (['tanda_tangan_dokumen', 'tanda_tangan_pengguna', 'cetak_dokumen', 'urutan_dokumen'] as $table) {
            if (DB::table($table)->exists()) {
                throw new RuntimeException("P6 data exists in {$table}; migration rollback is intentionally blocked.");
            }
        }

        if (DB::table('rapor')->whereNotNull('id_periode_penilaian')->exists()) {
            throw new RuntimeException('P6 report data exists; migration rollback is intentionally blocked.');
        }

        DB::unprepared(<<<'SQL'
            DROP VIEW IF EXISTS public.vw_nomor_urut_kelas;
            DROP PROCEDURE IF EXISTS public.sp_buka_kembali_rapor(bigint, bigint, text, bigint);
            DROP PROCEDURE IF EXISTS public.sp_rilis_rapor(bigint, bigint, bigint);
            DROP PROCEDURE IF EXISTS public.sp_sahkan_rapor(bigint, bigint, bigint);
            DROP PROCEDURE IF EXISTS public.sp_ajukan_rapor(bigint, bigint, bigint);
            DROP PROCEDURE IF EXISTS public.sp_finalisasi_rapor(bigint, bigint, bigint);
            DROP PROCEDURE IF EXISTS public.sp_simpan_hash_rapor(bigint, text, bigint);
            DROP PROCEDURE IF EXISTS public.sp_generate_rapor(bigint, bigint);
            DROP TRIGGER IF EXISTS trg_kunci_rapor_final_p6 ON public.rapor;
            DROP TRIGGER IF EXISTS trg_kunci_detail_rapor_final_p6 ON public.detail_rapor;
            DROP TRIGGER IF EXISTS trg_kunci_penilaian_mapel_rapor_p6 ON public.penilaian_mapel;
            DROP TRIGGER IF EXISTS trg_kunci_kepribadian_rapor_p6 ON public.penilaian_kepribadian;
            DROP TRIGGER IF EXISTS trg_kunci_ekskul_rapor_p6 ON public.nilai_ekskul;
            DROP FUNCTION IF EXISTS public.fn_kunci_rapor_final();
            DROP FUNCTION IF EXISTS public.fn_verifikasi_rapor(varchar);
            DROP FUNCTION IF EXISTS public.fn_path_dokumen(varchar);
            DROP FUNCTION IF EXISTS public.fn_konten_kanonik_rapor(bigint);
            DROP FUNCTION IF EXISTS public.fn_cek_kelengkapan_rapor(bigint, bigint);
            DROP FUNCTION IF EXISTS public.fn_kode_verifikasi();
            DROP FUNCTION IF EXISTS public.fn_nomor_dokumen(varchar, integer);
            DROP TRIGGER IF EXISTS trg_audit_tanda_tangan_pengguna_p6 ON public.tanda_tangan_pengguna;
            DROP TRIGGER IF EXISTS trg_audit_tanda_tangan_dokumen_p6 ON public.tanda_tangan_dokumen;
            DROP TRIGGER IF EXISTS trg_audit_cetak_dokumen_p6 ON public.cetak_dokumen;
            DROP TABLE public.urutan_dokumen;
            DROP TABLE public.cetak_dokumen;
            DROP TABLE public.tanda_tangan_dokumen;
            DROP TABLE public.tanda_tangan_pengguna;

            ALTER TABLE public.detail_rapor
                DROP CONSTRAINT IF EXISTS detail_rapor_id_mata_pelajaran_p6_fkey,
                DROP CONSTRAINT IF EXISTS detail_rapor_kktp_p6_ck,
                DROP CONSTRAINT IF EXISTS detail_rapor_nilai_tugas_p6_ck,
                DROP CONSTRAINT IF EXISTS detail_rapor_nilai_pengetahuan_p6_ck,
                DROP CONSTRAINT IF EXISTS detail_rapor_jenis_baris_p6_ck,
                DROP COLUMN IF EXISTS deskripsi_capaian,
                DROP COLUMN IF EXISTS nilai_tugas,
                DROP COLUMN IF EXISTS nilai_pengetahuan,
                DROP COLUMN IF EXISTS kktp_snapshot,
                DROP COLUMN IF EXISTS nama_mapel_snapshot,
                DROP COLUMN IF EXISTS id_mata_pelajaran,
                DROP COLUMN IF EXISTS urutan,
                DROP COLUMN IF EXISTS kelompok,
                DROP COLUMN IF EXISTS jenis_baris;

            ALTER TABLE public.rapor
                DROP CONSTRAINT IF EXISTS rapor_hash_dokumen_p6_ck,
                DROP CONSTRAINT IF EXISTS rapor_jumlah_terlambat_p6_ck,
                DROP CONSTRAINT IF EXISTS rapor_nomor_urut_p6_ck,
                DROP CONSTRAINT IF EXISTS rapor_fase_p6_ck,
                DROP CONSTRAINT IF EXISTS rapor_status_p6_ck,
                DROP CONSTRAINT IF EXISTS rapor_id_periode_penilaian_fkey,
                DROP CONSTRAINT IF EXISTS rapor_id_keanggotaan_fkey,
                DROP COLUMN IF EXISTS hash_dokumen,
                DROP COLUMN IF EXISTS kode_verifikasi,
                DROP COLUMN IF EXISTS nomor_dokumen,
                DROP COLUMN IF EXISTS dirilis_pada,
                DROP COLUMN IF EXISTS dirilis_oleh,
                DROP COLUMN IF EXISTS disahkan_pada,
                DROP COLUMN IF EXISTS disahkan_oleh,
                DROP COLUMN IF EXISTS diajukan_pada,
                DROP COLUMN IF EXISTS diajukan_oleh,
                DROP COLUMN IF EXISTS difinalisasi_pada,
                DROP COLUMN IF EXISTS difinalisasi_oleh,
                DROP COLUMN IF EXISTS prestasi_snapshot,
                DROP COLUMN IF EXISTS ekstrakurikuler_snapshot,
                DROP COLUMN IF EXISTS kebersihan_snapshot,
                DROP COLUMN IF EXISTS kerapian_snapshot,
                DROP COLUMN IF EXISTS kerajinan_snapshot,
                DROP COLUMN IF EXISTS perilaku_snapshot,
                DROP COLUMN IF EXISTS nama_siswa_snapshot,
                DROP COLUMN IF EXISTS nisn_snapshot,
                DROP COLUMN IF EXISTS nis_snapshot,
                DROP COLUMN IF EXISTS nama_kelas_snapshot,
                DROP COLUMN IF EXISTS nama_wali_snapshot,
                DROP COLUMN IF EXISTS id_wali_kelas_snapshot,
                DROP COLUMN IF EXISTS jumlah_terlambat,
                DROP COLUMN IF EXISTS status,
                DROP COLUMN IF EXISTS fase,
                DROP COLUMN IF EXISTS nomor_urut,
                DROP COLUMN IF EXISTS id_periode_penilaian,
                DROP COLUMN IF EXISTS id_keanggotaan;
            ALTER TABLE public.rapor
                ADD CONSTRAINT rapor_id_anggota_id_semester_key UNIQUE (id_anggota, id_semester);
            SQL);
    }
};
