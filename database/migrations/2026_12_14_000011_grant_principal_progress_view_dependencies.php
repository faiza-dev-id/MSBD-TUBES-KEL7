<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Akses progres nilai dashboard Kepsek hanya dapat dipasang pada PostgreSQL.');
        }

        DB::statement('GRANT SELECT (id_penugasan_mengajar, id_guru, id_mata_pelajaran, id_kelas, id_semester) ON public.penugasan_mengajar TO role_kepsek');
        DB::statement('GRANT SELECT (id_mata_pelajaran, nama_mapel, punya_praktikum) ON public.mata_pelajaran TO role_kepsek');
        DB::statement('GRANT SELECT (id_kelas, id_semester, id_guru) ON public.penugasan_wali_kelas TO role_kepsek');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('REVOKE SELECT (id_penugasan_mengajar, id_guru, id_mata_pelajaran, id_kelas, id_semester) ON public.penugasan_mengajar FROM role_kepsek');
            DB::statement('REVOKE SELECT (id_mata_pelajaran, nama_mapel, punya_praktikum) ON public.mata_pelajaran FROM role_kepsek');
            DB::statement('REVOKE SELECT (id_kelas, id_semester, id_guru) ON public.penugasan_wali_kelas FROM role_kepsek');
        }
    }
};
