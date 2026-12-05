<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Fungsi semester dashboard siswa hanya dapat dipasang pada PostgreSQL.');
        }

        DB::statement('GRANT EXECUTE ON FUNCTION public.fn_semester_aktif() TO role_siswa');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('REVOKE EXECUTE ON FUNCTION public.fn_semester_aktif() FROM role_siswa');
        }
    }
};
