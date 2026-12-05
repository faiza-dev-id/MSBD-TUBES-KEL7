<?php

namespace Tests\Integration;

use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PostgresP7FeatureTest extends TestCase
{
    public function test_card_issuance_announcement_rls_and_ledger_work_on_postgresql(): void
    {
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
        $this->assertNotNull($tu);
        $this->assertNotNull($sarpras);
        $this->assertNotNull($student);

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

            $connection->statement('RESET ROLE');
            $pksKurikulum = $owner->table('pengguna')->where('username', 'demo_pks_kurikulum')->first(['id_pengguna']);
            $connection->statement('SET LOCAL ROLE role_pks_kurikulum');
            $this->setContext($connection, (int) $pksKurikulum->id_pengguna, 'pks_kurikulum');
            $ledgerRow = $connection->selectOne(
                'SELECT id_siswa FROM public.fn_legger_data(?, ?) LIMIT 1',
                [(int) $report->id_kelas, (int) $report->id_periode_penilaian]
            );
            $this->assertNotNull($ledgerRow);
            $this->assertSame((int) $student->id_siswa, (int) $ledgerRow->id_siswa);
        } finally {
            if ($connection->transactionLevel() > 0) {
                $connection->rollBack();
            }
        }
    }

    private function setContext(\Illuminate\Database\Connection $connection, int $idPengguna, string $role): void
    {
        $connection->selectOne(
            "SELECT set_config('app.user_id', ?, true), set_config('app.role', ?, true)",
            [(string) $idPengguna, $role]
        );
    }
}
