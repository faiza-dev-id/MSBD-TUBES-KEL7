\set ON_ERROR_STOP on

-- Jalankan sebagai administrator database hanya pada database msbd_scratch_*.
-- Contoh: psql ... -v guru_pengguna_id=... -v wali_pengguna_id=...
-- Semua ID pengguna dan referensi harus berasal dari fixture fiktif scratch.
-- wali_id_nilai harus belum dipakai; wali_id_anggota adalah id_keanggotaan.
DO $guard$
BEGIN
    IF current_database() NOT LIKE 'msbd_scratch\_%' ESCAPE '\' THEN
        RAISE EXCEPTION 'Demo DML hanya boleh dijalankan pada database msbd_scratch_*';
    END IF;
END;
$guard$;

BEGIN;

-- Siapkan notifikasi uji untuk guru; baris ini juga dipulihkan oleh ROLLBACK.
INSERT INTO public.notifikasi (
    id_pengguna, judul, pesan, dibaca, dibuat_pada
) VALUES (
    :'guru_pengguna_id',
    'Uji DML guru scratch',
    'Notifikasi fiktif untuk demonstrasi hak akses.',
    false,
    CURRENT_TIMESTAMP
)
RETURNING id_notifikasi \gset demo_guru_

-- Guru mapel: SELECT dan UPDATE hanya notifikasi miliknya.
SET LOCAL ROLE role_guru_mapel;
SELECT set_config('app.user_id', :'guru_pengguna_id', true);
SELECT set_config('app.username', 'demo-dml-guru-fiktif', true);
SELECT set_config('app.role', 'guru_mapel', true);

UPDATE public.notifikasi
SET dibaca = true
WHERE id_notifikasi = :'demo_guru_id_notifikasi'
  AND id_pengguna = :'guru_pengguna_id';

SELECT id_notifikasi, id_pengguna, judul, dibaca
FROM public.notifikasi
WHERE id_notifikasi = :'demo_guru_id_notifikasi';

-- Wali kelas: INSERT, SELECT, UPDATE, dan DELETE pada nilai_siswa.
SET LOCAL ROLE role_wali_kelas;
SELECT set_config('app.user_id', :'wali_pengguna_id', true);
SELECT set_config('app.username', 'demo-dml-wali-fiktif', true);
SELECT set_config('app.role', 'wali_kelas', true);

INSERT INTO public.nilai_siswa (
    id_nilai,
    id_anggota,
    id_mapel,
    id_semester,
    id_komponen,
    id_penginput,
    nilai,
    tgl_input
) VALUES (
    :'wali_id_nilai',
    :'wali_id_anggota',
    :'wali_id_mapel',
    :'wali_id_semester',
    :'wali_id_komponen',
    :'wali_pengguna_id',
    75,
    CURRENT_TIMESTAMP
);

UPDATE public.nilai_siswa
SET nilai = 78
WHERE id_nilai = :'wali_id_nilai';

SELECT id_nilai, id_anggota, nilai
FROM public.nilai_siswa
WHERE id_nilai = :'wali_id_nilai';

DELETE FROM public.nilai_siswa
WHERE id_nilai = :'wali_id_nilai';

-- Tata usaha: INSERT, SELECT, dan UPDATE notifikasi penerima fiktif.
SET LOCAL ROLE role_tu;
SELECT set_config('app.user_id', :'tu_pengguna_id', true);
SELECT set_config('app.username', 'demo-dml-tu-fiktif', true);
SELECT set_config('app.role', 'tu', true);

INSERT INTO public.notifikasi (
    id_pengguna,
    judul,
    pesan,
    dibaca,
    dibuat_pada
) VALUES (
    :'tu_pengguna_id',
    'Uji DML scratch',
    'Notifikasi fiktif untuk demonstrasi hak akses.',
    false,
    CURRENT_TIMESTAMP
)
RETURNING id_notifikasi \gset tu_

UPDATE public.notifikasi
SET dibaca = true
WHERE id_notifikasi = :'tu_id_notifikasi'
  AND id_pengguna = :'tu_pengguna_id';

SELECT id_notifikasi, id_pengguna, judul, dibaca
FROM public.notifikasi
WHERE id_notifikasi = :'tu_id_notifikasi';

INSERT INTO public.notifikasi (
    id_pengguna, judul, pesan, dibaca, dibuat_pada
) VALUES (
    :'siswa_pengguna_id',
    'Uji DML siswa scratch',
    'Notifikasi fiktif untuk membuktikan pembaruan data milik sendiri.',
    false,
    CURRENT_TIMESTAMP
)
RETURNING id_notifikasi \gset tu_siswa_

-- Siswa: UPDATE notifikasi miliknya dan buktikan RLS hanya menampilkan rapornya.
SET LOCAL ROLE role_siswa;
SELECT set_config('app.user_id', :'siswa_pengguna_id', true);
SELECT set_config('app.username', 'demo-dml-siswa-fiktif', true);
SELECT set_config('app.role', 'siswa', true);

UPDATE public.notifikasi
SET dibaca = true
WHERE id_notifikasi = :'tu_siswa_id_notifikasi'
  AND id_pengguna = :'siswa_pengguna_id';

SELECT id_rapor, id_anggota, status_rapor
FROM public.rapor;

SELECT NOT EXISTS (
    SELECT 1
    FROM public.rapor
    WHERE id_anggota <> :'siswa_id_keanggotaan'
) AS hanya_rapor_milik_siswa;

ROLLBACK;
