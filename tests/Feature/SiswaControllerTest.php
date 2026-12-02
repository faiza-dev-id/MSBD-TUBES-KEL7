<?php

use App\Http\Controllers\PageController;
use App\Http\Controllers\SiswaController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    Schema::disableForeignKeyConstraints();
    Schema::dropIfExists('log_audit');
    Schema::dropIfExists('siswa');
    Schema::enableForeignKeyConstraints();

    Schema::create('siswa', function (Blueprint $table): void {
        $table->id('id_siswa');
        $table->string('nama_lengkap');
        $table->string('nis')->unique();
        $table->string('nisn')->unique();
        $table->string('nik')->unique();
        $table->string('jenis_kelamin');
        $table->string('tempat_lahir');
        $table->date('tanggal_lahir');
        $table->string('email')->nullable();
        $table->string('no_telepon')->nullable();
        $table->timestamp('diubah_pada')->nullable();
    });
    Schema::create('log_audit', function (Blueprint $table): void {
        $table->id('id_log');
        $table->string('nama_tabel');
        $table->string('operasi');
        $table->string('id_data')->nullable();
        $table->json('nilai_lama')->nullable();
        $table->json('nilai_baru')->nullable();
        $table->unsignedBigInteger('id_pengguna_pengubah')->nullable();
        $table->string('username_pengubah')->nullable();
        $table->timestamp('waktu');
    });

    DB::table('siswa')->insert([
        'id_siswa' => 8,
        'nama_lengkap' => 'Siswa Uji',
        'nis' => '5748',
        'nisn' => '0075724035',
        'nik' => '6472062801070004',
        'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Bandung',
        'tanggal_lahir' => '2007-01-28',
        'email' => 'lama@example.test',
        'no_telepon' => '08123456789',
    ]);
});

it('keeps the TU student pages available before the document active-state migration', function (): void {
    Schema::create('alamat_siswa', function (Blueprint $table): void {
        $table->id('id_alamat');
        $table->unsignedBigInteger('id_siswa');
        $table->text('alamat')->nullable();
    });
    Schema::create('orang_tua_wali', function (Blueprint $table): void {
        $table->id('id_orang_tua_wali');
        $table->unsignedBigInteger('id_siswa');
    });
    Schema::create('dokumen_siswa', function (Blueprint $table): void {
        $table->id('id_dokumen');
        $table->unsignedBigInteger('id_siswa');
        $table->string('jenis_dokumen');
        $table->string('nama_file_asli')->nullable();
        $table->string('path_file')->nullable();
        $table->string('status_verifikasi')->nullable();
        $table->text('catatan')->nullable();
        $table->timestamp('diunggah_pada')->nullable();
    });
    Schema::create('jenis_dokumen', function (Blueprint $table): void {
        $table->id('id_jenis_dokumen');
        $table->string('nama_dokumen');
    });
    Schema::create('pendaftaran_ppdb', function (Blueprint $table): void {
        $table->id('id_pendaftaran');
        $table->string('nisn');
        $table->string('status_pendaftaran');
        $table->timestamp('diajukan_pada')->nullable();
        $table->unsignedBigInteger('id_agama')->nullable();
        $table->unsignedBigInteger('id_kelas_diterima')->nullable();
    });
    Schema::create('agama', function (Blueprint $table): void {
        $table->id('id_agama');
        $table->string('nama_agama');
    });
    Schema::create('kelas', function (Blueprint $table): void {
        $table->id('id_kelas');
        $table->string('nama_kelas');
    });

    DB::table('dokumen_siswa')->insert([
        [
            'id_siswa' => 8,
            'jenis_dokumen' => 'Akta Kelahiran',
            'nama_file_asli' => 'akta.pdf',
            'path_file' => 'dokumen/akta.pdf',
            'status_verifikasi' => 'menunggu',
            'diunggah_pada' => now(),
        ],
        [
            'id_siswa' => 8,
            'jenis_dokumen' => 'Kartu Keluarga',
            'nama_file_asli' => 'kk.pdf',
            'path_file' => 'dokumen/kk.pdf',
            'status_verifikasi' => 'ditolak',
            'diunggah_pada' => now()->subMinute(),
        ],
    ]);

    $detail = app(SiswaController::class)->show(8);
    $manage = app(PageController::class)->dokumenSiswa(8);

    expect($detail->getData()['dokumenAktifTersedia'])->toBeFalse()
        ->and($detail->getData()['dokumen'])->toHaveCount(1)
        ->and($manage->getData()['activeStateAvailable'])->toBeFalse()
        ->and($manage->getData()['dokumen'])->toHaveCount(2)
        ->and($manage->getData()['dokumen'][0]['is_aktif'])->toBeTrue()
        ->and($manage->getData()['dokumen'][1]['is_aktif'])->toBeFalse();

    $this->withoutMiddleware(EnsureRole::class)
        ->get(route('tu.siswa.detail', 8))
        ->assertOk()
        ->assertSee('Data induk');

    $this->withoutMiddleware(EnsureRole::class)
        ->get(route('tu.siswa.dokumen', 8))
        ->assertOk()
        ->assertSee('migrasi database belum diterapkan')
        ->assertSee('Lihat')
        ->assertDontSee('name="id_jenis_dokumen"', false);
});

it('allows TU to edit a student profile while preserving unique identifiers', function (): void {
    $response = $this->withoutMiddleware([EnsureRole::class])
        ->put(route('tu.siswa.update', 8), [
            'nama_lengkap' => 'Siswa Diperbarui',
            'nis' => '5748',
            'nisn' => '0075724035',
            'nik' => '6472062801070004',
            'jenis_kelamin' => 'L',
            'tempat_lahir' => 'Jakarta',
            'tanggal_lahir' => '2007-01-28',
            'email' => 'baru@example.test',
            'no_telepon' => '08123456789',
        ]);

    $response->assertRedirect(route('tu.siswa'));
    $this->assertDatabaseHas('siswa', [
        'id_siswa' => 8,
        'nama_lengkap' => 'Siswa Diperbarui',
        'nisn' => '0075724035',
        'nik' => '6472062801070004',
        'tempat_lahir' => 'Jakarta',
        'email' => 'baru@example.test',
    ]);
});
