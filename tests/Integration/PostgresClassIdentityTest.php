<?php

namespace Tests\Integration;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PostgresClassIdentityTest extends TestCase
{
    public function test_structured_class_identity_remains_enforced_without_a_print_label_column(): void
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

        $kelasXii3 = $owner->table('kelas as k')
            ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 'k.id_tahun_ajaran')
            ->where('ta.nama_tahun_ajaran', '2026/2027')
            ->where('k.nama_kelas', 'XII MIA 3')
            ->first(['k.nomor_paralel']);
        $kelasXii7 = $owner->table('kelas as k')
            ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 'k.id_tahun_ajaran')
            ->where('ta.nama_tahun_ajaran', '2026/2027')
            ->where('k.nama_kelas', 'XII MIA 7')
            ->first(['k.nomor_paralel']);
        $this->assertNotNull($kelasXii3);
        $this->assertNotNull($kelasXii7);
        $this->assertSame(3, (int) $kelasXii3->nomor_paralel);
        $this->assertSame(7, (int) $kelasXii7->nomor_paralel);
        $this->assertFalse((bool) $owner->selectOne(
            "SELECT EXISTS (
                SELECT 1 FROM information_schema.columns
                WHERE table_schema = 'public' AND table_name = 'kelas' AND column_name = 'nama_cetak'
            ) AS exists"
        )->exists);
        $this->assertSame(
            0,
            $owner->table('kelas')->where('nama_kelas', 'X.1')->whereNotNull('nomor_paralel')->count(),
        );

        $tahun = $owner->table('tahun_ajaran')
            ->where('nama_tahun_ajaran', '2026/2027')
            ->value('id_tahun_ajaran');
        $tingkat = $owner->table('tingkat')->where('nama_tingkat', 'X')->value('id_tingkat');
        $jurusan = $owner->table('jurusan')->where('kode_jurusan', 'MIA')->value('id_jurusan');
        $owner->beginTransaction();

        try {
            $owner->table('kelas')->insert([
                'id_tahun_ajaran' => $tahun,
                'id_tingkat' => $tingkat,
                'id_jurusan' => $jurusan,
                'nomor_paralel' => 98,
                'nama_kelas' => 'X MIA 98',
                'kapasitas' => 32,
                'is_aktif' => true,
            ]);

            $kelas = $owner->table('kelas')
                ->where('id_tahun_ajaran', $tahun)
                ->where('nomor_paralel', 98)
                ->first(['id_kelas', 'nama_kelas']);
            $this->assertSame('X MIA 98', $kelas->nama_kelas);

            $owner->table('kelas')
                ->where('id_kelas', $kelas->id_kelas)
                ->update(['nama_kelas' => 'X MIA 97', 'nomor_paralel' => 97]);
            $renamed = $owner->table('kelas')->where('id_kelas', $kelas->id_kelas)
                ->first(['nama_kelas']);
            $this->assertSame('X MIA 97', $renamed->nama_kelas);

            try {
                $owner->table('kelas')->insert([
                    'id_tahun_ajaran' => $tahun,
                    'id_tingkat' => $tingkat,
                    'id_jurusan' => $jurusan,
                    'nomor_paralel' => 97,
                    'nama_kelas' => 'X MIA 97',
                    'kapasitas' => 32,
                    'is_aktif' => true,
                ]);
                $this->fail('PostgreSQL accepted a duplicate structured class identity.');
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

    public function test_print_label_permission_is_removed_from_the_permission_catalog(): void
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
        $this->assertFalse((bool) $owner->selectOne(
            "SELECT EXISTS (SELECT 1 FROM public.hak_akses WHERE kode = 'kelas.nama_cetak.kelola') AS exists"
        )->exists);
        $this->assertFalse((bool) $owner->selectOne(
            "SELECT EXISTS (
                SELECT 1 FROM information_schema.columns
                WHERE table_schema = 'public' AND table_name = 'kelas' AND column_name = 'nama_cetak'
            ) AS exists"
        )->exists);

        DB::purge('pgsql_owner');
    }
}
