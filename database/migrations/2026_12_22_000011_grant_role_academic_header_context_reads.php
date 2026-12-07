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

        DB::unprepared(<<<'SQL'
            GRANT SELECT (id_semester, nama_semester, id_tahun_ajaran)
                ON TABLE public.semester TO
                role_admin, role_kepsek, role_pks_kurikulum, role_pks_kesiswaan,
                role_pks_sarpras, role_tu, role_wali_kelas, role_guru_mapel, role_siswa;
            GRANT SELECT (id_tahun_ajaran, nama_tahun_ajaran)
                ON TABLE public.tahun_ajaran TO
                role_admin, role_kepsek, role_pks_kurikulum, role_pks_kesiswaan,
                role_pks_sarpras, role_tu, role_wali_kelas, role_guru_mapel, role_siswa;
            SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            REVOKE SELECT (id_semester, nama_semester, id_tahun_ajaran)
                ON TABLE public.semester FROM
                role_admin, role_kepsek, role_pks_kurikulum, role_pks_kesiswaan,
                role_pks_sarpras, role_tu, role_wali_kelas, role_guru_mapel, role_siswa;
            REVOKE SELECT (id_tahun_ajaran, nama_tahun_ajaran)
                ON TABLE public.tahun_ajaran FROM
                role_admin, role_kepsek, role_pks_kurikulum, role_pks_kesiswaan,
                role_pks_sarpras, role_tu, role_wali_kelas, role_guru_mapel, role_siswa;
            SQL);
    }
};
