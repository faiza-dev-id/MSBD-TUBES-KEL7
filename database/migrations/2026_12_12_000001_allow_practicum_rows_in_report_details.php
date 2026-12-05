<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Perubahan detail rapor P6 hanya dapat dipasang pada PostgreSQL.');
        }

        DB::unprepared(<<<'SQL'
            ALTER TABLE public.detail_rapor
                DROP CONSTRAINT detail_rapor_id_rapor_id_mapel_key,
                ADD CONSTRAINT detail_rapor_id_rapor_id_mapel_jenis_baris_key
                    UNIQUE (id_rapor, id_mapel, jenis_baris);
            SQL);
    }

    public function down(): void
    {
        $hasDuplicateMapel = DB::table('detail_rapor')
            ->select('id_rapor', 'id_mapel')
            ->groupBy('id_rapor', 'id_mapel')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicateMapel) {
            throw new RuntimeException('Detail rapor berisi baris mapel dan praktikum; rollback constraint tidak aman.');
        }

        DB::unprepared(<<<'SQL'
            ALTER TABLE public.detail_rapor
                DROP CONSTRAINT detail_rapor_id_rapor_id_mapel_jenis_baris_key,
                ADD CONSTRAINT detail_rapor_id_rapor_id_mapel_key
                    UNIQUE (id_rapor, id_mapel);
            SQL);
    }
};
