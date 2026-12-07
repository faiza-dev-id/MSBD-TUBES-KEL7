<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Hak dashboard Admin hanya dapat dipasang pada PostgreSQL.');
        }

        DB::statement('GRANT SELECT (id_pengguna, is_aktif) ON public.pengguna TO role_admin');
        DB::statement('GRANT SELECT (migration, batch) ON public.migrations TO role_admin');
        DB::statement('GRANT EXECUTE ON FUNCTION public.fn_semester_aktif() TO role_pks_sarpras');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('REVOKE SELECT (id_pengguna, is_aktif) ON public.pengguna FROM role_admin');
        DB::statement('REVOKE SELECT (migration, batch) ON public.migrations FROM role_admin');
        DB::statement('REVOKE EXECUTE ON FUNCTION public.fn_semester_aktif() FROM role_pks_sarpras');
    }
};
