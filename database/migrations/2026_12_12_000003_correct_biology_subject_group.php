<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $biology = DB::table('mata_pelajaran')
            ->where('kode_mapel', 'BIO')
            ->where('nama_mapel', 'Biologi');

        if (! $biology->exists()) {
            throw new RuntimeException('Mapel demo Biologi dengan kode BIO tidak ditemukan.');
        }

        $biology->update(['kelompok' => 'pilihan']);
    }

    public function down(): void
    {
        DB::table('mata_pelajaran')
            ->where('kode_mapel', 'BIO')
            ->where('nama_mapel', 'Biologi')
            ->update(['kelompok' => 'wajib']);
    }
};
