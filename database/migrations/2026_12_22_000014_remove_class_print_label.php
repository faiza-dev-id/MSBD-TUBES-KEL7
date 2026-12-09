<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $migrationConnection = DB::connection();
        $connection = $migrationConnection;
        $schema = Schema::connection($migrationConnection->getName());

        if ($migrationConnection->getDriverName() === 'pgsql') {
            $connection = DB::connection('pgsql_maintenance');
            if ($connection->getDatabaseName() !== $migrationConnection->getDatabaseName()) {
                throw new RuntimeException('Koneksi maintenance harus menunjuk ke database migrasi yang sama.');
            }
            $schema = Schema::connection('pgsql_maintenance');

            $this->replaceRoutineText(
                $connection,
                'public.fn_kelas_sinkron_identitas()',
                "/\n    IF TG_OP = 'INSERT' THEN.*?\n    END IF;\n\n(?=    RETURN NEW;)/s",
                "\n",
            );
            $connection->unprepared(<<<'SQL'
                DROP TRIGGER IF EXISTS trg_kelas_sinkron_identitas ON public.kelas;
                CREATE TRIGGER trg_kelas_sinkron_identitas
                    BEFORE INSERT OR UPDATE OF nama_kelas, id_tingkat, id_jurusan, nomor_paralel
                    ON public.kelas
                    FOR EACH ROW
                    EXECUTE FUNCTION public.fn_kelas_sinkron_identitas();
                SQL);
            $this->replaceRoutineText(
                $connection,
                'public.fn_konten_kanonik_rapor(bigint)',
                '/COALESCE\(r\.nama_kelas_snapshot, k\.nama_cetak, k\.nama_kelas\)/',
                'COALESCE(r.nama_kelas_snapshot, k.nama_kelas)',
            );
            $this->replaceRoutineText(
                $connection,
                'public.sp_finalisasi_rapor(bigint,bigint,bigint)',
                '/SELECT COALESCE\(nama_cetak, nama_kelas\) INTO v_nama_kelas/',
                'SELECT nama_kelas INTO v_nama_kelas',
            );
            $connection->unprepared(<<<'SQL'
                REVOKE SELECT (nama_cetak), UPDATE (nama_cetak)
                    ON TABLE public.kelas
                    FROM PUBLIC, role_tu, role_pks_kurikulum;
                SQL);

            $routineReference = $connection->selectOne(<<<'SQL'
                SELECT EXISTS (
                    SELECT 1
                    FROM pg_proc AS p
                    JOIN pg_namespace AS n ON n.oid = p.pronamespace
                    WHERE n.nspname = 'public'
                      AND p.prokind IN ('f', 'p')
                      AND pg_get_functiondef(p.oid) ILIKE '%nama_cetak%'
                ) AS exists
                SQL);
            $viewReference = $connection->selectOne(<<<'SQL'
                SELECT EXISTS (
                    SELECT 1
                    FROM pg_views
                    WHERE schemaname = 'public'
                      AND definition ILIKE '%nama_cetak%'
                ) AS exists
                SQL);

            if ((bool) $routineReference->exists || (bool) $viewReference->exists) {
                throw new RuntimeException(
                    'Routine atau view masih bergantung pada nama_cetak; kolom tidak dihapus.'
                );
            }
        }

        if ($schema->hasColumn('kelas', 'nama_cetak')) {
            $schema->table('kelas', function ($table): void {
                $table->dropColumn('nama_cetak');
            });
        }

        if ($schema->hasTable('hak_akses') && $schema->hasTable('role_hak_akses')) {
            $permissionId = $connection->table('hak_akses')
                ->where('kode', 'kelas.nama_cetak.kelola')
                ->value('id_hak_akses');

            if ($permissionId !== null) {
                $connection->table('role_hak_akses')
                    ->where('id_hak_akses', $permissionId)
                    ->delete();
                $connection->table('hak_akses')
                    ->where('id_hak_akses', $permissionId)
                    ->delete();
            }

            if ($schema->hasTable('role')) {
                foreach ($connection->table('role')->pluck('id_role') as $roleId) {
                    Cache::forget('pengguna.role_permissions.'.$roleId);
                }
            }
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Label nama kelas khusus tidak dipulihkan otomatis; rollback memerlukan pemulihan backup yang sesuai.'
        );
    }

    private function replaceRoutineText(
        \Illuminate\Database\Connection $connection,
        string $signature,
        string $pattern,
        string $replacement,
    ): void
    {
        $definition = $connection->selectOne(
            'SELECT pg_get_functiondef(?::regprocedure) AS definition',
            [$signature],
        )?->definition;

        if (! is_string($definition)) {
            throw new RuntimeException("Routine {$signature} tidak ditemukan.");
        }

        $updated = preg_replace($pattern, $replacement, $definition, -1, $count);
        if (! is_string($updated) || $count !== 1) {
            throw new RuntimeException("Definisi {$signature} tidak sesuai dengan yang diharapkan.");
        }

        $connection->unprepared($updated);
    }
};
