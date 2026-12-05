<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE public.rapor
                DROP CONSTRAINT rapor_id_keanggotaan_fkey;
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE public.rapor
                ADD CONSTRAINT rapor_id_keanggotaan_fkey
                    FOREIGN KEY (id_keanggotaan)
                    REFERENCES public.keanggotaan_kelas (id_keanggotaan)
                    ON DELETE RESTRICT;
            SQL);
    }
};
