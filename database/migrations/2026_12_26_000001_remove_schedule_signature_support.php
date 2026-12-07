<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        if (! Schema::hasTable('tanda_tangan_dokumen')) {
            throw new RuntimeException('Tabel tanda_tangan_dokumen tidak ditemukan.');
        }

        DB::table('tanda_tangan_dokumen')
            ->where('jenis_dokumen', 'jadwal')
            ->delete();

        DB::statement(<<<'SQL'
            ALTER TABLE public.tanda_tangan_dokumen
                DROP CONSTRAINT IF EXISTS tanda_tangan_dokumen_jenis_dokumen_check
            SQL);
        DB::statement(<<<'SQL'
            ALTER TABLE public.tanda_tangan_dokumen
                ADD CONSTRAINT tanda_tangan_dokumen_jenis_dokumen_check
                CHECK (jenis_dokumen IN ('rapor', 'kartu_pelajar'))
            SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(<<<'SQL'
            ALTER TABLE public.tanda_tangan_dokumen
                DROP CONSTRAINT IF EXISTS tanda_tangan_dokumen_jenis_dokumen_check
            SQL);
        DB::statement(<<<'SQL'
            ALTER TABLE public.tanda_tangan_dokumen
                ADD CONSTRAINT tanda_tangan_dokumen_jenis_dokumen_check
                CHECK (jenis_dokumen IN ('rapor', 'jadwal', 'kartu_pelajar'))
            SQL);
    }
};
