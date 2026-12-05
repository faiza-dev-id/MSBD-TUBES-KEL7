\set ON_ERROR_STOP on

\if :session_a
BEGIN;
SET LOCAL ROLE role_guru_mapel;
SELECT set_config('app.user_id', :'guru_pengguna_id', true);
SELECT set_config('app.username', 'p9-concurrency-guru', true);
SELECT set_config('app.role', 'guru_mapel', true);
UPDATE public.penilaian_mapel
SET nilai_tugas = :nilai_tugas
WHERE id_penilaian = :id_penilaian;
SELECT pg_sleep(5);
COMMIT;
\else
BEGIN;
SET LOCAL ROLE role_wali_kelas;
SELECT set_config('app.user_id', :'wali_pengguna_id', true);
SELECT set_config('app.username', 'p9-concurrency-wali', true);
SELECT set_config('app.role', 'wali_kelas', true);
CALL public.sp_finalisasi_rapor(:id_kelas, :id_periode, :wali_pengguna_id);
COMMIT;
\endif
