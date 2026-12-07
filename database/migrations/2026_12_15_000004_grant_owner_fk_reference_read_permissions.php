<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement(
                'GRANT SELECT ON TABLE public.jurusan, public.pekerjaan, public.ref_alasan_pengembalian, '
                .'public.agama, public.sekolah, public.status_siswa, public.skala_predikat TO app_owner'
            );
            DB::statement('GRANT UPDATE (id_jurusan) ON TABLE public.jurusan TO app_owner');
            DB::statement('GRANT UPDATE (id_pekerjaan) ON TABLE public.pekerjaan TO app_owner');
            DB::statement('GRANT UPDATE (id_alasan) ON TABLE public.ref_alasan_pengembalian TO app_owner');
            DB::statement('GRANT UPDATE (id_agama) ON TABLE public.agama TO app_owner');
            DB::statement('GRANT UPDATE (id_sekolah) ON TABLE public.sekolah TO app_owner');
            DB::statement('GRANT UPDATE (id_status_siswa) ON TABLE public.status_siswa TO app_owner');
            DB::statement('GRANT UPDATE (id_predikat) ON TABLE public.skala_predikat TO app_owner');
            DB::statement('GRANT UPDATE (id_status_hadir) ON TABLE public.status_kehadiran TO app_owner');
            DB::statement('GRANT UPDATE (id_ekskul) ON TABLE public.ekstrakurikuler TO app_owner');
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement(
                'REVOKE SELECT ON TABLE public.jurusan, public.pekerjaan, public.ref_alasan_pengembalian, '
                .'public.agama, public.sekolah, public.status_siswa, public.skala_predikat FROM app_owner'
            );
            DB::statement('REVOKE UPDATE (id_jurusan) ON TABLE public.jurusan FROM app_owner');
            DB::statement('REVOKE UPDATE (id_pekerjaan) ON TABLE public.pekerjaan FROM app_owner');
            DB::statement('REVOKE UPDATE (id_alasan) ON TABLE public.ref_alasan_pengembalian FROM app_owner');
            DB::statement('REVOKE UPDATE (id_agama) ON TABLE public.agama FROM app_owner');
            DB::statement('REVOKE UPDATE (id_sekolah) ON TABLE public.sekolah FROM app_owner');
            DB::statement('REVOKE UPDATE (id_status_siswa) ON TABLE public.status_siswa FROM app_owner');
            DB::statement('REVOKE UPDATE (id_predikat) ON TABLE public.skala_predikat FROM app_owner');
            DB::statement('REVOKE UPDATE (id_status_hadir) ON TABLE public.status_kehadiran FROM app_owner');
            DB::statement('REVOKE UPDATE (id_ekskul) ON TABLE public.ekstrakurikuler FROM app_owner');
        }
    }
};
