<?php

namespace Tests\Integration;

use App\Services\DashboardService;
use App\Support\KelasOperasional;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

class PostgresP8DashboardTest extends TestCase
{
    public function test_demo_accounts_can_open_dashboard_and_core_role_pages(): void
    {
        $this->withoutExceptionHandling();

        if (getenv('RUN_LIVE_PGSQL_P8_TEST') !== '1') {
            $this->markTestSkipped('Set RUN_LIVE_PGSQL_P8_TEST=1 to opt in to the PostgreSQL P8 dashboard test.');
        }

        $databaseName = getenv('LIVE_PGSQL_DATABASE');
        if (! is_string($databaseName) || ! str_starts_with($databaseName, 'msbd_scratch_')) {
            throw new RuntimeException('LIVE_PGSQL_DATABASE must name an msbd_scratch_ database.');
        }

        $loginConfig = config('database.connections.pgsql_login');
        $loginConfig['database'] = $databaseName;
        config([
            'database.default' => 'pgsql_p8_test',
            'database.connections.pgsql.database' => $databaseName,
            'database.connections.pgsql_login.database' => $databaseName,
            'database.connections.pgsql_owner.database' => $databaseName,
            'database.connections.pgsql_p8_test' => $loginConfig,
        ]);
        DB::setDefaultConnection('pgsql_p8_test');
        DB::purge('pgsql');
        DB::purge('pgsql_owner');
        DB::purge('pgsql_p8_test');

        $waliCalendarRead = DB::connection('pgsql_owner')->selectOne(
            "SELECT (has_column_privilege('role_wali_kelas', 'public.kalender_akademik', 'tanggal', 'SELECT') "
                ."AND has_column_privilege('role_wali_kelas', 'public.kalender_akademik', 'jenis', 'SELECT'))::int "
                .'AS allowed'
        );
        $this->assertSame(1, (int) $waliCalendarRead->allowed);
        $sarprasClassLookup = DB::connection('pgsql_owner')->selectOne(
            "SELECT (has_column_privilege('role_pks_sarpras', 'public.keanggotaan_kelas', 'id_kelas', 'SELECT') "
                ."AND has_column_privilege('role_pks_sarpras', 'public.penugasan_wali_kelas', 'id_kelas', 'SELECT') "
                ."AND has_column_privilege('role_pks_sarpras', 'public.kelas', 'id_tahun_ajaran', 'SELECT') "
                ."AND has_column_privilege('role_pks_sarpras', 'public.tahun_ajaran', 'tanggal_mulai', 'SELECT') "
                ."AND has_column_privilege('role_pks_sarpras', 'public.tahun_ajaran', 'tanggal_selesai', 'SELECT'))::int "
                .'AS allowed'
        );
        $this->assertSame(1, (int) $sarprasClassLookup->allowed);
        $roleClassReads = DB::connection('pgsql_owner')->selectOne(
            "SELECT (
                has_table_privilege('role_kepsek', 'public.kelas_mapel', 'SELECT')
                AND has_table_privilege('role_tu', 'public.kelas_mapel', 'SELECT')
                AND has_table_privilege('role_tu', 'public.penugasan_mengajar', 'SELECT')
                AND has_table_privilege('role_wali_kelas', 'public.penugasan_mengajar', 'SELECT')
            )::int AS allowed"
        );
        $this->assertSame(1, (int) $roleClassReads->allowed);
        $roleClockReads = DB::connection('pgsql_owner')->selectOne(
            "SELECT (
                bool_and(
                    has_column_privilege(role_name, 'public.semester', 'id_semester', 'SELECT')
                    AND has_column_privilege(role_name, 'public.semester', 'is_aktif', 'SELECT')
                    AND has_column_privilege(role_name, 'public.semester', 'tanggal_mulai', 'SELECT')
                    AND has_column_privilege(role_name, 'public.semester', 'tanggal_selesai', 'SELECT')
                    AND has_column_privilege(role_name, 'public.semester', 'nama_semester', 'SELECT')
                    AND has_column_privilege(role_name, 'public.semester', 'id_tahun_ajaran', 'SELECT')
                    AND has_column_privilege(role_name, 'public.tahun_ajaran', 'id_tahun_ajaran', 'SELECT')
                    AND has_column_privilege(role_name, 'public.tahun_ajaran', 'nama_tahun_ajaran', 'SELECT')
                )
            )::int AS allowed"
                ." FROM unnest(ARRAY[
                    'role_admin', 'role_kepsek', 'role_pks_kurikulum', 'role_pks_kesiswaan',
                    'role_pks_sarpras', 'role_tu', 'role_wali_kelas', 'role_guru_mapel', 'role_siswa'
                ]) AS roles(role_name)"
        );
        $this->assertSame(1, (int) $roleClockReads->allowed);
        $roleScheduleReads = DB::connection('pgsql_owner')->selectOne(
            "SELECT bool_and(
                has_table_privilege(role_name, 'public.jadwal_pelajaran', 'SELECT')
                AND has_table_privilege(role_name, 'public.kelas_mapel', 'SELECT')
                AND has_table_privilege(role_name, 'public.penugasan_mengajar', 'SELECT')
                AND has_table_privilege(role_name, 'public.slot_waktu', 'SELECT')
                AND has_table_privilege(role_name, 'public.kalender_akademik', 'SELECT')
            )::int AS allowed
            FROM unnest(ARRAY[
                'role_kepsek', 'role_pks_kurikulum', 'role_pks_kesiswaan', 'role_pks_sarpras',
                'role_tu', 'role_wali_kelas', 'role_guru_mapel', 'role_siswa'
            ]) AS roles(role_name)"
        );
        $this->assertSame(1, (int) $roleScheduleReads->allowed);
        $scheduleSignatureConstraint = DB::connection('pgsql_owner')->selectOne(
            "SELECT pg_get_constraintdef(oid) AS definition
             FROM pg_constraint
             WHERE conrelid = 'public.tanda_tangan_dokumen'::regclass
               AND conname = 'tanda_tangan_dokumen_jenis_dokumen_check'"
        );
        $this->assertNotNull($scheduleSignatureConstraint);
        $this->assertStringNotContainsString('jadwal', $scheduleSignatureConstraint->definition);

        $accounts = [
            'demo_admin' => ['admin', 'admin.dashboard'],
            'demo_kepsek' => ['kepsek', 'kepsek.dashboard'],
            'demo_pks_kurikulum' => ['pks_kurikulum', 'kurikulum.dashboard'],
            'demo_pks_kesiswaan' => ['pks_kesiswaan', 'kesiswaan.dashboard'],
            'demo_pks_sarpras' => ['pks_sarpras', 'sarpras.dashboard'],
            'demo_tu' => ['tu', 'tu.dashboard'],
            'demo_wali_kelas' => ['wali_kelas', 'wali.dashboard'],
            'demo_wali_kelas_2' => ['wali_kelas', 'wali.dashboard'],
            'demo_guru_mapel' => ['guru_mapel', 'guru.dashboard'],
            'demo_guru_fisika' => ['guru_mapel', 'guru.dashboard'],
            'demo_guru_inggris' => ['guru_mapel', 'guru.dashboard'],
            'demo_guru_mandarin' => ['guru_mapel', 'guru.dashboard'],
            'demo_guru_informatika' => ['guru_mapel', 'guru.dashboard'],
            'demo_guru_agama' => ['guru_mapel', 'guru.dashboard'],
            'demo_guru_pancasila' => ['guru_mapel', 'guru.dashboard'],
            'demo_siswa' => ['siswa', 'siswa.dashboard'],
            'demo_siswa_rapor' => ['siswa', 'siswa.dashboard'],
        ];
        $this->assertCount(17, $accounts);

        foreach ($accounts as $username => [$role, $route]) {
            $user = DB::connection('pgsql_p8_test')
                ->table('pengguna')
                ->where('username', $username)
                ->first(['id_pengguna']);
            $this->assertNotNull($user, "Missing demo account {$username}.");

            $response = $this->withSession([
                'id_pengguna' => (int) $user->id_pengguna,
                'username' => $username,
                'role' => $role,
                'role_aktif' => $role,
            ])->get(route($route));
            $this->assertSame(
                200,
                $response->status(),
                "Dashboard route {$route} failed for {$username} ({$role}): "
                    .substr(strip_tags($response->getContent()), 0, 1800)
            );

            if ($username === 'demo_kepsek') {
                $response->assertSeeText([
                    'Kehadiran rata-rata',
                    'Progres nilai periode aktif',
                    'Rapor menunggu pengesahan',
                    'Siswa aktif per tingkat dan kelas',
                    'Ringkasan audit terbaru',
                ])
                    ->assertDontSeeText('Kelola pengguna')
                    ->assertDontSee(route('admin.pengguna'));
            }
            if ($username === 'demo_pks_sarpras') {
                $response->assertDontSeeText('Jenis Masalah / Kondisi');
            }
        }

        $rolePages = [
            'admin' => [
                'admin.pengguna', 'admin.staf', 'admin.impor-data-master', 'admin.reset-sandi',
                'admin.pengaturan', 'admin.referensi', 'admin.log', 'admin.audit', 'pengumuman.index',
            ],
            'kepsek' => [
                'kepsek.rapor.alur', 'kepsek.tanda-tangan.index', 'kepsek.mutasi', 'legger.index',
                'admin.log', 'admin.audit', 'pengumuman.index',
            ],
            'pks_kurikulum' => [
                'akademik.kelas', 'akademik.kenaikan', 'akademik.konfigurasi', 'akademik.jadwal',
                'akademik.penilaian.index', 'akademik.rapor.alur', 'akademik.ppdb-target',
                'legger.index', 'pengumuman.index',
            ],
            'pks_kesiswaan' => [
                'absensi.koreksi', 'kesiswaan.ekstrakurikuler', 'kesiswaan.prestasi',
                'kesiswaan.mutasi', 'kesiswaan.kartu', 'pengumuman.index',
            ],
            'pks_sarpras' => ['sarpras.kondisi-kelas', 'pengumuman.index'],
            'tu' => [
                'tu.antrean', 'tu.siswa', 'tu.periode', 'tu.rapor.alur', 'tu.kartu',
                'legger.index', 'tu.reset', 'tu.mutasi', 'tu.identitas-dokumen', 'tu.ppdb-target',
                'pengumuman.index',
            ],
            'wali_kelas' => [
                'guru.kelas', 'guru.kelengkapan', 'guru.pengajuan', 'guru.catatan',
                'wali.izin-hari-penuh', 'absensi.koreksi', 'wali.penilaian-kepribadian',
                'legger.index', 'guru.rapor', 'wali.rapor.alur', 'wali.tanda-tangan', 'pengumuman.index',
            ],
            'guru_mapel' => ['guru.absensi', 'guru.nilai', 'pengumuman.index'],
            'siswa' => [
                'siswa.jadwal', 'siswa.absensi', 'siswa.rapor', 'siswa.profil',
                'siswa.konfirmasi', 'siswa.pengajuan', 'siswa.kartu', 'pengumuman.index',
            ],
        ];

        foreach ($accounts as $username => [$role]) {
            $user = DB::connection('pgsql_p8_test')->table('pengguna')
                ->where('username', $username)->first(['id_pengguna']);
            $this->assertNotNull($user, "Missing demo account {$username}.");

            $routes = $rolePages[$role];
            if (in_array($role, config('sekolah.role_ganti_sandi_sendiri', []), true)) {
                $routes[] = 'akun.sandi';
            }

            foreach ($routes as $route) {
                $response = $this->withSession([
                    'id_pengguna' => (int) $user->id_pengguna,
                    'username' => $username,
                    'role' => $role,
                    'role_aktif' => $role,
                ])->get(route($route));
                $expectedStatus = $route === 'guru.rapor' ? 302 : 200;
                $this->assertSame(
                    $expectedStatus,
                    $response->status(),
                    "Feature route {$route} failed for {$username} ({$role}): "
                        .substr(strip_tags($response->getContent()), 0, 1800)
                );

                if ($username === 'demo_pks_sarpras' && $route === 'pengumuman.index') {
                    $response->assertSeeText('Sasaran kelas');
                }
                if ($username === 'demo_pks_sarpras' && $route === 'sarpras.kondisi-kelas') {
                    $response->assertSeeText('Jenis Masalah / Kondisi')
                        ->assertSee('data-searchable', false);
                }
                if (in_array($route, ['akademik.ppdb-target', 'tu.ppdb-target'], true)) {
                    $response->assertSeeText('Tahun ajaran tujuan')
                        ->assertSee('name="id_tahun_ajaran"', false);
                }
                if ($username === 'demo_kepsek' && $route === 'kepsek.tanda-tangan.index') {
                    $response->assertSeeText('Tanda Tangan Saya');
                }
            }
        }

        $sarprasUser = DB::connection('pgsql_p8_test')
            ->table('pengguna')
            ->where('username', 'demo_pks_sarpras')
            ->first(['id_pengguna']);
        $classForUpdate = DB::connection('pgsql_owner')
            ->table('kelas as k')
            ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 'k.id_tahun_ajaran')
            ->where('k.is_aktif', true)
            ->whereDate('ta.tanggal_mulai', '<=', today()->toDateString())
            ->whereDate('ta.tanggal_selesai', '>=', today()->toDateString())
            ->orderBy('k.id_kelas')
            ->first(['k.id_kelas']);
        $this->assertNotNull($sarprasUser);
        $this->assertNotNull($classForUpdate, 'The scratch database must contain an active class for Sarpras.');

        $connection = DB::connection('pgsql_p8_test');
        $connection->beginTransaction();
        try {
            $response = $this->withSession([
                'id_pengguna' => (int) $sarprasUser->id_pengguna,
                'username' => 'demo_pks_sarpras',
                'role' => 'pks_sarpras',
                'role_aktif' => 'pks_sarpras',
            ])->put(route('sarpras.kelas.kondisi.update', $classForUpdate->id_kelas), [
                'kapasitas' => 99,
                'kondisi_ruang' => 'kerusakan',
                'keterangan_kondisi' => 'Uji simpan kondisi Sarpras.',
            ]);
            $response->assertRedirect(route('sarpras.kondisi-kelas'))
                ->assertSessionHas('success', 'Kondisi dan kapasitas kelas berhasil disimpan.');

            $connection->statement('SET LOCAL ROLE role_pks_sarpras');
            $saved = $connection->table('kelas')
                ->where('id_kelas', $classForUpdate->id_kelas)
                ->first(['kapasitas', 'kondisi_ruang', 'keterangan_kondisi']);
            $this->assertNotNull($saved);
            $this->assertSame(99, (int) $saved->kapasitas);
            $this->assertSame('kerusakan', $saved->kondisi_ruang);
            $this->assertSame('Uji simpan kondisi Sarpras.', $saved->keterangan_kondisi);
        } finally {
            if ($connection->transactionLevel() > 0) {
                $connection->rollBack();
            }
        }

        $injectionPayload = "' OR '1'='1' --";
        $admin = DB::connection('pgsql_p8_test')
            ->table('pengguna')
            ->where('username', 'demo_admin')
            ->first(['id_pengguna']);
        $tu = DB::connection('pgsql_p8_test')
            ->table('pengguna')
            ->where('username', 'demo_tu')
            ->first(['id_pengguna']);
        $this->assertNotNull($admin);
        $this->assertNotNull($tu);

        $this->withSession([
            'id_pengguna' => (int) $admin->id_pengguna,
            'username' => 'demo_admin',
            'role' => 'admin',
            'role_aktif' => 'admin',
        ])->get(route('admin.staf', ['cari' => $injectionPayload]))
            ->assertOk()
            ->assertDontSeeText('Drs. Kusno');

        $this->withSession([
            'id_pengguna' => (int) $tu->id_pengguna,
            'username' => 'demo_tu',
            'role' => 'tu',
            'role_aktif' => 'tu',
        ])->get(route('tu.siswa', ['cari' => $injectionPayload]))
            ->assertOk()
            ->assertDontSeeText('Siswa Rapor Demo');

        $this->withSession([
            'id_pengguna' => (int) $tu->id_pengguna,
            'username' => 'demo_tu',
            'role' => 'tu',
            'role_aktif' => 'tu',
        ])->get(route('tu.reset', ['cari' => $injectionPayload]))
            ->assertOk()
            ->assertDontSeeText('demo_admin');

        $principal = DB::connection('pgsql_p8_test')
            ->table('pengguna')
            ->where('username', 'demo_kepsek')
            ->first(['id_pengguna']);
        $this->assertNotNull($principal);
        $activeSemester = DB::connection('pgsql_owner')
            ->table('semester')
            ->where('is_aktif', true)
            ->orderByDesc('tanggal_mulai')
            ->first(['id_semester', 'id_tahun_ajaran']);
        $this->assertNotNull($activeSemester, 'The scratch database must have an active semester.');
        $activeYear = DB::connection('pgsql_owner')
            ->table('tahun_ajaran')
            ->where('id_tahun_ajaran', $activeSemester->id_tahun_ajaran)
            ->first(['nama_tahun_ajaran']);
        $this->assertNotNull($activeYear);
        $activePeriod = DB::connection('pgsql_owner')
            ->table('periode_penilaian')
            ->where('id_semester', $activeSemester->id_semester)
            ->orderBy('urutan')
            ->first(['id_periode_penilaian']);
        $this->assertNotNull($activePeriod, 'The active semester must have a report period.');
        $activeClass = DB::connection('pgsql_owner')
            ->table('kelas')
            ->where('id_tahun_ajaran', $activeSemester->id_tahun_ajaran)
            ->where('nama_kelas', 'X MIA 1')
            ->first(['id_kelas']);
        $this->assertNotNull($activeClass, 'The demo X MIA 1 class must exist in the active school year.');

        $principalWorkflow = $this->withSession([
            'id_pengguna' => (int) $principal->id_pengguna,
            'username' => 'demo_kepsek',
            'role' => 'kepsek',
            'role_aktif' => 'kepsek',
        ])->get(route('kepsek.rapor.alur', [
            'id_kelas' => $activeClass->id_kelas,
            'id_periode' => $activePeriod->id_periode_penilaian,
        ]));
        $pendingApprovalClassCount = DB::connection('pgsql_owner')
            ->table('rapor as r')
            ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'r.id_keanggotaan')
            ->join('periode_penilaian as pp', 'pp.id_periode_penilaian', '=', 'r.id_periode_penilaian')
            ->join('semester as sm', 'sm.id_semester', '=', 'pp.id_semester')
            ->whereColumn('kk.id_semester', 'pp.id_semester')
            ->join('kelas as k', 'k.id_kelas', '=', 'kk.id_kelas')
            ->whereColumn('k.id_tahun_ajaran', 'sm.id_tahun_ajaran')
            ->where('r.id_periode_penilaian', $activePeriod->id_periode_penilaian)
            ->where('r.status', 'diajukan')
            ->distinct()
            ->count('kk.id_kelas');
        $principalWorkflow->assertOk()
            ->assertSeeText('Rapor menunggu pengesahan')
            ->assertSeeText("{$pendingApprovalClassCount} kelas menunggu")
            ->assertDontSeeText('Konfirmasi kata sandi')
            ->assertDontSee('password-pengesahan')
            ->assertDontSee('Lanjutkan pengesahan?');
        $activeClassQuery = DB::connection('pgsql_owner')
            ->table('kelas as k')
            ->where('k.id_kelas', $activeClass->id_kelas);
        KelasOperasional::batasi($activeClassQuery, 'k');
        if ($activeClassQuery->exists()) {
            $principalWorkflow->assertSeeText('X MIA 1 — '.$activeYear->nama_tahun_ajaran);
        } else {
            $principalWorkflow->assertDontSeeText('X MIA 1 — '.$activeYear->nama_tahun_ajaran);
        }
        if ($pendingApprovalClassCount === 0) {
            $principalWorkflow->assertSeeText('Tidak ada kelas yang menunggu pengesahan untuk periode ini.');
        } else {
            $principalWorkflow->assertSeeText('Sahkan semua kelas diajukan');
        }

        $otherYearClass = DB::connection('pgsql_owner')
            ->table('kelas as k')
            ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 'k.id_tahun_ajaran')
            ->where('k.nama_kelas', 'X MIA 1')
            ->where('k.id_tahun_ajaran', '<>', $activeSemester->id_tahun_ajaran)
            ->first(['ta.nama_tahun_ajaran']);
        if ($otherYearClass) {
            $principalWorkflow->assertDontSeeText('X MIA 1 — '.$otherYearClass->nama_tahun_ajaran);
        }

        $wali = DB::connection('pgsql_p8_test')
            ->table('pengguna')
            ->where('username', 'demo_wali_kelas')
            ->first(['id_pengguna']);
        $this->assertNotNull($wali);
        $waliAssignment = DB::connection('pgsql_owner')
            ->table('penugasan_wali_kelas as pw')
            ->join('guru as g', 'g.id_guru', '=', 'pw.id_guru')
            ->where('g.id_pengguna', $wali->id_pengguna)
            ->where('g.is_aktif', true)
            ->orderByDesc('pw.id_semester')
            ->first(['pw.id_kelas', 'pw.id_semester']);
        $this->assertNotNull($waliAssignment, 'The demo homeroom teacher must have an assigned class.');
        $period = DB::connection('pgsql_owner')
            ->table('periode_penilaian as pp')
            ->where('pp.id_semester', $waliAssignment->id_semester)
            ->whereNotExists(function ($query) use ($waliAssignment): void {
                $query->selectRaw('1')
                    ->from('rapor as r')
                    ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'r.id_keanggotaan')
                    ->whereColumn('r.id_periode_penilaian', 'pp.id_periode_penilaian')
                    ->where('kk.id_kelas', $waliAssignment->id_kelas)
                    ->where('kk.status', 'aktif');
            })
            ->orderBy('urutan')
            ->first([
                'id_periode_penilaian',
                'status',
                'tanggal_mulai_input',
                'tanggal_akhir_input',
            ]);
        $this->assertNotNull($period, 'The demo homeroom class must have an unused assessment period.');
        DB::connection('pgsql_owner')
            ->table('periode_penilaian')
            ->where('id_periode_penilaian', $period->id_periode_penilaian)
            ->update([
                'status' => 'dibuka',
                'tanggal_mulai_input' => today()->toDateString(),
                'tanggal_akhir_input' => today()->toDateString(),
            ]);

        try {
            $generationStartedAt = now()->subSeconds(2)->timestamp;
            $generate = $this->withSession([
                'id_pengguna' => (int) $wali->id_pengguna,
                'username' => 'demo_wali_kelas',
                'role' => 'wali_kelas',
                'role_aktif' => 'wali_kelas',
            ])->post(route('wali.rapor.generate'), [
                'id_kelas' => $waliAssignment->id_kelas,
                'id_periode' => $period->id_periode_penilaian,
            ]);
            $generate->assertRedirect()
                ->assertSessionHas('success', 'Draf rapor berhasil dibuat atau diperbarui.');

            $latestDraft = DB::connection('pgsql_owner')
                ->table('rapor as r')
                ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'r.id_keanggotaan')
                ->where('kk.id_kelas', $waliAssignment->id_kelas)
                ->where('r.id_periode_penilaian', $period->id_periode_penilaian)
                ->where('r.status', 'draf')
                ->max('r.draf_diperbarui_pada');
            $this->assertNotNull($latestDraft, 'Generating reports should leave a draft freshness timestamp.');
            $this->assertGreaterThanOrEqual($generationStartedAt, strtotime((string) $latestDraft));

            $workflow = $this->withSession([
                'id_pengguna' => (int) $wali->id_pengguna,
                'username' => 'demo_wali_kelas',
                'role' => 'wali_kelas',
                'role_aktif' => 'wali_kelas',
            ])->get(route('wali.rapor.alur', [
                'id_kelas' => $waliAssignment->id_kelas,
                'id_periode' => $period->id_periode_penilaian,
            ]));
            $workflow->assertOk()
                ->assertSeeText('Kelengkapan')
                ->assertSeeText('siswa lengkap')
                ->assertSeeText('Guru yang belum melengkapi nilai')
                ->assertSeeText('Draf terakhir diperbarui')
                ->assertSeeText('Finalisasi + tanda tangan');

            $teacherAssignment = DB::connection('pgsql_owner')
                ->table('penugasan_mengajar as pm')
                ->join('guru as g', 'g.id_guru', '=', 'pm.id_guru')
                ->join('mata_pelajaran as mp', 'mp.id_mata_pelajaran', '=', 'pm.id_mata_pelajaran')
                ->where('pm.id_kelas', $waliAssignment->id_kelas)
                ->where('pm.id_semester', $waliAssignment->id_semester)
                ->orderBy('pm.id_penugasan_mengajar')
                ->first([
                    'pm.id_penugasan_mengajar',
                    'g.id_pengguna',
                    'mp.punya_praktikum',
                ]);
            $this->assertNotNull($teacherAssignment, 'The homeroom class must have a subject teacher.');
            $teacher = DB::connection('pgsql_owner')
                ->table('pengguna')
                ->where('id_pengguna', $teacherAssignment->id_pengguna)
                ->first(['username']);
            $this->assertNotNull($teacher);
            $activeMemberships = DB::connection('pgsql_owner')
                ->table('keanggotaan_kelas')
                ->where('id_kelas', $waliAssignment->id_kelas)
                ->where('id_semester', $waliAssignment->id_semester)
                ->where('status', 'aktif')
                ->pluck('id_keanggotaan');
            $this->assertNotEmpty($activeMemberships);
            $lockedMemberships = DB::connection('pgsql_owner')
                ->table('rapor as r')
                ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'r.id_keanggotaan')
                ->whereIn('kk.id_keanggotaan', $activeMemberships)
                ->where('r.id_semester', $waliAssignment->id_semester)
                ->whereIn('r.status', ['final', 'diajukan', 'disahkan', 'dirilis'])
                ->distinct()
                ->pluck('kk.id_keanggotaan');
            $editableMemberships = $activeMemberships->diff($lockedMemberships);
            if ($editableMemberships->isEmpty()) {
                $this->assertCount(
                    $activeMemberships->count(),
                    $lockedMemberships,
                    'If no student is editable, every active membership must be locked by a finalized report.'
                );
            } else {
                $grades = $editableMemberships->mapWithKeys(fn ($membershipId): array => [
                    (int) $membershipId => [
                        'nilai_pengetahuan' => 90,
                        'nilai_tugas' => 90,
                        'nilai_praktikum' => $teacherAssignment->punya_praktikum ? 90 : null,
                    ],
                ])->all();
                $this->withSession([
                    'id_pengguna' => (int) $teacherAssignment->id_pengguna,
                    'username' => $teacher->username,
                    'role' => 'guru_mapel',
                    'role_aktif' => 'guru_mapel',
                ])->post(route('guru.nilai.simpan'), [
                    'id_penugasan_mengajar' => (int) $teacherAssignment->id_penugasan_mengajar,
                    'id_periode_penilaian' => (int) $period->id_periode_penilaian,
                    'nilai' => $grades,
                ])->assertRedirect()
                    ->assertSessionHas('success', 'Nilai berhasil disimpan.');

                $updatedWorkflow = $this->withSession([
                    'id_pengguna' => (int) $wali->id_pengguna,
                    'username' => 'demo_wali_kelas',
                    'role' => 'wali_kelas',
                    'role_aktif' => 'wali_kelas',
                ])->get(route('wali.rapor.alur', [
                    'id_kelas' => $waliAssignment->id_kelas,
                    'id_periode' => $period->id_periode_penilaian,
                ]));
                $updatedWorkflow->assertOk()
                    ->assertSeeText('Draf perlu diperbarui')
                    ->assertSeeText('Ada nilai atau kepribadian yang diperbarui setelah draf dibuat.');
            }

            $subject = DB::connection('pgsql_owner')
                ->table('penugasan_mengajar as pm')
                ->join('mata_pelajaran as mp', 'mp.id_mata_pelajaran', '=', 'pm.id_mata_pelajaran')
                ->where('pm.id_kelas', $waliAssignment->id_kelas)
                ->where('pm.id_semester', $waliAssignment->id_semester)
                ->orderBy('mp.urutan_tampil')
                ->first(['mp.id_mata_pelajaran', 'mp.nama_mapel']);
            $this->assertNotNull($subject, 'The demo homeroom class must have assigned subjects.');
            $subjectCount = DB::connection('pgsql_owner')
                ->table('penugasan_mengajar')
                ->where('id_kelas', $waliAssignment->id_kelas)
                ->where('id_semester', $waliAssignment->id_semester)
                ->distinct()
                ->count('id_mata_pelajaran');
            $this->assertGreaterThan(1, $subjectCount);

            $waliSession = [
                'id_pengguna' => (int) $wali->id_pengguna,
                'username' => 'demo_wali_kelas',
                'role' => 'wali_kelas',
                'role_aktif' => 'wali_kelas',
            ];
            $filteredLegger = $this->withSession($waliSession)->get(route('legger.index', [
                'id_kelas' => $waliAssignment->id_kelas,
                'id_periode' => $period->id_periode_penilaian,
                'id_mapel' => $subject->id_mata_pelajaran,
            ]));
            $filteredLegger->assertOk()
                ->assertSeeText('Difilter pada')
                ->assertSeeText($subject->nama_mapel)
                ->assertSee('for="id_mapel"', false)
                ->assertDontSee('for="id_kelas"', false);
            $this->assertSame(
                1,
                substr_count($filteredLegger->getContent(), '<h3 class="sec-title mb-3">'),
                'The homeroom subject filter should display exactly one subject table.'
            );

            $allLegger = $this->withSession($waliSession)->get(route('legger.index', [
                'id_periode' => $period->id_periode_penilaian,
            ]));
            $allLegger->assertOk()->assertSeeText('Semua mata pelajaran');
            $this->assertSame(
                $subjectCount,
                substr_count($allLegger->getContent(), '<h3 class="sec-title mb-3">'),
                'The default homeroom view should display every assigned subject.'
            );

            $filteredXlsx = $this->withSession($waliSession)->get(route('legger.xlsx', [
                'id_kelas' => $waliAssignment->id_kelas,
                'id_periode' => $period->id_periode_penilaian,
                'id_mapel' => $subject->id_mata_pelajaran,
            ]));
            $filteredXlsx->assertOk()
                ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            $xlsxPath = tempnam(sys_get_temp_dir(), 'legger-test-');
            $this->assertNotFalse($xlsxPath);
            try {
                $this->assertNotFalse(file_put_contents($xlsxPath, $filteredXlsx->getContent()));
                $workbook = IOFactory::load($xlsxPath);
                $sheet = $workbook->getActiveSheet();
                $this->assertSame('E', $sheet->getHighestColumn());
                $this->assertSame($subject->nama_mapel.' - Pengetahuan', $sheet->getCell('C1')->getValue());
                $workbook->disconnectWorksheets();
            } finally {
                if (is_file($xlsxPath)) {
                    unlink($xlsxPath);
                }
            }

            $filteredPdf = $this->withSession($waliSession)->get(route('legger.pdf', [
                'id_kelas' => $waliAssignment->id_kelas,
                'id_periode' => $period->id_periode_penilaian,
                'id_mapel' => $subject->id_mata_pelajaran,
            ]));
            $filteredPdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $filteredPdf->getContent());

            $kurikulum = DB::connection('pgsql_owner')
                ->table('pengguna')
                ->where('username', 'demo_pks_kurikulum')
                ->first(['id_pengguna']);
            $this->assertNotNull($kurikulum);
            $kurikulumLegger = $this->withSession([
                'id_pengguna' => (int) $kurikulum->id_pengguna,
                'username' => 'demo_pks_kurikulum',
                'role' => 'pks_kurikulum',
                'role_aktif' => 'pks_kurikulum',
            ])->get(route('legger.index', [
                'id_kelas' => $waliAssignment->id_kelas,
                'id_periode' => $period->id_periode_penilaian,
            ]));
            $kurikulumLegger->assertOk()
                ->assertSee('for="id_kelas"', false)
                ->assertSee('for="id_mapel"', false);
        } finally {
            DB::connection('pgsql_owner')
                ->table('periode_penilaian')
                ->where('id_periode_penilaian', $period->id_periode_penilaian)
                ->update([
                    'status' => $period->status,
                    'tanggal_mulai_input' => $period->tanggal_mulai_input,
                    'tanggal_akhir_input' => $period->tanggal_akhir_input,
                ]);
        }
    }

    public function test_two_postgresql_connections_enforce_transaction_scoped_advisory_locks(): void
    {
        if (getenv('RUN_LIVE_PGSQL_P8_TEST') !== '1') {
            $this->markTestSkipped('Set RUN_LIVE_PGSQL_P8_TEST=1 to opt in to the PostgreSQL concurrency test.');
        }

        $databaseName = getenv('LIVE_PGSQL_DATABASE');
        if (! is_string($databaseName) || ! str_starts_with($databaseName, 'msbd_scratch_')) {
            throw new RuntimeException('LIVE_PGSQL_DATABASE must name an msbd_scratch_ database.');
        }

        $connectionConfig = config('database.connections.pgsql_maintenance');
        $connectionConfig['database'] = $databaseName;
        config([
            'database.connections.pgsql_p8_concurrency_a' => $connectionConfig,
            'database.connections.pgsql_p8_concurrency_b' => $connectionConfig,
        ]);
        DB::purge('pgsql_p8_concurrency_a');
        DB::purge('pgsql_p8_concurrency_b');

        $first = DB::connection('pgsql_p8_concurrency_a');
        $second = DB::connection('pgsql_p8_concurrency_b');
        $firstPid = (int) $first->selectOne('SELECT pg_backend_pid() AS pid')->pid;
        $secondPid = (int) $second->selectOne('SELECT pg_backend_pid() AS pid')->pid;
        $this->assertNotSame($firstPid, $secondPid);

        $lockKey = random_int(1, 2147483647);
        $first->beginTransaction();
        $second->beginTransaction();

        try {
            $this->assertTrue((bool) $first->selectOne(
                'SELECT pg_try_advisory_xact_lock(?::bigint) AS acquired',
                [$lockKey],
            )->acquired);
            $this->assertFalse((bool) $second->selectOne(
                'SELECT pg_try_advisory_xact_lock(?::bigint) AS acquired',
                [$lockKey],
            )->acquired);

            $first->commit();

            $this->assertTrue((bool) $second->selectOne(
                'SELECT pg_try_advisory_xact_lock(?::bigint) AS acquired',
                [$lockKey],
            )->acquired);
            $second->commit();
        } finally {
            if ($first->transactionLevel() > 0) {
                $first->rollBack();
            }
            if ($second->transactionLevel() > 0) {
                $second->rollBack();
            }
        }
    }

    public function test_teacher_assignment_cannot_use_a_different_subject_group(): void
    {
        if (getenv('RUN_LIVE_PGSQL_P8_TEST') !== '1') {
            $this->markTestSkipped('Set RUN_LIVE_PGSQL_P8_TEST=1 to opt in to the PostgreSQL assignment constraint test.');
        }

        $databaseName = getenv('LIVE_PGSQL_DATABASE');
        if (! is_string($databaseName) || ! str_starts_with($databaseName, 'msbd_scratch_')) {
            throw new RuntimeException('LIVE_PGSQL_DATABASE must name an msbd_scratch_ database.');
        }

        $connectionConfig = config('database.connections.pgsql_maintenance');
        $connectionConfig['database'] = $databaseName;
        config(['database.connections.pgsql_p8_constraint' => $connectionConfig]);
        DB::purge('pgsql_p8_constraint');
        $connection = DB::connection('pgsql_p8_constraint');

        $assignment = $connection->table('penugasan_mengajar')
            ->orderBy('id_penugasan_mengajar')
            ->first(['id_penugasan_mengajar', 'id_rumpun']);
        $this->assertNotNull($assignment, 'The scratch database must contain a demo teaching assignment.');
        $otherRumpunId = $connection->table('rumpun_mapel')
            ->where('id_rumpun', '<>', $assignment->id_rumpun)
            ->value('id_rumpun');
        $this->assertNotNull($otherRumpunId, 'The scratch database must contain multiple subject groups.');

        $connection->beginTransaction();
        try {
            try {
                $connection->table('penugasan_mengajar')
                    ->where('id_penugasan_mengajar', $assignment->id_penugasan_mengajar)
                    ->update(['id_rumpun' => $otherRumpunId]);
                $this->fail('A teacher assignment must not use a subject group different from its teacher.');
            } catch (QueryException $exception) {
                $this->assertStringContainsString(
                    'penugasan_mengajar_guru_rumpun_fk',
                    $exception->getMessage(),
                );
            }
        } finally {
            if ($connection->transactionLevel() > 0) {
                $connection->rollBack();
            }
        }
    }

    public function test_kepsek_cannot_open_admin_user_management(): void
    {
        if (getenv('RUN_LIVE_PGSQL_P8_TEST') !== '1') {
            $this->markTestSkipped('Set RUN_LIVE_PGSQL_P8_TEST=1 to opt in to the PostgreSQL P8 dashboard test.');
        }

        $databaseName = getenv('LIVE_PGSQL_DATABASE');
        if (! is_string($databaseName) || ! str_starts_with($databaseName, 'msbd_scratch_')) {
            throw new RuntimeException('LIVE_PGSQL_DATABASE must name an msbd_scratch_ database.');
        }

        $loginConfig = config('database.connections.pgsql_login');
        $loginConfig['database'] = $databaseName;
        config([
            'database.default' => 'pgsql_p8_test',
            'database.connections.pgsql.database' => $databaseName,
            'database.connections.pgsql_login.database' => $databaseName,
            'database.connections.pgsql_owner.database' => $databaseName,
            'database.connections.pgsql_p8_test' => $loginConfig,
        ]);
        DB::setDefaultConnection('pgsql_p8_test');
        DB::purge('pgsql');
        DB::purge('pgsql_owner');
        DB::purge('pgsql_p8_test');

        $user = DB::connection('pgsql_p8_test')
            ->table('pengguna')
            ->where('username', 'demo_kepsek')
            ->first(['id_pengguna']);
        $this->assertNotNull($user, 'Missing demo account demo_kepsek.');

        $this->withSession([
            'id_pengguna' => (int) $user->id_pengguna,
            'username' => 'demo_kepsek',
            'role' => 'kepsek',
            'role_aktif' => 'kepsek',
        ])->get(route('admin.pengguna'))
            ->assertForbidden();
    }

    public function test_principal_approval_does_not_require_password_or_password_hash_access(): void
    {
        if (getenv('RUN_LIVE_PGSQL_P8_TEST') !== '1') {
            $this->markTestSkipped('Set RUN_LIVE_PGSQL_P8_TEST=1 to opt in to the PostgreSQL P8 dashboard test.');
        }

        $databaseName = getenv('LIVE_PGSQL_DATABASE');
        if (! is_string($databaseName) || ! str_starts_with($databaseName, 'msbd_scratch_')) {
            throw new RuntimeException('LIVE_PGSQL_DATABASE must name an msbd_scratch_ database.');
        }

        $loginConfig = config('database.connections.pgsql_login');
        $loginConfig['database'] = $databaseName;
        config([
            'database.default' => 'pgsql_p8_test',
            'database.connections.pgsql.database' => $databaseName,
            'database.connections.pgsql_login.database' => $databaseName,
            'database.connections.pgsql_owner.database' => $databaseName,
            'database.connections.pgsql_p8_test' => $loginConfig,
        ]);
        DB::setDefaultConnection('pgsql_p8_test');
        foreach (['pgsql', 'pgsql_login', 'pgsql_owner', 'pgsql_p8_test'] as $connectionName) {
            DB::purge($connectionName);
        }

        $principal = DB::connection('pgsql_p8_test')
            ->table('pengguna')
            ->where('username', 'demo_kepsek')
            ->first(['id_pengguna']);
        $this->assertNotNull($principal, 'The scratch database must contain the demo principal.');

        $response = $this->from(route('kepsek.rapor.alur'))
            ->withSession([
                'id_pengguna' => (int) $principal->id_pengguna,
                'username' => 'demo_kepsek',
                'role' => 'kepsek',
                'role_aktif' => 'kepsek',
            ])->post(route('kepsek.rapor.sahkan'), [
                'id_periode' => 2147483647,
                'sahkan_semua' => true,
            ]);

        $response->assertRedirect(route('kepsek.rapor.alur', ['id_periode' => 2147483647]))
            ->assertSessionHasErrors([
                'rapor' => 'Tidak ada kelas dengan rapor yang menunggu pengesahan pada periode ini.',
            ])
            ->assertSessionDoesntHaveErrors('password');

        $roleCanReadPassword = DB::connection('pgsql_owner')->selectOne(
            "SELECT CASE WHEN has_column_privilege('role_kepsek', 'public.pengguna', 'password_hash', 'SELECT') THEN 1 ELSE 0 END AS allowed"
        );
        $this->assertSame(0, (int) $roleCanReadPassword->allowed);
    }

    public function test_pks_kurikulum_can_open_the_assessment_management_page(): void
    {
        if (getenv('RUN_LIVE_PGSQL_P8_TEST') !== '1') {
            $this->markTestSkipped('Set RUN_LIVE_PGSQL_P8_TEST=1 to opt in to the PostgreSQL P8 dashboard test.');
        }

        $databaseName = getenv('LIVE_PGSQL_DATABASE');
        if (! is_string($databaseName) || ! str_starts_with($databaseName, 'msbd_scratch_')) {
            throw new RuntimeException('LIVE_PGSQL_DATABASE must name an msbd_scratch_ database.');
        }

        $loginConfig = config('database.connections.pgsql_login');
        $loginConfig['database'] = $databaseName;
        config([
            'database.default' => 'pgsql_p8_test',
            'database.connections.pgsql.database' => $databaseName,
            'database.connections.pgsql_login.database' => $databaseName,
            'database.connections.pgsql_owner.database' => $databaseName,
            'database.connections.pgsql_p8_test' => $loginConfig,
        ]);
        DB::setDefaultConnection('pgsql_p8_test');
        DB::purge('pgsql');
        DB::purge('pgsql_owner');
        DB::purge('pgsql_p8_test');

        $user = DB::connection('pgsql_p8_test')
            ->table('pengguna')
            ->where('username', 'demo_pks_kurikulum')
            ->first(['id_pengguna']);
        $this->assertNotNull($user, 'Missing demo account demo_pks_kurikulum.');

        $response = $this->withSession([
            'id_pengguna' => (int) $user->id_pengguna,
            'username' => 'demo_pks_kurikulum',
            'role' => 'pks_kurikulum',
            'role_aktif' => 'pks_kurikulum',
        ])->get(route('akademik.penilaian.index'));

        $response->assertOk();
    }

    public function test_pks_kesiswaan_can_create_achievement_with_column_only_membership_access(): void
    {
        if (getenv('RUN_LIVE_PGSQL_P8_TEST') !== '1') {
            $this->markTestSkipped('Set RUN_LIVE_PGSQL_P8_TEST=1 to opt in to the PostgreSQL P8 dashboard test.');
        }

        $databaseName = getenv('LIVE_PGSQL_DATABASE');
        if (! is_string($databaseName) || ! str_starts_with($databaseName, 'msbd_scratch_')) {
            throw new RuntimeException('LIVE_PGSQL_DATABASE must name an msbd_scratch_ database.');
        }

        $storagePath = getenv('LARAVEL_STORAGE_PATH');
        if (! is_string($storagePath) || ! is_dir($storagePath)) {
            throw new RuntimeException('LARAVEL_STORAGE_PATH must point to the cloned E2E storage directory.');
        }
        $this->app->useStoragePath($storagePath);

        $loginConfig = config('database.connections.pgsql_login');
        $loginConfig['database'] = $databaseName;
        config([
            'database.default' => 'pgsql_p8_test',
            'database.connections.pgsql.database' => $databaseName,
            'database.connections.pgsql_login.database' => $databaseName,
            'database.connections.pgsql_owner.database' => $databaseName,
            'database.connections.pgsql_p8_test' => $loginConfig,
        ]);
        DB::setDefaultConnection('pgsql_p8_test');
        DB::purge('pgsql');
        DB::purge('pgsql_owner');
        DB::purge('pgsql_p8_test');

        $owner = DB::connection('pgsql_owner');
        $connection = DB::connection('pgsql_p8_test');
        $pks = $owner->table('pengguna')
            ->where('username', 'demo_pks_kesiswaan')
            ->first(['id_pengguna']);
        $semester = $owner->table('semester')
            ->where('is_aktif', true)
            ->first(['id_semester']);
        $studentId = $semester
            ? $owner->table('keanggotaan_kelas')
                ->where('id_semester', $semester->id_semester)
                ->where('status', 'aktif')
                ->value('id_siswa')
            : null;

        $this->assertNotNull($pks, 'Missing demo account demo_pks_kesiswaan.');
        $this->assertNotNull($semester, 'The scratch database must contain an active semester.');
        $this->assertNotNull($studentId, 'The active semester must contain an active student membership.');

        $membershipPrivileges = $owner->selectOne(
            "SELECT has_table_privilege('role_pks_kesiswaan', 'public.keanggotaan_kelas', 'SELECT') AS table_select,
                    has_column_privilege('role_pks_kesiswaan', 'public.keanggotaan_kelas', 'id_keanggotaan', 'SELECT') AS membership_id_select"
        );
        $this->assertFalse((bool) $membershipPrivileges->table_select);
        $this->assertTrue((bool) $membershipPrivileges->membership_id_select);

        $activity = 'Uji prestasi '.\Illuminate\Support\Str::uuid();
        $session = [
            'id_pengguna' => (int) $pks->id_pengguna,
            'username' => 'demo_pks_kesiswaan',
            'role' => 'pks_kesiswaan',
            'role_aktif' => 'pks_kesiswaan',
        ];
        $connection->beginTransaction();

        try {
            $this->withSession($session)->post(route('kesiswaan.prestasi.simpan'), [
                'id_siswa' => (int) $studentId,
                'jenis_kegiatan' => $activity,
                'keterangan' => 'Data fiktif untuk tes integrasi dan akan di-rollback.',
            ])
                ->assertRedirect(route('kesiswaan.prestasi'))
                ->assertSessionHas('success', 'Prestasi siswa berhasil dicatat.');

            $achievementReadContext = null;
            DB::listen(function ($query) use (&$achievementReadContext): void {
                if (stripos($query->sql, 'from "prestasi_siswa" as "p"') === false) {
                    return;
                }

                $achievementReadContext = DB::connection($query->connectionName)->selectOne(
                    "SELECT current_database() AS database_name, current_user AS role_name, public.app_user_id()::text AS user_id"
                );
            });
            $listResponse = $this->withSession($session)->get(route('kesiswaan.prestasi'));
            $listResponse->assertOk();
            $this->assertNotNull($achievementReadContext, 'The achievement list query must run during the GET request.');
            $this->assertSame($databaseName, $achievementReadContext->database_name);
            $this->assertSame('role_pks_kesiswaan', $achievementReadContext->role_name);
            $this->assertSame((string) $pks->id_pengguna, $achievementReadContext->user_id);
            $this->assertStringContainsString(
                $activity,
                $listResponse->getContent(),
                'The active kesiswaan role could not render the created achievement.'
            );

            $connection->statement('SET LOCAL ROLE role_pks_kesiswaan');
            $connection->selectOne(
                "SELECT set_config('app.user_id', ?, true), set_config('app.username', ?, true), set_config('app.role', ?, true)",
                [(string) $pks->id_pengguna, 'demo_pks_kesiswaan', 'pks_kesiswaan']
            );
            $achievement = $connection->table('prestasi_siswa')
                ->where('id_siswa', $studentId)
                ->where('id_semester', $semester->id_semester)
                ->where('jenis_kegiatan', $activity)
                ->first(['id_prestasi']);

            $this->assertNotNull($achievement, 'Created achievement must be visible after the redirect.');
        } finally {
            if ($connection->transactionLevel() > 0) {
                $connection->rollBack();
            }
        }
    }

    public function test_role_dashboards_query_their_authorized_postgresql_sources(): void
    {
        if (getenv('RUN_LIVE_PGSQL_P8_TEST') !== '1') {
            $this->markTestSkipped('Set RUN_LIVE_PGSQL_P8_TEST=1 to opt in to the PostgreSQL P8 dashboard test.');
        }

        $databaseName = getenv('LIVE_PGSQL_DATABASE');
        if (! is_string($databaseName) || ! str_starts_with($databaseName, 'msbd_scratch_')) {
            throw new RuntimeException('LIVE_PGSQL_DATABASE must name an msbd_scratch_ database.');
        }

        $loginConfig = config('database.connections.pgsql_login');
        $loginConfig['database'] = $databaseName;
        config([
            'database.default' => 'pgsql_p8_test',
            'database.connections.pgsql.database' => $databaseName,
            'database.connections.pgsql_login.database' => $databaseName,
            'database.connections.pgsql_owner.database' => $databaseName,
            'database.connections.pgsql_p8_test' => $loginConfig,
        ]);
        DB::setDefaultConnection('pgsql_p8_test');
        DB::purge('pgsql');
        DB::purge('pgsql_owner');
        DB::purge('pgsql_p8_test');

        $owner = DB::connection('pgsql_owner');
        $connection = DB::connection('pgsql_p8_test');
        $identity = $connection->selectOne('SELECT current_database() AS database_name');
        $this->assertSame($databaseName, $identity->database_name);

        $waliSemester = $owner->table('penugasan_wali_kelas as pw')
            ->join('guru as g', 'g.id_guru', '=', 'pw.id_guru')
            ->join('pengguna as p', 'p.id_pengguna', '=', 'g.id_pengguna')
            ->where('p.username', 'demo_wali_kelas')
            ->where('g.is_aktif', true)
            ->orderByDesc('pw.id_semester')
            ->value('pw.id_semester');
        $this->assertNotNull($waliSemester, 'The demo homeroom teacher must have an assigned semester.');
        $testPeriod = $owner->table('periode_penilaian')
            ->where('id_semester', $waliSemester)
            ->orderBy('urutan')
            ->first([
                'id_periode_penilaian',
                'status',
                'tanggal_mulai_input',
                'tanggal_akhir_input',
            ]);
        $this->assertNotNull($testPeriod, 'The scratch database must contain a report period.');
        $owner->table('periode_penilaian')
            ->where('id_periode_penilaian', $testPeriod->id_periode_penilaian)
            ->update([
                'status' => 'dibuka',
                'tanggal_mulai_input' => today()->toDateString(),
                'tanggal_akhir_input' => today()->toDateString(),
            ]);

        $roleAccounts = [
            'admin' => 'demo_admin',
            'pks_kurikulum' => 'demo_pks_kurikulum',
            'pks_kesiswaan' => 'demo_pks_kesiswaan',
            'pks_sarpras' => 'demo_pks_sarpras',
            'wali_kelas' => 'demo_wali_kelas',
            'guru_mapel' => 'demo_guru_mapel',
        ];

        $connection->beginTransaction();
        try {
            foreach ($roleAccounts as $role => $username) {
                $user = $owner->table('pengguna')->where('username', $username)->first(['id_pengguna']);
                $this->assertNotNull($user, "Missing demo account for {$role}.");

                $connection->statement("SET LOCAL ROLE role_{$role}");
                $connection->selectOne(
                    "SELECT set_config('app.user_id', ?, true), set_config('app.role', ?, true)",
                    [(string) $user->id_pengguna, $role]
                );

                $semesterId = $connection->selectOne(
                    'SELECT public.fn_semester_aktif() AS id_semester'
                )->id_semester;
                $this->assertNotNull($semesterId, "Active semester helper failed for {$role}.");

                $dashboard = app(DashboardService::class)->untukRole($role, (int) $user->id_pengguna);
                $this->assertNotEmpty($dashboard['judul']);
                $this->assertNotEmpty($dashboard['statistik']);
                $this->assertIsArray($dashboard['bagian']);

                if ($role === 'pks_sarpras') {
                    $statistics = collect($dashboard['statistik'])->keyBy('label');
                    $sections = collect($dashboard['bagian'])->keyBy('judul');
                    $roomSchema = $owner->selectOne(<<<'SQL'
                        SELECT
                            to_regclass('public.ruang') AS room_table,
                            EXISTS (
                                SELECT 1
                                FROM pg_attribute
                                WHERE attrelid = 'public.kelas'::regclass
                                  AND attname = 'id_ruang'
                                  AND NOT attisdropped
                            ) AS class_room_column
                        SQL);
                    $this->assertNull($roomSchema->room_table);
                    $this->assertFalse((bool) $roomSchema->class_room_column);
                    $sarprasClassPrivileges = $connection->selectOne(<<<'SQL'
                        SELECT
                            has_column_privilege('role_pks_sarpras', 'public.kelas', 'id_kelas', 'SELECT') AS can_read_class_id,
                            has_column_privilege('role_pks_sarpras', 'public.kelas', 'kapasitas', 'UPDATE') AS can_update_capacity,
                            has_column_privilege('role_pks_sarpras', 'public.kelas', 'kondisi_ruang', 'UPDATE') AS can_update_condition,
                            has_column_privilege('role_pks_sarpras', 'public.kelas', 'keterangan_kondisi', 'UPDATE') AS can_update_note,
                            has_column_privilege('role_pks_sarpras', 'public.kelas', 'id_kelas', 'UPDATE') AS can_update_class_id
                        SQL);
                    $this->assertTrue((bool) $sarprasClassPrivileges->can_read_class_id);
                    $this->assertTrue((bool) $sarprasClassPrivileges->can_update_capacity);
                    $this->assertTrue((bool) $sarprasClassPrivileges->can_update_condition);
                    $this->assertTrue((bool) $sarprasClassPrivileges->can_update_note);
                    $this->assertFalse((bool) $sarprasClassPrivileges->can_update_class_id);
                    $now = now();
                    $currentYearClasses = fn () => $owner->table('kelas as k')
                        ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 'k.id_tahun_ajaran')
                        ->where('k.is_aktif', true)
                        ->whereDate('ta.tanggal_mulai', '<=', $now->toDateString())
                        ->whereDate('ta.tanggal_selesai', '>=', $now->toDateString());
                    $expectedActiveClasses = $currentYearClasses()->count();
                    $this->assertSame(
                        $expectedActiveClasses,
                        $statistics->get('Ruang aktif')['nilai']
                    );
                    $this->assertSame(
                        $currentYearClasses()->where('k.kondisi_ruang', '<>', 'baik')->count(),
                        $statistics->get('Ruang perlu perhatian')['nilai']
                    );
                    $expectedRoomSlotsToday = $owner->table('jadwal_pelajaran as j')
                        ->join('kelas', 'kelas.id_kelas', '=', 'j.id_kelas')
                        ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 'kelas.id_tahun_ajaran')
                        ->where('j.id_semester', $semesterId)
                        ->where('j.hari', $now->dayOfWeekIso)
                        ->where('kelas.is_aktif', true)
                        ->whereDate('ta.tanggal_mulai', '<=', $now->toDateString())
                        ->whereDate('ta.tanggal_selesai', '>=', $now->toDateString())
                        ->count();
                    $this->assertSame(
                        $expectedRoomSlotsToday,
                        $statistics->get('Jadwal ruang hari ini')['nilai']
                    );
                    $this->assertCount(
                        $expectedRoomSlotsToday,
                        $sections->get('Jadwal ruang hari ini')['baris']
                    );
                    $this->assertArrayHasKey('Ruang perlu perhatian', $sections->all());

                    $classForUpdate = $currentYearClasses()->first(['k.id_kelas']);
                    $this->assertNotNull($classForUpdate);
                    $activeClassQuery = $connection->table('kelas as k')
                        ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 'k.id_tahun_ajaran')
                        ->where('k.id_kelas', $classForUpdate->id_kelas)
                        ->where('k.is_aktif', true)
                        ->whereDate('ta.tanggal_mulai', '<=', $now->toDateString())
                        ->whereDate('ta.tanggal_selesai', '>=', $now->toDateString())
                        ->select('k.id_kelas');
                    $this->assertTrue($activeClassQuery->exists());

                    $this->assertSame(
                        1,
                        $connection->table('kelas')
                            ->where('id_kelas', $classForUpdate->id_kelas)
                            ->update([
                                'kapasitas' => 99,
                                'kondisi_ruang' => 'perbaikan',
                                'keterangan_kondisi' => 'Uji update role Sarpras.',
                            ])
                    );
                }

                if ($role === 'wali_kelas') {
                    $expected = $connection->selectOne(
                        'SELECT COUNT(*) AS jumlah
                         FROM public.fn_dashboard_progres_wali(?)
                         WHERE id_periode_penilaian = ?',
                        [(int) $user->id_pengguna, (int) $testPeriod->id_periode_penilaian]
                    );
                    $progressRows = $dashboard['bagian'][0]['baris'];
                    $this->assertCount((int) $expected->jumlah, $progressRows);
                    $this->assertNotEmpty($progressRows, 'The demo homeroom teacher must have assigned subjects.');
                    $waliClassIds = $owner->table('penugasan_wali_kelas as pw')
                        ->join('guru as g', 'g.id_guru', '=', 'pw.id_guru')
                        ->where('g.id_pengguna', $user->id_pengguna)
                        ->where('pw.id_semester', $waliSemester)
                        ->pluck('pw.id_kelas');
                    $configuredSubjects = $owner->table('kelas_mapel as cm')
                        ->whereIn('cm.id_kelas', $waliClassIds)
                        ->get(['cm.id_kelas', 'cm.id_mata_pelajaran'])
                        ->map(fn (object $subject): string => $subject->id_kelas.':'.$subject->id_mata_pelajaran)
                        ->sort()
                        ->values()
                        ->all();
                    $dashboardSubjects = collect($progressRows)
                        ->map(function (array $row): string {
                            parse_str((string) parse_url($row['url'], PHP_URL_QUERY), $query);

                            return $query['id_kelas'].':'.$query['id_mapel'];
                        })
                        ->sort()
                        ->values()
                        ->all();
                    $this->assertGreaterThan(8, count($configuredSubjects), 'The demo homeroom fixture must cover more than eight subjects.');
                    $this->assertSame($configuredSubjects, $dashboardSubjects, 'Every subject assigned to the homeroom class must appear on its dashboard.');
                    foreach ($progressRows as $progressRow) {
                        parse_str((string) parse_url($progressRow['url'], PHP_URL_QUERY), $query);
                        $this->assertArrayHasKey('id_kelas', $query);
                        $this->assertArrayHasKey('id_periode', $query);
                        $this->assertArrayHasKey('id_mapel', $query);
                    }
                }

                $connection->statement('RESET ROLE');
            }
        } finally {
            if ($connection->transactionLevel() > 0) {
                $connection->rollBack();
            }
            $owner->table('periode_penilaian')
                ->where('id_periode_penilaian', $testPeriod->id_periode_penilaian)
                ->update([
                    'status' => $testPeriod->status,
                    'tanggal_mulai_input' => $testPeriod->tanggal_mulai_input,
                    'tanggal_akhir_input' => $testPeriod->tanggal_akhir_input,
                ]);
        }
    }

    public function test_all_nine_application_roles_can_execute_the_active_semester_helper(): void
    {
        if (getenv('RUN_LIVE_PGSQL_P8_TEST') !== '1') {
            $this->markTestSkipped('Set RUN_LIVE_PGSQL_P8_TEST=1 to opt in to the PostgreSQL P8 dashboard test.');
        }

        $databaseName = getenv('LIVE_PGSQL_DATABASE');
        if (! is_string($databaseName) || ! str_starts_with($databaseName, 'msbd_scratch_')) {
            throw new RuntimeException('LIVE_PGSQL_DATABASE must name an msbd_scratch_ database.');
        }

        $loginConfig = config('database.connections.pgsql_login');
        $loginConfig['database'] = $databaseName;
        config([
            'database.default' => 'pgsql_p8_test',
            'database.connections.pgsql.database' => $databaseName,
            'database.connections.pgsql_login.database' => $databaseName,
            'database.connections.pgsql_owner.database' => $databaseName,
            'database.connections.pgsql_p8_test' => $loginConfig,
        ]);
        DB::setDefaultConnection('pgsql_p8_test');
        DB::purge('pgsql');
        DB::purge('pgsql_owner');
        DB::purge('pgsql_p8_test');

        $roles = [
            'admin' => 'demo_admin',
            'kepsek' => 'demo_kepsek',
            'pks_kurikulum' => 'demo_pks_kurikulum',
            'pks_kesiswaan' => 'demo_pks_kesiswaan',
            'pks_sarpras' => 'demo_pks_sarpras',
            'tu' => 'demo_tu',
            'wali_kelas' => 'demo_wali_kelas',
            'guru_mapel' => 'demo_guru_mapel',
            'siswa' => 'demo_siswa',
        ];
        $owner = DB::connection('pgsql_owner');
        $connection = DB::connection('pgsql_p8_test');

        $connection->beginTransaction();
        try {
            foreach ($roles as $role => $username) {
                $user = $owner->table('pengguna')->where('username', $username)->first(['id_pengguna']);
                $this->assertNotNull($user, "Missing demo account for {$role}.");

                $connection->statement("SET LOCAL ROLE role_{$role}");
                $connection->selectOne(
                    "SELECT set_config('app.user_id', ?, true), set_config('app.role', ?, true)",
                    [(string) $user->id_pengguna, $role]
                );

                $semesterId = $connection->selectOne(
                    'SELECT public.fn_semester_aktif() AS id_semester'
                )->id_semester;
                $this->assertNotNull($semesterId, "Active semester helper failed for {$role}.");

                $connection->statement('RESET ROLE');
            }
        } finally {
            if ($connection->transactionLevel() > 0) {
                $connection->rollBack();
            }
        }
    }

    public function test_every_rls_table_has_a_policy_and_application_roles_cannot_bypass_rls(): void
    {
        if (getenv('RUN_LIVE_PGSQL_P8_TEST') !== '1') {
            $this->markTestSkipped('Set RUN_LIVE_PGSQL_P8_TEST=1 to opt in to the PostgreSQL P8 dashboard test.');
        }

        $databaseName = getenv('LIVE_PGSQL_DATABASE');
        if (! is_string($databaseName) || ! str_starts_with($databaseName, 'msbd_scratch_')) {
            throw new RuntimeException('LIVE_PGSQL_DATABASE must name an msbd_scratch_ database.');
        }

        $loginConfig = config('database.connections.pgsql_login');
        $loginConfig['database'] = $databaseName;
        config([
            'database.default' => 'pgsql_p8_test',
            'database.connections.pgsql.database' => $databaseName,
            'database.connections.pgsql_login.database' => $databaseName,
            'database.connections.pgsql_owner.database' => $databaseName,
            'database.connections.pgsql_p8_test' => $loginConfig,
        ]);
        DB::setDefaultConnection('pgsql_p8_test');
        DB::purge('pgsql');
        DB::purge('pgsql_owner');
        DB::purge('pgsql_p8_test');

        $owner = DB::connection('pgsql_owner');
        $rlsTables = $owner->select(
            "SELECT c.relname,
                    CASE WHEN c.relrowsecurity THEN 1 ELSE 0 END AS rls_enabled,
                    CASE WHEN c.relforcerowsecurity THEN 1 ELSE 0 END AS force_rls,
                    COUNT(p.policyname)::int AS policy_count
             FROM pg_class AS c
             JOIN pg_namespace AS n ON n.oid = c.relnamespace
             LEFT JOIN pg_policies AS p
               ON p.schemaname = n.nspname
              AND p.tablename = c.relname
             WHERE n.nspname = 'public'
               AND c.relkind IN ('r', 'p')
               AND c.relrowsecurity
             GROUP BY c.relname, c.relrowsecurity, c.relforcerowsecurity
             ORDER BY c.relname"
        );

        $this->assertGreaterThanOrEqual(24, count($rlsTables), 'Expected the audited RLS coverage for public tables.');
        foreach ($rlsTables as $table) {
            $this->assertSame(1, (int) $table->rls_enabled, "RLS must remain enabled for {$table->relname}.");
            $this->assertSame(0, (int) $table->force_rls, "FORCE RLS is not part of this phase for {$table->relname}.");
            if ((int) $table->policy_count === 0) {
                $grantedRoles = $owner->selectOne(
                    "SELECT COUNT(*)::int AS jumlah
                     FROM pg_roles
                     WHERE rolname IN (
                         'role_admin', 'role_guru_mapel', 'role_kepsek', 'role_pks_kesiswaan',
                         'role_pks_kurikulum', 'role_pks_sarpras', 'role_siswa', 'role_tu', 'role_wali_kelas'
                     )
                       AND (
                           has_table_privilege(rolname, to_regclass(?), 'SELECT')
                           OR has_table_privilege(rolname, to_regclass(?), 'INSERT')
                           OR has_table_privilege(rolname, to_regclass(?), 'UPDATE')
                           OR has_table_privilege(rolname, to_regclass(?), 'DELETE')
                       )",
                    array_fill(0, 4, 'public.'.$table->relname)
                );
                $this->assertSame(
                    0,
                    (int) $grantedRoles->jumlah,
                    "RLS table {$table->relname} without a policy must not be directly granted to application roles."
                );
            } else {
                $this->assertGreaterThan(0, (int) $table->policy_count, "RLS table {$table->relname} has no policy.");
            }
        }

        $roles = $owner->select(
            "SELECT rolname,
                    CASE WHEN rolsuper THEN 1 ELSE 0 END AS is_superuser,
                    CASE WHEN rolbypassrls THEN 1 ELSE 0 END AS bypasses_rls
             FROM pg_roles
             WHERE rolname IN (
                 'role_admin', 'role_guru_mapel', 'role_kepsek', 'role_pks_kesiswaan',
                 'role_pks_kurikulum', 'role_pks_sarpras', 'role_siswa', 'role_tu', 'role_wali_kelas'
             )
             ORDER BY rolname"
        );
        $this->assertCount(9, $roles, 'All nine application database roles must exist.');
        foreach ($roles as $role) {
            $this->assertSame(0, (int) $role->is_superuser, "{$role->rolname} must not be SUPERUSER.");
            $this->assertSame(0, (int) $role->bypasses_rls, "{$role->rolname} must not bypass RLS.");
        }
    }
}
