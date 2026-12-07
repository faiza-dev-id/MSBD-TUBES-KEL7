<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('maps known legacy class aliases and leaves unknown class names unparsed', function () {
    Schema::create('tingkat', function (Blueprint $table): void {
        $table->id('id_tingkat');
        $table->string('nama_tingkat');
    });

    Schema::create('jurusan', function (Blueprint $table): void {
        $table->id('id_jurusan');
        $table->string('kode_jurusan');
    });

    Schema::create('kelas', function (Blueprint $table): void {
        $table->id('id_kelas');
        $table->unsignedBigInteger('id_tahun_ajaran');
        $table->unsignedBigInteger('id_tingkat')->nullable();
        $table->unsignedBigInteger('id_jurusan')->nullable();
        $table->string('nama_kelas');
        $table->unsignedInteger('kapasitas')->nullable();
        $table->boolean('is_aktif')->default(true);
    });

    DB::table('tingkat')->insert([
        ['nama_tingkat' => 'X'],
        ['nama_tingkat' => 'XI'],
        ['nama_tingkat' => 'XII'],
    ]);
    DB::table('jurusan')->insert([
        ['kode_jurusan' => 'MIA'],
        ['kode_jurusan' => 'IIS'],
    ]);
    DB::table('kelas')->insert([
        ['id_tahun_ajaran' => 1, 'nama_kelas' => 'XII.3'],
        ['id_tahun_ajaran' => 1, 'nama_kelas' => 'XII.7'],
        ['id_tahun_ajaran' => 1, 'nama_kelas' => 'X.1'],
    ]);

    $migration = require database_path('migrations/2026_12_22_000001_add_class_structured_identity.php');
    $migration->up();

    $kelasXii3 = DB::table('kelas')->where('nama_kelas', 'XII MIA 3')->first();
    $kelasXii7 = DB::table('kelas')->where('nama_kelas', 'XII MIA 7')->first();
    $kelasX1 = DB::table('kelas')->where('nama_kelas', 'X.1')->first();

    expect($kelasXii3->nomor_paralel)->toBe(3)
        ->and($kelasXii3->nama_cetak)->toBe('XII.3')
        ->and($kelasXii7->nomor_paralel)->toBe(7)
        ->and($kelasXii7->nama_cetak)->toBe('XII.7')
        ->and($kelasX1->nomor_paralel)->toBeNull()
        ->and($kelasX1->id_jurusan)->toBeNull()
        ->and($kelasX1->nama_cetak)->toBe('X.1');
});
