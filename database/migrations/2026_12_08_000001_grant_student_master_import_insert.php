<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Hak impor data siswa hanya dapat diberikan pada PostgreSQL.');
        }

        DB::statement('GRANT INSERT ON TABLE public.siswa TO app_owner');
    }

    public function down(): void
    {
        throw new RuntimeException('Hak impor data siswa dipertahankan untuk menjaga kemampuan prosedur impor.');
    }
};
