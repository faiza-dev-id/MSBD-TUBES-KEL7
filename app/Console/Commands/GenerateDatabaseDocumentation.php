<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class GenerateDatabaseDocumentation extends Command
{
    protected $signature = 'db:generate-docs {--connection=pgsql_maintenance}';

    protected $description = 'Generate access, ERD, and data-dictionary documents from a scratch PostgreSQL database';

    public function handle(): int
    {
        $connectionName = (string) $this->option('connection');
        if (! preg_match('/^pgsql_[a-z_]+$/', $connectionName)) {
            $this->error('Gunakan nama koneksi PostgreSQL yang valid.');

            return self::FAILURE;
        }

        $connection = DB::connection($connectionName);
        if ($connection->getDriverName() !== 'pgsql') {
            $this->error('Dokumentasi skema membutuhkan PostgreSQL.');

            return self::FAILURE;
        }

        $database = (string) $connection->getDatabaseName();
        if (! str_starts_with($database, 'msbd_scratch_')) {
            $this->error('Dokumentasi hanya boleh dihasilkan dari database msbd_scratch_*.');

            return self::FAILURE;
        }

        try {
            $tables = $connection->select(<<<'SQL'
                SELECT c.relname AS table_name,
                       obj_description(c.oid, 'pg_class') AS table_comment
                FROM pg_class AS c
                JOIN pg_namespace AS n ON n.oid = c.relnamespace
                WHERE n.nspname = 'public' AND c.relkind = 'r'
                ORDER BY c.relname
                SQL);
            $columns = $connection->select(<<<'SQL'
                SELECT tbl.relname AS table_name, att.attname AS column_name,
                       format_type(att.atttypid, att.atttypmod) AS data_type,
                       NOT att.attnotnull AS is_nullable,
                       pg_get_expr(def.adbin, def.adrelid) AS column_default,
                       col_description(tbl.oid, att.attnum) AS column_comment,
                       att.attnum AS ordinal_position
                FROM pg_class AS tbl
                JOIN pg_namespace AS ns ON ns.oid = tbl.relnamespace
                JOIN pg_attribute AS att ON att.attrelid = tbl.oid
                LEFT JOIN pg_attrdef AS def
                  ON def.adrelid = tbl.oid AND def.adnum = att.attnum
                WHERE ns.nspname = 'public'
                  AND tbl.relkind = 'r'
                  AND att.attnum > 0
                  AND NOT att.attisdropped
                ORDER BY tbl.relname, att.attnum
                SQL);
            $constraints = $connection->select(<<<'SQL'
                SELECT tbl.relname AS table_name, con.conname AS constraint_name,
                       con.contype AS constraint_type, pg_get_constraintdef(con.oid) AS definition
                FROM pg_constraint AS con
                JOIN pg_class AS tbl ON tbl.oid = con.conrelid
                JOIN pg_namespace AS ns ON ns.oid = tbl.relnamespace
                WHERE ns.nspname = 'public'
                ORDER BY tbl.relname, con.conname
                SQL);
            $foreignKeys = $connection->select(<<<'SQL'
                SELECT parent.relname AS parent_table, child.relname AS child_table,
                       con.conname AS constraint_name,
                       parent_att.attname AS parent_column,
                       child_att.attname AS child_column,
                       child_att.attnotnull AS child_not_null
                FROM pg_constraint AS con
                JOIN pg_class AS child ON child.oid = con.conrelid
                JOIN pg_class AS parent ON parent.oid = con.confrelid
                JOIN pg_namespace AS ns ON ns.oid = child.relnamespace
                CROSS JOIN LATERAL unnest(con.conkey) WITH ORDINALITY AS fk_child(attnum, ord)
                JOIN LATERAL unnest(con.confkey) WITH ORDINALITY AS fk_parent(attnum, ord)
                  ON fk_parent.ord = fk_child.ord
                JOIN pg_attribute AS child_att
                  ON child_att.attrelid = child.oid AND child_att.attnum = fk_child.attnum
                JOIN pg_attribute AS parent_att
                  ON parent_att.attrelid = parent.oid AND parent_att.attnum = fk_parent.attnum
                WHERE con.contype = 'f' AND ns.nspname = 'public'
                ORDER BY child.relname, con.conname, fk_child.ord
                SQL);
            $permissions = $connection->select(<<<'SQL'
                SELECT ro.nama_role, ha.modul, ha.kode, ha.nama
                FROM public.role AS ro
                LEFT JOIN public.role_hak_akses AS rha ON rha.id_role = ro.id_role
                LEFT JOIN public.hak_akses AS ha ON ha.id_hak_akses = rha.id_hak_akses
                ORDER BY ro.nama_role, ha.modul, ha.kode
                SQL);

            $columnsByTable = [];
            foreach ($columns as $column) {
                $columnsByTable[$column->table_name][] = $column;
            }
            $constraintsByTable = [];
            foreach ($constraints as $constraint) {
                $constraintsByTable[$constraint->table_name][] = $constraint;
            }

            $root = base_path('docs');
            $this->writeDocument(
                $root.'/MATRIKS_HAK_AKSES.md',
                $this->accessMatrix($database, $permissions),
            );
            $this->writeDocument(
                $root.'/ERD_V3.md',
                $this->erd($database, $tables, $columnsByTable, $foreignKeys),
            );
            $this->writeDocument(
                $root.'/KAMUS_DATA.md',
                $this->dataDictionary($database, $tables, $columnsByTable, $constraintsByTable),
            );

            $this->info(sprintf(
                'Dokumentasi dibuat dari %s: %d tabel, %d kolom, %d constraint, %d relasi FK.',
                $database,
                count($tables),
                count($columns),
                count($constraints),
                count($foreignKeys),
            ));

            return self::SUCCESS;
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }

    private function accessMatrix(string $database, array $permissions): string
    {
        $groups = [];
        foreach ($permissions as $permission) {
            $groups[$permission->nama_role][] = $permission;
        }

        $lines = [
            '# Matriks hak akses dari PostgreSQL',
            '',
            sprintf('**Sumber:** `%s`, tabel `role`, `hak_akses`, dan `role_hak_akses`; dibuat %s.', $database, now()->toIso8601String()),
            '',
            'Matriks ini merekam permission yang diberikan pada database. Pembatasan route dan kebijakan baris tetap ditegakkan oleh middleware, prosedur, GRANT, dan RLS.',
            '',
        ];

        foreach ($groups as $role => $rolePermissions) {
            $lines[] = '## '.ucfirst(str_replace('_', ' ', $role));
            $lines[] = '';
            $lines[] = '| Modul | Kode | Hak akses |';
            $lines[] = '|---|---|---|';
            $count = 0;
            foreach ($rolePermissions as $permission) {
                if ($permission->kode === null) {
                    continue;
                }
                $count++;
                $lines[] = sprintf(
                    '| %s | `%s` | %s |',
                    $this->markdownCell($permission->modul),
                    $this->markdownCell($permission->kode),
                    $this->markdownCell($permission->nama),
                );
            }
            if ($count === 0) {
                $lines[] = '| — | — | Belum ada hak akses yang ditetapkan. |';
            }
            $lines[] = '';
        }

        return implode(PHP_EOL, $lines);
    }

    private function erd(string $database, array $tables, array $columnsByTable, array $foreignKeys): string
    {
        $groups = [];
        foreach ($tables as $table) {
            $groups[$this->clusterFor($table->table_name)][] = $table->table_name;
        }

        $lines = [
            '# ERD V3',
            '',
            sprintf('**Sumber:** katalog PostgreSQL pada `%s`; dibuat %s.', $database, now()->toIso8601String()),
            '',
            'Diagram berikut dikelompokkan per area. Setiap entitas menampilkan kolom kunci; rincian lengkap tipe, default, komentar, dan constraint tersedia di [Kamus Data](./KAMUS_DATA.md).',
            '',
        ];

        foreach ($groups as $cluster => $tableNames) {
            $tableSet = array_fill_keys($tableNames, true);
            $lines[] = '## '.$cluster;
            $lines[] = '';
            $lines[] = '```mermaid';
            $lines[] = 'erDiagram';
            foreach ($tableNames as $tableName) {
                $keyColumns = [];
                foreach ($columnsByTable[$tableName] ?? [] as $column) {
                    if ($column->column_name === 'id_'.$tableName || str_starts_with($column->column_name, 'id_')) {
                        $keyColumns[] = $column;
                    }
                }
                $lines[] = '    '.$tableName.' {';
                foreach (array_slice($keyColumns, 0, 12) as $column) {
                    $keyType = $this->mermaidType($column->data_type);
                    $keyMarker = $column->column_name === 'id_'.$tableName ? ' PK' : '';
                    $lines[] = sprintf('        %s %s%s', $keyType, $column->column_name, $keyMarker);
                }
                $lines[] = '    }';
            }
            foreach ($foreignKeys as $foreignKey) {
                if (isset($tableSet[$foreignKey->parent_table], $tableSet[$foreignKey->child_table])) {
                    $cardinality = $foreignKey->child_not_null ? '||--o{' : 'o|--o{';
                    $lines[] = sprintf(
                        '    %s %s %s : "%s"',
                        $foreignKey->parent_table,
                        $cardinality,
                        $foreignKey->child_table,
                        $foreignKey->constraint_name,
                    );
                }
            }
            $lines[] = '```';
            $lines[] = '';
        }

        $crossCluster = [];
        foreach ($foreignKeys as $foreignKey) {
            $parentCluster = $this->clusterFor($foreignKey->parent_table);
            $childCluster = $this->clusterFor($foreignKey->child_table);
            if ($parentCluster !== $childCluster) {
                $crossCluster[] = sprintf(
                    '| `%s.%s` | `%s.%s` | `%s` |',
                    $foreignKey->parent_table,
                    $foreignKey->parent_column,
                    $foreignKey->child_table,
                    $foreignKey->child_column,
                    $foreignKey->constraint_name,
                );
            }
        }
        if ($crossCluster !== []) {
            $lines[] = '## Relasi lintas klaster';
            $lines[] = '';
            $lines[] = '| Parent | Child | Constraint |';
            $lines[] = '|---|---|---|';
            array_push($lines, ...array_values(array_unique($crossCluster)));
            $lines[] = '';
        }

        return implode(PHP_EOL, $lines);
    }

    private function dataDictionary(string $database, array $tables, array $columnsByTable, array $constraintsByTable): string
    {
        $lines = [
            '# Kamus data',
            '',
            sprintf('**Sumber:** `information_schema` dan katalog PostgreSQL pada `%s`; dibuat %s.', $database, now()->toIso8601String()),
            '',
        ];

        foreach ($tables as $table) {
            $lines[] = '## `'.$table->table_name.'`';
            $lines[] = '';
            if ($table->table_comment) {
                $lines[] = $this->markdownCell($table->table_comment);
                $lines[] = '';
            }
            $lines[] = '| Kolom | Tipe PostgreSQL | Null | Default | Deskripsi |';
            $lines[] = '|---|---|---|---|---|';
            foreach ($columnsByTable[$table->table_name] ?? [] as $column) {
                $lines[] = sprintf(
                    '| `%s` | `%s` | %s | %s | %s |',
                    $this->markdownCell($column->column_name),
                    $this->markdownCell($column->data_type),
                    $column->is_nullable ? 'Ya' : 'Tidak',
                    $column->column_default === null ? '—' : '`'.$this->markdownCell($column->column_default).'`',
                    $column->column_comment ? $this->markdownCell($column->column_comment) : '—',
                );
            }
            $tableConstraints = $constraintsByTable[$table->table_name] ?? [];
            if ($tableConstraints !== []) {
                $lines[] = '';
                $lines[] = '**Constraint:**';
                foreach ($tableConstraints as $constraint) {
                    $lines[] = sprintf(
                        '- `%s` (%s): `%s`',
                        $constraint->constraint_name,
                        $constraint->constraint_type,
                        $this->markdownCell($constraint->definition),
                    );
                }
            }
            $lines[] = '';
        }

        return implode(PHP_EOL, $lines);
    }

    private function clusterFor(string $table): string
    {
        $groups = [
            'Identitas dan hak akses' => ['pengguna', 'pengguna_role', 'role', 'hak_akses', 'role_hak_akses', 'staf', 'guru'],
            'Akademik dan jadwal' => ['tahun_ajaran', 'semester', 'kelas', 'tingkat', 'jurusan', 'mata_pelajaran', 'rumpun_mapel', 'kelas_mapel', 'penugasan_mengajar', 'penugasan_wali_kelas', 'jadwal_pelajaran', 'slot_waktu', 'ruang', 'kalender_akademik', 'periode_penilaian'],
            'Absensi' => ['sesi_absensi', 'detail_absensi', 'status_kehadiran', 'izin_hari_penuh', 'mv_rekap_kehadiran_harian'],
            'Penilaian dan impor' => ['penilaian_mapel', 'penilaian_kepribadian', 'nilai_ekskul', 'ekstrakurikuler', 'prestasi_siswa', 'koreksi_nilai', 'impor_batch', 'impor_baris'],
            'Rapor dan dokumen' => ['rapor', 'detail_rapor', 'tanda_tangan_pengguna', 'tanda_tangan_dokumen', 'cetak_dokumen', 'kartu_pelajar', 'kartu_cetak_ulang', 'urutan_dokumen'],
            'PPDB dan siswa' => ['siswa', 'status_siswa', 'agama', 'dokumen_siswa', 'pendaftaran_ppdb', 'ppdb_beasiswa', 'ppdb_orang_tua', 'ppdb_prestasi', 'orang_tua_wali', 'verifikasi_pendaftaran', 'ref_field_data'],
            'Operasional dan audit' => ['log_audit', 'log_login', 'pengaturan_sistem', 'pengumuman', 'notifikasi', 'catatan_wali_kelas', 'mutasi_siswa', 'pengajuan_perubahan', 'konfirmasi_data'],
        ];

        foreach ($groups as $name => $tables) {
            if (in_array($table, $tables, true)) {
                return $name;
            }
        }

        return 'Lainnya';
    }

    private function mermaidType(string $type): string
    {
        return preg_replace('/[^A-Za-z0-9_]/', '_', $type) ?: 'text';
    }

    private function markdownCell(string $value): string
    {
        return str_replace(["\r", "\n", '|'], ['', ' ', '\\|'], $value);
    }

    private function writeDocument(string $path, string $contents): void
    {
        if (file_put_contents($path, rtrim($contents, "\r\n").PHP_EOL, LOCK_EX) === false) {
            throw new RuntimeException('Dokumentasi tidak dapat ditulis: '.$path);
        }
    }
}
