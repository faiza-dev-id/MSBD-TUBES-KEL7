<?php

use App\Http\Controllers\Api\Akademik\KelasController;
use App\Http\Controllers\LeggerController;
use App\Http\Controllers\RaporLifecycleController;
use App\Services\LeggerService;
use App\Support\TahunAjaranStatus;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    foreach (['keanggotaan_kelas', 'periode_penilaian', 'kelas', 'tingkat', 'semester', 'tahun_ajaran'] as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('tahun_ajaran', function (Blueprint $table): void {
        $table->id('id_tahun_ajaran');
        $table->string('nama_tahun_ajaran');
        $table->date('tanggal_mulai');
        $table->date('tanggal_selesai');
    });
    Schema::create('tingkat', function (Blueprint $table): void {
        $table->id('id_tingkat');
        $table->string('nama_tingkat');
    });
    Schema::create('kelas', function (Blueprint $table): void {
        $table->id('id_kelas');
        $table->unsignedBigInteger('id_tahun_ajaran');
        $table->unsignedBigInteger('id_tingkat');
        $table->string('nama_kelas');
    });
    Schema::create('keanggotaan_kelas', function (Blueprint $table): void {
        $table->id('id_keanggotaan');
        $table->unsignedBigInteger('id_kelas');
        $table->unsignedBigInteger('id_semester');
    });
    Schema::create('semester', function (Blueprint $table): void {
        $table->id('id_semester');
        $table->unsignedBigInteger('id_tahun_ajaran');
        $table->string('nama_semester');
        $table->date('tanggal_mulai');
        $table->date('tanggal_selesai');
        $table->boolean('is_aktif');
    });
    Schema::create('periode_penilaian', function (Blueprint $table): void {
        $table->id('id_periode_penilaian');
        $table->unsignedBigInteger('id_semester');
        $table->string('judul_rapor');
        $table->string('templat')->default('ringkas');
        $table->string('jenis')->default('sumatif_1');
        $table->string('status')->default('draf');
        $table->unsignedInteger('urutan')->default(1);
    });

    DB::table('tahun_ajaran')->insert([
        ['id_tahun_ajaran' => 1, 'nama_tahun_ajaran' => '2025/2026', 'tanggal_mulai' => '2025-07-01', 'tanggal_selesai' => '2026-06-30'],
        ['id_tahun_ajaran' => 2, 'nama_tahun_ajaran' => '2026/2027', 'tanggal_mulai' => '2026-07-01', 'tanggal_selesai' => '2027-06-30'],
        ['id_tahun_ajaran' => 3, 'nama_tahun_ajaran' => '2027/2028', 'tanggal_mulai' => '2027-07-01', 'tanggal_selesai' => '2028-06-30'],
    ]);
    DB::table('tingkat')->insert(['id_tingkat' => 1, 'nama_tingkat' => 'X']);
    DB::table('kelas')->insert([
        ['id_kelas' => 1, 'id_tahun_ajaran' => 1, 'id_tingkat' => 1, 'nama_kelas' => 'X MIA 1'],
        ['id_kelas' => 2, 'id_tahun_ajaran' => 2, 'id_tingkat' => 1, 'nama_kelas' => 'X MIA 1'],
        ['id_kelas' => 3, 'id_tahun_ajaran' => 3, 'id_tingkat' => 1, 'nama_kelas' => 'X MIA 1'],
        ['id_kelas' => 4, 'id_tahun_ajaran' => 2, 'id_tingkat' => 1, 'nama_kelas' => 'X MIA 2'],
    ]);
    DB::table('semester')->insert([
        ['id_semester' => 1, 'id_tahun_ajaran' => 2, 'nama_semester' => 'Ganjil', 'tanggal_mulai' => '2026-07-01', 'tanggal_selesai' => '2026-12-31', 'is_aktif' => true],
        ['id_semester' => 2, 'id_tahun_ajaran' => 2, 'nama_semester' => 'Genap', 'tanggal_mulai' => '2027-01-01', 'tanggal_selesai' => '2027-06-30', 'is_aktif' => false],
        ['id_semester' => 3, 'id_tahun_ajaran' => 1, 'nama_semester' => 'Genap', 'tanggal_mulai' => '2026-01-01', 'tanggal_selesai' => '2026-06-30', 'is_aktif' => false],
        ['id_semester' => 4, 'id_tahun_ajaran' => 3, 'nama_semester' => 'Ganjil', 'tanggal_mulai' => '2027-07-01', 'tanggal_selesai' => '2027-12-31', 'is_aktif' => false],
    ]);
    DB::table('keanggotaan_kelas')->insert([
        ['id_keanggotaan' => 1, 'id_kelas' => 1, 'id_semester' => 3],
        ['id_keanggotaan' => 2, 'id_kelas' => 2, 'id_semester' => 1],
        ['id_keanggotaan' => 3, 'id_kelas' => 3, 'id_semester' => 4],
    ]);
    DB::table('periode_penilaian')->insert([
        ['id_periode_penilaian' => 1, 'id_semester' => 1, 'judul_rapor' => 'Periode berjalan', 'status' => 'draf', 'urutan' => 1],
        ['id_periode_penilaian' => 2, 'id_semester' => 3, 'judul_rapor' => 'Periode arsip', 'status' => 'draf', 'urutan' => 1],
        ['id_periode_penilaian' => 3, 'id_semester' => 4, 'judul_rapor' => 'Periode direncanakan', 'status' => 'draf', 'urutan' => 1],
    ]);

    Carbon::setTestNow('2026-12-07');
});

afterEach(function (): void {
    Carbon::setTestNow();
});

it('derives year status at inclusive date boundaries', function (): void {
    expect(TahunAjaranStatus::dariRentang('2026-07-01', '2027-06-30'))->toBe(TahunAjaranStatus::BERJALAN)
        ->and(TahunAjaranStatus::dariRentang('2027-07-01', '2028-06-30'))->toBe(TahunAjaranStatus::DIRENCANAKAN)
        ->and(TahunAjaranStatus::dariRentang('2025-07-01', '2026-06-30'))->toBe(TahunAjaranStatus::SELESAI)
        ->and(TahunAjaranStatus::dariRentang('2026-12-07', '2026-12-07'))->toBe(TahunAjaranStatus::BERJALAN);
});

it('defaults the class API to the year in progress and exposes archived years only when requested', function (): void {
    $controller = app(KelasController::class);

    $default = $controller->index(Request::create('/api/akademik/kelas', 'GET'))->getData(true);
    $archive = $controller->index(Request::create('/api/akademik/kelas?arsip=1', 'GET'))->getData(true);
    $planned = $controller->index(Request::create('/api/akademik/kelas?id_tahun_ajaran=3', 'GET'))->getData(true);

    expect(array_column($default['data'], 'id_kelas'))->toBe([2])
        ->and(array_column($archive['data'], 'id_kelas'))->toBe([1])
        ->and($planned['data'])->toBeEmpty();
});

it('resolves only an active semester whose dates include today', function (): void {
    expect(TahunAjaranStatus::semesterAktifId())->toBe(1);

    DB::table('semester')->where('id_semester', 1)->update(['is_aktif' => false]);

    expect(TahunAjaranStatus::semesterAktifId())->toBeNull();
});

it('limits legger and report workflow periods to the current year unless the archive filter is selected', function (): void {
    $leggerService = Mockery::mock(LeggerService::class);
    $leggerService->shouldReceive('data')->twice()->andReturn([]);
    $leggerController = app(LeggerController::class);

    $leggerCurrent = $leggerController->index(Request::create('/legger', 'GET'), $leggerService)->getData();
    $leggerArchive = $leggerController->index(Request::create('/legger?arsip=1', 'GET'), $leggerService)->getData();

    expect($leggerCurrent['periods']->pluck('id_periode_penilaian')->all())->toBe([1])
        ->and($leggerCurrent['classes']->pluck('id_kelas')->all())->toBe([2])
        ->and($leggerArchive['periods']->pluck('id_periode_penilaian')->all())->toBe([2])
        ->and($leggerArchive['classes']->pluck('id_kelas')->all())->toBe([1]);

    session(['role_aktif' => 'tu', 'role' => 'tu']);
    $raporController = app(RaporLifecycleController::class);
    $raporCurrent = $raporController->index(Request::create('/tu/rapor/alur', 'GET'))->getData();
    $raporArchive = $raporController->index(Request::create('/tu/rapor/alur?arsip=1', 'GET'))->getData();

    expect($raporCurrent['periods']->pluck('id_periode_penilaian')->all())->toBe([1])
        ->and($raporCurrent['classes']->pluck('id_kelas')->all())->toBe([2])
        ->and($raporArchive['periods']->pluck('id_periode_penilaian')->all())->toBe([2])
        ->and($raporArchive['classes']->pluck('id_kelas')->all())->toBe([1]);
});
