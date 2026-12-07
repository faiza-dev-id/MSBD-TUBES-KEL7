<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Label tahun ajaran dashboard hanya dapat dipasang pada PostgreSQL.');
        }

        DB::statement(
            'GRANT SELECT (id_tahun_ajaran, nama_tahun_ajaran)
             ON public.tahun_ajaran TO role_admin, role_pks_kesiswaan, role_pks_sarpras, role_guru_mapel'
        );
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                'REVOKE SELECT (id_tahun_ajaran, nama_tahun_ajaran)
                 ON public.tahun_ajaran FROM role_admin, role_pks_kesiswaan, role_pks_sarpras, role_guru_mapel'
            );
        }
    }
};
