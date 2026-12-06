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

                $connection->statement('RESET ROLE');
            }
        } finally {
            if ($connection->transactionLevel() > 0) {
                $connection->rollBack();
            }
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
