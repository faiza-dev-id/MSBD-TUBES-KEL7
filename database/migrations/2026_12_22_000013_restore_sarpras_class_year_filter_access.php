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

        DB::statement('GRANT SELECT (id_tahun_ajaran) ON TABLE public.kelas TO role_pks_sarpras');
        DB::statement('GRANT SELECT (tanggal_mulai, tanggal_selesai) ON TABLE public.tahun_ajaran TO role_pks_sarpras');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('REVOKE SELECT (id_tahun_ajaran) ON TABLE public.kelas FROM role_pks_sarpras');
        DB::statement('REVOKE SELECT (tanggal_mulai, tanggal_selesai) ON TABLE public.tahun_ajaran FROM role_pks_sarpras');
    }
};
