<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('GRANT EXECUTE ON FUNCTION public.fn_semester_aktif() TO role_wali_kelas');
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('REVOKE EXECUTE ON FUNCTION public.fn_semester_aktif() FROM role_wali_kelas');
        }
    }
};
