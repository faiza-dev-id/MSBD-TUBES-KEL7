<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const APPLICATION_ROLES = 'role_admin, role_kepsek, role_pks_kurikulum, role_pks_kesiswaan, role_pks_sarpras, role_tu, role_wali_kelas, role_guru_mapel, role_siswa';

    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement(
                'GRANT SELECT ON TABLE public.hak_akses, public.role_hak_akses TO '.self::APPLICATION_ROLES
            );
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement(
                'REVOKE SELECT ON TABLE public.hak_akses, public.role_hak_akses FROM '.self::APPLICATION_ROLES
            );
        }
    }
};
