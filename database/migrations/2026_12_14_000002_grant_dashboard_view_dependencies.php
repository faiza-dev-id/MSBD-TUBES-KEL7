<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Hak view dashboard hanya dapat dipasang pada PostgreSQL.');
        }

        DB::statement('GRANT SELECT (status) ON public.keanggotaan_kelas TO role_pks_kurikulum');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('REVOKE SELECT (status) ON public.keanggotaan_kelas FROM role_pks_kurikulum');
        }
    }
};
