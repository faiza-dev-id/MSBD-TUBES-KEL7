<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Hak metrik dashboard Kepsek hanya dapat dipasang pada PostgreSQL.');
        }

        DB::statement('GRANT SELECT (id_status_siswa) ON public.siswa TO role_kepsek');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('REVOKE SELECT (id_status_siswa) ON public.siswa FROM role_kepsek');
        }
    }
};
