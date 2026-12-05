<?php

namespace Tests\Integration;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;

class PostgresP6ReportLifecycleTest extends TestCase
{
    public function test_released_demo_report_is_verifiable_and_source_scores_are_locked(): void
    {
        if (getenv('RUN_LIVE_PGSQL_P6_TEST') !== '1') {
            $this->markTestSkipped('Set RUN_LIVE_PGSQL_P6_TEST=1 to opt in to the PostgreSQL P6 test.');
        }

        $databaseName = getenv('LIVE_PGSQL_DATABASE');
        if (! $databaseName) {
            $this->markTestSkipped('Set LIVE_PGSQL_DATABASE to the intended scratch database name.');
        }

        config([
            'database.default' => 'pgsql',
            'database.connections.pgsql.database' => $databaseName,
            'database.connections.pgsql_owner.database' => $databaseName,
        ]);
        DB::setDefaultConnection('pgsql');
        DB::purge('pgsql');
        DB::purge('pgsql_owner');

        $connection = DB::connection('pgsql_owner');
        $identity = $connection->selectOne('SELECT current_user AS username, current_database() AS database_name');

        $this->assertSame('app_owner', $identity->username);
        $this->assertSame($databaseName, $identity->database_name);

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
        $this->assertSame('F', $report->fase);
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
            $this->assertNull($row->nilai_tugas);
            $this->assertNull($row->deskripsi_capaian);
        }

        $applicationConnection = DB::connection('pgsql');
        $printsBefore = $connection->table('cetak_dokumen')
            ->where('jenis_dokumen', 'rapor')
            ->where('id_dokumen', $report->id_rapor)
            ->count();

        $pdfResponse = $this->withSession([
            'id_pengguna' => (int) $report->id_pengguna,
            'username' => 'demo_siswa_rapor',
            'role' => 'siswa',
            'role_aktif' => 'siswa',
        ])->get(route('siswa.rapor.pdf', ['id' => $report->id_rapor]));
        $pdfResponse->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('attachment;', (string) $pdfResponse->headers->get('Content-Disposition'));

        $print = $connection->table('cetak_dokumen')
            ->where('jenis_dokumen', 'rapor')
            ->where('id_dokumen', $report->id_rapor)
            ->orderByDesc('id_cetak')
            ->first();

        $this->assertSame($printsBefore + 1, (int) $connection->table('cetak_dokumen')
            ->where('jenis_dokumen', 'rapor')
            ->where('id_dokumen', $report->id_rapor)
            ->count());
        $this->assertNotNull($print);
        $this->assertSame((int) $report->id_pengguna, (int) $print->id_pencetak);
        $this->assertSame('siswa', $print->role_saat_cetak);
        $this->assertSame(trim($report->hash_dokumen), trim($print->hash_dokumen));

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
}
