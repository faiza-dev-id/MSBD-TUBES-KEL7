<?php

namespace Tests\Integration;

use App\Services\KartuPelajarService;
use Illuminate\Database\Connection;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class PostgresP7FeatureTest extends TestCase
{
    public function test_card_issuance_announcement_rls_and_ledger_work_on_postgresql(): void
    {
        $this->withoutExceptionHandling();

        if (getenv('RUN_LIVE_PGSQL_P7_TEST') !== '1') {
            $this->markTestSkipped('Set RUN_LIVE_PGSQL_P7_TEST=1 to opt in to the PostgreSQL P7 test.');
        }

        $databaseName = getenv('LIVE_PGSQL_DATABASE');
        if (! is_string($databaseName) || ! str_starts_with($databaseName, 'msbd_scratch_')) {
            throw new RuntimeException('LIVE_PGSQL_DATABASE must name an msbd_scratch_ database.');
        }

        $loginConfig = config('database.connections.pgsql_login');
        $loginConfig['database'] = $databaseName;
        config([
            'database.default' => 'pgsql_p7_test',
            'database.connections.pgsql.database' => $databaseName,
            'database.connections.pgsql_login.database' => $databaseName,
            'database.connections.pgsql_owner.database' => $databaseName,
            'database.connections.pgsql_p7_test' => $loginConfig,
        ]);
        DB::setDefaultConnection('pgsql_p7_test');
        DB::purge('pgsql');
        DB::purge('pgsql_owner');
        DB::purge('pgsql_p7_test');

        $owner = DB::connection('pgsql_owner');
        $connection = DB::connection('pgsql_owner');
        $identity = $connection->selectOne('SELECT current_user AS username, current_database() AS database_name');
        $this->assertSame('app_owner', $identity->username);
        $this->assertSame($databaseName, $identity->database_name);

        $connection = DB::connection('pgsql_p7_test');
        $loginIdentity = $connection->selectOne('SELECT current_user AS username, current_database() AS database_name');
        $this->assertSame($databaseName, $loginIdentity->database_name);
        $this->assertFalse((bool) $connection->selectOne(
            'SELECT rolsuper FROM pg_catalog.pg_roles WHERE rolname = current_user'
        )->rolsuper);

        $tu = $owner->table('pengguna')->where('username', 'demo_tu')->first(['id_pengguna']);
        $sarpras = $owner->table('pengguna')->where('username', 'demo_pks_sarpras')->first(['id_pengguna']);
        $student = $owner->table('siswa as s')
            ->join('pengguna as p', 'p.id_pengguna', '=', 's.id_pengguna')
            ->where('p.username', 'demo_siswa_rapor')
            ->first(['s.id_siswa', 's.id_pengguna']);
        $otherStudent = $owner->table('siswa as s')
            ->join('pengguna as p', 'p.id_pengguna', '=', 's.id_pengguna')
            ->where('p.username', 'demo_siswa')
            ->first(['s.id_siswa', 's.id_pengguna']);
        $this->assertNotNull($tu);
        $this->assertNotNull($sarpras);
        $this->assertNotNull($student);
        $this->assertNotNull($otherStudent);

        $report = $owner->table('rapor as r')
            ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'r.id_keanggotaan')
            ->join('siswa as s', 's.id_siswa', '=', 'kk.id_siswa')
            ->join('pengguna as p', 'p.id_pengguna', '=', 's.id_pengguna')
            ->join('periode_penilaian as pp', 'pp.id_periode_penilaian', '=', 'r.id_periode_penilaian')
            ->where('p.username', 'demo_siswa_rapor')
            ->where('pp.urutan', 1)
            ->first(['kk.id_kelas', 'r.id_periode_penilaian']);
        $this->assertNotNull($report);

        $connection->beginTransaction();
        try {
            $connection->statement('SET LOCAL ROLE role_tu');
            $this->setContext($connection, (int) $tu->id_pengguna, 'tu');
            $connection->statement('CALL public.sp_terbitkan_kartu(?, ?)', [
                (int) $student->id_siswa,
                (int) $tu->id_pengguna,
            ]);

            $card = $connection->table('kartu_pelajar')
                ->where('id_siswa', $student->id_siswa)
                ->first(['id_kartu', 'nomor_kartu', 'kode_verifikasi', 'status']);
            $this->assertNotNull($card);
            $this->assertSame('antrean', $card->status);
            $this->assertSame('BELUM AKTIF', $connection->selectOne(
                'SELECT public.fn_verifikasi_kartu(?) AS status',
                [$card->kode_verifikasi]
            )->status);
            $connection->table('kartu_pelajar')
                ->where('id_kartu', $card->id_kartu)
                ->update(['status' => 'aktif']);

            $fotoPath = 'tes/kartu-demo.png';
            $connection->table('dokumen_siswa')->insert([
                [
                    'id_siswa' => (int) $student->id_siswa,
                    'jenis_dokumen' => 'Pas Foto 3x4',
                    'nama_file_asli' => 'foto-demo.png',
                    'path_file' => $fotoPath,
                    'status_verifikasi' => 'valid',
                    'is_aktif' => true,
                    'diunggah_pada' => now(),
                ],
                [
                    'id_siswa' => (int) $otherStudent->id_siswa,
                    'jenis_dokumen' => 'Pas Foto 3x4',
                    'nama_file_asli' => 'foto-siswa-lain.png',
                    'path_file' => 'tes/foto-siswa-lain.png',
                    'status_verifikasi' => 'valid',
                    'is_aktif' => true,
                    'diunggah_pada' => now(),
                ],
            ]);
            Storage::fake('private');
            $fixtureImage = imagecreatetruecolor(1, 1);
            ob_start();
            imagepng($fixtureImage);
            $fotoContents = ob_get_clean();
            imagedestroy($fixtureImage);
            $this->assertIsString($fotoContents);
            Storage::disk('private')->put($fotoPath, $fotoContents);
            $signingAssets = $owner->selectOne(
                'SELECT * FROM public.fn_data_pengesahan_kartu()'
            );
            $this->assertNotNull($signingAssets);
            $this->assertSame('Drs. Kusno', $signingAssets->nama_kepsek);
            $this->assertNotNull($signingAssets->path_ttd);
            foreach ([$signingAssets->path_ttd, $signingAssets->path_stempel] as $path) {
                if (is_string($path) && $path !== '') {
                    Storage::disk('private')->put($path, 'fixture-school-signing-image');
                }
            }

            $connection->statement('RESET ROLE');
            $connection->statement('SET LOCAL ROLE role_pks_sarpras');
            $this->setContext($connection, (int) $sarpras->id_pengguna, 'pks_sarpras');
            $announcementId = $connection->table('pengumuman')->insertGetId([
                'judul' => 'P7 integration all',
                'isi' => 'Visible to everyone in this rollback-only test.',
                'id_pembuat' => (int) $tu->id_pengguna,
                'status' => 'tayang',
                'target_semua' => true,
                'mulai_tayang' => now(),
                'dibuat_pada' => now(),
                'diubah_pada' => now(),
            ], 'id_pengumuman');
            $targetedId = $connection->table('pengumuman')->insertGetId([
                'judul' => 'P7 integration role target',
                'isi' => 'Visible only to Sarpras in this rollback-only test.',
                'id_pembuat' => (int) $tu->id_pengguna,
                'status' => 'tayang',
                'target_semua' => false,
                'mulai_tayang' => now(),
                'dibuat_pada' => now(),
                'diubah_pada' => now(),
            ], 'id_pengumuman');
            $sarprasRoleId = $connection->table('role')->where('nama_role', 'pks_sarpras')->value('id_role');
            $connection->table('pengumuman_sasaran_role')->insert([
                'id_pengumuman' => $targetedId,
                'id_role' => $sarprasRoleId,
            ]);

            $connection->statement('SET LOCAL ROLE role_siswa');
            $this->setContext($connection, (int) $student->id_pengguna, 'siswa');
            $visibleAnnouncements = $connection->table('pengumuman')
                ->whereIn('id_pengumuman', [$announcementId, $targetedId])
                ->pluck('id_pengumuman')
                ->map(static fn ($id): int => (int) $id)
                ->all();
            $this->assertContains((int) $announcementId, $visibleAnnouncements);
            $this->assertNotContains((int) $targetedId, $visibleAnnouncements);
            $this->assertSame(1, $connection->table('kartu_pelajar')->count());
            $this->assertFalse((bool) $connection->selectOne(
                "SELECT has_column_privilege(current_user, 'public.dokumen_siswa', 'path_file', 'SELECT') AS dapat_baca"
            )->dapat_baca);
            $this->assertTrue((bool) $connection->selectOne(
                "SELECT has_column_privilege(current_user, 'public.dokumen_siswa', 'is_aktif', 'SELECT') AS dapat_baca"
            )->dapat_baca);
            foreach (['nama_lengkap', 'nis', 'nisn', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'alamat'] as $column) {
                $table = $column === 'alamat' ? 'public.alamat_siswa' : 'public.siswa';
                $this->assertTrue((bool) $connection->selectOne(
                    'SELECT has_column_privilege(current_user, ?, ?, ?) AS dapat_baca',
                    [$table, $column, 'SELECT']
                )->dapat_baca, 'role_siswa tidak memiliki SELECT untuk '.$table.'.'.$column);
            }
            $signingData = $connection->selectOne(
                'SELECT * FROM public.fn_data_pengesahan_kartu()'
            );
            $this->assertNotNull($signingData);
            $this->assertNotNull($signingData->path_stempel);
            if (is_string($signingData->path_stempel) && $signingData->path_stempel !== '') {
                Storage::disk('private')->put($signingData->path_stempel, 'fixture-school-stamp');
            }
            $this->assertSame($fotoPath, $connection->selectOne(
                'SELECT public.fn_path_foto_kartu_siswa(?) AS path',
                [(int) $student->id_siswa]
            )->path);
            $this->assertNull($connection->selectOne(
                'SELECT public.fn_path_foto_kartu_siswa(?) AS path',
                [(int) $otherStudent->id_siswa]
            )->path);
            $digitalCard = app(KartuPelajarService::class)
                ->digitalMilikSiswa((int) $student->id_pengguna);
            $this->assertSame((int) $card->id_kartu, $digitalCard['id']);
            $this->assertStringStartsWith('data:', $digitalCard['foto']);
            $this->assertStringStartsWith('data:image/png;base64,', $digitalCard['assets']['ttdKepsek']);
            $this->assertStringStartsWith('data:image/png;base64,', $digitalCard['assets']['stempelSekolah']);

            $connection->statement('RESET ROLE');
            $connection->selectOne(
                "SELECT set_config('app.user_id', '', false), set_config('app.username', '', false), set_config('app.role', '', false)"
            );
            $this->assertTrue((bool) $connection->selectOne(
                "SELECT has_function_privilege(current_user, 'public.fn_ringkasan_kartu_verifikasi(character varying)', 'EXECUTE') AS dapat_verifikasi"
            )->dapat_verifikasi);
            $publicCardSummary = $connection->selectOne(
                'SELECT * FROM public.fn_ringkasan_kartu_verifikasi(?)',
                [$card->kode_verifikasi]
            );
            $this->assertNotNull($publicCardSummary);
            $this->assertNotSame('Siswa Rapor', $publicCardSummary->inisial);
            $page = $this->withSession([
                'id_pengguna' => (int) $student->id_pengguna,
                'username' => 'demo_siswa_rapor',
                'role' => 'siswa',
                'role_aktif' => 'siswa',
            ])->get(route('siswa.kartu'));
            $this->assertSame(
                200,
                $page->status(),
                'Halaman kartu digital gagal: '.substr(strip_tags($page->getContent()), 0, 1800)
            );
            $page->assertSeeText(['Kartu Pelajar Digital', 'Nomor kartu', 'Sisi Depan', 'Sisi Belakang']);
            $page->assertSee('Pas foto siswa', false);

            $pdfResponse = $this->withSession([
                'id_pengguna' => (int) $student->id_pengguna,
                'username' => 'demo_siswa_rapor',
                'role' => 'siswa',
                'role_aktif' => 'siswa',
            ])->get(route('siswa.kartu.pdf'));
            $pdfResponse->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $pdfResponse->getContent());

            $connection->statement('RESET ROLE');
            $connection->selectOne(
                "SELECT set_config('app.user_id', '', false), set_config('app.username', '', false), set_config('app.role', '', false)"
            );
            $verificationUrl = route('dokumen.verifikasi', ['kode' => $card->kode_verifikasi]);
            $this->get($verificationUrl)
                ->assertOk()
                ->assertSeeText(['Kartu pelajar', 'VALID'])
                ->assertDontSeeText('Siswa Rapor');

            $connection->statement('SET LOCAL ROLE role_tu');
            $this->setContext($connection, (int) $tu->id_pengguna, 'tu');
            $connection->table('kartu_pelajar')
                ->where('id_kartu', $card->id_kartu)
                ->update(['status' => 'dicabut']);
            $connection->statement('RESET ROLE');
            $connection->selectOne(
                "SELECT set_config('app.user_id', '', false), set_config('app.username', '', false), set_config('app.role', '', false)"
            );
            $this->get($verificationUrl)
                ->assertOk()
                ->assertSeeText(['Kartu pelajar', 'DIBATALKAN'])
                ->assertSeeText('telah dicabut atau dilaporkan hilang')
                ->assertDontSeeText('Siswa Rapor');
            $connection->statement('SET LOCAL ROLE role_tu');
            $this->setContext($connection, (int) $tu->id_pengguna, 'tu');
            $connection->table('kartu_pelajar')
                ->where('id_kartu', $card->id_kartu)
                ->update(['status' => 'hilang']);
            $connection->statement('RESET ROLE');
            $connection->selectOne(
                "SELECT set_config('app.user_id', '', false), set_config('app.username', '', false), set_config('app.role', '', false)"
            );
            $this->get($verificationUrl)
                ->assertOk()
                ->assertSeeText(['Kartu pelajar', 'DIBATALKAN'])
                ->assertSeeText('telah dicabut atau dilaporkan hilang')
                ->assertDontSeeText('Siswa Rapor');
            $this->get(route('dokumen.verifikasi', ['kode' => str_repeat('f', 32)]))
                ->assertOk()
                ->assertSeeText('TIDAK DITEMUKAN');

            $connection->statement('SET LOCAL ROLE role_tu');
            $this->setContext($connection, (int) $tu->id_pengguna, 'tu');
            $connection->table('kartu_pelajar')
                ->where('id_kartu', $card->id_kartu)
                ->update(['status' => 'aktif']);
            $connection->statement('RESET ROLE');
            $connection->selectOne(
                "SELECT set_config('app.user_id', '', false), set_config('app.username', '', false), set_config('app.role', '', false)"
            );

            $pksKurikulum = $owner->table('pengguna')->where('username', 'demo_pks_kurikulum')->first(['id_pengguna']);
            $connection->statement('SET LOCAL ROLE role_pks_kurikulum');
            $this->setContext($connection, (int) $pksKurikulum->id_pengguna, 'pks_kurikulum');
            $ledgerRow = $connection->selectOne(
                'SELECT id_siswa FROM public.fn_legger_data(?, ?) LIMIT 1',
                [(int) $report->id_kelas, (int) $report->id_periode_penilaian]
            );
            $this->assertNotNull($ledgerRow);
            $this->assertSame((int) $student->id_siswa, (int) $ledgerRow->id_siswa);

            $waliKelas = $owner->table('pengguna')
                ->where('username', 'demo_wali_kelas_2')
                ->first(['id_pengguna']);
            $this->assertNotNull($waliKelas);

            $connection->statement('RESET ROLE');
            $connection->selectOne(
                "SELECT set_config('app.user_id', '', false), set_config('app.username', '', false), set_config('app.role', '', false)"
            );
            $ledgerParameters = [
                'id_kelas' => (int) $report->id_kelas,
                'id_periode' => (int) $report->id_periode_penilaian,
            ];
            $pdfResponse = $this->withSession([
                'id_pengguna' => (int) $pksKurikulum->id_pengguna,
                'username' => 'demo_pks_kurikulum',
                'role' => 'pks_kurikulum',
                'role_aktif' => 'pks_kurikulum',
            ])->get(route('legger.pdf', $ledgerParameters));
            $pdfResponse->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $pdfResponse->getContent());

            $xlsxResponse = $this->withSession([
                'id_pengguna' => (int) $waliKelas->id_pengguna,
                'username' => 'demo_wali_kelas_2',
                'role' => 'wali_kelas',
                'role_aktif' => 'wali_kelas',
            ])->get(route('legger.xlsx', $ledgerParameters));
            $xlsxResponse->assertOk()->assertHeader(
                'Content-Type',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            );
            $this->assertStringStartsWith('PK', $xlsxResponse->getContent());
        } finally {
            if ($connection->transactionLevel() > 0) {
                $connection->rollBack();
            }
        }
    }

    private function setContext(Connection $connection, int $idPengguna, string $role): void
    {
        $connection->selectOne(
            "SELECT set_config('app.user_id', ?, true), set_config('app.role', ?, true)",
            [(string) $idPengguna, $role]
        );
    }
}
