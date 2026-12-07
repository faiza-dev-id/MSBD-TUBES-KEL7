<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Hak pencarian identitas siswa hanya dapat diberikan pada PostgreSQL.');
        }

        DB::statement('GRANT SELECT (id_siswa, nis, nisn, nik) ON TABLE public.siswa TO role_admin');
    }

    public function down(): void
    {
        throw new RuntimeException('Hak pencarian identitas siswa dipertahankan untuk impor master.');
    }
};
