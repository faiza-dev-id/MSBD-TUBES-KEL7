<?php

namespace Tests\Integration;

use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PostgresDemoCompleteGradesTest extends TestCase
{
    public function test_demo_grade_command_completes_open_period_and_refuses_a_released_period(): void
    {
        if (getenv('RUN_LIVE_PGSQL_DEMO_GRADES_TEST') !== '1') {
            $this->markTestSkipped('Set RUN_LIVE_PGSQL_DEMO_GRADES_TEST=1 to opt in to the demo-grade PostgreSQL test.');
        }

        $databaseName = getenv('LIVE_PGSQL_DATABASE');
        if (! is_string($databaseName) || ! str_starts_with($databaseName, 'msbd_scratch_')) {
            throw new RuntimeException('LIVE_PGSQL_DATABASE must name an msbd_scratch_ database.');
        }

        $defaultConnection = config('database.default');
        $originalEnvironment = app()->environment();
        $connectionConfig = [];
        foreach (['pgsql_owner', 'pgsql_maintenance'] as $connectionName) {
            $key = 'database.connections.'.$connectionName;
            $connectionConfig[$key.'.database'] = $databaseName;
            DB::purge($connectionName);
        }
        config($connectionConfig);

        $owner = DB::connection('pgsql_owner');
        $maintenance = DB::connection('pgsql_maintenance');
        $period = $owner->table('periode_penilaian as pp')
            ->join('semester as sm', 'sm.id_semester', '=', 'pp.id_semester')
            ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 'sm.id_tahun_ajaran')
            ->where('sm.is_aktif', true)
            ->where('ta.nama_tahun_ajaran', '2026/2027')
            ->where('sm.nama_semester', 'Ganjil')
            ->where('pp.urutan', 3)
            ->first([
                'pp.id_periode_penilaian',
                'pp.status',
                'pp.tanggal_mulai_input',
                'pp.tanggal_akhir_input',
            ]);
        $this->assertNotNull($period);
        app()->instance('env', 'local');

        try {
            $today = (string) $maintenance->selectOne('SELECT CURRENT_DATE::text AS today')->today;
            $maintenance->table('periode_penilaian')
                ->where('id_periode_penilaian', $period->id_periode_penilaian)
                ->update([
                    'status' => 'dibuka',
                    'tanggal_mulai_input' => $today,
                    'tanggal_akhir_input' => $today,
                ]);

            $exitCode = Artisan::call('demo:lengkapi-nilai', [
                '--kelas' => 'XII MIA 3',
                '--periode' => 3,
            ]);
            $this->assertSame(Command::SUCCESS, $exitCode, Artisan::output());

            $classId = $owner->table('kelas')
                ->where('nama_kelas', 'XII MIA 3')
                ->value('id_kelas');
            $semesterId = $owner->table('semester')->where('is_aktif', true)->value('id_semester');
            $incompleteGrades = $owner->selectOne(
                "SELECT COUNT(*)::int AS jumlah
                 FROM public.keanggotaan_kelas AS kk
                 JOIN public.penugasan_mengajar AS pm
                   ON pm.id_kelas = kk.id_kelas AND pm.id_semester = kk.id_semester
                 JOIN public.mata_pelajaran AS m ON m.id_mata_pelajaran = pm.id_mata_pelajaran
                 LEFT JOIN public.penilaian_mapel AS n
                   ON n.id_keanggotaan = kk.id_keanggotaan
                  AND n.id_penugasan_mengajar = pm.id_penugasan_mengajar
                  AND n.id_periode_penilaian = ?
                 WHERE kk.id_kelas = ? AND kk.id_semester = ? AND kk.status = 'aktif'
                   AND (n.id_penilaian IS NULL OR n.nilai_pengetahuan IS NULL OR n.nilai_tugas IS NULL
                        OR (m.punya_praktikum AND n.nilai_praktikum IS NULL))",
                [$period->id_periode_penilaian, $classId, $semesterId]
            )->jumlah;
            $incompletePersonality = $owner->selectOne(
                "SELECT COUNT(*)::int AS jumlah
                 FROM public.keanggotaan_kelas AS kk
                 LEFT JOIN public.penilaian_kepribadian AS pk
                   ON pk.id_keanggotaan = kk.id_keanggotaan
                  AND pk.id_periode_penilaian = ?
                 WHERE kk.id_kelas = ? AND kk.id_semester = ? AND kk.status = 'aktif'
                   AND (pk.id_penilaian_kepribadian IS NULL OR pk.perilaku IS DISTINCT FROM 'A'
                        OR pk.kerajinan IS DISTINCT FROM 'A' OR pk.kerapian IS DISTINCT FROM 'A'
                        OR pk.kebersihan IS DISTINCT FROM 'A')",
                [$period->id_periode_penilaian, $classId, $semesterId]
            )->jumlah;
            $this->assertSame(0, (int) $incompleteGrades);
            $this->assertSame(0, (int) $incompletePersonality);

            $expectedGradeCount = (int) $owner->table('keanggotaan_kelas as kk')
                ->join('penugasan_mengajar as pm', function ($join): void {
                    $join->on('pm.id_kelas', '=', 'kk.id_kelas')
                        ->on('pm.id_semester', '=', 'kk.id_semester');
                })
                ->where('kk.id_kelas', $classId)
                ->where('kk.id_semester', $semesterId)
                ->where('kk.status', 'aktif')
                ->count();
            $storedGradeCount = $owner->table('penilaian_mapel as n')
                ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'n.id_keanggotaan')
                ->where('kk.id_kelas', $classId)
                ->where('kk.id_semester', $semesterId)
                ->where('n.id_periode_penilaian', $period->id_periode_penilaian)
                ->count();
            $this->assertSame($expectedGradeCount, $storedGradeCount);
            $gradesBeforeRepeat = $owner->table('penilaian_mapel as n')
                ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'n.id_keanggotaan')
                ->where('kk.id_kelas', $classId)
                ->where('kk.id_semester', $semesterId)
                ->where('n.id_periode_penilaian', $period->id_periode_penilaian)
                ->orderBy('n.id_penilaian')
                ->get(['n.id_penilaian', 'n.nilai_pengetahuan', 'n.nilai_tugas', 'n.nilai_praktikum']);
            $repeatExitCode = Artisan::call('demo:lengkapi-nilai', [
                '--kelas' => 'XII MIA 3',
                '--periode' => 3,
            ]);
            $this->assertSame(Command::SUCCESS, $repeatExitCode, Artisan::output());
            $gradesAfterRepeat = $owner->table('penilaian_mapel as n')
                ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'n.id_keanggotaan')
                ->where('kk.id_kelas', $classId)
                ->where('kk.id_semester', $semesterId)
                ->where('n.id_periode_penilaian', $period->id_periode_penilaian)
                ->orderBy('n.id_penilaian')
                ->get(['n.id_penilaian', 'n.nilai_pengetahuan', 'n.nilai_tugas', 'n.nilai_praktikum']);
            $this->assertEquals($gradesBeforeRepeat, $gradesAfterRepeat);

            $releasedClassId = (int) $owner->table('kelas')
                ->where('nama_kelas', 'XII MIA 7')
                ->value('id_kelas');
            $beforeReleasedGrades = $owner->table('penilaian_mapel as n')
                ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'n.id_keanggotaan')
                ->where('kk.id_kelas', $releasedClassId)
                ->where('n.id_periode_penilaian', 1)
                ->orderBy('n.id_penilaian')
                ->get(['n.id_penilaian', 'n.nilai_pengetahuan', 'n.nilai_tugas', 'n.nilai_praktikum']);
            $releasedExitCode = Artisan::call('demo:lengkapi-nilai', [
                '--kelas' => 'XII MIA 7',
                '--periode' => 1,
            ]);
            $this->assertSame(Command::FAILURE, $releasedExitCode);
            $afterReleasedGrades = $owner->table('penilaian_mapel as n')
                ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'n.id_keanggotaan')
                ->where('kk.id_kelas', $releasedClassId)
                ->where('n.id_periode_penilaian', 1)
                ->orderBy('n.id_penilaian')
                ->get(['n.id_penilaian', 'n.nilai_pengetahuan', 'n.nilai_tugas', 'n.nilai_praktikum']);
            $this->assertEquals($beforeReleasedGrades, $afterReleasedGrades);
        } finally {
            $maintenance->table('periode_penilaian')
                ->where('id_periode_penilaian', $period->id_periode_penilaian)
                ->update([
                    'status' => $period->status,
                    'tanggal_mulai_input' => $period->tanggal_mulai_input,
                    'tanggal_akhir_input' => $period->tanggal_akhir_input,
                ]);
            app()->instance('env', $originalEnvironment);
            config(['database.default' => $defaultConnection]);
            DB::setDefaultConnection($defaultConnection);
        }
    }
}
