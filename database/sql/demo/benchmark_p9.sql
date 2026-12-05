\set ON_ERROR_STOP on
\timing on

SELECT id_pengguna::text AS actor_id
FROM public.pengguna
WHERE username = 'demo_pks_kesiswaan'
\gset

SELECT id_pengguna::text AS kurikulum_actor_id
FROM public.pengguna
WHERE username = 'demo_pks_kurikulum'
\gset

SELECT k.id_kelas::text AS kelas_id,
       sem.id_semester::text AS semester_id,
       pp.id_periode_penilaian::text AS periode_id,
       s.id_siswa::text AS siswa_id,
       min(da.tanggal)::text AS dari,
       max(da.tanggal)::text AS sampai
FROM public.kelas AS k
JOIN public.semester AS sem ON sem.is_aktif
JOIN public.periode_penilaian AS pp
  ON pp.id_semester = sem.id_semester AND pp.urutan = 1
JOIN public.keanggotaan_kelas AS kk
  ON kk.id_kelas = k.id_kelas AND kk.id_semester = sem.id_semester AND kk.status = 'aktif'
JOIN public.siswa AS s ON s.id_siswa = kk.id_siswa
JOIN public.detail_absensi AS da
  ON da.id_siswa = s.id_siswa AND da.keterangan = 'Data performa sintetis P9.'
WHERE k.nama_kelas = 'P9.01' AND s.nis = 'P9S000001'
GROUP BY k.id_kelas, sem.id_semester, pp.id_periode_penilaian, s.id_siswa
\gset

SELECT set_config('app.user_id', :'actor_id', false);
SELECT set_config('app.username', 'p9-benchmark', false);
SELECT set_config('app.role', 'pks_kesiswaan', false);

\echo '1. Rekap kehadiran satu siswa untuk rentang semester'
EXPLAIN (ANALYZE, BUFFERS, VERBOSE)
SELECT *
FROM public.fn_rekap_kehadiran(:siswa_id, :'dari'::date, :'sampai'::date);

\echo '1a. Akses dasar detail absensi yang dipakai rekap'
EXPLAIN (ANALYZE, BUFFERS, VERBOSE)
SELECT da.id_siswa,
       count(*) FILTER (WHERE sh.kode = 'S') AS sakit,
       count(*) FILTER (WHERE sh.kode = 'I') AS izin,
       count(*) FILTER (WHERE sh.kode = 'A') AS alpa,
       count(*) FILTER (WHERE sh.kode = 'T') AS terlambat
FROM public.detail_absensi AS da
JOIN public.status_kehadiran AS sh ON sh.id_status_hadir = da.id_status_hadir
WHERE da.id_siswa = :siswa_id
  AND da.tanggal BETWEEN :'dari'::date AND :'sampai'::date
GROUP BY da.id_siswa;

\echo '2. Progres nilai kelas dan periode'
SELECT set_config('app.user_id', :'kurikulum_actor_id', false);
SELECT set_config('app.username', 'p9-benchmark-kurikulum', false);
SELECT set_config('app.role', 'pks_kurikulum', false);
EXPLAIN (ANALYZE, BUFFERS, VERBOSE)
SELECT *
FROM public.vw_progres_nilai
WHERE id_kelas = :kelas_id
  AND id_periode_penilaian = :periode_id
ORDER BY id_mata_pelajaran;

\echo '3. Jumlah rapor aktif per periode'
EXPLAIN (ANALYZE, BUFFERS, VERBOSE)
SELECT status, count(*)
FROM public.rapor
WHERE id_semester = :semester_id
  AND id_periode_penilaian = :periode_id
  AND status IN ('draf', 'final', 'diajukan', 'disahkan')
GROUP BY status
ORDER BY status;

\echo '4. Daftar anomali absensi kelas'
SELECT set_config('app.user_id', :'actor_id', false);
SELECT set_config('app.username', 'p9-benchmark', false);
SELECT set_config('app.role', 'pks_kesiswaan', false);
EXPLAIN (ANALYZE, BUFFERS, VERBOSE)
SELECT *
FROM public.vw_anomali_absensi_harian
WHERE id_kelas = :kelas_id
ORDER BY tanggal DESC
LIMIT 50;
