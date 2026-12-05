<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('GRANT SELECT (jenis) ON TABLE public.mata_pelajaran TO role_guru_mapel');
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('REVOKE SELECT (jenis) ON TABLE public.mata_pelajaran FROM role_guru_mapel');
        }
    }
};
