<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DatabaseSchema
{
    public static function hasColumn(string $table, string $column): bool
    {
        if (DB::getDriverName() !== 'pgsql') {
            return Schema::hasColumn($table, $column);
        }

        return DB::table('pg_catalog.pg_attribute as a')
            ->join('pg_catalog.pg_class as c', 'c.oid', '=', 'a.attrelid')
            ->join('pg_catalog.pg_namespace as n', 'n.oid', '=', 'c.relnamespace')
            ->where('n.nspname', 'public')
            ->where('c.relname', $table)
            ->where('a.attname', $column)
            ->where('a.attnum', '>', 0)
            ->where('a.attisdropped', false)
            ->exists();
    }
}
