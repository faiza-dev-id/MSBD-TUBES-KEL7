<?php

namespace Tests\Integration;

use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PostgresAcademicYearCleanupTest extends TestCase
{
    public function test_cleanup_removes_only_empty_future_classes_and_unreferenced_year(): void
    {
        if (getenv('RUN_LIVE_PGSQL_YEARFLOW_TEST') !== '1') {
            $this->markTestSkipped('Set RUN_LIVE_PGSQL_YEARFLOW_TEST=1 to opt in to the PostgreSQL year-flow test.');
        }

        $databaseName = getenv('LIVE_PGSQL_DATABASE');
        if (! is_string($databaseName) || ! str_starts_with($databaseName, 'msbd_scratch_')) {
            throw new RuntimeException('LIVE_PGSQL_DATABASE must name an msbd_scratch_ database.');
        }

        config([
            'database.connections.pgsql_owner.database' => $databaseName,
            'database.connections.pgsql_maintenance.database' => $databaseName,
        ]);
        DB::purge('pgsql_owner');
        DB::purge('pgsql_maintenance');

        $owner = DB::connection('pgsql_owner');
        $identity = $owner->selectOne('SELECT current_user AS username, current_database() AS database_name');

        $this->assertSame($databaseName, $identity->database_name);
        $this->assertSame('app_owner', $identity->username);

        $plannedYear = $owner->table('tahun_ajaran')
            ->where('nama_tahun_ajaran', '2027/2028')
            ->first(['id_tahun_ajaran', 'is_aktif']);
        $this->assertNotNull($plannedYear, 'The planned academic year must be retained.');
        $this->assertFalse((bool) $plannedYear->is_aktif);
        $this->assertSame(
            0,
            $owner->table('kelas')->where('id_tahun_ajaran', $plannedYear->id_tahun_ajaran)->count()
        );
        $this->assertSame(
            ['Ganjil', 'Genap'],
            $owner->table('semester')
                ->where('id_tahun_ajaran', $plannedYear->id_tahun_ajaran)
                ->orderBy('tanggal_mulai')
                ->pluck('nama_semester')
                ->all()
        );
        $this->assertSame(
            0,
            $owner->table('tahun_ajaran')->where('nama_tahun_ajaran', '2028/2029')->count()
        );
    }
}
