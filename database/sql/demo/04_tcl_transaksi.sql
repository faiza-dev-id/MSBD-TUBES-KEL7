-- Skrip SQL murni agar dapat dijalankan dari psql maupun pgAdmin.
-- Jalankan sebagai administrator database hanya pada database msbd_scratch_*.
-- Skenario 1 dan 3 memang melakukan COMMIT pada database scratch.
DO $guard$
BEGIN
    IF current_database() NOT LIKE 'msbd_scratch\_%' ESCAPE '\' THEN
        RAISE EXCEPTION 'Demo TCL hanya boleh dijalankan pada database msbd_scratch_*';
    END IF;
END;
$guard$;

-- Skenario 1: isolasi, lock, savepoint, pemulihan dari input invalid, lalu commit.
-- Kelas pertama dan kedua harus berisi fixture aktif untuk tahun ajaran tersebut.
BEGIN;
SET TRANSACTION ISOLATION LEVEL REPEATABLE READ;
LOCK TABLE public.keanggotaan_kelas IN SHARE ROW EXCLUSIVE MODE;

-- Kelas pertama berisi anggota aktif dari tahun ajaran aktif.
DO $valid_step_1$
DECLARE
    v_id_kelas bigint;
    v_id_tahun_ajaran bigint;
BEGIN
    SELECT k.id_kelas, ta.id_tahun_ajaran
    INTO v_id_kelas, v_id_tahun_ajaran
    FROM public.kelas AS k
    JOIN public.keanggotaan_kelas AS kk ON kk.id_kelas = k.id_kelas
    JOIN public.semester AS sm ON sm.id_semester = kk.id_semester
    JOIN public.tahun_ajaran AS ta ON ta.id_tahun_ajaran = sm.id_tahun_ajaran
    WHERE ta.is_aktif
    ORDER BY k.id_kelas
    LIMIT 1;

    CALL public.sp_naik_kelas(v_id_kelas, v_id_tahun_ajaran);
END;
$valid_step_1$;

SAVEPOINT sp_tahap_1;

-- Kesalahan bisnis yang disengaja ditangkap agar sesi tetap dapat rollback
-- ke savepoint dan melanjutkan langkah valid berikutnya.
DO $invalid_step$
BEGIN
    BEGIN
        CALL public.sp_naik_kelas(NULL, NULL);
    EXCEPTION WHEN OTHERS THEN
        RAISE NOTICE 'Kegagalan yang diharapkan: %', SQLERRM;
    END;
END;
$invalid_step$;

ROLLBACK TO SAVEPOINT sp_tahap_1;

-- Kelas kedua dipilih stabil dari kumpulan yang sama; jika dataset scratch
-- tidak memiliki kelas kedua, CALL menolak dan transaksi dapat di-ROLLBACK.
DO $valid_step_2$
DECLARE
    v_id_kelas bigint;
    v_id_tahun_ajaran bigint;
BEGIN
    SELECT k.id_kelas, ta.id_tahun_ajaran
    INTO v_id_kelas, v_id_tahun_ajaran
    FROM public.kelas AS k
    JOIN public.keanggotaan_kelas AS kk ON kk.id_kelas = k.id_kelas
    JOIN public.semester AS sm ON sm.id_semester = kk.id_semester
    JOIN public.tahun_ajaran AS ta ON ta.id_tahun_ajaran = sm.id_tahun_ajaran
    WHERE ta.is_aktif
    GROUP BY k.id_kelas, ta.id_tahun_ajaran
    ORDER BY k.id_kelas
    OFFSET 1
    LIMIT 1;

    CALL public.sp_naik_kelas(v_id_kelas, v_id_tahun_ajaran);
END;
$valid_step_2$;
COMMIT;

-- Skenario 2: perubahan lintas tabel terlihat sementara, lalu full rollback.
BEGIN;

SELECT 'sebelum' AS kondisi, id_rapor, catatan_wali
FROM public.rapor
WHERE status = 'draf'
ORDER BY id_rapor
LIMIT 1;

UPDATE public.rapor
SET catatan_wali = 'Perubahan sementara demonstrasi TCL'
WHERE id_rapor = (
    SELECT id_rapor FROM public.rapor WHERE status = 'draf' ORDER BY id_rapor LIMIT 1
);
WITH penerima AS (
    SELECT id_pengguna
    FROM public.pengguna
    WHERE username = 'demo_tu'
    LIMIT 1
), nomor AS (
    SELECT COALESCE(MAX(id_notifikasi), 0) + 1 AS id_notifikasi
    FROM public.notifikasi
)
INSERT INTO public.notifikasi (
    id_notifikasi, id_pengguna, judul, pesan, dibaca, dibuat_pada
)
SELECT nomor.id_notifikasi, penerima.id_pengguna,
       'Uji rollback scratch', 'Notifikasi sementara demonstrasi TCL.', false, CURRENT_TIMESTAMP
FROM nomor CROSS JOIN penerima;

SELECT 'sementara' AS kondisi, id_rapor, catatan_wali
FROM public.rapor
WHERE status = 'draf'
ORDER BY id_rapor
LIMIT 1;
SELECT 'sementara' AS kondisi, id_notifikasi, judul
FROM public.notifikasi
WHERE judul = 'Uji rollback scratch';

ROLLBACK;

SELECT 'setelah rollback' AS kondisi, id_rapor, catatan_wali
FROM public.rapor
WHERE status = 'draf'
ORDER BY id_rapor
LIMIT 1;
SELECT count(*) AS notifikasi_sementara_tersisa
FROM public.notifikasi
WHERE judul = 'Uji rollback scratch';

-- Skenario 3: CALL dilakukan di luar BEGIN karena procedure batch mengelola
-- COMMIT/ROLLBACK per kelas. Nilai hash yang sudah tersimpan dipasang sebagai
-- konteks sesi; kelas tanpa rapor berstatus diajukan akan menghasilkan ROLLBACK.
SELECT set_config(
    'app.user_id',
    (SELECT id_pengguna::text FROM public.pengguna WHERE username = 'demo_kepsek' LIMIT 1),
    false
);
SELECT set_config('app.username', 'demo_kepsek', false);
SELECT set_config('app.role', 'kepsek', false);
SELECT set_config('app.rapor_hash_' || id_rapor::text, hash_dokumen, false)
FROM public.rapor
WHERE hash_dokumen IS NOT NULL;
SELECT set_config(
    'app.demo_kelas_ids',
    COALESCE((
        SELECT array_agg(DISTINCT kk.id_kelas ORDER BY kk.id_kelas)::text
        FROM public.rapor AS r
        JOIN public.keanggotaan_kelas AS kk ON kk.id_keanggotaan = r.id_keanggotaan
        WHERE r.id_periode_penilaian = (
            SELECT id_periode_penilaian
            FROM public.rapor
            GROUP BY id_periode_penilaian
            ORDER BY id_periode_penilaian
            LIMIT 1
        )
    ), '{}'),
    false
);
SELECT set_config(
    'app.demo_periode_id',
    COALESCE((
        SELECT id_periode_penilaian::text
        FROM public.rapor
        GROUP BY id_periode_penilaian
        ORDER BY id_periode_penilaian
        LIMIT 1
    ), '0'),
    false
);

SET ROLE role_kepsek;
CALL public.sp_validasi_dan_sahkan_batch_rapor(
    current_setting('app.demo_kelas_ids')::bigint[],
    current_setting('app.demo_periode_id')::bigint,
    current_setting('app.user_id')::bigint
);

RESET ROLE;
SELECT set_config('app.user_id', '', false);
SELECT set_config('app.username', '', false);
SELECT set_config('app.role', '', false);
