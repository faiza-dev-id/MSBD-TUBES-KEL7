<?php

namespace Tests\Integration;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PostgresP6ReportLifecycleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (getenv('RUN_LIVE_PGSQL_P6_TEST') !== '1') {
            return;
        }

        $storagePath = getenv('LARAVEL_STORAGE_PATH');
        if (! is_string($storagePath) || ! is_dir($storagePath)) {
            throw new \RuntimeException('LARAVEL_STORAGE_PATH must point to a cloned storage directory.');
        }

        $this->app->useStoragePath($storagePath);
        config([
            'filesystems.disks.private.root' => $storagePath.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'private',
            'filesystems.disks.public.root' => $storagePath.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'public',
        ]);
    }

    public function test_released_demo_report_is_verifiable_and_source_scores_are_locked(): void
    {
        if (getenv('RUN_LIVE_PGSQL_P6_TEST') !== '1') {
            $this->markTestSkipped('Set RUN_LIVE_PGSQL_P6_TEST=1 to opt in to the PostgreSQL P6 test.');
        }

        $databaseName = getenv('LIVE_PGSQL_DATABASE');
        if (! $databaseName) {
            $this->markTestSkipped('Set LIVE_PGSQL_DATABASE to the intended scratch database name.');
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
        $connectionConfig = ['database.default' => 'pgsql'];
        foreach ($connections as $connectionName) {
            $configKey = 'database.connections.'.$connectionName;
            if (is_array(config($configKey))) {
                $connectionConfig[$configKey.'.database'] = $databaseName;
                DB::purge($connectionName);
            }
        }
        config($connectionConfig);
        DB::setDefaultConnection('pgsql');

        $connection = DB::connection('pgsql_owner');
        $identity = $connection->selectOne('SELECT current_user AS username, current_database() AS database_name');

        $this->assertSame('app_owner', $identity->username);
        $this->assertSame($databaseName, $identity->database_name);

        $standardPeriods = $connection->table('periode_penilaian')
            ->whereIn('jenis', ['sumatif_1', 'sumatif_2', 'uas'])
            ->get(['id_semester', 'jenis', 'templat']);
        foreach ($standardPeriods->groupBy('id_semester') as $semesterPeriods) {
            $this->assertCount(3, $semesterPeriods);
            $this->assertSame(
                ['sumatif_1', 'sumatif_2', 'uas'],
                $semesterPeriods->sortBy('jenis')->pluck('jenis')->values()->all()
            );
        }
        $this->assertSame(
            0,
            $connection->table('periode_penilaian')->whereIn('jenis', ['harian', 'uts'])->count(),
            'Legacy assessment periods must be archived, not active period kinds.'
        );
        $this->assertSame(
            $standardPeriods->pluck('id_semester')->unique()->count() * 2,
            $standardPeriods->whereIn('jenis', ['sumatif_1', 'sumatif_2'])
                ->where('templat', 'ringkas')->count()
        );
        $completePeriods = $standardPeriods->where('jenis', 'uas');
        $this->assertCount($standardPeriods->pluck('id_semester')->unique()->count(), $completePeriods);
        $this->assertSame(
            $completePeriods->count(),
            $completePeriods->where('templat', 'lengkap')->count(),
            'UAS periods must use the complete report template.'
        );
        $semesterNames = $connection->table('semester')->pluck('nama_semester', 'id_semester');
        foreach ($completePeriods as $period) {
            $this->assertSame(
                $semesterNames[$period->id_semester] === 'Ganjil' ? 'UAS (Semester 1)' : 'UAS (Semester 2)',
                $connection->table('periode_penilaian')
                    ->where('id_semester', $period->id_semester)
                    ->where('jenis', 'uas')
                    ->value('label')
            );
        }

        $finalizationDefinition = $connection->selectOne(
            'SELECT pg_get_functiondef(?::regprocedure) AS definition',
            ['public.sp_finalisasi_rapor(bigint,bigint,bigint)']
        )->definition;
        $canonicalContentDefinition = $connection->selectOne(
            'SELECT pg_get_functiondef(?::regprocedure) AS definition',
            ['public.fn_konten_kanonik_rapor(bigint)']
        )->definition;
        $this->assertStringContainsString(
            'predikat_sikap_spiritual_snapshot = pk.predikat_sikap_spiritual',
            $finalizationDefinition
        );
        $this->assertStringContainsString(
            'deskripsi_sikap_sosial_snapshot = pk.deskripsi_sikap_sosial',
            $finalizationDefinition
        );
        foreach ([
            "t.nama_tingkat IN ('X', '10', '10.0') AND v_semester.nama_semester = 'Ganjil' THEN 'A'",
            "t.nama_tingkat IN ('X', '10', '10.0') AND v_semester.nama_semester = 'Genap' THEN 'B'",
            "t.nama_tingkat IN ('XI', '11', '11.0') AND v_semester.nama_semester = 'Ganjil' THEN 'C'",
            "t.nama_tingkat IN ('XI', '11', '11.0') AND v_semester.nama_semester = 'Genap' THEN 'D'",
            "t.nama_tingkat IN ('XII', '12', '12.0') AND v_semester.nama_semester = 'Ganjil' THEN 'E'",
            "t.nama_tingkat IN ('XII', '12', '12.0') AND v_semester.nama_semester = 'Genap' THEN 'F'",
        ] as $phaseMapping) {
            $this->assertStringContainsString($phaseMapping, $finalizationDefinition);
            $this->assertStringContainsString(
                str_replace('v_semester.nama_semester', 'sm.nama_semester', $phaseMapping),
                $canonicalContentDefinition
            );
        }
        $this->assertStringContainsString(
            'JOIN public.semester AS sm ON sm.id_semester = r.id_semester',
            $canonicalContentDefinition
        );

        $ppdb = $connection->table('pendaftaran_ppdb as pp')
            ->join('siswa as s', 's.nisn', '=', 'pp.nisn')
            ->join('pengguna as p', 'p.id_pengguna', '=', 's.id_pengguna')
            ->where('p.username', 'demo_siswa_rapor')
            ->first(['pp.id_pendaftaran', 'pp.status_pendaftaran']);
        $this->assertNotNull($ppdb);
        $this->assertSame('diterima', $ppdb->status_pendaftaran);
        $maintenance = DB::connection('pgsql_maintenance');
        $this->assertSame(1, $maintenance->table('ppdb_alamat')->where('id_pendaftaran', $ppdb->id_pendaftaran)->count());
        $this->assertSame(1, $maintenance->table('ppdb_periodik')->where('id_pendaftaran', $ppdb->id_pendaftaran)->count());
        $this->assertSame(2, $maintenance->table('ppdb_orang_tua')->where('id_pendaftaran', $ppdb->id_pendaftaran)->count());

        $report = $connection->table('rapor as r')
            ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'r.id_keanggotaan')
            ->join('siswa as s', 's.id_siswa', '=', 'kk.id_siswa')
            ->join('pengguna as p', 'p.id_pengguna', '=', 's.id_pengguna')
            ->join('periode_penilaian as pp', 'pp.id_periode_penilaian', '=', 'r.id_periode_penilaian')
            ->where('p.username', 'demo_siswa_rapor')
            ->where('pp.urutan', 1)
            ->first([
                'r.id_rapor',
                'r.id_semester',
                'r.id_periode_penilaian',
                'r.status',
                'r.hash_dokumen',
                'r.kode_verifikasi',
                'r.fase',
                'r.jumlah_sakit',
                'r.jumlah_izin',
                'r.jumlah_alpa',
                'r.jumlah_terlambat',
                'r.catatan_wali',
                'r.perilaku_snapshot',
                'r.kerajinan_snapshot',
                'r.kerapian_snapshot',
                'r.kebersihan_snapshot',
                'pp.tanggal_rapor',
                'p.id_pengguna',
            ]);

        $this->assertNotNull($report);
        $this->assertSame('dirilis', $report->status);
        $this->assertSame('2026-10-30', (string) $report->tanggal_rapor);
        $this->assertSame([1, 0, 0, 0], [
            (int) $report->jumlah_sakit,
            (int) $report->jumlah_izin,
            (int) $report->jumlah_alpa,
            (int) $report->jumlah_terlambat,
        ]);
        $this->assertNull($report->catatan_wali);
        $this->assertSame(['A', 'A', 'A', 'A'], [
            $report->perilaku_snapshot,
            $report->kerajinan_snapshot,
            $report->kerapian_snapshot,
            $report->kebersihan_snapshot,
        ]);
        $this->assertNotEmpty(trim((string) $report->hash_dokumen));
        $this->assertNotEmpty($report->kode_verifikasi);
        $this->assertSame(
            'VALID',
            $connection->selectOne(
                'SELECT public.fn_verifikasi_rapor(?) AS status',
                [$report->kode_verifikasi]
            )->status
        );
        $this->get(route('dokumen.verifikasi', $report->kode_verifikasi))
            ->assertOk()
            ->assertSeeText('VALID')
            ->assertSeeText('Dokumen memiliki nomor dan tanda tangan digital yang masih berlaku.');
        $this->assertSame(
            'TIDAK DITEMUKAN',
            $connection->selectOne(
                'SELECT public.fn_verifikasi_rapor(?) AS status',
                ['kode-verifikasi-tidak-valid']
            )->status
        );

        $expectedSubjects = [
            'Pend. Agama & Budi Pekerti' => ['wajib', 100, 100, 100, 'Sangat baik dan melebihi capaian tujuan pembelajaran'],
            'Pendidikan Pancasila' => ['wajib', 100, 100, 100, 'Sangat baik dan melebihi capaian tujuan pembelajaran'],
            'Bahasa Indonesia' => ['wajib', 100, 100, 100, 'Sangat baik dan melebihi capaian tujuan pembelajaran'],
            'Matematika' => ['wajib', 80, 85, 82.5, 'Baik dan sudah mencapai ketuntasan tujuan pembelajaran'],
            'Bahasa Inggris' => ['wajib', 100, 100, 100, 'Sangat baik dan melebihi capaian tujuan pembelajaran'],
            'PJOK' => ['wajib', 95, 98, 96.5, 'Sangat baik dan melebihi capaian tujuan pembelajaran'],
            'Sejarah' => ['wajib', 100, 100, 100, 'Sangat baik dan melebihi capaian tujuan pembelajaran'],
            'Seni Musik' => ['wajib', 90, 90, 90, 'Baik dan sudah melebihi capaian tujuan pembelajaran'],
            'Biologi' => ['pilihan', 100, 100, 100, 'Sangat baik dan melebihi capaian tujuan pembelajaran'],
            'Kimia' => ['pilihan', 100, 100, 100, 'Sangat baik dan melebihi capaian tujuan pembelajaran'],
            'Fisika' => ['pilihan', 100, 100, 100, 'Sangat baik dan melebihi capaian tujuan pembelajaran'],
            'Informatika' => ['pilihan', 100, 100, 100, 'Sangat baik dan melebihi capaian tujuan pembelajaran'],
            'Matematika Tingkat Lanjut' => ['pilihan', 86, 95, 90.5, 'Baik dan sudah melebihi capaian tujuan pembelajaran'],
            'Bahasa Inggris Tingkat Lanjut' => ['pilihan', 92, 92, 92, 'Baik dan sudah melebihi capaian tujuan pembelajaran'],
            'Bahasa Mandarin' => ['muatan_lokal', 100, 100, 100, 'Sangat baik dan melebihi capaian tujuan pembelajaran'],
        ];
        $actualSubjects = $connection->table('detail_rapor')
            ->where('id_rapor', $report->id_rapor)
            ->where('jenis_baris', 'mapel')
            ->get()
            ->keyBy('nama_mapel_snapshot');

        $this->assertCount(count($expectedSubjects), $actualSubjects);
        foreach ($expectedSubjects as $name => [$group, $knowledge, $task, $final, $description]) {
            $row = $actualSubjects->get($name);
            $this->assertNotNull($row, "Missing report subject: {$name}");
            $this->assertSame($group, $row->kelompok);
            $this->assertEquals(75, (float) $row->kktp_snapshot);
            $this->assertEquals($knowledge, (float) $row->nilai_pengetahuan);
            $this->assertEquals($task, (float) $row->nilai_tugas);
            $this->assertEquals($final, (float) $row->nilai_akhir);
            $this->assertSame($description, $row->deskripsi_capaian);
        }

        $expectedPractica = ['Biologi' => 100, 'Kimia' => 92, 'Fisika' => 98];
        $actualPractica = $connection->table('detail_rapor')
            ->where('id_rapor', $report->id_rapor)
            ->where('jenis_baris', 'praktikum')
            ->get()
            ->keyBy('nama_mapel_snapshot');

        $this->assertCount(count($expectedPractica), $actualPractica);
        foreach ($expectedPractica as $name => $gradeValue) {
            $row = $actualPractica->get($name);
            $this->assertNotNull($row, "Missing practicum report row: {$name}");
            $this->assertEquals($gradeValue, (float) $row->nilai_pengetahuan);
            $this->assertEquals(75, (float) $row->kktp_snapshot);
            $this->assertNull($row->nilai_tugas);
            $this->assertNull($row->deskripsi_capaian);
        }

        $applicationConnection = DB::connection('pgsql');
        $printsBefore = $connection->table('cetak_dokumen')
            ->where('jenis_dokumen', 'rapor')
            ->where('id_dokumen', $report->id_rapor)
            ->count();

        $pathCapTerbaru = 'cap-sekolah/uji-terbaru-'.bin2hex(random_bytes(8)).'.png';
        $pathCapSebelumnya = $connection->table('pengaturan_sistem')
            ->where('kunci', 'stempel_path')
            ->value('nilai');
        $this->assertIsString($pathCapSebelumnya);
        $this->assertTrue(Storage::disk('private')->exists($pathCapSebelumnya));
        $bytesCapSebelumnya = Storage::disk('private')->get($pathCapSebelumnya);
        $idTu = (int) $connection->table('pengguna')->where('username', 'demo_tu')->value('id_pengguna');
        $maintenance = DB::connection('pgsql_maintenance');
        $notifikasiSebelumnya = $maintenance->table('notifikasi')
            ->where('id_pengguna', $connection->table('pengguna')
                ->where('username', 'demo_kepsek')
                ->value('id_pengguna'))
            ->where('judul', 'Cap sekolah diperbarui')
            ->count();

        try {
            $this->withSession([
                'id_pengguna' => $idTu,
                'username' => 'demo_tu',
                'role' => 'tu',
                'role_aktif' => 'tu',
            ])->put(route('tu.identitas-dokumen.simpan'), [
                'sekolah_nama' => 'SMA SWASTA METHODIST - 2',
                'sekolah_alamat' => 'JALAN M. H. THAMRIN NO. 96 MEDAN',
                'sekolah_kota_ttd' => 'Medan',
                'cap' => UploadedFile::fake()->createWithContent('cap.png', $this->gambarCapUji()),
            ])->assertRedirect(route('tu.identitas-dokumen'))
                ->assertSessionHas('success', 'Cap dan identitas dokumen berhasil disimpan.');

            $pathCapTerbaru = (string) $connection->table('pengaturan_sistem')
                ->where('kunci', 'stempel_path')
                ->value('nilai');
            $this->assertNotSame((string) $pathCapSebelumnya, $pathCapTerbaru);
            $this->assertTrue(Storage::disk('private')->exists($pathCapTerbaru));
            $this->assertSame(
                $notifikasiSebelumnya + 1,
                $maintenance->table('notifikasi')
                    ->where('id_pengguna', $connection->table('pengguna')
                        ->where('username', 'demo_kepsek')
                        ->value('id_pengguna'))
                    ->where('judul', 'Cap sekolah diperbarui')
                    ->count()
            );
            $this->assertSame(
                1,
                $maintenance->table('log_audit')
                    ->where('nama_tabel', 'pengaturan_sistem')
                    ->where('operasi', 'UPDATE')
                    ->where('id_data', (string) $connection->table('pengaturan_sistem')
                        ->where('kunci', 'stempel_path')
                        ->value('id_pengaturan'))
                    ->whereRaw("nilai_baru->>'nilai' = ?", [$pathCapTerbaru])
                    ->where('id_pengguna_pengubah', $idTu)
                    ->count()
            );

            $applicationConnection->beginTransaction();
            $applicationConnection->statement('SET LOCAL ROLE role_siswa');
            $applicationConnection->selectOne("SELECT set_config('app.role', 'siswa', true)");
            $applicationConnection->selectOne("SELECT set_config('app.user_id', ?, true)", [(string) $report->id_pengguna]);
            try {
                $this->assertSame(
                    1,
                    $applicationConnection->table('rapor')
                        ->where('id_rapor', $report->id_rapor)
                        ->where('status', 'dirilis')
                        ->count(),
                    'Siswa harus dapat membaca rapor dirilis miliknya.'
                );

                $otherStudentId = $connection->table('pengguna')
                    ->where('username', 'demo_siswa')
                    ->value('id_pengguna');
                $this->assertNotNull($otherStudentId);
                $applicationConnection->selectOne(
                    "SELECT set_config('app.user_id', ?, true)",
                    [(string) $otherStudentId]
                );
                $this->assertSame(
                    0,
                    $applicationConnection->table('rapor')
                        ->where('id_rapor', $report->id_rapor)
                        ->count(),
                    'RLS tidak boleh menampilkan rapor siswa lain setelah konteks pengguna dimanipulasi.'
                );

                $applicationConnection->selectOne(
                    'SELECT id FROM public.tanda_tangan_dokumen WHERE id_dokumen = ? LIMIT 1',
                    [$report->id_rapor]
                );
                $this->fail('Siswa tidak boleh membaca tanda tangan dokumen rapor.');
            } catch (QueryException $exception) {
                $this->assertMatchesRegularExpression('/permission denied|ijin ditolak/', strtolower($exception->getMessage()));
            } finally {
                $applicationConnection->rollBack();
            }

            $applicationConnection->beginTransaction();
            $applicationConnection->statement('SET LOCAL ROLE role_siswa');
            $applicationConnection->selectOne("SELECT set_config('app.role', 'siswa', true)");
            try {
                $applicationConnection->selectOne(
                    'SELECT public.fn_path_dokumen(?) AS path',
                    ['stempel_path']
                );
                $this->fail('Siswa tidak boleh membaca lokasi berkas cap.');
            } catch (QueryException $exception) {
                $this->assertMatchesRegularExpression('/permission denied|ijin ditolak/', strtolower($exception->getMessage()));
            } finally {
                $applicationConnection->rollBack();
            }

            $applicationConnection->beginTransaction();
            $applicationConnection->statement('SET LOCAL ROLE role_siswa');
            $applicationConnection->selectOne("SELECT set_config('app.role', 'siswa', true)");
            $applicationConnection->selectOne("SELECT set_config('app.user_id', ?, true)", [(string) $report->id_pengguna]);
            try {
                $applicationConnection->table('cetak_dokumen')->insert([
                    'jenis_dokumen' => 'rapor',
                    'id_dokumen' => $report->id_rapor,
                    'id_pencetak' => $report->id_pengguna,
                    'role_saat_cetak' => 'siswa',
                    'dicetak_pada' => now(),
                    'jumlah_lembar' => 1,
                    'hash_dokumen' => $report->hash_dokumen,
                ]);
                $this->fail('Siswa tidak boleh mencatat pencetakan rapor.');
            } catch (QueryException $exception) {
                $this->assertMatchesRegularExpression(
                    '/row-level security|policy|ijin ditolak/',
                    strtolower($exception->getMessage())
                );
            } finally {
                $applicationConnection->rollBack();
            }

            $pdfResponse = $this->withSession([
                'id_pengguna' => (int) $report->id_pengguna,
                'username' => 'demo_siswa_rapor',
                'role' => 'siswa',
                'role_aktif' => 'siswa',
            ])->get(route('siswa.rapor.pdf', ['id' => $report->id_rapor]));
            $pdfResponse->assertNotFound();
            $this->assertSame(
                $printsBefore,
                $connection->table('cetak_dokumen')
                    ->where('jenis_dokumen', 'rapor')
                    ->where('id_dokumen', $report->id_rapor)
                    ->count()
            );

            $reportPage = $this->withSession([
                'id_pengguna' => (int) $report->id_pengguna,
                'username' => 'demo_siswa_rapor',
                'role' => 'siswa',
                'role_aktif' => 'siswa',
            ])->get(route('siswa.rapor'));
            $reportPage->assertOk()
                ->assertSeeText([
                    'Rapor Siswa',
                    'LAPORAN HASIL BELAJAR',
                    '2026/2027',
                    'Ganjil',
                    'XII MIA 7',
                    'Matematika',
                    'PRAKTIKUM',
                    'KEPRIBADIAN',
                    'KETIDAKHADIRAN',
                    'Terlambat',
                    'Perilaku',
                    'Kerajinan',
                    'Kerapian',
                    'Kebersihan',
                    'Tampilan informasi, bukan dokumen resmi.',
                ])
                ->assertDontSeeText(['Rata-rata', 'Predikat', 'Verifikasi dokumen']);
            $formatNilai = static fn (float $value): string => rtrim(
                rtrim(number_format($value, 2, ',', '.'), '0'),
                ','
            );
            foreach ($expectedSubjects as $name => [$group, $knowledge, $task, $final, $description]) {
                $reportPage->assertSeeText([$name, $formatNilai(75), $formatNilai($knowledge), $formatNilai($task), $description]);
            }
            foreach ($expectedPractica as $name => $gradeValue) {
                $reportPage->assertSeeText([$name, $formatNilai(75), $formatNilai($gradeValue)]);
            }
            foreach ($connection->table('periode_penilaian')
                ->where('id_semester', $report->id_semester)
                ->orderBy('urutan')
                ->pluck('label') as $periodLabel) {
                $reportPage->assertSeeText($periodLabel);
            }

            $this->withSession([
                'id_pengguna' => (int) $report->id_pengguna,
                'username' => 'demo_siswa_rapor',
                'role' => 'siswa',
                'role_aktif' => 'siswa',
            ])->get(route('siswa.rapor', [
                'semester' => $report->id_semester,
                'periode' => $connection->table('periode_penilaian')
                    ->where('id_semester', $report->id_semester)
                    ->where('urutan', 2)
                    ->value('id_periode_penilaian'),
            ]))->assertNotFound();

            $applicationConnection->beginTransaction();
            $applicationConnection->statement('SET LOCAL ROLE role_admin');
            $applicationConnection->selectOne("SELECT set_config('app.role', 'admin', true)");
            $this->assertNull($applicationConnection->selectOne(
                "SELECT nilai AS path FROM public.pengaturan_sistem WHERE kunci = 'stempel_path'"
            ));
            try {
                $applicationConnection->selectOne(
                    'SELECT public.fn_path_dokumen(?) AS path',
                    ['stempel_path']
                );
                $this->fail('Admin must not execute the cap-path function.');
            } catch (QueryException $exception) {
                $this->assertMatchesRegularExpression(
                    '/permission denied|ijin ditolak/',
                    strtolower($exception->getMessage())
                );
            } finally {
                $applicationConnection->rollBack();
            }
        } finally {
            if ($applicationConnection->transactionLevel() > 0) {
                $applicationConnection->rollBack();
            }
            $maintenance->table('pengaturan_sistem')
                ->where('kunci', 'stempel_path')
                ->update(['nilai' => $pathCapSebelumnya]);
            Storage::disk('private')->put($pathCapSebelumnya, $bytesCapSebelumnya);
            if (isset($pathCapTerbaru)) {
                Storage::disk('private')->delete($pathCapTerbaru);
            }
        }

        $print = $connection->table('cetak_dokumen')
            ->where('jenis_dokumen', 'rapor')
            ->where('id_dokumen', $report->id_rapor)
            ->orderByDesc('id_cetak')
            ->first();

        $this->assertSame($printsBefore, (int) $connection->table('cetak_dokumen')
            ->where('jenis_dokumen', 'rapor')
            ->where('id_dokumen', $report->id_rapor)
            ->count());
        $this->assertNull($print);

        $grade = $connection->table('penilaian_mapel')
            ->where('id_keanggotaan', (int) $connection->table('rapor')
                ->where('id_rapor', $report->id_rapor)
                ->value('id_keanggotaan'))
            ->where('id_periode_penilaian', $report->id_periode_penilaian)
            ->first(['id_penilaian', 'nilai_pengetahuan']);

        $this->assertNotNull($grade);
        $connection->beginTransaction();

        try {
            $connection->table('penilaian_mapel')
                ->where('id_penilaian', $grade->id_penilaian)
                ->update(['nilai_pengetahuan' => $grade->nilai_pengetahuan]);
            $this->fail('A released report must prevent edits to its source assessment.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('Data sumber rapor', $exception->getMessage());
        } finally {
            if ($connection->transactionLevel() > 0) {
                $connection->rollBack();
            }
        }
    }

    public function test_homeroom_finalization_requires_an_active_signature_and_complete_report_data(): void
    {
        if (getenv('RUN_LIVE_PGSQL_P6_TEST') !== '1') {
            $this->markTestSkipped('Set RUN_LIVE_PGSQL_P6_TEST=1 to opt in to the PostgreSQL P6 test.');
        }

        $databaseName = getenv('LIVE_PGSQL_DATABASE');
        if (! is_string($databaseName) || ! str_starts_with($databaseName, 'msbd_scratch_')) {
            throw new \RuntimeException('LIVE_PGSQL_DATABASE must name an msbd_scratch_ database.');
        }

        $originalDefault = config('database.default');
        $originalPgsql = config('database.connections.pgsql');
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
        $connectionConfig = ['database.default' => 'pgsql'];
        foreach ($connections as $connectionName) {
            $configKey = 'database.connections.'.$connectionName;
            if (is_array(config($configKey))) {
                $connectionConfig[$configKey.'.database'] = $databaseName;
                DB::purge($connectionName);
            }
        }
        $maintenanceConfig = config('database.connections.pgsql_maintenance');
        $maintenanceConfig['database'] = $databaseName;
        $connectionConfig['database.connections.pgsql'] = $maintenanceConfig;
        config($connectionConfig);
        DB::setDefaultConnection('pgsql');
        DB::purge('pgsql');

        $connection = DB::connection('pgsql');
        $report = $connection->table('rapor as r')
            ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'r.id_keanggotaan')
            ->join('siswa as s', 's.id_siswa', '=', 'kk.id_siswa')
            ->join('pengguna as p', 'p.id_pengguna', '=', 's.id_pengguna')
            ->join('periode_penilaian as pp', 'pp.id_periode_penilaian', '=', 'r.id_periode_penilaian')
            ->where('p.username', 'demo_siswa_rapor')
            ->where('pp.urutan', 1)
            ->first([
                'r.id_rapor',
                'r.id_periode_penilaian',
                'r.kode_verifikasi',
                'kk.id_kelas',
                'kk.id_semester',
            ]);
        $this->assertNotNull($report);

        $waliId = (int) $connection->table('pengguna')->where('username', 'demo_wali_kelas_2')->value('id_pengguna');
        $pksId = (int) $connection->table('pengguna')->where('username', 'demo_pks_kurikulum')->value('id_pengguna');
        $signature = $connection->table('tanda_tangan_pengguna')
            ->where('id_pengguna', $waliId)
            ->where('is_aktif', true)
            ->first(['id_tanda_tangan', 'path_berkas']);
        $this->assertNotNull($signature);
        $this->assertTrue(Storage::disk('private')->exists($signature->path_berkas));

        $stampPath = $connection->table('pengaturan_sistem')
            ->where('kunci', 'stempel_path')
            ->value('nilai');
        $this->assertIsString($stampPath);
        $this->assertTrue(Storage::disk('private')->exists($stampPath));

        $privatePaths = [$signature->path_berkas, $stampPath];
        $roleAccounts = [
            'admin' => 'demo_admin',
            'kepsek' => 'demo_kepsek',
            'pks_kurikulum' => 'demo_pks_kurikulum',
            'pks_kesiswaan' => 'demo_pks_kesiswaan',
            'pks_sarpras' => 'demo_pks_sarpras',
            'tu' => 'demo_tu',
            'wali_kelas' => 'demo_wali_kelas_2',
            'guru_mapel' => 'demo_guru_mapel',
            'siswa' => 'demo_siswa_rapor',
        ];
        foreach ($roleAccounts as $role => $username) {
            $userId = (int) $connection->table('pengguna')
                ->where('username', $username)
                ->value('id_pengguna');
            $this->assertGreaterThan(0, $userId, "Missing demo account {$username}.");

            foreach ($privatePaths as $path) {
                $response = $this->withSession([
                    'id_pengguna' => $userId,
                    'username' => $username,
                    'role' => $role,
                    'role_aktif' => $role,
                ])->get('/storage/'.ltrim($path, '/'));
                $this->assertContains(
                    $response->status(),
                    [403, 404],
                    "Private file path was served to {$role} ({$username}).",
                );
            }
        }

        $grade = $connection->table('penilaian_mapel')
            ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'penilaian_mapel.id_keanggotaan')
            ->join('penugasan_mengajar as pm', function ($join): void {
                $join->on('pm.id_penugasan_mengajar', '=', 'penilaian_mapel.id_penugasan_mengajar')
                    ->on('pm.id_kelas', '=', 'kk.id_kelas')
                    ->on('pm.id_semester', '=', 'kk.id_semester');
            })
            ->join('mata_pelajaran as mp', 'mp.id_mata_pelajaran', '=', 'pm.id_mata_pelajaran')
            ->where('penilaian_mapel.id_keanggotaan', $connection->table('rapor')->where('id_rapor', $report->id_rapor)->value('id_keanggotaan'))
            ->where('penilaian_mapel.id_periode_penilaian', $report->id_periode_penilaian)
            ->whereNotNull('penilaian_mapel.nilai_tugas')
            ->first(['id_penilaian', 'nilai_tugas', 'id_penginput', 'mp.nama_mapel']);
        $this->assertNotNull($grade);

        $existingCopies = Storage::disk('private')->files('ttd/salinan');
        $connection->beginTransaction();
        $copyPaths = [];

        try {
            $connection->statement('SET LOCAL ROLE role_pks_kurikulum');
            $connection->selectOne(
                "SELECT set_config('app.user_id', ?, true), set_config('app.role', 'pks_kurikulum', true)",
                [(string) $pksId]
            );
            $connection->statement(
                'CALL public.sp_buka_kembali_rapor(?, ?, ?, ?)',
                [(int) $report->id_kelas, (int) $report->id_periode_penilaian, 'Fixture uji finalisasi ulang.', $pksId]
            );
            $connection->statement('RESET ROLE');
            $this->get(route('dokumen.verifikasi', $report->kode_verifikasi))
                ->assertOk()
                ->assertSeeText('DIBATALKAN')
                ->assertSeeText('Dokumen ini telah dibatalkan dan tidak lagi berlaku.');
            $this->get(route('dokumen.verifikasi', str_repeat('0', 32)))
                ->assertOk()
                ->assertSeeText('TIDAK DITEMUKAN')
                ->assertSeeText('Kode verifikasi tidak ditemukan.');
            $connection->table('periode_penilaian')
                ->where('id_periode_penilaian', $report->id_periode_penilaian)
                ->update([
                    'status' => 'dibuka',
                    'tanggal_mulai_input' => DB::raw('CURRENT_DATE'),
                    'tanggal_akhir_input' => DB::raw('CURRENT_DATE'),
                    'tanggal_cutoff' => DB::raw('CURRENT_DATE'),
                ]);

            $connection->selectOne(
                "SELECT set_config('app.user_id', ?, true), set_config('app.role', 'wali_kelas', true)",
                [(string) $waliId]
            );
            $connection->table('tanda_tangan_pengguna')
                ->where('id_tanda_tangan', $signature->id_tanda_tangan)
                ->update(['is_aktif' => false, 'dicabut_pada' => now()]);

            $session = [
                'id_pengguna' => $waliId,
                'username' => 'demo_wali_kelas_2',
                'role' => 'wali_kelas',
                'role_aktif' => 'wali_kelas',
            ];
            $workflowUrl = route('wali.rapor.alur', [
                'id_kelas' => (int) $report->id_kelas,
                'id_periode' => (int) $report->id_periode_penilaian,
            ]);

            $this->from($workflowUrl)
                ->withSession($session)
                ->post(route('wali.rapor.finalisasi'), [
                    'id_kelas' => (int) $report->id_kelas,
                    'id_periode' => (int) $report->id_periode_penilaian,
                ])
                ->assertRedirect($workflowUrl)
                ->assertSessionHasErrors(['rapor' => 'Tanda tangan aktif belum tersedia.']);

            $connection->selectOne(
                "SELECT set_config('app.user_id', ?, true), set_config('app.role', 'wali_kelas', true)",
                [(string) $waliId]
            );
            $connection->table('tanda_tangan_pengguna')
                ->where('id_tanda_tangan', $signature->id_tanda_tangan)
                ->update(['is_aktif' => true, 'dicabut_pada' => null]);
            $connection->selectOne(
                "SELECT set_config('app.user_id', ?, true), set_config('app.role', 'guru_mapel', true)",
                [(string) $grade->id_penginput]
            );
            $connection->table('penilaian_mapel')
                ->where('id_penilaian', $grade->id_penilaian)
                ->update(['nilai_tugas' => null]);

            $incomplete = $this->from($workflowUrl)
                ->withSession($session)
                ->post(route('wali.rapor.finalisasi'), [
                    'id_kelas' => (int) $report->id_kelas,
                    'id_periode' => (int) $report->id_periode_penilaian,
                ]);
            $incomplete->assertRedirect($workflowUrl)
                ->assertSessionHasErrors('rapor');
            $error = (string) session('errors')->first('rapor');
            $this->assertStringContainsString('Rapor belum lengkap', $error);
            $this->assertStringContainsString("Nilai {$grade->nama_mapel} belum lengkap", $error);

            $connection->selectOne(
                "SELECT set_config('app.user_id', ?, true), set_config('app.role', 'guru_mapel', true)",
                [(string) $grade->id_penginput]
            );
            $connection->table('penilaian_mapel')
                ->where('id_penilaian', $grade->id_penilaian)
                ->update(['nilai_tugas' => $grade->nilai_tugas]);

            $this->from($workflowUrl)
                ->withSession($session)
                ->post(route('wali.rapor.finalisasi'), [
                    'id_kelas' => (int) $report->id_kelas,
                    'id_periode' => (int) $report->id_periode_penilaian,
                ])
                ->assertRedirect($workflowUrl)
                ->assertSessionHas('success');

            $finalReports = $connection->table('rapor as r')
                ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'r.id_keanggotaan')
                ->where('kk.id_kelas', $report->id_kelas)
                ->where('r.id_periode_penilaian', $report->id_periode_penilaian)
                ->where('r.status', 'final')
                ->pluck('r.id_rapor')
                ->all();
            $this->assertNotEmpty($finalReports);

            $signatures = $connection->table('tanda_tangan_dokumen')
                ->where('jenis_dokumen', 'rapor')
                ->whereIn('id_dokumen', $finalReports)
                ->where('peran', 'wali_kelas')
                ->where('id_pengguna', $waliId)
                ->where('status', 'berlaku')
                ->get(['id_dokumen', 'path_berkas_salinan']);
            $this->assertCount(count($finalReports), $signatures);
            foreach ($signatures as $documentSignature) {
                $copyPaths[] = $documentSignature->path_berkas_salinan;
                $this->assertTrue(Storage::disk('private')->exists($documentSignature->path_berkas_salinan));
            }
        } finally {
            if ($connection->transactionLevel() > 0) {
                $connection->rollBack();
            }
            $copyPaths = array_unique(array_merge(
                $copyPaths,
                array_diff(Storage::disk('private')->files('ttd/salinan'), $existingCopies)
            ));
            Storage::disk('private')->delete($copyPaths);
            config([
                'database.default' => $originalDefault,
                'database.connections.pgsql' => $originalPgsql,
            ]);
            DB::purge('pgsql');
        }
    }

    private function gambarCapUji(): string
    {
        $kanvas = imagecreatetruecolor(64, 64);
        imagealphablending($kanvas, false);
        imagesavealpha($kanvas, true);
        imagefill($kanvas, 0, 0, imagecolorallocatealpha($kanvas, 0, 0, 0, 127));
        imagefilledellipse($kanvas, 32, 32, 58, 58, imagecolorallocatealpha($kanvas, 20, 70, 180, 0));
        ob_start();
        imagepng($kanvas);
        $gambar = ob_get_clean();
        imagedestroy($kanvas);

        if (! is_string($gambar)) {
            throw new \RuntimeException('Gambar cap uji gagal dibuat.');
        }

        return $gambar;
    }
}
