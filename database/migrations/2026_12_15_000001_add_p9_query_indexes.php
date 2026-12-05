<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        foreach ($this->unindexedForeignKeys() as $foreignKey) {
            $name = $this->foreignKeyIndexName($foreignKey->schema_name, $foreignKey->table_name, $foreignKey->columns);
            $qualifiedIndex = $this->quoteIdentifier($foreignKey->schema_name).'.'.$this->quoteIdentifier($name);
            $index = DB::selectOne(
                'SELECT i.indisvalid FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace
                 JOIN pg_index i ON i.indexrelid = c.oid
                 WHERE n.nspname = ? AND c.relname = ?',
                [$foreignKey->schema_name, $name],
            );
            if ($index && ! $index->indisvalid) {
                DB::statement('DROP INDEX CONCURRENTLY IF EXISTS '.$qualifiedIndex);
            }

            $columns = array_map(
                fn (string $column): string => $this->quoteIdentifier($column),
                $foreignKey->columns,
            );
            DB::statement(sprintf(
                'CREATE INDEX CONCURRENTLY IF NOT EXISTS %s ON %s.%s (%s)',
                $this->quoteIdentifier($name),
                $this->quoteIdentifier($foreignKey->schema_name),
                $this->quoteIdentifier($foreignKey->table_name),
                implode(', ', $columns),
            ));
        }

    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP INDEX CONCURRENTLY IF EXISTS public.p9_rapor_active_idx');

        foreach ($this->foreignKeyIndexNames() as $name) {
            DB::statement(
                'DROP INDEX CONCURRENTLY IF EXISTS public.'.$this->quoteIdentifier($name),
            );
        }
    }

    private function unindexedForeignKeys(): array
    {
        $rows = DB::select(<<<'SQL'
            SELECT ns.nspname AS schema_name, tbl.relname AS table_name,
                   con.conname AS constraint_name,
                   array_agg(att.attname ORDER BY fk.ord) AS columns
            FROM pg_constraint AS con
            JOIN pg_class AS tbl ON tbl.oid = con.conrelid
            JOIN pg_namespace AS ns ON ns.oid = tbl.relnamespace
            CROSS JOIN LATERAL unnest(con.conkey) WITH ORDINALITY AS fk(attnum, ord)
            JOIN pg_attribute AS att
              ON att.attrelid = con.conrelid AND att.attnum = fk.attnum
            WHERE con.contype = 'f'
              AND ns.nspname = 'public'
              AND NOT EXISTS (
                  SELECT 1
                  FROM pg_index AS idx
                  WHERE idx.indrelid = con.conrelid
                    AND idx.indisvalid
                    AND idx.indisready
                    AND idx.indpred IS NULL
                    AND idx.indexprs IS NULL
                    AND idx.indnkeyatts >= cardinality(con.conkey)
                    AND ARRAY(
                        SELECT key.attnum
                        FROM unnest(idx.indkey) WITH ORDINALITY AS key(attnum, ord)
                        WHERE key.ord <= cardinality(con.conkey)
                        ORDER BY key.ord
                    ) = con.conkey
              )
            GROUP BY ns.nspname, tbl.relname, con.conname
            ORDER BY ns.nspname, tbl.relname, con.conname
            SQL);

        return array_map(static function (object $row): object {
            if (! is_array($row->columns)) {
                $columns = trim((string) $row->columns, '{}');
                $row->columns = $columns === '' ? [] : explode(',', $columns);
            }

            return $row;
        }, $rows);
    }

    private function foreignKeyIndexNames(): array
    {
        $rows = DB::select(<<<'SQL'
            SELECT ns.nspname AS schema_name, tbl.relname AS table_name,
                   array_agg(att.attname ORDER BY fk.ord) AS columns
            FROM pg_constraint AS con
            JOIN pg_class AS tbl ON tbl.oid = con.conrelid
            JOIN pg_namespace AS ns ON ns.oid = tbl.relnamespace
            CROSS JOIN LATERAL unnest(con.conkey) WITH ORDINALITY AS fk(attnum, ord)
            JOIN pg_attribute AS att
              ON att.attrelid = con.conrelid AND att.attnum = fk.attnum
            WHERE con.contype = 'f' AND ns.nspname = 'public'
            GROUP BY ns.nspname, tbl.relname, con.conname
            SQL);

        return array_map(function (object $row): string {
            if (! is_array($row->columns)) {
                $row->columns = explode(',', trim((string) $row->columns, '{}'));
            }

            return $this->foreignKeyIndexName($row->schema_name, $row->table_name, $row->columns);
        }, $rows);
    }

    private function foreignKeyIndexName(string $schema, string $table, array $columns): string
    {
        return 'p9_fk_'.substr(hash('sha256', $schema.'.'.$table.'.'.implode('.', $columns)), 0, 16).'_idx';
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '"'.str_replace('"', '""', $identifier).'"';
    }
};
