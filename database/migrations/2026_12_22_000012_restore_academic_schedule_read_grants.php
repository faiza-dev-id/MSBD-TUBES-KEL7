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
            GRANT SELECT ON TABLE
                public.jadwal_pelajaran, public.kelas_mapel, public.penugasan_mengajar,
                public.slot_waktu, public.ruang, public.kalender_akademik
                TO role_kepsek, role_pks_kurikulum, role_pks_kesiswaan, role_pks_sarpras,
                   role_tu, role_wali_kelas, role_guru_mapel, role_siswa
            SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(<<<'SQL'
            REVOKE SELECT ON TABLE
                public.jadwal_pelajaran, public.kelas_mapel, public.penugasan_mengajar,
                public.slot_waktu, public.ruang, public.kalender_akademik
                FROM role_kepsek, role_pks_kurikulum, role_pks_kesiswaan, role_pks_sarpras,
                     role_tu, role_wali_kelas, role_guru_mapel, role_siswa
            SQL);
    }
};
