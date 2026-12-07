<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $migrationConnection = DB::connection();
        $maintenance = DB::connection('pgsql_maintenance');
        if ($maintenance->getDatabaseName() !== $migrationConnection->getDatabaseName()) {
            throw new RuntimeException(
                'Koneksi pgsql_maintenance harus menunjuk ke database yang sama dengan koneksi migrasi.'
            );
        }

        $maintenance->transaction(function () use ($maintenance): void {
            $year2027 = $maintenance->table('tahun_ajaran')
                ->where('nama_tahun_ajaran', '2027/2028')
                ->first(['id_tahun_ajaran', 'is_aktif']);
            $year2028 = $maintenance->table('tahun_ajaran')
                ->where('nama_tahun_ajaran', '2028/2029')
                ->first(['id_tahun_ajaran', 'is_aktif']);

            if ($year2027?->is_aktif || $year2028?->is_aktif) {
                throw new RuntimeException('Cleanup dibatalkan karena tahun ajaran target berstatus aktif.');
            }

            $classIds = $year2027
                ? $maintenance->table('kelas')
                    ->where('id_tahun_ajaran', $year2027->id_tahun_ajaran)
                    ->pluck('id_kelas')
                : collect();

            if ($classIds->isNotEmpty() && $classIds->count() !== 120) {
                throw new RuntimeException(
                    'Cleanup dibatalkan karena jumlah kelas 2027/2028 bukan 120.'
                );
            }

            $classForeignKeys = $this->foreignKeys($maintenance, 'kelas');
            $yearForeignKeys = $this->foreignKeys($maintenance, 'tahun_ajaran');
            $this->assertNoCascade($classForeignKeys, 'kelas');
            $this->assertNoCascade($yearForeignKeys, 'tahun_ajaran');

            if ($classIds->isNotEmpty()) {
                $this->assertNoForeignKeyRows($maintenance, $classForeignKeys, $classIds->all(), 'kelas');
                $this->assertNoUnconstrainedReferences(
                    $maintenance,
                    'id_kelas',
                    $classIds->all(),
                    'kelas',
                    'kelas'
                );
            }

            if ($year2028) {
                $this->assertNoForeignKeyRows(
                    $maintenance,
                    $yearForeignKeys,
                    [(int) $year2028->id_tahun_ajaran],
                    'tahun_ajaran 2028/2029'
                );
                $this->assertNoUnconstrainedReferences(
                    $maintenance,
                    'id_tahun_ajaran',
                    [(int) $year2028->id_tahun_ajaran],
                    'tahun_ajaran',
                    'tahun_ajaran 2028/2029'
                );
            }

            $plannedSemesterCount = $year2027
                ? $maintenance->table('semester')
                    ->where('id_tahun_ajaran', $year2027->id_tahun_ajaran)
                    ->count()
                : 0;
            $temporaryGrants = $this->grantRequiredForeignKeyLockPrivileges(
                $maintenance,
                array_merge($classForeignKeys, $yearForeignKeys)
            );

            if ($year2028) {
                $maintenance->table('tahun_ajaran')
                    ->where('id_tahun_ajaran', $year2028->id_tahun_ajaran)
                    ->delete();
            }

            if ($classIds->isNotEmpty()) {
                $maintenance->table('kelas')->whereIn('id_kelas', $classIds)->delete();
            }

            foreach ($temporaryGrants as [$table, $owner]) {
                $this->revokeForeignKeyLockPrivilege($maintenance, $table, $owner);
            }

            if ($year2028 && $maintenance->table('tahun_ajaran')
                ->where('id_tahun_ajaran', $year2028->id_tahun_ajaran)->exists()) {
                throw new RuntimeException('Cleanup tidak berhasil menghapus tahun ajaran 2028/2029.');
            }

            if ($year2027) {
                $remainingClasses = $maintenance->table('kelas')
                    ->where('id_tahun_ajaran', $year2027->id_tahun_ajaran)
                    ->count();
                $remainingSemesters = $maintenance->table('semester')
                    ->where('id_tahun_ajaran', $year2027->id_tahun_ajaran)
                    ->count();

                if ($remainingClasses !== 0 || $remainingSemesters !== $plannedSemesterCount) {
                    throw new RuntimeException(
                        'Cleanup tidak menghapus kelas yang ditargetkan atau mengubah semester yang direncanakan.'
                    );
                }
            }
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        throw new RuntimeException(
            'Cleanup data kelas/tahun ajaran tidak dapat dibalik otomatis; pulihkan backup sebelum migration ini.'
        );
    }

    /**
     * @return list<object{child_table: string, child_column: string, delete_rule: string, child_owner: string}>
     */
    private function foreignKeys($connection, string $parentTable): array
    {
        return $connection->select(
            "SELECT DISTINCT
                child.relname AS child_table,
                child_column.attname AS child_column,
                pg_get_userbyid(child.relowner) AS child_owner,
                CASE constraint_row.confdeltype
                    WHEN 'a' THEN 'NO ACTION'
                    WHEN 'r' THEN 'RESTRICT'
                    WHEN 'c' THEN 'CASCADE'
                    WHEN 'n' THEN 'SET NULL'
                    WHEN 'd' THEN 'SET DEFAULT'
                END AS delete_rule
            FROM pg_constraint AS constraint_row
            JOIN pg_class AS child ON child.oid = constraint_row.conrelid
            JOIN pg_namespace AS child_schema ON child_schema.oid = child.relnamespace
            JOIN pg_class AS parent ON parent.oid = constraint_row.confrelid
            JOIN pg_namespace AS parent_schema ON parent_schema.oid = parent.relnamespace
            JOIN LATERAL unnest(constraint_row.conkey) WITH ORDINALITY AS child_key(attnum, position)
                ON true
            JOIN pg_attribute AS child_column
                ON child_column.attrelid = child.oid
               AND child_column.attnum = child_key.attnum
            WHERE constraint_row.contype = 'f'
              AND child_schema.nspname = 'public'
              AND parent_schema.nspname = 'public'
              AND parent.relname = ?
            ORDER BY child.relname, child_column.attname",
            [$parentTable]
        );
    }

    /**
     * @param  list<object{delete_rule: string}>  $foreignKeys
     */
    private function assertNoCascade(array $foreignKeys, string $parentTable): void
    {
        foreach ($foreignKeys as $foreignKey) {
            if ($foreignKey->delete_rule === 'CASCADE') {
                throw new RuntimeException(
                    "Cleanup dibatalkan karena FK CASCADE ke {$parentTable} memiliki risiko penghapusan turunan."
                );
            }
        }
    }

    /**
     * @param  list<object{child_table: string, child_column: string, delete_rule: string}>  $foreignKeys
     * @param  list<int>  $parentIds
     */
    private function assertNoForeignKeyRows(
        $connection,
        array $foreignKeys,
        array $parentIds,
        string $target
    ): void {
        foreach ($foreignKeys as $foreignKey) {
            $count = $connection->table($foreignKey->child_table)
                ->whereIn($foreignKey->child_column, $parentIds)
                ->count();

            if ($count > 0) {
                throw new RuntimeException(
                    "Cleanup dibatalkan: {$foreignKey->child_table}.{$foreignKey->child_column} "
                    ."memiliki {$count} baris yang merujuk {$target}."
                );
            }
        }
    }

    /**
     * @param  list<int>  $parentIds
     */
    private function assertNoUnconstrainedReferences(
        $connection,
        string $columnPrefix,
        array $parentIds,
        string $parentTable,
        string $target
    ): void {
        $columns = $connection->select(
            "SELECT columns.table_name, columns.column_name
            FROM information_schema.columns AS columns
            JOIN information_schema.tables AS tables
              ON tables.table_schema = columns.table_schema
             AND tables.table_name = columns.table_name
            WHERE columns.table_schema = 'public'
              AND tables.table_type = 'BASE TABLE'
              AND columns.table_name <> ?
              AND columns.data_type IN ('smallint', 'integer', 'bigint')
              AND (columns.column_name = ? OR columns.column_name LIKE ?)
            ORDER BY columns.table_name, columns.column_name",
            [$parentTable, $columnPrefix, $columnPrefix.'\\_%']
        );

        foreach ($columns as $column) {
            $count = $connection->table($column->table_name)
                ->whereIn($column->column_name, $parentIds)
                ->count();

            if ($count > 0) {
                throw new RuntimeException(
                    "Cleanup dibatalkan: {$column->table_name}.{$column->column_name} "
                    ."memiliki {$count} baris yang merujuk {$target}."
                );
            }
        }
    }

    /**
     * @param  list<object{child_table: string, child_owner: string}>  $foreignKeys
     * @return list<array{string, string}>
     */
    private function grantRequiredForeignKeyLockPrivileges($connection, array $foreignKeys): array
    {
        $temporaryGrants = [];
        $grammar = $connection->getQueryGrammar();

        foreach ($foreignKeys as $foreignKey) {
            $table = $foreignKey->child_table;
            $owner = $foreignKey->child_owner;
            $key = $table.'|'.$owner;

            if (isset($temporaryGrants[$key])) {
                continue;
            }

            $hasUpdatePrivilege = $connection->selectOne(
                "SELECT has_table_privilege(?, ?, 'UPDATE') AS allowed",
                [$owner, 'public.'.$table]
            )->allowed;

            if ($hasUpdatePrivilege) {
                continue;
            }

            $qualifiedTable = $grammar->wrapTable('public.'.$table);
            $quotedOwner = $grammar->wrap($owner);
            $connection->unprepared("GRANT UPDATE ON TABLE {$qualifiedTable} TO {$quotedOwner}");
            $temporaryGrants[$key] = [$table, $owner];
        }

        return array_values($temporaryGrants);
    }

    private function revokeForeignKeyLockPrivilege($connection, string $table, string $owner): void
    {
        $grammar = $connection->getQueryGrammar();
        $qualifiedTable = $grammar->wrapTable('public.'.$table);
        $quotedOwner = $grammar->wrap($owner);

        $connection->unprepared("REVOKE UPDATE ON TABLE {$qualifiedTable} FROM {$quotedOwner}");
    }
};
