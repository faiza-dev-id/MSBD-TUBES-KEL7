<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Grant penerbit kartu hanya dapat dipasang pada PostgreSQL.');
        }

        DB::statement('GRANT SELECT (id_status_siswa, kode_status) ON public.status_siswa TO app_owner');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('REVOKE SELECT (kode_status) ON public.status_siswa FROM app_owner');
        }
    }
};
