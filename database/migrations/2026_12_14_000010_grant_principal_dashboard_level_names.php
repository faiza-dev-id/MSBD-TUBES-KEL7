<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Label tingkat dashboard Kepsek hanya dapat dipasang pada PostgreSQL.');
        }

        DB::statement('GRANT SELECT (id_tingkat, nama_tingkat) ON public.tingkat TO role_kepsek');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('REVOKE SELECT (id_tingkat, nama_tingkat) ON public.tingkat FROM role_kepsek');
        }
    }
};
