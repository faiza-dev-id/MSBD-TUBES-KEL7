<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement(
                'GRANT SELECT (id_notifikasi, id_pengguna, judul, pesan, dibaca, dibuat_pada) '
                .'ON TABLE public.notifikasi TO role_guru_mapel'
            );
            DB::statement('GRANT UPDATE (dibaca) ON TABLE public.notifikasi TO role_guru_mapel');
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement(
                'REVOKE SELECT (id_notifikasi, id_pengguna, judul, pesan, dibaca, dibuat_pada) '
                .'ON TABLE public.notifikasi FROM role_guru_mapel'
            );
            DB::statement('REVOKE UPDATE (dibaca) ON TABLE public.notifikasi FROM role_guru_mapel');
        }
    }
};
