<?php

namespace Tests\Integration;

use App\Services\RaporLifecycleService;
use App\Services\TandaTanganService;
use Illuminate\Database\Connection;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Database\Events\TransactionCommitted;
use Illuminate\Database\Events\TransactionRolledBack;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class PostgresZzzRaporBatchTclTest extends TestCase
{
    public function test_batch_approval_uses_savepoints_and_cleans_failed_class_signatures(): void
    {
        if (getenv('RUN_LIVE_PGSQL_BATCH_TCL_TEST') !== '1') {
            $this->markTestSkipped('Set RUN_LIVE_PGSQL_BATCH_TCL_TEST=1 to opt in to the PostgreSQL batch TCL test.');
        }

        $databaseName = getenv('LIVE_PGSQL_DATABASE');
        if (! is_string($databaseName) || ! str_starts_with($databaseName, 'msbd_scratch_')) {
            throw new RuntimeException('LIVE_PGSQL_DATABASE must name an msbd_scratch_ database.');
        }

        $connectionConfig = ['database.default' => 'pgsql_owner'];
        foreach (array_keys(config('database.connections')) as $connectionName) {
            if (str_starts_with($connectionName, 'pgsql')) {
                $connectionConfig['database.connections.'.$connectionName.'.database'] = $databaseName;
                DB::purge($connectionName);
            }
        }
        config($connectionConfig);
        DB::setDefaultConnection('pgsql_owner');

        $owner = DB::connection('pgsql_owner');
        $maintenance = DB::connection('pgsql_maintenance');
        $this->assertSame($databaseName, $owner->selectOne('SELECT current_database() AS name')->name);

        $sourceClassId = (int) $owner->table('kelas')->where('nama_kelas', 'XII MIA 3')->value('id_kelas');
        $sourceClass = $owner->table('kelas')
            ->where('id_kelas', $sourceClassId)
            ->first(['id_tingkat', 'id_tahun_ajaran', 'id_jurusan']);
        $this->assertNotNull($sourceClass);

        $fixtureTag = bin2hex(random_bytes(5));
        $classNames = [
            'uji_tcl_'.$fixtureTag.'_1',
            'uji_tcl_'.$fixtureTag.'_2',
            'uji_tcl_'.$fixtureTag.'_3',
        ];
        foreach ($classNames as $className) {
            $maintenance->table('kelas')->insert([
                'id_tingkat' => $sourceClass->id_tingkat,
                'nama_kelas' => $className,
                'kapasitas' => 40,
                'is_aktif' => true,
                'id_tahun_ajaran' => $sourceClass->id_tahun_ajaran,
                'id_jurusan' => $sourceClass->id_jurusan,
            ]);
        }

        $classes = $owner->table('kelas')
            ->whereIn('nama_kelas', $classNames)
            ->orderBy('nama_kelas')
            ->get(['id_kelas', 'nama_kelas']);
        $this->assertCount(3, $classes);
        $classIds = $classes->pluck('id_kelas')->map(static fn ($id): int => (int) $id)->all();
        $classIdsByName = $classes->pluck('id_kelas', 'nama_kelas');

        $period = $owner->table('periode_penilaian as pp')
            ->join('semester as sm', 'sm.id_semester', '=', 'pp.id_semester')
            ->where('sm.is_aktif', true)
            ->where('pp.urutan', 3)
            ->first([
                'pp.id_periode_penilaian',
                'pp.status',
                'pp.tanggal_mulai_input',
                'pp.tanggal_akhir_input',
                'pp.tanggal_cutoff',
                'pp.id_semester',
            ]);
        $this->assertNotNull($period);
        $this->assertSame(0, $owner->table('rapor as r')
            ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'r.id_keanggotaan')
            ->whereIn('kk.id_kelas', $classIds)
            ->where('r.id_periode_penilaian', $period->id_periode_penilaian)
            ->count());

        $this->prepareTestClasses($maintenance, $sourceClassId, $classIds, (int) $period->id_semester);
        $originalEnvironment = app()->environment();
        app()->instance('env', 'local');
        Storage::fake('private');

        $today = (string) $maintenance->selectOne('SELECT CURRENT_DATE::text AS today')->today;
        $maintenance->table('periode_penilaian')
            ->where('id_periode_penilaian', $period->id_periode_penilaian)
            ->update([
                'status' => 'dibuka',
                'tanggal_mulai_input' => $today,
                'tanggal_akhir_input' => $today,
                'tanggal_cutoff' => $today,
            ]);

        $users = $owner->table('pengguna')
            ->whereIn('username', ['demo_tu', 'demo_kepsek'])
            ->pluck('id_pengguna', 'username');
        $this->assertCount(2, $users);

        try {
            $classWaliUsers = [];
            foreach ($classIds as $classId) {
                $wali = $maintenance->table('penugasan_wali_kelas as pw')
                    ->join('guru as g', 'g.id_guru', '=', 'pw.id_guru')
                    ->join('pengguna as p', 'p.id_pengguna', '=', 'g.id_pengguna')
                    ->where('pw.id_kelas', $classId)
                    ->where('pw.id_semester', (int) $period->id_semester)
                    ->first(['p.id_pengguna', 'p.username']);
                $this->assertNotNull($wali);
                $classWaliUsers[$classId] = $wali;
                app(TandaTanganService::class)->simpan(
                    (int) $wali->id_pengguna,
                    'gambar',
                    $this->sampleSignaturePng()
                );
            }
            app(TandaTanganService::class)->simpan(
                (int) $users['demo_kepsek'],
                'gambar',
                $this->sampleSignaturePng()
            );

            foreach ($classes as $class) {
                $exitCode = Artisan::call('demo:lengkapi-nilai', [
                    '--kelas' => $class->nama_kelas,
                    '--periode' => 3,
                ]);
                $this->assertSame(0, $exitCode, Artisan::output());
                DB::setDefaultConnection('pgsql_owner');
                $wali = $classWaliUsers[(int) $class->id_kelas];
                $this->setActor($maintenance, (int) $wali->id_pengguna, (string) $wali->username, 'wali_kelas');
                $maintenance->statement(
                    <<<'SQL'
                    UPDATE public.penilaian_kepribadian AS pk
                    SET predikat_sikap_spiritual = 'A',
                        deskripsi_sikap_spiritual = 'Menunjukkan sikap jujur dan santun.',
                        predikat_sikap_sosial = 'A',
                        deskripsi_sikap_sosial = 'Bekerja sama dengan baik bersama teman.'
                    FROM public.keanggotaan_kelas AS kk
                    WHERE kk.id_keanggotaan = pk.id_keanggotaan
                      AND kk.id_kelas = ?
                      AND kk.id_semester = ?
                      AND kk.status = 'aktif'
                      AND pk.id_periode_penilaian = ?
                    SQL,
                    [(int) $class->id_kelas, (int) $period->id_semester, (int) $period->id_periode_penilaian]
                );
            }

            $lifecycle = app(RaporLifecycleService::class);
            foreach ($classes as $class) {
                $wali = $classWaliUsers[(int) $class->id_kelas];
                $waliId = (int) $wali->id_pengguna;
                $waliName = (string) $wali->username;
                $this->setActor($owner, $waliId, $waliName, 'wali_kelas');
                $lifecycle->generate((int) $class->id_kelas, (int) $period->id_periode_penilaian, $waliId);
                $lifecycle->finalize((int) $class->id_kelas, (int) $period->id_periode_penilaian, $waliId);
                $this->setActor($owner, (int) $users['demo_tu'], 'demo_tu', 'tu');
                $lifecycle->submit((int) $class->id_kelas, (int) $period->id_periode_penilaian, (int) $users['demo_tu']);
            }

            $reportsByClass = [];
            foreach ($classIds as $classId) {
                $reportsByClass[$classId] = $owner->table('rapor as r')
                    ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'r.id_keanggotaan')
                    ->where('kk.id_kelas', $classId)
                    ->where('r.id_periode_penilaian', $period->id_periode_penilaian)
                    ->pluck('r.id_rapor')
                    ->map(static fn ($id): int => (int) $id)
                    ->all();
                $this->assertNotEmpty($reportsByClass[$classId]);
            }

            $failedClassId = (int) $classIdsByName[$classNames[1]];
            $failedReportId = $reportsByClass[$failedClassId][0];
            $owner->unprepared('DROP TRIGGER IF EXISTS tcl_test_reject_report_approval ON public.rapor');
            $owner->unprepared('DROP FUNCTION IF EXISTS public.tcl_test_reject_report_approval()');
            $owner->unprepared(<<<SQL
                CREATE FUNCTION public.tcl_test_reject_report_approval()
                RETURNS trigger
                LANGUAGE plpgsql
                AS \$function\$
                BEGIN
                    IF OLD.id_rapor = {$failedReportId} AND NEW.status = 'disahkan' THEN
                        RAISE EXCEPTION 'intentional TCL integration failure';
                    END IF;
                    RETURN NEW;
                END
                \$function\$;
                CREATE TRIGGER tcl_test_reject_report_approval
                    BEFORE UPDATE OF status ON public.rapor
                    FOR EACH ROW EXECUTE FUNCTION public.tcl_test_reject_report_approval();
                SQL);

            $filesBeforeApproval = Storage::disk('private')->allFiles();
            $controlLog = [];

            Event::listen(TransactionBeginning::class, function ($event) use (&$controlLog): void {
                if ($event->connectionName !== 'pgsql_owner') {
                    return;
                }

                $transactionLevel = $event->connection->transactionLevel();
                $controlLog[] = $transactionLevel === 1
                    ? 'BEGIN'
                    : $event->connection->getQueryGrammar()->compileSavepoint('trans'.$transactionLevel);
            });
            Event::listen(TransactionCommitted::class, function ($event) use (&$controlLog): void {
                if ($event->connectionName === 'pgsql_owner' && $event->connection->transactionLevel() === 0) {
                    $controlLog[] = 'COMMIT';
                }
            });
            Event::listen(TransactionRolledBack::class, function ($event) use (&$controlLog): void {
                if ($event->connectionName !== 'pgsql_owner') {
                    return;
                }

                $transactionLevel = $event->connection->transactionLevel();
                $controlLog[] = $transactionLevel === 0
                    ? 'ROLLBACK'
                    : $event->connection->getQueryGrammar()->compileSavepointRollBack('trans'.($transactionLevel + 1));
            });
            DB::listen(function ($event) use (&$controlLog): void {
                if (
                    $event->connectionName === 'pgsql_owner'
                    && preg_match('/^SET TRANSACTION ISOLATION LEVEL REPEATABLE READ$/i', trim($event->sql))
                ) {
                    $controlLog[] = 'SET TRANSACTION ISOLATION LEVEL REPEATABLE READ';
                }
            });

            $this->setActor($owner, (int) $users['demo_kepsek'], 'demo_kepsek', 'kepsek');
            $results = $lifecycle->approveBatch($classIds, (int) $period->id_periode_penilaian, (int) $users['demo_kepsek']);

            $expectedSuccess = array_map(
                static fn (int $classId): bool => $classId !== $failedClassId,
                $classIds
            );
            $this->assertSame($expectedSuccess, array_column($results, 'success'));
            foreach ($classIds as $classId) {
                $expectedStatus = $classId === $failedClassId ? 'diajukan' : 'disahkan';
                $actualStatuses = $owner->table('rapor')
                    ->whereIn('id_rapor', $reportsByClass[$classId])
                    ->pluck('status')
                    ->unique()
                    ->values()
                    ->all();
                $this->assertSame([$expectedStatus], $actualStatuses);
            }

            $failedCopies = $owner->table('tanda_tangan_dokumen')
                ->where('jenis_dokumen', 'rapor')
                ->whereIn('id_dokumen', $reportsByClass[$failedClassId])
                ->where('peran', 'kepsek')
                ->where('status', 'berlaku')
                ->count();
            $this->assertSame(0, $failedCopies);

            $signedCopies = $owner->table('tanda_tangan_dokumen')
                ->where('jenis_dokumen', 'rapor')
                ->whereIn('id_dokumen', array_merge(
                    $reportsByClass[(int) $classIdsByName[$classNames[0]]],
                    $reportsByClass[(int) $classIdsByName[$classNames[2]]]
                ))
                ->where('peran', 'kepsek')
                ->where('status', 'berlaku')
                ->pluck('path_berkas_salinan')
                ->all();
            $this->assertNotEmpty($signedCopies);
            foreach ($signedCopies as $path) {
                $this->assertTrue(Storage::disk('private')->exists($path));
            }
            $this->assertEqualsCanonicalizing(
                array_merge($filesBeforeApproval, $signedCopies),
                Storage::disk('private')->allFiles()
            );

            $this->assertContains('BEGIN', $controlLog);
            $this->assertContains('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ', $controlLog);
            $this->assertContains('SAVEPOINT trans2', $controlLog);
            $this->assertContains('ROLLBACK TO SAVEPOINT trans2', $controlLog);
            $this->assertContains('COMMIT', $controlLog);
            $partialControlLog = $controlLog;

            $owner->unprepared('DROP TRIGGER IF EXISTS tcl_test_reject_report_approval ON public.rapor');
            $owner->unprepared('DROP FUNCTION IF EXISTS public.tcl_test_reject_report_approval()');
            $owner->unprepared(<<<SQL
                CREATE FUNCTION public.tcl_test_fatal_report_approval()
                RETURNS trigger
                LANGUAGE plpgsql
                AS \$function\$
                BEGIN
                    IF NEW.id_rapor = {$failedReportId} AND NEW.status = 'disahkan' THEN
                        RAISE EXCEPTION 'intentional fatal TCL integration failure';
                    END IF;
                    RETURN NEW;
                END
                \$function\$;
                CREATE CONSTRAINT TRIGGER tcl_test_fatal_report_approval
                    AFTER UPDATE ON public.rapor
                    DEFERRABLE INITIALLY DEFERRED
                    FOR EACH ROW EXECUTE FUNCTION public.tcl_test_fatal_report_approval();
                SQL);

            $fatalFilesBefore = Storage::disk('private')->allFiles();
            $controlLog = [];
            $fatalException = null;
            try {
                $lifecycle->approveBatch(
                    [$failedClassId],
                    (int) $period->id_periode_penilaian,
                    (int) $users['demo_kepsek']
                );
            } catch (\Throwable $exception) {
                $fatalException = $exception;
            }

            $this->assertNotNull($fatalException, 'A deferred fatal error must abort the complete batch transaction.');
            $this->assertStringContainsString('intentional fatal TCL integration failure', $fatalException->getMessage());
            $this->assertContains('BEGIN', $controlLog);
            $this->assertContains('SAVEPOINT trans2', $controlLog);
            $this->assertNotContains('COMMIT', $controlLog);
            $this->assertSame(0, $owner->transactionLevel());
            $this->assertFalse($owner->getPdo()->inTransaction(), 'PostgreSQL must end the failed COMMIT transaction.');
            $this->assertSame(
                ['diajukan'],
                $owner->table('rapor')
                    ->whereIn('id_rapor', $reportsByClass[$failedClassId])
                    ->pluck('status')
                    ->unique()
                    ->values()
                    ->all()
            );
            $this->assertSame(0, $owner->table('tanda_tangan_dokumen')
                ->where('jenis_dokumen', 'rapor')
                ->whereIn('id_dokumen', $reportsByClass[$failedClassId])
                ->where('peran', 'kepsek')
                ->where('status', 'berlaku')
                ->count());
            $this->assertEqualsCanonicalizing($fatalFilesBefore, Storage::disk('private')->allFiles());
            $fatalControlLog = $controlLog;

            $owner->unprepared('DROP TRIGGER IF EXISTS tcl_test_fatal_report_approval ON public.rapor');
            $owner->unprepared('DROP FUNCTION IF EXISTS public.tcl_test_fatal_report_approval()');
            $owner->unprepared('CREATE SEQUENCE public.tcl_test_retry_attempt_seq START WITH 1');
            $owner->unprepared(<<<SQL
                CREATE FUNCTION public.tcl_test_retry_report_approval()
                RETURNS trigger
                LANGUAGE plpgsql
                AS \$function\$
                DECLARE
                    attempt integer;
                BEGIN
                    IF NEW.id_rapor = {$failedReportId} AND NEW.status = 'disahkan' THEN
                        attempt := nextval('public.tcl_test_retry_attempt_seq');
                        IF attempt = 1 THEN
                            RAISE EXCEPTION 'intentional serialization retry'
                                USING ERRCODE = '40001';
                        ELSIF attempt = 2 THEN
                            RAISE EXCEPTION 'intentional deadlock retry'
                                USING ERRCODE = '40P01';
                        END IF;
                    END IF;
                    RETURN NEW;
                END
                \$function\$;
                CREATE TRIGGER tcl_test_retry_report_approval
                    BEFORE UPDATE OF status ON public.rapor
                    FOR EACH ROW EXECUTE FUNCTION public.tcl_test_retry_report_approval();
                SQL);

            $controlLog = [];
            $retryResults = $lifecycle->approveBatch(
                [$failedClassId],
                (int) $period->id_periode_penilaian,
                (int) $users['demo_kepsek']
            );
            $retrySequenceValue = (int) $owner->selectOne(
                'SELECT last_value FROM public.tcl_test_retry_attempt_seq'
            )->last_value;
            $retrySignatures = $owner->table('tanda_tangan_dokumen')
                ->where('jenis_dokumen', 'rapor')
                ->whereIn('id_dokumen', $reportsByClass[$failedClassId])
                ->where('peran', 'kepsek')
                ->where('status', 'berlaku')
                ->pluck('path_berkas_salinan')
                ->all();

            $this->assertSame([true], array_column($retryResults, 'success'));
            $this->assertSame(3, $retrySequenceValue, 'Serialization and deadlock conflicts should each trigger one retry.');
            $this->assertSame(3, count(array_filter($controlLog, static fn (string $statement): bool => $statement === 'BEGIN')));
            $this->assertSame(2, count(array_filter($controlLog, static fn (string $statement): bool => $statement === 'ROLLBACK')));
            $this->assertSame(1, count(array_filter($controlLog, static fn (string $statement): bool => $statement === 'COMMIT')));
            $this->assertSame(
                ['disahkan'],
                $owner->table('rapor')
                    ->whereIn('id_rapor', $reportsByClass[$failedClassId])
                    ->pluck('status')
                    ->unique()
                    ->values()
                    ->all()
            );
            $this->assertCount(1, $retrySignatures);
            $this->assertTrue(Storage::disk('private')->exists($retrySignatures[0]));
            $this->assertEqualsCanonicalizing(
                array_merge($fatalFilesBefore, $retrySignatures),
                Storage::disk('private')->allFiles()
            );

            $evidence = [
                'DATABASE='.$databaseName,
                'PARTIAL_CLASS_RESULTS='.json_encode($results, JSON_THROW_ON_ERROR),
                'FAILED_CLASS_STATUS_AFTER_PARTIAL=diajukan',
                'SIGNED_SUCCESSFUL_REPORTS='.count($signedCopies),
                'FAILED_CLASS_ORPHAN_SIGNATURES='.$failedCopies,
                'PARTIAL_SQL_TRANSACTION_LOG:',
                ...$partialControlLog,
                'FATAL_ROLLBACK_EXCEPTION='.$fatalException->getMessage(),
                'FATAL_CLASS_STATUS_AFTER_ROLLBACK=diajukan',
                'FATAL_ORPHAN_SIGNATURES=0',
                'FATAL_SQL_TRANSACTION_LOG:',
                ...$fatalControlLog,
                'RETRY_SEQUENCE_ATTEMPTS='.$retrySequenceValue,
                'RETRY_CLASS_STATUS=disahkan',
                'RETRY_SIGNATURES='.count($retrySignatures),
                'RETRY_SQL_TRANSACTION_LOG:',
                ...$controlLog,
            ];
            $this->assertNotFalse(file_put_contents(
                base_path('docs/bukti/tcl_aplikasi.txt'),
                implode(PHP_EOL, $evidence).PHP_EOL
            ));
        } finally {
            $owner->unprepared('DROP TRIGGER IF EXISTS tcl_test_reject_report_approval ON public.rapor');
            $owner->unprepared('DROP FUNCTION IF EXISTS public.tcl_test_reject_report_approval()');
            $owner->unprepared('DROP TRIGGER IF EXISTS tcl_test_fatal_report_approval ON public.rapor');
            $owner->unprepared('DROP FUNCTION IF EXISTS public.tcl_test_fatal_report_approval()');
            $owner->unprepared('DROP TRIGGER IF EXISTS tcl_test_retry_report_approval ON public.rapor');
            $owner->unprepared('DROP FUNCTION IF EXISTS public.tcl_test_retry_report_approval()');
            $owner->unprepared('DROP SEQUENCE IF EXISTS public.tcl_test_retry_attempt_seq');
            $maintenance->table('periode_penilaian')
                ->where('id_periode_penilaian', $period->id_periode_penilaian)
                ->update([
                    'status' => $period->status,
                    'tanggal_mulai_input' => $period->tanggal_mulai_input,
                    'tanggal_akhir_input' => $period->tanggal_akhir_input,
                    'tanggal_cutoff' => $period->tanggal_cutoff,
                ]);
            app()->instance('env', $originalEnvironment);
            DB::setDefaultConnection('pgsql_owner');
        }
    }

    public function test_repeatable_read_conflict_is_reported_by_two_postgresql_connections(): void
    {
        if (getenv('RUN_LIVE_PGSQL_BATCH_TCL_TEST') !== '1') {
            $this->markTestSkipped('Set RUN_LIVE_PGSQL_BATCH_TCL_TEST=1 to opt in to the PostgreSQL batch TCL test.');
        }

        $databaseName = getenv('LIVE_PGSQL_DATABASE');
        if (! is_string($databaseName) || ! str_starts_with($databaseName, 'msbd_scratch_')) {
            throw new RuntimeException('LIVE_PGSQL_DATABASE must name an msbd_scratch_ database.');
        }

        foreach (['pgsql_owner', 'pgsql_maintenance'] as $connectionName) {
            config(['database.connections.'.$connectionName.'.database' => $databaseName]);
            DB::purge($connectionName);
        }

        $first = DB::connection('pgsql_owner');
        $second = DB::connection('pgsql_maintenance');
        $this->assertSame($databaseName, $first->selectOne('SELECT current_database() AS name')->name);
        $this->assertSame($databaseName, $second->selectOne('SELECT current_database() AS name')->name);
        $tableName = 'tcl_serialization_probe';
        $first->unprepared("DROP TABLE IF EXISTS public.{$tableName}");
        $first->unprepared("CREATE TABLE public.{$tableName} (id integer PRIMARY KEY, value integer NOT NULL)");
        $first->table($tableName)->insert(['id' => 1, 'value' => 0]);

        $first->beginTransaction();
        $second->beginTransaction();
        try {
            $first->statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            $second->statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            $this->assertSame(0, (int) $first->table($tableName)->where('id', 1)->value('value'));
            $this->assertSame(0, (int) $second->table($tableName)->where('id', 1)->value('value'));

            $first->table($tableName)->where('id', 1)->update(['value' => 1]);
            $first->commit();

            try {
                $second->table($tableName)->where('id', 1)->update(['value' => 2]);
                $this->fail('A stale REPEATABLE READ transaction should fail with a serialization error.');
            } catch (QueryException $exception) {
                $this->assertSame('40001', (string) ($exception->errorInfo[0] ?? $exception->getCode()));
            }
            $second->rollBack();
            $this->assertSame(1, (int) $first->table($tableName)->where('id', 1)->value('value'));
        } finally {
            if ($first->transactionLevel() > 0) {
                $first->rollBack();
            }
            if ($second->transactionLevel() > 0) {
                $second->rollBack();
            }
            $first->unprepared("DROP TABLE IF EXISTS public.{$tableName}");
        }
    }

    private function prepareTestClasses(Connection $owner, int $sourceClassId, array $targetClassIds, int $semesterId): void
    {
        $sourceStudent = $owner->table('siswa as s')
            ->join('pengguna as p', 'p.id_pengguna', '=', 's.id_pengguna')
            ->where('p.username', 'demo_siswa_rapor')
            ->first(['s.id_status_siswa', 's.id_agama', 's.id_sekolah_asal']);
        $sourceUser = $owner->table('pengguna')->where('username', 'demo_siswa_rapor')->first();
        $this->assertNotNull($sourceStudent);
        $this->assertNotNull($sourceUser);

        foreach ($targetClassIds as $targetClassId) {
            $this->assertSame(0, $owner->table('keanggotaan_kelas')
                ->where('id_kelas', $targetClassId)
                ->where('id_semester', $semesterId)
                ->count());

            $suffix = bin2hex(random_bytes(5));
            $newUserId = (int) $owner->table('pengguna')->insertGetId([
                'id_role' => $sourceUser->id_role,
                'username' => 'uji_tcl_siswa_'.$suffix,
                'password_hash' => $sourceUser->password_hash,
                'is_aktif' => true,
            ], 'id_pengguna');
            foreach ($owner->table('pengguna_role')->where('id_pengguna', $sourceUser->id_pengguna)->get() as $role) {
                $owner->table('pengguna_role')->insertOrIgnore([
                    'id_pengguna' => $newUserId,
                    'id_role' => $role->id_role,
                    'sumber' => $role->sumber,
                ]);
            }

            $studentId = (int) $owner->table('siswa')->insertGetId([
                'id_pengguna' => $newUserId,
                'id_status_siswa' => $sourceStudent->id_status_siswa,
                'id_agama' => $sourceStudent->id_agama,
                'id_sekolah_asal' => $sourceStudent->id_sekolah_asal,
                'nis' => 'UJI-TCL-'.$suffix,
                'nisn' => '9'.str_pad((string) random_int(0, 99999999999), 11, '0', STR_PAD_LEFT),
                'nama_lengkap' => 'Siswa Fiktif Uji TCL',
                'jenis_kelamin' => 'L',
                'tanggal_masuk' => '2026-07-13',
            ], 'id_siswa');
            $owner->table('keanggotaan_kelas')->insert([
                'id_siswa' => $studentId,
                'id_kelas' => $targetClassId,
                'id_semester' => $semesterId,
                'status' => 'aktif',
            ]);

            $owner->statement(
                <<<'SQL'
                    INSERT INTO public.kelas_mapel (id_kelas, id_mata_pelajaran)
                    SELECT ?, source.id_mata_pelajaran
                    FROM public.kelas_mapel AS source
                    WHERE source.id_kelas = ?
                    ON CONFLICT DO NOTHING
                    SQL,
                [$targetClassId, $sourceClassId]
            );
            $owner->statement(
                <<<'SQL'
                    INSERT INTO public.penugasan_mengajar (
                        id_guru, id_rumpun, id_mata_pelajaran, id_kelas, id_semester, jam_per_minggu
                    )
                    SELECT source.id_guru, source.id_rumpun, source.id_mata_pelajaran,
                           ?, source.id_semester, source.jam_per_minggu
                    FROM public.penugasan_mengajar AS source
                    WHERE source.id_kelas = ?
                      AND source.id_semester = ?
                      AND NOT EXISTS (
                          SELECT 1
                          FROM public.penugasan_mengajar AS target
                          WHERE target.id_guru = source.id_guru
                            AND target.id_mata_pelajaran = source.id_mata_pelajaran
                            AND target.id_kelas = ?
                            AND target.id_semester = source.id_semester
                      )
                    SQL,
                [$targetClassId, $sourceClassId, $semesterId, $targetClassId]
            );

            $teacherId = (int) $owner->table('guru as g')
                ->where('g.is_aktif', true)
                ->whereNotExists(function ($query) use ($semesterId): void {
                    $query->selectRaw('1')
                        ->from('penugasan_wali_kelas as assigned')
                        ->whereColumn('assigned.id_guru', 'g.id_guru')
                        ->where('assigned.id_semester', $semesterId);
                })
                ->orderBy('g.id_guru')
                ->value('g.id_guru');
            $this->assertGreaterThan(0, $teacherId, 'A free active teacher is needed for each test class.');
            $owner->table('penugasan_wali_kelas')->insert([
                'id_kelas' => $targetClassId,
                'id_guru' => $teacherId,
                'id_semester' => $semesterId,
            ]);
        }
    }

    private function setActor(Connection $connection, int $userId, string $username, string $role): void
    {
        $connection->selectOne(
            "SELECT set_config('app.user_id', ?, false), set_config('app.username', ?, false), set_config('app.role', ?, false)",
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
