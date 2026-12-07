<?php

namespace Tests\Integration;

use App\Services\SalinSemesterService;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PostgresSemesterCopyTest extends TestCase
{
    public function test_copy_maps_schedule_rows_to_new_teaching_assignments_and_rolls_back(): void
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

        $semester = $owner->table('semester as s')
            ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 's.id_tahun_ajaran')
            ->where('ta.nama_tahun_ajaran', '2026/2027')
            ->where('s.nama_semester', 'Ganjil')
            ->first(['s.id_semester']);
        $tujuan = $owner->table('semester as s')
            ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 's.id_tahun_ajaran')
            ->where('ta.nama_tahun_ajaran', '2026/2027')
            ->where('s.nama_semester', 'Genap')
            ->first(['s.id_semester']);

        $this->assertNotNull($semester);
        $this->assertNotNull($tujuan);

        $jumlahSumber = [
            'mengajar' => $owner->table('penugasan_mengajar')->where('id_semester', $semester->id_semester)->count(),
            'wali' => $owner->table('penugasan_wali_kelas')->where('id_semester', $semester->id_semester)->count(),
            'jadwal' => $owner->table('jadwal_pelajaran')->where('id_semester', $semester->id_semester)->count(),
        ];
        $this->assertGreaterThan(0, $jumlahSumber['mengajar']);
        $this->assertGreaterThan(0, $jumlahSumber['wali']);
        $this->assertGreaterThan(0, $jumlahSumber['jadwal']);

        $defaultConnection = config('database.default');
        config(['database.default' => 'pgsql_owner']);
        DB::setDefaultConnection('pgsql_owner');
        $owner->beginTransaction();

        try {
            $service = app(SalinSemesterService::class);
            $hasil = $service->salin((int) $semester->id_semester);

            $this->assertSame('disalin', $hasil['status']);
            $this->assertSame($jumlahSumber, $hasil['jumlah']);
            $this->assertSame(
                0,
                $owner->table('jadwal_pelajaran as j')
                    ->join('penugasan_mengajar as pm', 'pm.id_penugasan_mengajar', '=', 'j.id_penugasan_mengajar')
                    ->where('j.id_semester', $tujuan->id_semester)
                    ->where('pm.id_semester', '<>', $tujuan->id_semester)
                    ->count(),
            );

            $jumlahSetelahSalin = [
                'mengajar' => $owner->table('penugasan_mengajar')->where('id_semester', $tujuan->id_semester)->count(),
                'wali' => $owner->table('penugasan_wali_kelas')->where('id_semester', $tujuan->id_semester)->count(),
                'jadwal' => $owner->table('jadwal_pelajaran')->where('id_semester', $tujuan->id_semester)->count(),
            ];
            $this->assertSame($jumlahSumber, $jumlahSetelahSalin);
            $this->assertSame(
                'tujuan_sudah_terisi',
                $service->salin((int) $semester->id_semester)['status'],
            );
            $this->assertSame($jumlahSetelahSalin, [
                'mengajar' => $owner->table('penugasan_mengajar')->where('id_semester', $tujuan->id_semester)->count(),
                'wali' => $owner->table('penugasan_wali_kelas')->where('id_semester', $tujuan->id_semester)->count(),
                'jadwal' => $owner->table('jadwal_pelajaran')->where('id_semester', $tujuan->id_semester)->count(),
            ]);
        } finally {
            if ($owner->transactionLevel() > 0) {
                $owner->rollBack();
            }

            DB::setDefaultConnection($defaultConnection);
            DB::purge('pgsql_owner');
        }
    }
}
