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
            GRANT SELECT (id_status_siswa) ON TABLE public.siswa TO role_pks_kurikulum;
            GRANT UPDATE (id_status_siswa, diubah_pada) ON TABLE public.siswa TO role_pks_kurikulum;
            GRANT SELECT (id_status_siswa, kode_status) ON TABLE public.status_siswa TO role_pks_kurikulum;
            SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            REVOKE SELECT (id_status_siswa) ON TABLE public.siswa FROM role_pks_kurikulum;
            REVOKE UPDATE (id_status_siswa, diubah_pada) ON TABLE public.siswa FROM role_pks_kurikulum;
            REVOKE SELECT (id_status_siswa, kode_status) ON TABLE public.status_siswa FROM role_pks_kurikulum;
            SQL);
    }
};
