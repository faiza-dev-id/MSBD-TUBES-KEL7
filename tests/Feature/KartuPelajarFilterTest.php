<?php

use App\Http\Controllers\KartuPelajarController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function kartuPelajarFilterSchema(): void
{
    Schema::create('status_siswa', function (Blueprint $table): void {
        $table->id('id_status_siswa');
        $table->string('kode_status');
    });

    Schema::create('kelas', function (Blueprint $table): void {
        $table->id('id_kelas');
        $table->string('nama_kelas');
        $table->boolean('is_aktif');
    });

    Schema::create('semester', function (Blueprint $table): void {
        $table->id('id_semester');
        $table->boolean('is_aktif');
    });

    Schema::create('siswa', function (Blueprint $table): void {
        $table->id('id_siswa');
        $table->unsignedBigInteger('id_status_siswa');
        $table->string('nama_lengkap');
        $table->string('nis')->nullable();
        $table->string('nisn')->nullable();
    });

    Schema::create('keanggotaan_kelas', function (Blueprint $table): void {
        $table->id('id_keanggotaan');
        $table->unsignedBigInteger('id_siswa');
        $table->unsignedBigInteger('id_kelas');
        $table->unsignedBigInteger('id_semester');
        $table->string('status');
    });

    Schema::create('kartu_pelajar', function (Blueprint $table): void {
        $table->id('id_kartu');
        $table->unsignedBigInteger('id_siswa');
        $table->string('nomor_kartu');
        $table->integer('tahun_terbit');
        $table->string('status');
    });

    Schema::create('dokumen_siswa', function (Blueprint $table): void {
        $table->unsignedBigInteger('id_siswa');
        $table->string('jenis_dokumen');
        $table->boolean('is_aktif');
    });

    Schema::create('kartu_cetak_ulang', function (Blueprint $table): void {
        $table->id('id_permintaan');
        $table->unsignedBigInteger('id_kartu');
        $table->string('alasan');
        $table->timestamp('diajukan_pada')->nullable();
        $table->string('status');
    });
}

function kartuPelajarFilterFixture(): void
{
    kartuPelajarFilterSchema();

    DB::table('status_siswa')->insert(['id_status_siswa' => 1, 'kode_status' => 'aktif']);
    DB::table('kelas')->insert([
        ['id_kelas' => 1, 'nama_kelas' => 'X MIA 1', 'is_aktif' => true],
        ['id_kelas' => 2, 'nama_kelas' => 'X MIA 2', 'is_aktif' => true],
        ['id_kelas' => 3, 'nama_kelas' => 'X MIA 3', 'is_aktif' => false],
    ]);
    DB::table('semester')->insert([
        ['id_semester' => 1, 'is_aktif' => true],
        ['id_semester' => 2, 'is_aktif' => false],
    ]);

    DB::table('siswa')->insert([
        ['id_siswa' => 1, 'id_status_siswa' => 1, 'nama_lengkap' => 'Alya', 'nis' => '001', 'nisn' => '1001'],
        ['id_siswa' => 2, 'id_status_siswa' => 1, 'nama_lengkap' => 'Bima', 'nis' => '002', 'nisn' => '1002'],
        ['id_siswa' => 3, 'id_status_siswa' => 1, 'nama_lengkap' => 'Citra', 'nis' => '003', 'nisn' => '1003'],
        ['id_siswa' => 4, 'id_status_siswa' => 1, 'nama_lengkap' => 'Dani', 'nis' => '004', 'nisn' => '1004'],
        ['id_siswa' => 5, 'id_status_siswa' => 1, 'nama_lengkap' => 'Eka', 'nis' => '005', 'nisn' => '1005'],
    ]);

    DB::table('keanggotaan_kelas')->insert([
        ['id_keanggotaan' => 1, 'id_siswa' => 1, 'id_kelas' => 1, 'id_semester' => 1, 'status' => 'aktif'],
        ['id_keanggotaan' => 2, 'id_siswa' => 2, 'id_kelas' => 2, 'id_semester' => 1, 'status' => 'aktif'],
        ['id_keanggotaan' => 3, 'id_siswa' => 3, 'id_kelas' => 1, 'id_semester' => 2, 'status' => 'aktif'],
        ['id_keanggotaan' => 4, 'id_siswa' => 4, 'id_kelas' => 1, 'id_semester' => 1, 'status' => 'pindah'],
        ['id_keanggotaan' => 5, 'id_siswa' => 5, 'id_kelas' => 3, 'id_semester' => 1, 'status' => 'aktif'],
    ]);

    DB::table('kartu_pelajar')->insert([
        [
            'id_kartu' => 1,
            'id_siswa' => 5,
            'nomor_kartu' => 'KARTU-005',
            'tahun_terbit' => 2026,
            'status' => 'aktif',
        ],
        [
            'id_kartu' => 2,
            'id_siswa' => 2,
            'nomor_kartu' => 'KARTU-002',
            'tahun_terbit' => 2026,
            'status' => 'antrean',
        ],
    ]);
}

it('menjaga daftar default semua siswa dan hanya menawarkan kelas aktif pada semester aktif', function () {
    kartuPelajarFilterFixture();

    $response = app(KartuPelajarController::class)->tuIndex(Request::create('/tu/kartu', 'GET'));
    $data = $response->getData();
    $html = $response->render();

    expect($data['students']->pluck('id_siswa')->all())->toBe([1, 3, 4])
        ->and($data['kelas']->pluck('nama_kelas')->all())->toBe(['X MIA 1', 'X MIA 2'])
        ->and($data['selectedClassId'])->toBeNull()
        ->and($data['queue']->pluck('id_kartu')->all())->toBe([2])
        ->and($html)->toContain('name="id_kelas"')
        ->and($html)->toContain('name="id_siswa[]"')
        ->and($html)->toContain('Semua Kelas')
        ->and($html)->toContain('X MIA 1')
        ->and($html)->toContain('Tampilkan siswa')
        ->and($html)->toContain('Terbitkan kartu terpilih')
        ->and($html)->toContain('Antrean cetak')
        ->and($html)->toContain('name="id_kartu[]"')
        ->and($html)->toContain('Cetak PDF kartu terpilih')
        ->and($html)->toContain('KARTU-002');
});

it('membatasi daftar terbitkan kartu ke keanggotaan kelas aktif yang dipilih', function () {
    kartuPelajarFilterFixture();

    $response = app(KartuPelajarController::class)->tuIndex(
        Request::create('/tu/kartu?id_kelas=1', 'GET')
    );
    $data = $response->getData();
    $html = $response->render();

    expect($data['students']->pluck('id_siswa')->all())->toBe([1])
        ->and($data['selectedClassId'])->toBe(1)
        ->and($data['queue']->pluck('id_kartu')->all())->toBe([2])
        ->and($html)->toContain('KARTU-002')
        ->and($html)->toMatch('/<option value="1" selected>X MIA 1<\/option>/');
});

it('menolak filter kelas yang tidak tersedia pada semester aktif', function () {
    kartuPelajarFilterFixture();

    $response = app(KartuPelajarController::class)->tuIndex(
        Request::create('/tu/kartu?id_kelas=999', 'GET')
    );

    expect($response)->toBeInstanceOf(RedirectResponse::class)
        ->and($response->getTargetUrl())->toBe(route('tu.kartu'));
});
