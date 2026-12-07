<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('View statistik PPDB dashboard hanya dapat dipasang pada PostgreSQL.');
        }

        DB::statement('GRANT SELECT ON public.vw_statistik_ppdb TO role_tu');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('REVOKE SELECT ON public.vw_statistik_ppdb FROM role_tu');
        }
    }
};
