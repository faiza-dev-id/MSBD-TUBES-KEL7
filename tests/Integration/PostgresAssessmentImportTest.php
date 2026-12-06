<?php

namespace Tests\Integration;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class PostgresAssessmentImportTest extends TestCase
{
    public function test_admin_master_import_runs_through_the_postgresql_procedure_and_rolls_back(): void
    {
        if (getenv('RUN_LIVE_PGSQL_ASSESSMENT_TEST') !== '1') {
            $this->markTestSkipped('Set RUN_LIVE_PGSQL_ASSESSMENT_TEST=1 to opt in to the live PostgreSQL assessment test.');
        }

        $databaseName = getenv('LIVE_PGSQL_DATABASE');

        if (! is_string($databaseName) || ! str_starts_with($databaseName, 'msbd_scratch_')) {
            throw new RuntimeException('LIVE_PGSQL_DATABASE must name an msbd_scratch_ database.');
        }

        $ownerConfig = config('database.connections.pgsql_owner');
        $loginConfig = config('database.connections.pgsql_login');
        $loginConfig['database'] = $databaseName;

        config([
            'database.connections.pgsql_owner.database' => $databaseName,
            'database.connections.pgsql_assessment_test' => $loginConfig,
        ]);
        DB::purge('pgsql_owner');
        DB::purge('pgsql_assessment_test');

        $owner = DB::connection('pgsql_owner');
        $connection = DB::connection('pgsql_assessment_test');
        $identity = $connection->selectOne('SELECT current_user AS username, current_database() AS database_name');

        $this->assertSame('pgsql', $connection->getDriverName());
        $this->assertSame($databaseName, $identity->database_name);
        $this->assertFalse((bool) $connection->selectOne(
            'SELECT rolsuper FROM pg_catalog.pg_roles WHERE rolname = current_user'
        )->rolsuper);

        $userId = $owner->table('pengguna')->where('username', 'demo_admin')->value('id_pengguna');
        $rumpunId = $owner->table('rumpun_mapel')->value('id_rumpun');
        $grantState = $owner->selectOne(<<<'SQL'
            SELECT
                pg_catalog.pg_get_userbyid(table_row.relowner) AS student_table_owner,
                pg_catalog.has_table_privilege('app_owner', 'public.siswa', 'INSERT') AS owner_can_insert
            FROM pg_catalog.pg_class AS table_row
            JOIN pg_catalog.pg_namespace AS schema_row ON schema_row.oid = table_row.relnamespace
            WHERE schema_row.nspname = 'public'
              AND table_row.relname = 'siswa'
            SQL);
        $this->assertTrue(
            (bool) $grantState->owner_can_insert,
            "app_owner must be able to insert into siswa (table owner: {$grantState->student_table_owner}).",
        );
        $this->assertNotNull($userId, 'The scratch database must contain the fictional demo_admin account.');
        $this->assertNotNull($rumpunId, 'The scratch database must contain a reference subject group.');

        $nip = 'IT-IMPORT-'.Str::upper(Str::random(12));
        $nis = 'IT-IMPORT-'.Str::upper(Str::random(8));
        $nisn = (string) random_int(1000000000, 9999999999);
        $connection->beginTransaction();

        try {
            $connection->statement('SET LOCAL ROLE role_admin');
            $connection->selectOne(
                "SELECT set_config('app.user_id', ?, true), set_config('app.role', 'admin', true)",
                [(string) $userId],
            );

            $batchId = $connection->table('impor_batch')->insertGetId([
                'jenis' => 'data_guru',
                'id_pengunggah' => $userId,
                'role_saat_unggah' => 'admin',
                'nama_file' => 'data-guru-test.csv',
                'sha256' => hash('sha256', $nip),
                'total_baris' => 1,
                'baris_valid' => 1,
                'baris_gagal' => 0,
                'status' => 'pratinjau',
                'konteks' => '{}',
            ], 'id_impor_batch');

            $connection->table('impor_baris')->insert([
                'id_impor_batch' => $batchId,
                'nomor_baris' => 2,
                'data' => json_encode([
                    'nip' => $nip,
                    'nama_guru' => 'Guru Uji Impor',
                    'email' => 'guru-import@example.test',
                    'no_telepon' => '08123456789',
                    'id_rumpun' => $rumpunId,
                ], JSON_THROW_ON_ERROR),
                'status' => 'valid',
            ]);

            $connection->statement('CALL public.sp_terapkan_impor(?, false)', [$batchId]);

            $this->assertSame(
                'diterapkan',
                $connection->table('impor_batch')->where('id_impor_batch', $batchId)->value('status'),
            );

            $updateBatchId = $connection->table('impor_batch')->insertGetId([
                'jenis' => 'data_guru',
                'id_pengunggah' => $userId,
                'role_saat_unggah' => 'admin',
                'nama_file' => 'data-guru-update-test.csv',
                'sha256' => hash('sha256', $nip.'-update'),
                'total_baris' => 1,
                'baris_valid' => 1,
                'baris_gagal' => 0,
                'status' => 'pratinjau',
                'konteks' => '{}',
            ], 'id_impor_batch');
            $connection->table('impor_baris')->insert([
                'id_impor_batch' => $updateBatchId,
                'nomor_baris' => 2,
                'data' => json_encode([
                    'nip' => $nip,
                    'nama_guru' => 'Guru Uji Impor Diperbarui',
                    'email' => null,
                    'no_telepon' => null,
                    'id_rumpun' => $rumpunId,
                ], JSON_THROW_ON_ERROR),
                'status' => 'valid',
            ]);
            $connection->statement('CALL public.sp_terapkan_impor(?, false)', [$updateBatchId]);

            $updatedTeacher = $connection->table('guru')->where('nip', $nip)->first();
            $this->assertSame('Guru Uji Impor Diperbarui', $updatedTeacher->nama_guru);
            $this->assertSame('guru-import@example.test', $updatedTeacher->email);
            $this->assertSame('08123456789', $updatedTeacher->no_telepon);
            $this->assertSame(
                (int) $rumpunId,
                (int) $updatedTeacher->id_rumpun,
            );

            $studentBatchId = $connection->table('impor_batch')->insertGetId([
                'jenis' => 'data_siswa',
                'id_pengunggah' => $userId,
                'role_saat_unggah' => 'admin',
                'nama_file' => 'data-siswa-test.csv',
                'sha256' => hash('sha256', $nisn),
                'total_baris' => 1,
                'baris_valid' => 1,
                'baris_gagal' => 0,
                'status' => 'pratinjau',
                'konteks' => '{}',
            ], 'id_impor_batch');
            $connection->table('impor_baris')->insert([
                'id_impor_batch' => $studentBatchId,
                'nomor_baris' => 2,
                'data' => json_encode([
                    'id_siswa' => null,
                    'nis' => $nis,
                    'nisn' => $nisn,
                    'nik' => null,
                    'nama_lengkap' => 'Siswa Uji Impor',
                    'jenis_kelamin' => 'L',
                    'tempat_lahir' => 'Medan',
                    'tanggal_lahir' => '2008-05-01',
                    'email' => 'siswa-import@example.test',
                    'no_telepon' => '08123456789',
                    'tanggal_masuk' => '2025-07-01',
                    'id_agama' => null,
                    'id_status_siswa' => null,
                ], JSON_THROW_ON_ERROR),
                'status' => 'valid',
            ]);
            $connection->statement('CALL public.sp_terapkan_impor(?, false)', [$studentBatchId]);

            $studentId = $connection->table('siswa')->where('nis', $nis)->value('id_siswa');
            $this->assertNotNull($studentId);

            $studentUpdateBatchId = $connection->table('impor_batch')->insertGetId([
                'jenis' => 'data_siswa',
                'id_pengunggah' => $userId,
                'role_saat_unggah' => 'admin',
                'nama_file' => 'data-siswa-update-test.csv',
                'sha256' => hash('sha256', $nisn.'-update'),
                'total_baris' => 1,
                'baris_valid' => 1,
                'baris_gagal' => 0,
                'status' => 'pratinjau',
                'konteks' => '{}',
            ], 'id_impor_batch');
            $connection->table('impor_baris')->insert([
                'id_impor_batch' => $studentUpdateBatchId,
                'nomor_baris' => 2,
                'data' => json_encode([
                    'id_siswa' => (int) $studentId,
                    'nis' => $nis,
                    'nisn' => $nisn,
                    'nik' => null,
                    'nama_lengkap' => 'Siswa Uji Impor Diperbarui',
                    'jenis_kelamin' => null,
                    'tempat_lahir' => null,
                    'tanggal_lahir' => null,
                    'email' => null,
                    'no_telepon' => null,
                    'tanggal_masuk' => null,
                    'id_agama' => null,
                    'id_status_siswa' => null,
                ], JSON_THROW_ON_ERROR),
                'status' => 'valid',
            ]);
            $connection->statement('CALL public.sp_terapkan_impor(?, false)', [$studentUpdateBatchId]);

            $this->assertSame(
                'diterapkan',
                $connection->table('impor_batch')
                    ->where('id_impor_batch', $studentUpdateBatchId)
                    ->value('status'),
            );
            $this->assertSame(
                (int) $studentId,
                (int) $connection->table('siswa')->where('nis', $nis)->value('id_siswa'),
            );

            $partialNip = 'IT-IMPORT-ROLLBACK-'.Str::upper(Str::random(8));
            $invalidRumpunId = (int) $owner->table('rumpun_mapel')->max('id_rumpun') + 1000;
            $rollbackBatchId = $connection->table('impor_batch')->insertGetId([
                'jenis' => 'data_guru',
                'id_pengunggah' => $userId,
                'role_saat_unggah' => 'admin',
                'nama_file' => 'data-guru-rollback-test.csv',
                'sha256' => hash('sha256', $partialNip),
                'total_baris' => 2,
                'baris_valid' => 2,
                'baris_gagal' => 0,
                'status' => 'pratinjau',
                'konteks' => '{}',
            ], 'id_impor_batch');
            $connection->table('impor_baris')->insert([
                [
                    'id_impor_batch' => $rollbackBatchId,
                    'nomor_baris' => 2,
                    'data' => json_encode([
                        'nip' => $partialNip,
                        'nama_guru' => 'Guru Uji Rollback',
                        'email' => null,
                        'no_telepon' => null,
                        'id_rumpun' => $rumpunId,
                    ], JSON_THROW_ON_ERROR),
                    'status' => 'valid',
                ],
                [
                    'id_impor_batch' => $rollbackBatchId,
                    'nomor_baris' => 3,
                    'data' => json_encode([
                        'nip' => $partialNip.'-INVALID',
                        'nama_guru' => 'Guru Uji Rollback Gagal',
                        'email' => null,
                        'no_telepon' => null,
                        'id_rumpun' => $invalidRumpunId,
                    ], JSON_THROW_ON_ERROR),
                    'status' => 'valid',
                ],
            ]);

            $connection->statement('SAVEPOINT import_apply_failure');
            try {
                $connection->statement('CALL public.sp_terapkan_impor(?, false)', [$rollbackBatchId]);
                $this->fail('Import with an invalid second row must fail and roll back the first row.');
            } catch (QueryException $exception) {
                $this->assertStringContainsString('foreign key', strtolower($exception->getMessage()));
            }
            $connection->statement('ROLLBACK TO SAVEPOINT import_apply_failure');
            $connection->statement('RELEASE SAVEPOINT import_apply_failure');
            $this->assertFalse($owner->table('guru')->where('nip', $partialNip)->exists());
            $this->assertSame(
                'pratinjau',
                $connection->table('impor_batch')
                    ->where('id_impor_batch', $rollbackBatchId)
                    ->value('status'),
            );

            $forbiddenBatchId = $connection->table('impor_batch')->insertGetId([
                'jenis' => 'data_siswa',
                'id_pengunggah' => $userId,
                'role_saat_unggah' => 'admin',
                'nama_file' => 'data-siswa-unauthorized-test.csv',
                'sha256' => hash('sha256', $nisn.'-unauthorized'),
                'total_baris' => 1,
                'baris_valid' => 1,
                'baris_gagal' => 0,
                'status' => 'pratinjau',
                'konteks' => '{}',
            ], 'id_impor_batch');
            $connection->statement('SET LOCAL ROLE role_guru_mapel');
            $connection->selectOne(
                "SELECT set_config('app.role', 'guru_mapel', true)",
            );

            try {
                $connection->statement('CALL public.sp_terapkan_impor(?, false)', [$forbiddenBatchId]);
                $this->fail('A teacher role must not apply an administrator master-data import.');
            } catch (QueryException $exception) {
                $this->assertStringContainsString('Batch impor tidak ditemukan', $exception->getMessage());
            }
        } finally {
            if ($connection->transactionLevel() > 0) {
                $connection->rollBack();
            }
        }

        $this->assertFalse($owner->table('guru')->where('nip', $nip)->exists());
        $this->assertFalse($owner->table('siswa')->where('nis', $nis)->exists());
    }
}
