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
            GRANT SELECT (id_semester, is_aktif, tanggal_mulai, tanggal_selesai)
                ON TABLE public.semester TO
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
            REVOKE SELECT (id_semester, is_aktif, tanggal_mulai, tanggal_selesai)
                ON TABLE public.semester FROM
                role_admin, role_kepsek, role_pks_kurikulum, role_pks_kesiswaan,
                role_pks_sarpras, role_tu, role_wali_kelas, role_guru_mapel, role_siswa
            SQL);
    }
};
