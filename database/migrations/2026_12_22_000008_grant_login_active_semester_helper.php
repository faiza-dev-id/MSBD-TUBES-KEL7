<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('GRANT EXECUTE ON FUNCTION public.fn_semester_aktif() TO app_login');
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('REVOKE EXECUTE ON FUNCTION public.fn_semester_aktif() FROM app_login');
    }
};
