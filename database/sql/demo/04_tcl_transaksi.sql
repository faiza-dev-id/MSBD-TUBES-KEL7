\set ON_ERROR_STOP on

-- Jalankan sebagai pemilik/admin hanya pada database scratch msbd_scratch_*.
-- Semua prosedur di sini memakai signature yang tercatat pada skema saat ini.
DO $guard$
BEGIN
    IF current_database() NOT LIKE 'msbd_scratch\_%' ESCAPE '\' THEN
        RAISE EXCEPTION 'Demo TCL hanya boleh dijalankan pada database msbd_scratch_*';
    END IF;
END;
$guard$;

SELECT k.id_kelas, sm.id_tahun_ajaran
FROM public.kelas AS k
JOIN public.keanggotaan_kelas AS kk ON kk.id_kelas = k.id_kelas
JOIN public.semester AS sm ON sm.id_semester = kk.id_semester
WHERE kk.status = 'aktif'
ORDER BY k.id_kelas
LIMIT 1
\gset kenaikan_

SELECT set_config(
    'app.user_id',
    (SELECT id_pengguna::text FROM public.pengguna WHERE username = 'demo_tu' LIMIT 1),
    false
);
SELECT set_config('app.username', 'demo-tcl-fiktif', false);
SELECT set_config('app.role', 'tu', false);

-- Perubahan naik kelas dibatalkan ke savepoint, lalu transaksi dapat commit.
BEGIN;
SET TRANSACTION ISOLATION LEVEL REPEATABLE READ;
SAVEPOINT sebelum_naik_kelas;
CALL public.sp_naik_kelas(:'kenaikan_id_kelas', :'kenaikan_id_tahun_ajaran');
SELECT count(*) AS sementara_naik_kelas
FROM public.keanggotaan_kelas AS kk
JOIN public.semester AS sm ON sm.id_semester = kk.id_semester
WHERE kk.id_kelas = :'kenaikan_id_kelas'
  AND sm.id_tahun_ajaran = :'kenaikan_id_tahun_ajaran'
  AND kk.status = 'naik_kelas';
ROLLBACK TO SAVEPOINT sebelum_naik_kelas;
SELECT count(*) AS dipulihkan_aktif
FROM public.keanggotaan_kelas AS kk
JOIN public.semester AS sm ON sm.id_semester = kk.id_semester
WHERE kk.id_kelas = :'kenaikan_id_kelas'
  AND sm.id_tahun_ajaran = :'kenaikan_id_tahun_ajaran'
  AND kk.status = 'aktif';
COMMIT;

-- Siapkan siswa fiktif sementara dan migrasikan dengan signature nyata.
-- Full ROLLBACK memulihkan baik siswa maupun keanggotaan hasil prosedur.
BEGIN;
SET TRANSACTION ISOLATION LEVEL REPEATABLE READ;
SELECT set_config(
    'app.user_id',
    (SELECT id_pengguna::text FROM public.pengguna WHERE username = 'demo_tu' LIMIT 1),
    true
);
SELECT set_config('app.username', 'demo-tcl-fiktif', true);
SELECT set_config('app.role', 'tu', true);
INSERT INTO public.siswa (nama_lengkap, jenis_kelamin)
VALUES ('Siswa Fiktif Demo TCL', 'L')
RETURNING id_siswa \gset siswa_

SELECT k.id_kelas, sm.id_semester
FROM public.kelas AS k
JOIN public.semester AS sm ON sm.id_tahun_ajaran = k.id_tahun_ajaran
WHERE k.is_aktif
ORDER BY k.id_kelas, sm.id_semester
LIMIT 1
\gset mutasi_

SAVEPOINT sebelum_mutasi;
CALL public.sp_proses_mutasi(
    :'siswa_id_siswa',
    :'mutasi_id_kelas',
    :'mutasi_id_semester'
);
SELECT id_siswa, id_kelas, id_semester, status
FROM public.keanggotaan_kelas
WHERE id_siswa = :'siswa_id_siswa';
ROLLBACK;

SELECT count(*) AS siswa_fiktif_tersisa
FROM public.siswa
WHERE nama_lengkap = 'Siswa Fiktif Demo TCL';
