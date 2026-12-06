<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(<<<'SQL'
            GRANT EXECUTE ON FUNCTION public.fn_semester_aktif() TO
                role_admin, role_kepsek, role_pks_kurikulum, role_pks_kesiswaan,
                role_pks_sarpras, role_tu, role_wali_kelas, role_guru_mapel, role_siswa
            SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(<<<'SQL'
            REVOKE EXECUTE ON FUNCTION public.fn_semester_aktif() FROM
                role_admin, role_kepsek, role_pks_kurikulum, role_pks_kesiswaan,
                role_tu, role_guru_mapel
            SQL);
    }
};
