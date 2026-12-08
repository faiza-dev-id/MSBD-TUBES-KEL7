<?php

namespace Tests\Integration;

use App\Services\RaporLifecycleService;
use App\Services\RaporPdfService;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PostgresDraftReportPreviewTest extends TestCase
{
    public function test_draft_pdf_uses_live_personality_and_attendance(): void
    {
        if (getenv('RUN_LIVE_PGSQL_P6_TEST') !== '1') {
            $this->markTestSkipped('Set RUN_LIVE_PGSQL_P6_TEST=1 to opt in to the PostgreSQL P6 test.');
        }

        $databaseName = getenv('LIVE_PGSQL_DATABASE');
        if (! is_string($databaseName) || ! str_starts_with($databaseName, 'msbd_scratch_')) {
            throw new RuntimeException('LIVE_PGSQL_DATABASE must name an msbd_scratch_ database.');
        }

        $connections = [
            'pgsql',
            'pgsql_login',
            'pgsql_owner',
            'pgsql_maintenance',
            'pgsql_admin',
            'pgsql_pks_kurikulum',
            'pgsql_pks_kesiswaan',
            'pgsql_pks_sarpras',
            'pgsql_guru_mapel',
            'pgsql_siswa',
            'pgsql_tu',
            'pgsql_kepsek',
            'pgsql_wali_kelas',
        ];
        $connectionConfig = ['database.default' => 'pgsql_owner'];
        foreach ($connections as $connectionName) {
            $configKey = 'database.connections.'.$connectionName;
            if (is_array(config($configKey))) {
                $connectionConfig[$configKey.'.database'] = $databaseName;
                DB::purge($connectionName);
            }
        }
        config($connectionConfig);
        DB::setDefaultConnection('pgsql_owner');

        $connection = DB::connection('pgsql_owner');
        $identity = $connection->selectOne('SELECT current_user AS username, current_database() AS database_name');
        $this->assertSame('app_owner', $identity->username);
        $this->assertSame($databaseName, $identity->database_name);

        $connection->beginTransaction();

        try {
            $target = $connection->table('pengguna as wali')
                ->join('guru as g', 'g.id_pengguna', '=', 'wali.id_pengguna')
                ->join('penugasan_wali_kelas as pw', 'pw.id_guru', '=', 'g.id_guru')
                ->join('semester as sm', 'sm.id_semester', '=', 'pw.id_semester')
                ->join('periode_penilaian as pp', function ($join): void {
                    $join->on('pp.id_semester', '=', 'sm.id_semester')
                        ->where('pp.urutan', '=', 2);
                })
                ->join('keanggotaan_kelas as kk', function ($join): void {
                    $join->on('kk.id_kelas', '=', 'pw.id_kelas')
                        ->on('kk.id_semester', '=', 'pw.id_semester')
                        ->where('kk.status', '=', 'aktif');
                })
                ->join('siswa as s', 's.id_siswa', '=', 'kk.id_siswa')
                ->join('pengguna as siswa', 'siswa.id_pengguna', '=', 's.id_pengguna')
                ->where('wali.username', 'demo_wali_kelas_2')
                ->where('siswa.username', 'demo_siswa_rapor')
                ->first([
                    'wali.id_pengguna as id_wali',
                    's.id_siswa',
                    'kk.id_keanggotaan',
                    'kk.id_semester',
                    'pw.id_kelas',
                    'pp.id_periode_penilaian',
                    'sm.tanggal_mulai',
                ]);

            $this->assertNotNull($target, 'The fictional XII MIA 7 report fixture must exist.');

            $attendance = $connection->selectOne(
                <<<'SQL'
                    SELECT days.day::date AS tanggal,
                           EXTRACT(ISODOW FROM days.day)::integer AS hari,
                           pm.id_penugasan_mengajar,
                           pm.id_mata_pelajaran,
                           pm.id_guru,
                           sw.mulai,
                           sw.selesai
                    FROM generate_series(?::date, ?::date, interval '1 day') AS days(day)
                    JOIN public.penugasan_mengajar AS pm
                      ON pm.id_kelas = ?
                     AND pm.id_semester = ?
                    JOIN public.slot_waktu AS sw ON sw.jam_ke = 1
                    WHERE public.fn_hari_efektif(days.day::date)
                      AND NOT EXISTS (
                          SELECT 1
                          FROM public.jadwal_pelajaran AS class_schedule
                          WHERE class_schedule.id_kelas = pm.id_kelas
                            AND class_schedule.id_semester = pm.id_semester
                            AND class_schedule.hari = EXTRACT(ISODOW FROM days.day)::integer
                      )
                      AND NOT EXISTS (
                          SELECT 1
                          FROM public.jadwal_pelajaran AS teacher_schedule
                          WHERE teacher_schedule.id_guru = pm.id_guru
                            AND teacher_schedule.id_semester = pm.id_semester
                            AND teacher_schedule.hari = EXTRACT(ISODOW FROM days.day)::integer
                            AND teacher_schedule.jam_ke = 1
                      )
                      AND NOT EXISTS (
                          SELECT 1
                          FROM public.sesi_absensi AS existing_session
                          JOIN public.detail_absensi AS existing_attendance
                            ON existing_attendance.id_sesi = existing_session.id_sesi
                          WHERE existing_session.id_kelas = pm.id_kelas
                            AND existing_session.id_semester = pm.id_semester
                            AND existing_session.tanggal = days.day::date
                            AND existing_attendance.id_siswa = ?
                      )
                    ORDER BY days.day, pm.id_penugasan_mengajar
                    LIMIT 1
                    SQL,
                [$target->tanggal_mulai, '2026-10-30', $target->id_kelas, $target->id_semester, $target->id_siswa]
            );
            $this->assertNotNull($attendance, 'A free effective day and teacher slot are required for the attendance fixture.');

            $cutoff = (string) $connection->selectOne('SELECT CURRENT_DATE::text AS today')->today;
            $baselineAttendance = $connection->selectOne(
                'SELECT * FROM public.fn_rekap_kehadiran(?, ?::date, ?::date)',
                [$target->id_siswa, $target->tanggal_mulai, $cutoff]
            );

            $idJadwal = $connection->table('jadwal_pelajaran')->insertGetId([
                'id_kelas' => $target->id_kelas,
                'id_semester' => $target->id_semester,
                'id_mata_pelajaran' => $attendance->id_mata_pelajaran,
                'id_guru' => $attendance->id_guru,
                'id_penugasan_mengajar' => $attendance->id_penugasan_mengajar,
                'jam_ke' => 1,
                'hari' => $attendance->hari,
                'jam_mulai' => $attendance->mulai,
                'jam_selesai' => $attendance->selesai,
                'ruang' => null,
            ], 'id_jadwal');
            $idSesi = $connection->table('sesi_absensi')->insertGetId([
                'id_jadwal' => $idJadwal,
                'id_guru_pencatat' => $attendance->id_guru,
                'tanggal' => $attendance->tanggal,
                'status_sesi' => 'selesai',
                'id_kelas' => $target->id_kelas,
                'id_semester' => $target->id_semester,
            ], 'id_sesi');
            $idSakit = $connection->table('status_kehadiran')->where('kode', 'S')->value('id_status_hadir');
            $this->assertNotNull($idSakit);
            $connection->table('detail_absensi')->insert([
                'id_sesi' => $idSesi,
                'id_siswa' => $target->id_siswa,
                'id_status_hadir' => $idSakit,
                'keterangan' => 'Hari sakit untuk uji pratinjau rapor.',
                'waktu_dicatat' => now(),
            ]);

            $this->assertSame(
                0,
                $connection->table('rapor')
                    ->where('id_keanggotaan', $target->id_keanggotaan)
                    ->where('id_periode_penilaian', $target->id_periode_penilaian)
                    ->count(),
                'The scratch fixture must not already contain a report for this demo period.'
            );

            $connection->table('periode_penilaian')
                ->where('id_periode_penilaian', $target->id_periode_penilaian)
                ->update(['tanggal_cutoff' => $cutoff]);

            $connection->table('penilaian_kepribadian')->insert([
                'id_keanggotaan' => $target->id_keanggotaan,
                'id_periode_penilaian' => $target->id_periode_penilaian,
                'perilaku' => 'A',
                'kerajinan' => 'B',
                'kerapian' => 'C',
                'kebersihan' => 'D',
                'id_penginput' => $target->id_wali,
            ]);

            $idRapor = $connection->table('rapor')->insertGetId([
                'id_anggota' => $target->id_keanggotaan,
                'id_semester' => $target->id_semester,
                'id_penyusun' => $target->id_wali,
                'id_periode_penilaian' => $target->id_periode_penilaian,
                'status' => 'draf',
                'status_rapor' => 'draft',
                'tgl_dibuat' => now(),
            ], 'id_rapor');

            $connection->selectOne(
                "SELECT set_config('app.user_id', ?, true), set_config('app.username', ?, true), set_config('app.role', ?, true)",
                [(string) $target->id_wali, 'demo_wali_kelas_2', 'wali_kelas']
            );

            $content = app(RaporLifecycleService::class)->content((int) $idRapor);

            $this->assertSame([
                'perilaku' => 'A',
                'kerajinan' => 'B',
                'kerapian' => 'C',
                'kebersihan' => 'D',
            ], $content['kepribadian']);
            $this->assertSame([
                'sakit' => (int) $baselineAttendance->sakit + 1,
                'izin' => (int) $baselineAttendance->izin,
                'alpa' => (int) $baselineAttendance->alpa,
                'terlambat' => (int) $baselineAttendance->terlambat,
            ], $content['kehadiran']);

            session([
                'id_pengguna' => (int) $target->id_wali,
                'role' => 'wali_kelas',
                'role_aktif' => 'wali_kelas',
            ]);
            $response = app(RaporPdfService::class)->response(
                (int) $idRapor,
                Request::create('/rapor/'.$idRapor.'/pdf', 'GET')
            );

            $this->assertSame(200, $response->getStatusCode());
            $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
            $this->assertStringStartsWith('%PDF', (string) $response->getContent());
            $this->assertStringStartsWith('inline;', (string) $response->headers->get('Content-Disposition'));
        } finally {
            $connection->rollBack();
        }
    }
}
