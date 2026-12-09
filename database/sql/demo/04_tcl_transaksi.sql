-- Demo subbab 4.2.4: TCL PostgreSQL pada alur PPDB dan data siswa.
-- Jalankan seluruh file pada satu koneksi DBeaver ke database msbd_scratch_*,
-- sebagai operator maintenance/admin scratch yang berhak menulis, Auto-commit aktif.
-- Akun demo dibuat fiktif/nonaktif dan tidak dapat dipakai login (password_hash = '!').
-- Blok DO di bawah hanya pengaman nama database; semua perintah TCL tetap top-level.

DO $guard$
BEGIN
    IF current_database() NOT LIKE 'msbd_scratch\_%' ESCAPE '\' THEN
        RAISE EXCEPTION 'Demo TCL hanya boleh dijalankan pada database msbd_scratch_*';
    END IF;
END;
$guard$;

-- Periksa prasyarat demo dan trigger audit kartu sebelum memulai transaksi.
SELECT
    current_database() AS database_aktif,
    EXISTS (SELECT 1 FROM public.pengguna WHERE username = 'demo_tu' AND is_aktif) AS akun_tu_demo_aktif,
    EXISTS (SELECT 1 FROM public.role WHERE nama_role = 'siswa') AS role_siswa_tersedia,
    EXISTS (SELECT 1 FROM public.status_siswa WHERE kode_status = 'aktif') AS status_siswa_aktif_tersedia,
    EXISTS (
        SELECT 1
        FROM pg_catalog.pg_trigger AS tr
        JOIN pg_catalog.pg_class AS tbl ON tbl.oid = tr.tgrelid
        JOIN pg_catalog.pg_namespace AS ns ON ns.oid = tbl.relnamespace
        WHERE ns.nspname = 'public'
          AND tbl.relname = 'kartu_pelajar'
          AND tr.tgname = 'trg_audit_kartu_pelajar_p7'
          AND tr.tgenabled <> 'D'
    ) AS trigger_audit_kartu_aktif;

-- Kunci sementara menyimpan UUID unik untuk menghindari benturan data demo.
CREATE TEMP TABLE IF NOT EXISTS tcl_demo_kunci (
    skenario char(1) PRIMARY KEY CHECK (skenario IN ('1', '2')),
    token uuid NOT NULL
) ON COMMIT PRESERVE ROWS;

TRUNCATE TABLE pg_temp.tcl_demo_kunci;

INSERT INTO pg_temp.tcl_demo_kunci (skenario, token)
VALUES ('1', gen_random_uuid()), ('2', gen_random_uuid());

-- =========================================================
-- SKENARIO 1: sukses dengan partial rollback melalui savepoint
-- =========================================================

-- BEGIN memulai transaksi; SET TRANSACTION menetapkan isolasi dan mode tulis.
BEGIN;
SET TRANSACTION ISOLATION LEVEL READ COMMITTED, READ WRITE;

-- Prosedur penerbitan kartu memvalidasi konteks TU dari akun demo.
SELECT set_config(
    'app.user_id',
    (SELECT id_pengguna::text FROM public.pengguna WHERE username = 'demo_tu' AND is_aktif),
    true
) AS konteks_pengguna;
SELECT set_config('app.username', 'demo-tcl-fiktif', true) AS konteks_audit;
SELECT set_config('app.role', 'tu', true) AS konteks_peran;

-- Buat pendaftaran fiktif dengan nomor unik dan tanpa NISN/NIK agar tidak
-- berbenturan dengan indeks identitas pendaftar yang sudah dikirim.
INSERT INTO public.pendaftaran_ppdb (
    nomor_pendaftaran,
    nama_calon_siswa,
    status_pendaftaran,
    jenis_kelamin,
    persetujuan_ortu,
    pernyataan
)
SELECT
    'TCL-' || replace(kunci.token::text, '-', ''),
    'Calon Siswa Fiktif TCL',
    'menunggu',
    'L',
    true,
    true
FROM pg_temp.tcl_demo_kunci AS kunci
WHERE kunci.skenario = '1';

-- SAVEPOINT menandai titik pemulihan sebelum simulasi koreksi pendaftaran.
SAVEPOINT sebelum_simulasi_koreksi;

UPDATE public.pendaftaran_ppdb
SET status_pendaftaran = 'perlu_perbaikan',
    catatan_verifikasi = 'Simulasi koreksi yang akan dibatalkan oleh savepoint.'
WHERE nomor_pendaftaran = (
    SELECT 'TCL-' || replace(kunci.token::text, '-', '')
    FROM pg_temp.tcl_demo_kunci AS kunci
    WHERE kunci.skenario = '1'
);

-- Status sementara menunjukkan perubahan yang akan dibatalkan.
SELECT nomor_pendaftaran, status_pendaftaran, catatan_verifikasi
FROM public.pendaftaran_ppdb
WHERE nomor_pendaftaran = (
    SELECT 'TCL-' || replace(kunci.token::text, '-', '')
    FROM pg_temp.tcl_demo_kunci AS kunci
    WHERE kunci.skenario = '1'
);

-- ROLLBACK TO SAVEPOINT membatalkan koreksi saja, bukan seluruh transaksi.
ROLLBACK TO SAVEPOINT sebelum_simulasi_koreksi;

-- Setelah pemulihan, proses pendaftaran dilanjutkan ke status valid.
UPDATE public.pendaftaran_ppdb
SET status_pendaftaran = 'diverifikasi',
    catatan_verifikasi = 'Berkas demo fiktif telah diverifikasi.'
WHERE nomor_pendaftaran = (
    SELECT 'TCL-' || replace(kunci.token::text, '-', '')
    FROM pg_temp.tcl_demo_kunci AS kunci
    WHERE kunci.skenario = '1'
);

UPDATE public.pendaftaran_ppdb
SET status_pendaftaran = 'diterima',
    catatan_verifikasi = 'Pendaftaran demo fiktif diterima.'
WHERE nomor_pendaftaran = (
    SELECT 'TCL-' || replace(kunci.token::text, '-', '')
    FROM pg_temp.tcl_demo_kunci AS kunci
    WHERE kunci.skenario = '1'
);

-- Buat akun siswa dengan role legacy yang diwajibkan oleh pengguna.id_role.
-- Nilai '!' bukan hash sandi valid sehingga akun fiktif ini tidak bisa login.
INSERT INTO public.pengguna (id_role, username, password_hash, is_aktif)
SELECT
    r.id_role,
    'tcl_demo_' || replace(kunci.token::text, '-', ''),
    '!',
    false
FROM public.role AS r
CROSS JOIN pg_temp.tcl_demo_kunci AS kunci
WHERE r.nama_role = 'siswa'
  AND kunci.skenario = '1';

-- Simpan assignment multi-role eksplisit pada tabel pengguna_role.
INSERT INTO public.pengguna_role (id_pengguna, id_role, sumber)
SELECT u.id_pengguna, r.id_role, 'manual'
FROM public.pengguna AS u
JOIN public.role AS r ON r.nama_role = 'siswa'
JOIN pg_temp.tcl_demo_kunci AS kunci
  ON u.username = 'tcl_demo_' || replace(kunci.token::text, '-', '')
WHERE kunci.skenario = '1';

-- Buat data induk siswa dengan status aktif agar prosedur penerbitan kartu lulus.
INSERT INTO public.siswa (id_pengguna, id_status_siswa, nama_lengkap, jenis_kelamin)
SELECT
    u.id_pengguna,
    status.id_status_siswa,
    'Siswa Fiktif TCL ' || left(replace(kunci.token::text, '-', ''), 8),
    'L'
FROM public.pengguna AS u
JOIN pg_temp.tcl_demo_kunci AS kunci
  ON u.username = 'tcl_demo_' || replace(kunci.token::text, '-', '')
JOIN public.status_siswa AS status ON status.kode_status = 'aktif'
WHERE kunci.skenario = '1';

-- Penerbitan dilakukan oleh prosedur yang ada; INSERT kartu menjalankan
-- trg_audit_kartu_pelajar_p7. Trigger tersebut mencatat audit dalam transaksi ini.
CALL public.sp_terbitkan_kartu(
    currval('public.siswa_id_siswa_seq'),
    current_setting('app.user_id')::bigint
);

-- Verifikasi relasi dan trigger sebelum COMMIT; perubahan masih sementara.
SELECT
    p.nomor_pendaftaran,
    p.status_pendaftaran,
    u.username,
    u.is_aktif AS akun_aktif,
    pr.sumber AS sumber_role,
    s.id_siswa,
    s.nama_lengkap,
    kp.nomor_kartu,
    kp.status AS status_kartu,
    EXISTS (
        SELECT 1
        FROM pg_catalog.pg_trigger AS tr
        JOIN pg_catalog.pg_class AS tbl ON tbl.oid = tr.tgrelid
        JOIN pg_catalog.pg_namespace AS ns ON ns.oid = tbl.relnamespace
        WHERE ns.nspname = 'public'
          AND tbl.relname = 'kartu_pelajar'
          AND tr.tgname = 'trg_audit_kartu_pelajar_p7'
          AND tr.tgenabled <> 'D'
    ) AS trigger_audit_kartu_aktif
FROM pg_temp.tcl_demo_kunci AS kunci
JOIN public.pendaftaran_ppdb AS p
  ON p.nomor_pendaftaran = 'TCL-' || replace(kunci.token::text, '-', '')
JOIN public.pengguna AS u
  ON u.username = 'tcl_demo_' || replace(kunci.token::text, '-', '')
JOIN public.pengguna_role AS pr
  ON pr.id_pengguna = u.id_pengguna
JOIN public.role AS r
  ON r.id_role = pr.id_role AND r.nama_role = 'siswa'
JOIN public.siswa AS s ON s.id_pengguna = u.id_pengguna
JOIN public.kartu_pelajar AS kp ON kp.id_siswa = s.id_siswa
WHERE kunci.skenario = '1';

-- RELEASE SAVEPOINT membersihkan titik pemulihan setelah proses valid selesai.
RELEASE SAVEPOINT sebelum_simulasi_koreksi;

-- COMMIT menyimpan pendaftaran, akun, assignment role, siswa, kartu, dan audit.
COMMIT;

-- Verifikasi pasca-COMMIT: data skenario 1 kini permanen pada database scratch.
SELECT
    p.nomor_pendaftaran,
    p.status_pendaftaran,
    u.username,
    u.is_aktif AS akun_aktif,
    pr.sumber AS sumber_role,
    s.id_siswa,
    kp.nomor_kartu,
    kp.status AS status_kartu
FROM pg_temp.tcl_demo_kunci AS kunci
JOIN public.pendaftaran_ppdb AS p
  ON p.nomor_pendaftaran = 'TCL-' || replace(kunci.token::text, '-', '')
JOIN public.pengguna AS u
  ON u.username = 'tcl_demo_' || replace(kunci.token::text, '-', '')
JOIN public.pengguna_role AS pr ON pr.id_pengguna = u.id_pengguna
JOIN public.role AS r ON r.id_role = pr.id_role AND r.nama_role = 'siswa'
JOIN public.siswa AS s ON s.id_pengguna = u.id_pengguna
JOIN public.kartu_pelajar AS kp ON kp.id_siswa = s.id_siswa
WHERE kunci.skenario = '1';

-- ====================================================
-- SKENARIO 2: validasi gagal dan full ROLLBACK atomik
-- ====================================================

-- START TRANSACTION memulai transaksi kedua; SET TRANSACTION tetap top-level.
START TRANSACTION;
SET TRANSACTION ISOLATION LEVEL READ COMMITTED, READ WRITE;

SELECT set_config(
    'app.user_id',
    (SELECT id_pengguna::text FROM public.pengguna WHERE username = 'demo_tu' AND is_aktif),
    true
) AS konteks_pengguna;
SELECT set_config('app.username', 'demo-tcl-fiktif', true) AS konteks_audit;
SELECT set_config('app.role', 'tu', true) AS konteks_peran;

-- Siapkan perubahan berantai pada pendaftaran dan akun terkait.
INSERT INTO public.pendaftaran_ppdb (
    nomor_pendaftaran,
    nama_calon_siswa,
    status_pendaftaran,
    jenis_kelamin,
    persetujuan_ortu,
    pernyataan
)
SELECT
    'TCL-' || replace(kunci.token::text, '-', ''),
    'Calon Siswa Fiktif TCL Rollback',
    'menunggu',
    'P',
    true,
    true
FROM pg_temp.tcl_demo_kunci AS kunci
WHERE kunci.skenario = '2';

UPDATE public.pendaftaran_ppdb
SET status_pendaftaran = 'perlu_perbaikan',
    catatan_verifikasi = 'Simulasi validasi gagal: berkas wajib belum lengkap.'
WHERE nomor_pendaftaran = (
    SELECT 'TCL-' || replace(kunci.token::text, '-', '')
    FROM pg_temp.tcl_demo_kunci AS kunci
    WHERE kunci.skenario = '2'
);

INSERT INTO public.pengguna (id_role, username, password_hash, is_aktif)
SELECT
    r.id_role,
    'tcl_demo_' || replace(kunci.token::text, '-', ''),
    '!',
    false
FROM public.role AS r
CROSS JOIN pg_temp.tcl_demo_kunci AS kunci
WHERE r.nama_role = 'siswa'
  AND kunci.skenario = '2';

INSERT INTO public.pengguna_role (id_pengguna, id_role, sumber)
SELECT u.id_pengguna, r.id_role, 'manual'
FROM public.pengguna AS u
JOIN public.role AS r ON r.nama_role = 'siswa'
JOIN pg_temp.tcl_demo_kunci AS kunci
  ON u.username = 'tcl_demo_' || replace(kunci.token::text, '-', '')
WHERE kunci.skenario = '2';

INSERT INTO public.siswa (id_pengguna, id_status_siswa, nama_lengkap, jenis_kelamin)
SELECT
    u.id_pengguna,
    status.id_status_siswa,
    'Siswa Fiktif TCL Rollback ' || left(replace(kunci.token::text, '-', ''), 8),
    'P'
FROM public.pengguna AS u
JOIN pg_temp.tcl_demo_kunci AS kunci
  ON u.username = 'tcl_demo_' || replace(kunci.token::text, '-', '')
JOIN public.status_siswa AS status ON status.kode_status = 'aktif'
WHERE kunci.skenario = '2';

-- Tampilkan perubahan yang sudah ada, lalu hasil validasi yang sengaja gagal.
SELECT
    p.nomor_pendaftaran,
    p.status_pendaftaran,
    u.username,
    pr.id_role,
    s.id_siswa,
    (p.status_pendaftaran = 'diterima') AS validasi_ppdb_lulus
FROM pg_temp.tcl_demo_kunci AS kunci
JOIN public.pendaftaran_ppdb AS p
  ON p.nomor_pendaftaran = 'TCL-' || replace(kunci.token::text, '-', '')
JOIN public.pengguna AS u
  ON u.username = 'tcl_demo_' || replace(kunci.token::text, '-', '')
JOIN public.pengguna_role AS pr ON pr.id_pengguna = u.id_pengguna
JOIN public.siswa AS s ON s.id_pengguna = u.id_pengguna
WHERE kunci.skenario = '2';

-- ROLLBACK membatalkan seluruh rantai, termasuk baris yang dicatat trigger audit.
ROLLBACK;

-- Verifikasi pasca-ROLLBACK: tidak ada pendaftaran, akun, role, siswa, atau kartu yatim.
SELECT
    (
        SELECT count(*)
        FROM public.pendaftaran_ppdb
        WHERE nomor_pendaftaran = 'TCL-' || replace(kunci.token::text, '-', '')
    ) AS jumlah_pendaftaran,
    (
        SELECT count(*)
        FROM public.pengguna
        WHERE username = 'tcl_demo_' || replace(kunci.token::text, '-', '')
    ) AS jumlah_pengguna,
    (
        SELECT count(*)
        FROM public.pengguna_role AS pr
        JOIN public.pengguna AS u ON u.id_pengguna = pr.id_pengguna
        WHERE u.username = 'tcl_demo_' || replace(kunci.token::text, '-', '')
    ) AS jumlah_pengguna_role,
    (
        SELECT count(*)
        FROM public.siswa AS s
        JOIN public.pengguna AS u ON u.id_pengguna = s.id_pengguna
        WHERE u.username = 'tcl_demo_' || replace(kunci.token::text, '-', '')
    ) AS jumlah_siswa,
    (
        SELECT count(*)
        FROM public.kartu_pelajar AS kp
        JOIN public.siswa AS s ON s.id_siswa = kp.id_siswa
        JOIN public.pengguna AS u ON u.id_pengguna = s.id_pengguna
        WHERE u.username = 'tcl_demo_' || replace(kunci.token::text, '-', '')
    ) AS jumlah_kartu
FROM pg_temp.tcl_demo_kunci AS kunci
WHERE kunci.skenario = '2';
