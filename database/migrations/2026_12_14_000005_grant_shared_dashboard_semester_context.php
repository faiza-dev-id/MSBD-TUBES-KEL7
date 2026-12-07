<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Konteks semester dashboard hanya dapat dipasang pada PostgreSQL.');
        }

        DB::statement(
            'GRANT SELECT (id_semester, nama_semester, id_tahun_ajaran, is_aktif, tanggal_mulai)
             ON public.semester TO role_admin, role_pks_kesiswaan, role_guru_mapel'
        );
        DB::statement(
            'GRANT SELECT (nama_semester, id_tahun_ajaran)
             ON public.semester TO role_pks_sarpras'
        );
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(
            'REVOKE SELECT (id_semester, nama_semester, id_tahun_ajaran, is_aktif, tanggal_mulai)
             ON public.semester FROM role_admin, role_pks_kesiswaan, role_guru_mapel'
        );
        DB::statement(
            'REVOKE SELECT (nama_semester, id_tahun_ajaran)
             ON public.semester FROM role_pks_sarpras'
        );
    }
};
