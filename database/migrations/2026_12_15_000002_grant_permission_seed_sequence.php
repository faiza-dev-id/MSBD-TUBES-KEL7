<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('GRANT USAGE ON SEQUENCE public.hak_akses_id_hak_akses_seq TO role_admin');
            DB::statement('GRANT SELECT, UPDATE ON TABLE public.hak_akses TO app_owner');
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('REVOKE USAGE ON SEQUENCE public.hak_akses_id_hak_akses_seq FROM role_admin');
            DB::statement('REVOKE SELECT, UPDATE ON TABLE public.hak_akses FROM app_owner');
        }
    }
};
