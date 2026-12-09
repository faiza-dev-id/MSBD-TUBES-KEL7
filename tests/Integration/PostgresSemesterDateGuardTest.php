<?php

namespace Tests\Integration;

use App\Models\Semester;
use App\Services\MasterAkademikService;
use App\Support\TahunAjaranStatus;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PostgresSemesterDateGuardTest extends TestCase
{
    public function test_login_role_can_render_the_academic_clock(): void
    {
        if (getenv('RUN_LIVE_PGSQL_YEARFLOW_TEST') !== '1') {
            $this->markTestSkipped('Set RUN_LIVE_PGSQL_YEARFLOW_TEST=1 to opt in to the live PostgreSQL year-flow test.');
        }

        $databaseName = getenv('LIVE_PGSQL_DATABASE');

        if (! is_string($databaseName) || ! str_starts_with($databaseName, 'msbd_scratch_')) {
            throw new RuntimeException('LIVE_PGSQL_DATABASE must name an msbd_scratch_ database.');
        }

        $loginConfig = config('database.connections.pgsql_login');
        $loginConfig['database'] = $databaseName;
        config(['database.connections.pgsql_login' => $loginConfig]);
        DB::purge('pgsql_login');

        $login = DB::connection('pgsql_login');
        $identity = $login->selectOne('SELECT current_user AS username, current_database() AS database_name');

        $this->assertSame($databaseName, $identity->database_name);
        $this->assertSame('app_login', $identity->username);
        $this->assertNotNull($login->selectOne('SELECT public.fn_semester_aktif() AS id_semester'));
    }

    public function test_database_enforces_one_active_year_and_semester(): void
    {
        if (getenv('RUN_LIVE_PGSQL_YEARFLOW_TEST') !== '1') {
            $this->markTestSkipped('Set RUN_LIVE_PGSQL_YEARFLOW_TEST=1 to opt in to the live PostgreSQL year-flow test.');
        }

        $databaseName = getenv('LIVE_PGSQL_DATABASE');

        if (! is_string($databaseName) || ! str_starts_with($databaseName, 'msbd_scratch_')) {
            throw new RuntimeException('LIVE_PGSQL_DATABASE must name an msbd_scratch_ database.');
        }

        config(['database.connections.pgsql_owner.database' => $databaseName]);
        DB::purge('pgsql_owner');
        $owner = DB::connection('pgsql_owner');
        $identity = $owner->selectOne('SELECT current_user AS username, current_database() AS database_name');

        $this->assertSame($databaseName, $identity->database_name);
        $this->assertSame('app_owner', $identity->username);

        $yearIds = $owner->table('tahun_ajaran')->orderBy('id_tahun_ajaran')->pluck('id_tahun_ajaran');
        $semesterIds = $owner->table('semester')->orderBy('id_semester')->pluck('id_semester');
        $this->assertGreaterThan(1, $yearIds->count());
        $this->assertGreaterThan(1, $semesterIds->count());

        $owner->beginTransaction();

        try {
            $owner->table('tahun_ajaran')->update(['is_aktif' => false]);
            $owner->table('semester')->update(['is_aktif' => false]);
            $owner->table('tahun_ajaran')->where('id_tahun_ajaran', $yearIds[0])->update(['is_aktif' => true]);
            $owner->table('semester')->where('id_semester', $semesterIds[0])->update(['is_aktif' => true]);

            try {
                $owner->transaction(
                    fn () => $owner->table('tahun_ajaran')->where('id_tahun_ajaran', $yearIds[1])->update(['is_aktif' => true])
                );
                $this->fail('PostgreSQL accepted a second active academic year.');
            } catch (QueryException $exception) {
                $this->assertStringContainsString('unique', strtolower($exception->getMessage()));
            }

            try {
                $owner->transaction(
                    fn () => $owner->table('semester')->where('id_semester', $semesterIds[1])->update(['is_aktif' => true])
                );
                $this->fail('PostgreSQL accepted a second active semester.');
            } catch (QueryException $exception) {
                $this->assertStringContainsString('unique', strtolower($exception->getMessage()));
            }
        } finally {
            if ($owner->transactionLevel() > 0) {
                $owner->rollBack();
            }

            DB::purge('pgsql_owner');
        }
    }

    public function test_active_semester_helper_checks_today_and_pks_can_activate_the_in_date_semester(): void
    {
        if (getenv('RUN_LIVE_PGSQL_YEARFLOW_TEST') !== '1') {
            $this->markTestSkipped('Set RUN_LIVE_PGSQL_YEARFLOW_TEST=1 to opt in to the live PostgreSQL year-flow test.');
        }

        $databaseName = getenv('LIVE_PGSQL_DATABASE');

        if (! is_string($databaseName) || ! str_starts_with($databaseName, 'msbd_scratch_')) {
            throw new RuntimeException('LIVE_PGSQL_DATABASE must name an msbd_scratch_ database.');
        }

        $loginConfig = config('database.connections.pgsql_login');
        $loginConfig['database'] = $databaseName;
        config([
            'database.connections.pgsql_owner.database' => $databaseName,
            'database.connections.pgsql_login' => $loginConfig,
        ]);
        DB::purge('pgsql_owner');
        DB::purge('pgsql_login');
        $owner = DB::connection('pgsql_owner');
        $identity = $owner->selectOne('SELECT current_user AS username, current_database() AS database_name');

        $this->assertSame($databaseName, $identity->database_name);
        $this->assertSame('app_owner', $identity->username);
        $login = DB::connection('pgsql_login');
        $loginIdentity = $login->selectOne('SELECT current_user AS username, current_database() AS database_name');
        $this->assertSame($databaseName, $loginIdentity->database_name);

        $year = $owner->table('tahun_ajaran')->where('nama_tahun_ajaran', '2026/2027')->first(['id_tahun_ajaran', 'tanggal_mulai', 'tanggal_selesai']);
        $ganjil = $owner->table('semester')->where('id_tahun_ajaran', $year?->id_tahun_ajaran)->where('nama_semester', 'Ganjil')->first(['id_semester']);
        $genap = $owner->table('semester')->where('id_tahun_ajaran', $year?->id_tahun_ajaran)->where('nama_semester', 'Genap')->first(['id_semester']);

        $this->assertNotNull($year);
        $this->assertNotNull($ganjil);
        $this->assertNotNull($genap);

        $hariIni = (string) $owner->selectOne('SELECT CURRENT_DATE::text AS hari_ini')->hari_ini;
        $hari = Carbon::parse($hariIni);
        $hariKemarin = $hari->copy()->subDay()->toDateString();
        $hariBesok = $hari->copy()->addDay()->toDateString();
        $awalTahun = Carbon::parse($year->tanggal_mulai)->toDateString();
        $akhirTahun = Carbon::parse($year->tanggal_selesai)->toDateString();
        $semesterAsal = $owner->table('semester')->get(['id_semester', 'tanggal_mulai', 'tanggal_selesai', 'is_aktif']);
        $tahunAsal = $owner->table('tahun_ajaran')->get(['id_tahun_ajaran', 'is_aktif']);

        $defaultConnection = config('database.default');
        config(['database.default' => 'pgsql_login']);
        DB::setDefaultConnection('pgsql_login');

        try {
            $owner->table('semester')->update(['is_aktif' => false]);
            $owner->table('tahun_ajaran')->update(['is_aktif' => false]);
            $owner->table('tahun_ajaran')
                ->where('id_tahun_ajaran', $year->id_tahun_ajaran)
                ->update(['is_aktif' => true]);
            $owner->table('semester')
                ->where('id_semester', $ganjil->id_semester)
                ->update([
                    'tanggal_mulai' => $awalTahun,
                    'tanggal_selesai' => $hariKemarin,
                    'is_aktif' => true,
                ]);
            $owner->table('semester')
                ->where('id_semester', $genap->id_semester)
                ->update([
                    'tanggal_mulai' => $hariIni,
                    'tanggal_selesai' => $akhirTahun,
                ]);

            $login->beginTransaction();
            $login->statement('SET LOCAL ROLE role_pks_kurikulum');
            $this->assertSame('role_pks_kurikulum', $login->selectOne('SELECT current_user')->current_user);
            $this->assertNull($login->selectOne('SELECT public.fn_semester_aktif() AS id_semester')->id_semester);

            Carbon::setTestNow($hariIni);
            $semesterAktif = Semester::query()->findOrFail($genap->id_semester);
            $tahunAktif = $semesterAktif->tahunAjaran()->firstOrFail();
            app(MasterAkademikService::class)->simpanSemester($tahunAktif, ['is_aktif' => true], $semesterAktif);

            $this->assertFalse((bool) DB::table('semester')->where('id_semester', $ganjil->id_semester)->value('is_aktif'));
            $this->assertTrue((bool) DB::table('semester')->where('id_semester', $genap->id_semester)->value('is_aktif'));
            $this->assertSame((int) $genap->id_semester, (int) DB::selectOne('SELECT public.fn_semester_aktif() AS id_semester')->id_semester);
            $login->statement('SET LOCAL ROLE role_pks_kurikulum');
            $this->assertSame((int) $genap->id_semester, TahunAjaranStatus::semesterAktifId($login));
            $login->rollBack();

            $owner->table('semester')
                ->update(['is_aktif' => false]);
            $owner->table('semester')->where('id_semester', $genap->id_semester)
                ->update(['tanggal_mulai' => $hariBesok, 'tanggal_selesai' => $akhirTahun, 'is_aktif' => true]);
            $this->assertSemesterHelperReturnsNull($login);

            $owner->table('semester')->update(['is_aktif' => false]);
            $owner->table('semester')
                ->where('id_semester', $genap->id_semester)
                ->update(['tanggal_mulai' => $awalTahun, 'tanggal_selesai' => $hariKemarin, 'is_aktif' => true]);
            $this->assertSemesterHelperReturnsNull($login);
        } finally {
            Carbon::setTestNow();
            if ($login->transactionLevel() > 0) {
                $login->rollBack();
            }

            $owner->table('semester')->update(['is_aktif' => false]);
            foreach ($semesterAsal as $semester) {
                $owner->table('semester')
                    ->where('id_semester', $semester->id_semester)
                    ->update([
                        'tanggal_mulai' => $semester->tanggal_mulai,
                        'tanggal_selesai' => $semester->tanggal_selesai,
                    ]);
            }
            foreach ($semesterAsal->where('is_aktif', true) as $semester) {
                $owner->table('semester')->where('id_semester', $semester->id_semester)->update(['is_aktif' => true]);
            }

            $owner->table('tahun_ajaran')->update(['is_aktif' => false]);
            foreach ($tahunAsal->where('is_aktif', true) as $tahun) {
                $owner->table('tahun_ajaran')->where('id_tahun_ajaran', $tahun->id_tahun_ajaran)->update(['is_aktif' => true]);
            }

            config(['database.default' => $defaultConnection]);
            DB::setDefaultConnection($defaultConnection);
            DB::purge('pgsql_owner');
            DB::purge('pgsql_login');
        }
    }

    private function assertSemesterHelperReturnsNull(Connection $connection): void
    {
        $connection->beginTransaction();

        try {
            $connection->statement('SET LOCAL ROLE role_pks_kurikulum');
            $this->assertNull($connection->selectOne('SELECT public.fn_semester_aktif() AS id_semester')->id_semester);
            $this->assertNull(TahunAjaranStatus::semesterAktifId($connection));
        } finally {
            if ($connection->transactionLevel() > 0) {
                $connection->rollBack();
            }
        }
    }
}
