<?php

namespace Tests\Integration;

use App\Services\RaporLifecycleService;
use App\Services\TandaTanganService;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PostgresZDemoReportLifecycleTest extends TestCase
{
    public function test_demo_period_can_be_finalized_approved_printed_and_released(): void
    {
        if (getenv('RUN_LIVE_PGSQL_DEMO_GRADES_TEST') !== '1') {
            $this->markTestSkipped('Set RUN_LIVE_PGSQL_DEMO_GRADES_TEST=1 to opt in to the demo-grade PostgreSQL test.');
        }

        $databaseName = getenv('LIVE_PGSQL_DATABASE');
        if (! is_string($databaseName) || ! str_starts_with($databaseName, 'msbd_scratch_')) {
            throw new RuntimeException('LIVE_PGSQL_DATABASE must name an msbd_scratch_ database.');
        }

        $originalDefault = config('database.default');
        $originalEnvironment = app()->environment();
        $connectionConfig = ['database.default' => 'pgsql_owner'];
        foreach (array_keys(config('database.connections')) as $connectionName) {
            if (! str_starts_with($connectionName, 'pgsql')) {
                continue;
            }

            $key = 'database.connections.'.$connectionName;
            $connectionConfig[$key.'.database'] = $databaseName;
            DB::purge($connectionName);
        }
        config($connectionConfig);
        DB::setDefaultConnection('pgsql_owner');

        $owner = DB::connection('pgsql_owner');
        $maintenance = DB::connection('pgsql_maintenance');
        $classId = (int) $owner->table('kelas')->where('nama_kelas', 'XII MIA 3')->value('id_kelas');
        $period = $owner->table('periode_penilaian as pp')
            ->join('semester as sm', 'sm.id_semester', '=', 'pp.id_semester')
            ->where('sm.is_aktif', true)
            ->where('pp.urutan', 2)
            ->first([
                'pp.id_periode_penilaian',
                'pp.status',
                'pp.tanggal_mulai_input',
                'pp.tanggal_akhir_input',
                'pp.tanggal_cutoff',
                'pp.id_semester',
            ]);
        $this->assertGreaterThan(0, $classId);
        $this->assertNotNull($period);
        $existingReports = $owner->table('rapor as r')
            ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'r.id_keanggotaan')
            ->where('kk.id_kelas', $classId)
            ->where('r.id_periode_penilaian', $period->id_periode_penilaian)
            ->get(['r.id_rapor', 'r.status']);
        if ($existingReports->isNotEmpty()) {
            $this->assertCount(1, $existingReports);
            $this->assertSame('dirilis', $existingReports->first()->status);
            $this->assertSame(1, $owner->table('cetak_dokumen')
                ->where('jenis_dokumen', 'rapor')
                ->where('id_dokumen', $existingReports->first()->id_rapor)
                ->count());
            config(['database.default' => $originalDefault]);
            DB::setDefaultConnection($originalDefault);

            return;
        }

        app()->instance('env', 'local');

        try {
            $today = (string) $maintenance->selectOne('SELECT CURRENT_DATE::text AS today')->today;
            $maintenance->table('periode_penilaian')
                ->where('id_periode_penilaian', $period->id_periode_penilaian)
                ->update([
                    'status' => 'dibuka',
                    'tanggal_mulai_input' => $today,
                    'tanggal_akhir_input' => $today,
                    'tanggal_cutoff' => $today,
                ]);

            $exitCode = Artisan::call('demo:lengkapi-nilai', [
                '--kelas' => 'XII MIA 3',
                '--periode' => 2,
            ]);
            $this->assertSame(Command::SUCCESS, $exitCode, Artisan::output());
            config(['database.default' => 'pgsql_owner']);
            DB::setDefaultConnection('pgsql_owner');

            $users = $owner->table('pengguna')
                ->whereIn('username', ['demo_wali_kelas', 'demo_tu', 'demo_kepsek', 'demo_siswa'])
                ->pluck('id_pengguna', 'username');
            $this->assertCount(4, $users);

            app(TandaTanganService::class)
                ->simpan((int) $users['demo_wali_kelas'], 'gambar', $this->sampleSignaturePng());
            $lifecycle = app(RaporLifecycleService::class);
            $this->setActor($owner, (int) $users['demo_wali_kelas'], 'demo_wali_kelas', 'wali_kelas');
            $lifecycle->generate($classId, (int) $period->id_periode_penilaian, (int) $users['demo_wali_kelas']);

            $report = $owner->table('rapor as r')
                ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'r.id_keanggotaan')
                ->where('kk.id_kelas', $classId)
                ->where('r.id_periode_penilaian', $period->id_periode_penilaian)
                ->first(['r.id_rapor', 'r.status']);
            $this->assertNotNull($report);
            $this->assertSame('draf', $report->status);

            $lifecycle->finalize($classId, (int) $period->id_periode_penilaian, (int) $users['demo_wali_kelas']);
            $this->assertSame('final', $owner->table('rapor')->where('id_rapor', $report->id_rapor)->value('status'));
            $this->assertSame(1, $owner->table('tanda_tangan_dokumen')
                ->where('jenis_dokumen', 'rapor')
                ->where('id_dokumen', $report->id_rapor)
                ->where('peran', 'wali_kelas')
                ->where('status', 'berlaku')
                ->count());

            config(['database.default' => 'pgsql']);
            DB::setDefaultConnection('pgsql');
            $this->withSession([
                'id_pengguna' => (int) $users['demo_siswa'],
                'username' => 'demo_siswa',
                'role' => 'siswa',
                'role_aktif' => 'siswa',
            ])->get(route('siswa.rapor', [
                'semester' => $period->id_semester,
                'periode' => $period->id_periode_penilaian,
            ]))->assertNotFound();

            config(['database.default' => 'pgsql_owner']);
            DB::setDefaultConnection('pgsql_owner');
            $this->setActor($owner, (int) $users['demo_tu'], 'demo_tu', 'tu');
            $lifecycle->submit($classId, (int) $period->id_periode_penilaian, (int) $users['demo_tu']);
            $this->assertSame('diajukan', $owner->table('rapor')->where('id_rapor', $report->id_rapor)->value('status'));

            $this->setActor($owner, (int) $users['demo_kepsek'], 'demo_kepsek', 'kepsek');
            $lifecycle->approve($classId, (int) $period->id_periode_penilaian, (int) $users['demo_kepsek']);
            $this->assertSame('disahkan', $owner->table('rapor')->where('id_rapor', $report->id_rapor)->value('status'));
            $this->assertSame(1, $owner->table('tanda_tangan_dokumen')
                ->where('jenis_dokumen', 'rapor')
                ->where('id_dokumen', $report->id_rapor)
                ->where('peran', 'kepsek')
                ->where('status', 'berlaku')
                ->count());

            config(['database.default' => 'pgsql']);
            DB::setDefaultConnection('pgsql');
            $pdfResponse = $this->withSession([
                'id_pengguna' => (int) $users['demo_tu'],
                'username' => 'demo_tu',
                'role' => 'tu',
                'role_aktif' => 'tu',
            ])->get(route('tu.rapor.pdf', ['id' => $report->id_rapor]));
            $pdfResponse->assertOk()
                ->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $pdfResponse->getContent());
            $this->assertSame(1, DB::connection('pgsql_owner')->table('cetak_dokumen')
                ->where('jenis_dokumen', 'rapor')
                ->where('id_dokumen', $report->id_rapor)
                ->where('id_pencetak', $users['demo_tu'])
                ->count());

            config(['database.default' => 'pgsql_owner']);
            DB::setDefaultConnection('pgsql_owner');
            $this->setActor($owner, (int) $users['demo_tu'], 'demo_tu', 'tu');
            $lifecycle->release($classId, (int) $period->id_periode_penilaian, (int) $users['demo_tu']);
            $this->assertSame('dirilis', $owner->table('rapor')->where('id_rapor', $report->id_rapor)->value('status'));

            config(['database.default' => 'pgsql']);
            DB::setDefaultConnection('pgsql');
            $this->withSession([
                'id_pengguna' => (int) $users['demo_siswa'],
                'username' => 'demo_siswa',
                'role' => 'siswa',
                'role_aktif' => 'siswa',
            ])->get(route('siswa.rapor', [
                'semester' => $period->id_semester,
                'periode' => $period->id_periode_penilaian,
            ]))->assertOk()
                ->assertSeeText(['XII MIA 3', 'KEPRIBADIAN', 'KETIDAKHADIRAN']);
        } finally {
            $maintenance->table('periode_penilaian')
                ->where('id_periode_penilaian', $period->id_periode_penilaian)
                ->update([
                    'status' => $period->status,
                    'tanggal_mulai_input' => $period->tanggal_mulai_input,
                    'tanggal_akhir_input' => $period->tanggal_akhir_input,
                    'tanggal_cutoff' => $period->tanggal_cutoff,
                ]);
            app()->instance('env', $originalEnvironment);
            config(['database.default' => $originalDefault]);
            DB::setDefaultConnection($originalDefault);
        }
    }

    private function setActor(Connection $connection, int $userId, string $username, string $role): void
    {
        $connection->selectOne(
            "SELECT set_config('app.user_id', ?, false),
                    set_config('app.username', ?, false),
                    set_config('app.role', ?, false)",
            [(string) $userId, $username, $role]
        );
    }

    private function sampleSignaturePng(): string
    {
        $image = imagecreatetruecolor(4, 4);
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);
        imagefill($image, 0, 0, $white);
        imagesetpixel($image, 1, 1, $black);
        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);

        if (! is_string($png)) {
            throw new RuntimeException('Unable to build the test signature image.');
        }

        return $png;
    }
}
