<?php

namespace Tests\Integration;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PostgresRoutineExecutionHardeningTest extends TestCase
{
    private const ROLE_CONNECTIONS = [
        'role_admin' => 'pgsql_admin',
        'role_pks_kurikulum' => 'pgsql_pks_kurikulum',
        'role_pks_kesiswaan' => 'pgsql_pks_kesiswaan',
        'role_pks_sarpras' => 'pgsql_pks_sarpras',
        'role_guru_mapel' => 'pgsql_guru_mapel',
        'role_siswa' => 'pgsql_siswa',
        'role_tu' => 'pgsql_tu',
        'role_kepsek' => 'pgsql_kepsek',
        'role_wali_kelas' => 'pgsql_wali_kelas',
        'app_login' => 'pgsql_login',
    ];

    public function test_public_execute_allowlist_and_routine_denials_match_the_acl_matrix(): void
    {
        if (getenv('RUN_LIVE_PGSQL_HARDENING_TEST') !== '1') {
            $this->markTestSkipped('Set RUN_LIVE_PGSQL_HARDENING_TEST=1 to opt in to the PostgreSQL routine test.');
        }

        $databaseName = getenv('LIVE_PGSQL_DATABASE');
        if (! is_string($databaseName) || ! str_starts_with($databaseName, 'msbd_scratch_')) {
            throw new RuntimeException('LIVE_PGSQL_DATABASE must name an msbd_scratch_ database.');
        }

        foreach (array_keys(config('database.connections')) as $connectionName) {
            if (str_starts_with($connectionName, 'pgsql')) {
                config(['database.connections.'.$connectionName.'.database' => $databaseName]);
                DB::purge($connectionName);
            }
        }

        $owner = DB::connection('pgsql_owner');
        $this->assertSame($databaseName, $owner->selectOne('SELECT current_database() AS name')->name);

        $publicRoutines = $owner->select(
            <<<'SQL'
                SELECT p.proname
                FROM pg_proc AS p
                JOIN pg_namespace AS n ON n.oid = p.pronamespace
                CROSS JOIN LATERAL aclexplode(
                    COALESCE(p.proacl, acldefault('f', p.proowner))
                ) AS acl
                WHERE n.nspname = 'public'
                  AND acl.grantee = 0
                  AND acl.privilege_type = 'EXECUTE'
                ORDER BY p.proname
                SQL
        );

        $actualPublicRoutines = array_map(static fn (object $row): string => $row->proname, $publicRoutines);
        $expectedPublicRoutines = [
            'app_role_aktif',
            'app_user_id',
            'fn_guru_memiliki_jadwal',
            'fn_guru_memiliki_sesi',
            'fn_id_guru_pengguna',
            'fn_id_siswa_pengguna',
            'fn_kelas_perwalian_pengguna',
            'fn_siswa_memiliki_rapor',
            'fn_siswa_memiliki_sesi',
            'fn_verifikasi_dokumen',
            'fn_verifikasi_kartu',
            'fn_verifikasi_rapor',
            'fn_wali_memiliki_izin',
            'fn_wali_memiliki_rapor',
            'fn_wali_memiliki_sesi',
        ];
        $this->assertSame($expectedPublicRoutines, $actualPublicRoutines);
        $batchProcedure = $owner->selectOne(
            <<<'SQL'
                SELECT p.oid,
                       p.prosrc AS body
                FROM pg_proc AS p
                JOIN pg_namespace AS n ON n.oid = p.pronamespace
                WHERE n.nspname = 'public'
                  AND p.prokind = 'p'
                  AND p.oid = to_regprocedure(
                      'public.sp_validasi_dan_sahkan_batch_rapor(bigint[],bigint,bigint)'
                  )::oid
                SQL
        );
        $this->assertNull(
            $batchProcedure,
            'Batch transaction control belongs to RaporLifecycleService; the deprecated procedure must remain absent.'
        );
        $this->assertNotContains('sp_validasi_dan_sahkan_batch_rapor', $actualPublicRoutines);
        $this->assertTrue($owner->selectOne(
            "SELECT to_regprocedure('public.fn_predikat_nilai(numeric)') IS NULL AS absent"
        )->absent);
        $this->assertTrue($owner->selectOne(
            "SELECT has_function_privilege('app_owner', 'public.fn_rekap_kehadiran(bigint,date,date)', 'EXECUTE') AS allowed"
        )->allowed);
        $owner->statement('REFRESH MATERIALIZED VIEW public.mv_rekap_kehadiran_harian');

        $routines = $owner->select(
            <<<'SQL'
                SELECT p.oid,
                       p.proname,
                       p.prokind,
                       COALESCE(
                           (
                               SELECT string_agg(
                                   'NULL::' || format_type(argument_type.oid, NULL),
                                   ', ' ORDER BY argument_type.ordinality
                               )
                               FROM unnest(p.proargtypes) WITH ORDINALITY
                                   AS argument_type(oid, ordinality)
                           ),
                           ''
                       ) AS null_arguments
                FROM pg_proc AS p
                JOIN pg_namespace AS n ON n.oid = p.pronamespace
                WHERE n.nspname = 'public'
                  AND (
                    left(p.proname, 3) = 'sp_'
                    OR p.proname IN (
                        'fn_konten_kanonik_rapor',
                        'fn_rekap_kehadiran',
                        'fn_path_dokumen',
                        'fn_path_foto_kartu_siswa',
                        'fn_deskripsi_capaian'
                    )
                  )
                ORDER BY p.proname, p.oid
                SQL
        );

        $deniedPairs = 0;
        $matrixLines = [];
        foreach (self::ROLE_CONNECTIONS as $role => $connectionName) {
            $connection = DB::connection($connectionName);
            $currentRole = $connection->selectOne('SELECT current_user AS name')->name;
            if ($currentRole !== $role) {
                $connection->statement('SET ROLE '.$role);
            }
            $this->assertSame($role, $connection->selectOne('SELECT current_user AS name')->name);

            try {
                foreach ($routines as $routine) {
                    $hasPrivilege = (bool) $owner->selectOne(
                        'SELECT has_function_privilege(?, ?, ?)',
                        [$role, $routine->oid, 'EXECUTE']
                    )->has_function_privilege;

                    if ($hasPrivilege) {
                        $matrixLines[$routine->proname][] = $role;

                        continue;
                    }

                    $deniedPairs++;
                    $routineName = '"'.str_replace('"', '""', $routine->proname).'"';
                    $call = $routine->prokind === 'p'
                        ? "CALL public.{$routineName}({$routine->null_arguments})"
                        : "SELECT public.{$routineName}({$routine->null_arguments})";

                    try {
                        $connection->statement($call);
                        $this->fail("{$role} unexpectedly executed {$call}.");
                    } catch (QueryException $exception) {
                        $this->assertSame(
                            '42501',
                            (string) ($exception->errorInfo[0] ?? $exception->getCode()),
                            "{$role} must be denied EXECUTE on {$routine->proname}."
                        );
                    }
                }
            } finally {
                if ($currentRole !== $role) {
                    $connection->statement('RESET ROLE');
                }
            }
        }

        $kepsekProcedureGrants = array_keys(array_filter(
            $matrixLines,
            static fn (array $roles, string $routine): bool => str_starts_with($routine, 'sp_')
                && in_array('role_kepsek', $roles, true),
            ARRAY_FILTER_USE_BOTH
        ));
        $this->assertSame(
            ['sp_sahkan_rapor', 'sp_simpan_hash_rapor'],
            $kepsekProcedureGrants,
            'Kepsek may execute only the report-approval and report-hash procedures.'
        );

        $this->assertGreaterThan(0, $deniedPairs);
        $evidence = [
            'DATABASE='.$databaseName,
            'ROUTINES_TESTED='.count($routines),
            'ROLE_CONNECTIONS_TESTED='.count(self::ROLE_CONNECTIONS),
            'UNAUTHORIZED_ROLE_ROUTINE_PAIRS_DENIED='.$deniedPairs,
            'KEPSEK_PROCEDURE_EXECUTE_ALLOWLIST='.implode(',', $kepsekProcedureGrants),
            'PUBLIC_EXECUTE_ALLOWLIST='.implode(',', $actualPublicRoutines),
        ];
        foreach ($matrixLines as $routine => $roles) {
            $evidence[] = $routine.'|'.implode(',', $roles);
        }

        $written = file_put_contents(
            base_path('docs/bukti/31-routine-execution-matrix-post-hardening.txt'),
            implode(PHP_EOL, $evidence).PHP_EOL
        );
        $this->assertNotFalse($written, 'Routine matrix evidence must be written to docs/bukti.');
    }

    public function test_student_cannot_read_another_students_report_or_document_path(): void
    {
        if (getenv('RUN_LIVE_PGSQL_HARDENING_TEST') !== '1') {
            $this->markTestSkipped('Set RUN_LIVE_PGSQL_HARDENING_TEST=1 to opt in to the PostgreSQL routine test.');
        }

        $databaseName = getenv('LIVE_PGSQL_DATABASE');
        if (! is_string($databaseName) || ! str_starts_with($databaseName, 'msbd_scratch_')) {
            throw new RuntimeException('LIVE_PGSQL_DATABASE must name an msbd_scratch_ database.');
        }

        foreach (array_keys(config('database.connections')) as $connectionName) {
            if (str_starts_with($connectionName, 'pgsql')) {
                config(['database.connections.'.$connectionName.'.database' => $databaseName]);
                DB::purge($connectionName);
            }
        }

        $owner = DB::connection('pgsql_owner');
        $student = DB::connection('pgsql_siswa');
        $this->assertSame($databaseName, $owner->selectOne('SELECT current_database() AS name')->name);
        $this->assertSame($databaseName, $student->selectOne('SELECT current_database() AS name')->name);
        $this->assertSame('role_siswa', $student->selectOne('SELECT current_user AS name')->name);

        $requestingStudent = $owner->selectOne(
            <<<'SQL'
                SELECT p.id_pengguna, s.id_siswa
                FROM public.pengguna AS p
                JOIN public.siswa AS s USING (id_pengguna)
                WHERE p.username = 'demo_siswa'
                SQL
        );
        $otherStudent = $owner->selectOne(
            <<<'SQL'
                SELECT p.id_pengguna, s.id_siswa
                FROM public.pengguna AS p
                JOIN public.siswa AS s USING (id_pengguna)
                WHERE p.username = 'demo_siswa_rapor'
                SQL
        );
        $otherReport = $owner->selectOne(
            <<<'SQL'
                SELECT r.id_rapor, r.status
                FROM public.rapor AS r
                JOIN public.keanggotaan_kelas AS kk USING (id_keanggotaan)
                WHERE kk.id_siswa = ?
                ORDER BY r.id_rapor
                LIMIT 1
                SQL,
            [$otherStudent->id_siswa]
        );

        $this->assertNotNull($otherReport);
        $this->assertSame('dirilis', $otherReport->status);

        $student->selectOne(
            "SELECT set_config('app.user_id', ?, false), set_config('app.username', ?, false), set_config('app.role', 'siswa', false)",
            [(string) $requestingStudent->id_pengguna, 'demo_siswa']
        );
        $otherReportContent = $student->selectOne(
            'SELECT public.fn_konten_kanonik_rapor(?) AS content',
            [$otherReport->id_rapor]
        );
        $otherAttendance = $student->selectOne(
            'SELECT * FROM public.fn_rekap_kehadiran(?, ?::date, ?::date)',
            [$otherStudent->id_siswa, '2026-01-01', '2027-12-31']
        );
        $otherPhotoPath = $student->selectOne(
            'SELECT public.fn_path_foto_kartu_siswa(?) AS path',
            [$otherStudent->id_siswa]
        );

        $this->assertNull($otherReportContent->content);
        $this->assertSame(0, (int) $otherAttendance->sakit);
        $this->assertSame(0, (int) $otherAttendance->izin);
        $this->assertSame(0, (int) $otherAttendance->alpa);
        $this->assertSame(0, (int) $otherAttendance->terlambat);
        $this->assertNull($otherPhotoPath->path);

        $student->selectOne(
            "SELECT set_config('app.user_id', ?, false), set_config('app.username', ?, false)",
            [(string) $otherStudent->id_pengguna, 'demo_siswa_rapor']
        );
        $ownReportContent = $student->selectOne(
            'SELECT public.fn_konten_kanonik_rapor(?) AS content',
            [$otherReport->id_rapor]
        );
        $this->assertNotNull($ownReportContent->content);

        try {
            $student->selectOne('SELECT public.fn_path_dokumen(?) AS path', ['stempel_path']);
            $this->fail('role_siswa must not execute fn_path_dokumen.');
        } catch (QueryException $exception) {
            $this->assertSame('42501', (string) ($exception->errorInfo[0] ?? $exception->getCode()));
        }
    }
}
