<?php

namespace Tests\Integration;

use App\Services\DashboardService;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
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

        $accounts = [
            'demo_admin' => ['admin', 'admin.dashboard'],
            'demo_kepsek' => ['kepsek', 'kepsek.dashboard'],
            'demo_pks_kurikulum' => ['pks_kurikulum', 'kurikulum.dashboard'],
            'demo_pks_kesiswaan' => ['pks_kesiswaan', 'kesiswaan.dashboard'],
            'demo_pks_sarpras' => ['pks_sarpras', 'sarpras.dashboard'],
            'demo_tu' => ['tu', 'tu.dashboard'],
            'demo_wali_kelas' => ['wali_kelas', 'wali.dashboard'],
            'demo_guru_mapel' => ['guru_mapel', 'guru.dashboard'],
            'demo_siswa' => ['siswa', 'siswa.dashboard'],
        ];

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
        }

        $featurePages = [
            ['demo_admin', 'admin', 'admin.pengguna'],
            ['demo_admin', 'admin', 'admin.staf'],
            ['demo_admin', 'admin', 'admin.impor-data-master'],
            ['demo_admin', 'admin', 'admin.reset-sandi'],
            ['demo_admin', 'admin', 'admin.pengaturan'],
            ['demo_admin', 'admin', 'admin.referensi'],
            ['demo_admin', 'admin', 'admin.log'],
            ['demo_admin', 'admin', 'admin.audit'],
            ['demo_admin', 'admin', 'pengumuman.index'],
            ['demo_kepsek', 'kepsek', 'kepsek.rapor.alur'],
            ['demo_kepsek', 'kepsek', 'kepsek.tanda-tangan.index'],
            ['demo_kepsek', 'kepsek', 'kepsek.mutasi'],
            ['demo_kepsek', 'kepsek', 'legger.index'],
            ['demo_kepsek', 'kepsek', 'admin.log'],
            ['demo_kepsek', 'kepsek', 'admin.audit'],
            ['demo_kepsek', 'kepsek', 'pengumuman.index'],
            ['demo_pks_kurikulum', 'pks_kurikulum', 'akademik.kelas'],
            ['demo_pks_kurikulum', 'pks_kurikulum', 'akademik.kenaikan'],
            ['demo_pks_kurikulum', 'pks_kurikulum', 'akademik.konfigurasi'],
            ['demo_pks_kurikulum', 'pks_kurikulum', 'akademik.jadwal'],
            ['demo_pks_kurikulum', 'pks_kurikulum', 'akademik.penilaian.index'],
            ['demo_pks_kurikulum', 'pks_kurikulum', 'akademik.rapor.alur'],
            ['demo_pks_kurikulum', 'pks_kurikulum', 'legger.index'],
            ['demo_pks_kurikulum', 'pks_kurikulum', 'pengumuman.index'],
            ['demo_pks_kesiswaan', 'pks_kesiswaan', 'absensi.koreksi'],
            ['demo_pks_kesiswaan', 'pks_kesiswaan', 'kesiswaan.ekstrakurikuler'],
            ['demo_pks_kesiswaan', 'pks_kesiswaan', 'kesiswaan.prestasi'],
            ['demo_pks_kesiswaan', 'pks_kesiswaan', 'kesiswaan.mutasi'],
            ['demo_pks_kesiswaan', 'pks_kesiswaan', 'kesiswaan.kartu'],
            ['demo_pks_kesiswaan', 'pks_kesiswaan', 'pengumuman.index'],
            ['demo_pks_sarpras', 'pks_sarpras', 'pengumuman.index'],
            ['demo_tu', 'tu', 'tu.antrean'],
            ['demo_tu', 'tu', 'tu.siswa'],
            ['demo_tu', 'tu', 'tu.periode'],
            ['demo_tu', 'tu', 'tu.rapor.alur'],
            ['demo_tu', 'tu', 'tu.kartu'],
            ['demo_tu', 'tu', 'legger.index'],
            ['demo_tu', 'tu', 'tu.reset'],
            ['demo_tu', 'tu', 'tu.mutasi'],
            ['demo_tu', 'tu', 'pengumuman.index'],
            ['demo_wali_kelas', 'wali_kelas', 'guru.kelas'],
            ['demo_wali_kelas', 'wali_kelas', 'guru.kelengkapan'],
            ['demo_wali_kelas', 'wali_kelas', 'guru.pengajuan'],
            ['demo_wali_kelas', 'wali_kelas', 'guru.catatan'],
            ['demo_wali_kelas', 'wali_kelas', 'wali.izin-hari-penuh'],
            ['demo_wali_kelas', 'wali_kelas', 'absensi.koreksi'],
            ['demo_wali_kelas', 'wali_kelas', 'wali.penilaian-kepribadian'],
            ['demo_wali_kelas', 'wali_kelas', 'legger.index'],
            ['demo_wali_kelas', 'wali_kelas', 'guru.rapor'],
            ['demo_wali_kelas', 'wali_kelas', 'wali.rapor.alur'],
            ['demo_wali_kelas', 'wali_kelas', 'wali.tanda-tangan'],
            ['demo_wali_kelas', 'wali_kelas', 'pengumuman.index'],
            ['demo_guru_mapel', 'guru_mapel', 'guru.absensi'],
            ['demo_guru_mapel', 'guru_mapel', 'guru.nilai'],
            ['demo_guru_mapel', 'guru_mapel', 'pengumuman.index'],
            ['demo_siswa', 'siswa', 'siswa.jadwal'],
            ['demo_siswa', 'siswa', 'siswa.absensi'],
            ['demo_siswa', 'siswa', 'siswa.rapor'],
            ['demo_siswa', 'siswa', 'siswa.profil'],
            ['demo_siswa', 'siswa', 'siswa.konfirmasi'],
            ['demo_siswa', 'siswa', 'siswa.pengajuan'],
            ['demo_siswa', 'siswa', 'siswa.kartu'],
            ['demo_siswa', 'siswa', 'pengumuman.index'],
        ];

        foreach ($featurePages as [$username, $role, $route]) {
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
            if ($username === 'demo_kepsek' && $route === 'kepsek.tanda-tangan.index') {
                $response->assertSeeText('Tanda Tangan Saya');
            }
        }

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
            ->assertSeeText('X MIA 1 — '.$activeYear->nama_tahun_ajaran)
            ->assertDontSeeText('Konfirmasi kata sandi')
            ->assertDontSee('password-pengesahan')
            ->assertDontSee('Lanjutkan pengesahan?');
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
            ->table('periode_penilaian')
            ->where('id_semester', $waliAssignment->id_semester)
            ->orderBy('urutan')
            ->first([
                'id_periode_penilaian',
                'status',
                'tanggal_mulai_input',
                'tanggal_akhir_input',
            ]);
        $this->assertNotNull($period, 'The demo homeroom class must have an assessment period.');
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
            $generate->assertRedirect();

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
            $grades = $activeMemberships->mapWithKeys(fn ($membershipId): array => [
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
            ])->assertRedirect();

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

            $subject = DB::connection('pgsql_owner')
                ->table('kelas_mapel as cm')
                ->join('mata_pelajaran as mp', 'mp.id_mata_pelajaran', '=', 'cm.id_mata_pelajaran')
                ->where('cm.id_kelas', $waliAssignment->id_kelas)
                ->orderBy('mp.urutan_tampil')
                ->first(['mp.id_mata_pelajaran', 'mp.nama_mapel']);
            $this->assertNotNull($subject, 'The demo homeroom class must have assigned subjects.');

            $filteredLegger = $this->withSession([
                'id_pengguna' => (int) $wali->id_pengguna,
                'username' => 'demo_wali_kelas',
                'role' => 'wali_kelas',
                'role_aktif' => 'wali_kelas',
            ])->get(route('legger.index', [
                'id_kelas' => $waliAssignment->id_kelas,
                'id_periode' => $period->id_periode_penilaian,
                'id_mapel' => $subject->id_mata_pelajaran,
            ]));
            $filteredLegger->assertOk()
                ->assertSeeText('Difilter pada')
                ->assertSeeText($subject->nama_mapel);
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
}
