<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(
            'GRANT SELECT (id_kelas, id_semester, id_guru) '
                .'ON TABLE public.penugasan_wali_kelas TO role_guru_mapel'
        );
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(
            'REVOKE SELECT (id_kelas, id_semester, id_guru) '
                .'ON TABLE public.penugasan_wali_kelas FROM role_guru_mapel'
        );
    }
};
