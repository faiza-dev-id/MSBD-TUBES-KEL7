<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Notifikasi lintas role mencari penerima lewat pivot pengguna_role saat
     * request berjalan dengan SET ROLE. Tanpa SELECT pada pivot, TU gagal
     * mengirim pengajuan mutasi ke PKS Kesiswaan dan PKS Kesiswaan gagal
     * mengirim keputusan ke Kepala Sekolah.
     */
    private const PENGIRIM_NOTIFIKASI = 'role_tu, role_pks_kesiswaan';

    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement(
                'GRANT SELECT ON TABLE public.pengguna_role TO '.self::PENGIRIM_NOTIFIKASI
            );
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement(
                'REVOKE SELECT ON TABLE public.pengguna_role FROM '.self::PENGIRIM_NOTIFIKASI
            );
        }
    }
};
