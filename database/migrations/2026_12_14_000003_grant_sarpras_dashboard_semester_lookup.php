<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Hak semester dashboard hanya dapat dipasang pada PostgreSQL.');
        }

        DB::statement('GRANT SELECT (id_semester, is_aktif, tanggal_mulai) ON public.semester TO role_pks_sarpras');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('REVOKE SELECT (id_semester, is_aktif, tanggal_mulai) ON public.semester FROM role_pks_sarpras');
        }
    }
};
