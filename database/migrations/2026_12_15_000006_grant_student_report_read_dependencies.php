<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement(
                'GRANT SELECT ON TABLE public.vw_nilai_rata_siswa, public.komponen_penilaian TO role_siswa'
            );
            DB::statement('GRANT SELECT (tgl_dibuat) ON TABLE public.rapor TO role_siswa');
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement(
                'REVOKE SELECT ON TABLE public.vw_nilai_rata_siswa, public.komponen_penilaian FROM role_siswa'
            );
            DB::statement('REVOKE SELECT (tgl_dibuat) ON TABLE public.rapor FROM role_siswa');
        }
    }
};
