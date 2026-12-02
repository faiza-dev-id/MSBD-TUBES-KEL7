<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DokumenSiswaActiveMigrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('dokumen_siswa');
        Schema::create('dokumen_siswa', function (Blueprint $table) {
            $table->id('id_dokumen');
            $table->string('status_verifikasi');
        });

        DB::table('dokumen_siswa')->insert([
            ['id_dokumen' => 1, 'status_verifikasi' => 'ditolak'],
            ['id_dokumen' => 2, 'status_verifikasi' => 'valid'],
        ]);
    }

    public function test_migration_adds_active_flag_and_marks_rejected_legacy_documents_inactive(): void
    {
        $migration = require database_path('migrations/2026_12_01_000001_add_active_state_to_dokumen_siswa.php');
        $migration->up();

        $this->assertFalse((bool) DB::table('dokumen_siswa')->where('id_dokumen', 1)->value('is_aktif'));
        $this->assertTrue((bool) DB::table('dokumen_siswa')->where('id_dokumen', 2)->value('is_aktif'));
    }
}
