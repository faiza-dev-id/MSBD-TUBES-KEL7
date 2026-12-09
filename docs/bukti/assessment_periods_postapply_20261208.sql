\set ON_ERROR_STOP on
\pset pager off
\echo 'Database identity'
BEGIN READ ONLY;
SELECT current_database() AS database, session_user, current_user;

\echo 'Assessment period kinds and statuses'
SELECT jenis,
       count(*) AS total,
       count(*) FILTER (WHERE status = 'dibuka') AS open_periods
FROM public.periode_penilaian
GROUP BY jenis
ORDER BY jenis;

\echo 'Standard periods per semester'
SELECT sm.id_semester,
       sm.nama_semester,
       count(*) FILTER (WHERE pp.jenis = 'sumatif_1') AS sumatif_1,
       count(*) FILTER (WHERE pp.jenis = 'sumatif_2') AS sumatif_2,
       count(*) FILTER (WHERE pp.jenis = 'uas') AS uas,
       count(*) FILTER (WHERE pp.jenis IN ('harian', 'uts')) AS active_legacy_types
FROM public.semester AS sm
LEFT JOIN public.periode_penilaian AS pp ON pp.id_semester = sm.id_semester
GROUP BY sm.id_semester, sm.nama_semester
ORDER BY sm.id_semester;

\echo 'UAS label consistency'
SELECT count(*) AS total_uas,
       count(*) FILTER (
           WHERE (sm.nama_semester = 'Ganjil' AND pp.label = 'UAS (Semester 1)')
              OR (sm.nama_semester = 'Genap' AND pp.label = 'UAS (Semester 2)')
       ) AS correctly_labeled_uas
FROM public.periode_penilaian AS pp
JOIN public.semester AS sm ON sm.id_semester = pp.id_semester
WHERE pp.jenis = 'uas';
ROLLBACK;
