<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Akses rekap kehadiran dashboard Kepsek hanya dapat dipasang pada PostgreSQL.');
        }

        DB::statement('GRANT SELECT (id_siswa, tanggal, id_status_hadir) ON public.detail_absensi TO role_kepsek');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('REVOKE SELECT (id_siswa, tanggal, id_status_hadir) ON public.detail_absensi FROM role_kepsek');
        }
    }
};
