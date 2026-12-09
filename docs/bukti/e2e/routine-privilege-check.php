<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__, 3).'/vendor/autoload.php';

$app = require __DIR__.'/e2e-bootstrap.php';
$app->make(Kernel::class)->bootstrap();

$connection = DB::connection('pgsql_owner');
$database = $connection->selectOne('SELECT current_database() AS database_name')->database_name;
$expected = getenv('E2E_EXPECTED_DATABASE');
$maintenance = DB::connection('pgsql_maintenance');
$maintenanceIdentity = $maintenance->selectOne(
    "SELECT current_user AS current_user,
            current_database() AS database_name,
            pg_get_userbyid((SELECT relowner FROM pg_class WHERE oid = 'public.semester'::regclass)) AS semester_owner,
            pg_get_userbyid((SELECT relowner FROM pg_class WHERE oid = 'public.tahun_ajaran'::regclass)) AS academic_year_owner"
);

echo 'DB_DATABASE='.getenv('DB_DATABASE').PHP_EOL;
echo 'connection=pgsql_owner'.PHP_EOL;
echo 'current_database='.$database.PHP_EOL;
echo 'DB_DATABASE='.$expected.' connection=pgsql_maintenance current_user='.$maintenanceIdentity->current_user
    .' database='.$maintenanceIdentity->database_name.' semester_owner='.$maintenanceIdentity->semester_owner
    .' tahun_ajaran_owner='.$maintenanceIdentity->academic_year_owner.PHP_EOL;

if ($database !== $expected) {
    throw new RuntimeException('Routine privilege check is not targeting the expected scratch database.');
}

$rows = $connection->select(
    "SELECT p.oid::regprocedure AS routine,
            pg_get_userbyid(p.proowner) AS owner,
            COALESCE(p.proacl::text, 'NULL') AS acl,
            has_function_privilege('app_login', p.oid, 'EXECUTE') AS app_login,
            has_function_privilege('role_admin', p.oid, 'EXECUTE') AS role_admin,
            has_function_privilege('role_kepsek', p.oid, 'EXECUTE') AS role_kepsek,
            has_function_privilege('role_pks_kurikulum', p.oid, 'EXECUTE') AS role_pks_kurikulum,
            has_function_privilege('role_pks_kesiswaan', p.oid, 'EXECUTE') AS role_pks_kesiswaan,
            has_function_privilege('role_pks_sarpras', p.oid, 'EXECUTE') AS role_pks_sarpras,
            has_function_privilege('role_tu', p.oid, 'EXECUTE') AS role_tu,
            has_function_privilege('role_wali_kelas', p.oid, 'EXECUTE') AS role_wali_kelas,
            has_function_privilege('role_guru_mapel', p.oid, 'EXECUTE') AS role_guru_mapel,
            has_function_privilege('role_siswa', p.oid, 'EXECUTE') AS role_siswa
     FROM pg_proc p
     JOIN pg_namespace n ON n.oid = p.pronamespace
     WHERE n.nspname = 'public' AND p.proname = 'fn_hari_efektif'"
);

foreach ($rows as $row) {
    echo json_encode($row, JSON_UNESCAPED_SLASHES).PHP_EOL;
}

$years = $maintenance->select(
    "SELECT ta.nama_tahun_ajaran,
            ta.is_aktif,
            count(DISTINCT k.id_kelas) AS jumlah_kelas,
            count(DISTINCT s.id_semester) AS jumlah_semester
     FROM public.tahun_ajaran ta
     LEFT JOIN public.kelas k ON k.id_tahun_ajaran = ta.id_tahun_ajaran
     LEFT JOIN public.semester s ON s.id_tahun_ajaran = ta.id_tahun_ajaran
     WHERE ta.nama_tahun_ajaran IN ('2027/2028', '2028/2029')
     GROUP BY ta.id_tahun_ajaran, ta.nama_tahun_ajaran, ta.is_aktif
     ORDER BY ta.nama_tahun_ajaran"
);

foreach ($years as $year) {
    echo 'planned_year='.json_encode($year, JSON_UNESCAPED_SLASHES).PHP_EOL;
}

$demoClasses = $maintenance->select(
    "SELECT k.id_kelas,
            k.nama_kelas,
            ta.nama_tahun_ajaran,
            ta.is_aktif AS tahun_aktif,
            sm.id_semester,
            sm.nama_semester,
            sm.is_aktif AS semester_aktif,
            count(kk.id_keanggotaan) FILTER (WHERE kk.status = 'aktif') AS anggota_aktif,
            count(kk.id_keanggotaan) FILTER (
                WHERE kk.status = 'aktif'
                  AND (kk.tanggal_mulai IS NULL OR kk.tanggal_mulai <= CURRENT_DATE)
                  AND (kk.tanggal_selesai IS NULL OR kk.tanggal_selesai >= CURRENT_DATE)
            ) AS anggota_berlaku
     FROM public.kelas k
     JOIN public.tahun_ajaran ta ON ta.id_tahun_ajaran = k.id_tahun_ajaran
     LEFT JOIN public.semester sm ON sm.id_tahun_ajaran = ta.id_tahun_ajaran
     LEFT JOIN public.keanggotaan_kelas kk
       ON kk.id_kelas = k.id_kelas AND kk.id_semester = sm.id_semester
     WHERE k.nama_kelas IN ('XII MIA 3', 'XII MIA 7')
     GROUP BY k.id_kelas, k.nama_kelas, ta.nama_tahun_ajaran, ta.is_aktif,
              sm.id_semester, sm.nama_semester, sm.is_aktif
     ORDER BY k.nama_kelas, ta.nama_tahun_ajaran, sm.id_semester"
);

foreach ($demoClasses as $demoClass) {
    echo 'demo_class='.json_encode($demoClass, JSON_UNESCAPED_SLASHES).PHP_EOL;
}

$batchClasses = $maintenance->select(
    "SELECT k.id_kelas,
            k.nama_kelas,
            count(DISTINCT kk.id_keanggotaan) AS memberships,
            count(DISTINCT pm.id_penugasan_mengajar) AS assignments,
            count(DISTINCT pw.id_guru) AS homeroom_teachers
     FROM public.kelas k
     LEFT JOIN public.keanggotaan_kelas kk
       ON kk.id_kelas = k.id_kelas AND kk.id_semester = 1
     LEFT JOIN public.penugasan_mengajar pm
       ON pm.id_kelas = k.id_kelas AND pm.id_semester = 1
     LEFT JOIN public.penugasan_wali_kelas pw
       ON pw.id_kelas = k.id_kelas AND pw.id_semester = 1
     WHERE k.nama_kelas LIKE 'XII MIA %'
     GROUP BY k.id_kelas, k.nama_kelas
     ORDER BY k.nama_kelas"
);

foreach ($batchClasses as $batchClass) {
    echo 'batch_class='.json_encode($batchClass, JSON_UNESCAPED_SLASHES).PHP_EOL;
}

$freeTeachers = $maintenance->selectOne(
    'SELECT count(*)::int AS jumlah
     FROM public.guru g
     WHERE g.is_aktif = true
       AND NOT EXISTS (
           SELECT 1
           FROM public.penugasan_wali_kelas pw
           WHERE pw.id_guru = g.id_guru AND pw.id_semester = 1
       )'
);
echo 'active_teachers_without_homeroom='.json_encode($freeTeachers, JSON_UNESCAPED_SLASHES).PHP_EOL;
