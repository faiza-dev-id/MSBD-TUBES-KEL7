<?php

use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\EnsureRole;
use App\Services\SalinSemesterService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    foreach (['jadwal_pelajaran', 'penugasan_wali_kelas', 'penugasan_mengajar', 'semester', 'tahun_ajaran'] as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('tahun_ajaran', function (Blueprint $table): void {
        $table->id('id_tahun_ajaran');
        $table->string('nama_tahun_ajaran');
        $table->date('tanggal_mulai');
        $table->date('tanggal_selesai');
    });

    Schema::create('semester', function (Blueprint $table): void {
        $table->id('id_semester');
        $table->unsignedBigInteger('id_tahun_ajaran');
        $table->string('nama_semester');
        $table->date('tanggal_mulai');
        $table->date('tanggal_selesai');
        $table->boolean('is_aktif')->default(false);
    });

    Schema::create('penugasan_mengajar', function (Blueprint $table): void {
        $table->id('id_penugasan_mengajar');
        $table->unsignedBigInteger('id_guru');
        $table->unsignedBigInteger('id_rumpun')->nullable();
        $table->unsignedBigInteger('id_mata_pelajaran');
        $table->unsignedBigInteger('id_kelas');
        $table->unsignedBigInteger('id_semester');
        $table->unsignedSmallInteger('jam_per_minggu');
    });

    Schema::create('penugasan_wali_kelas', function (Blueprint $table): void {
        $table->id('id_penugasan_wali_kelas');
        $table->unsignedBigInteger('id_kelas');
        $table->unsignedBigInteger('id_guru');
        $table->unsignedBigInteger('id_semester');
        $table->timestampTz('ditugaskan_pada')->nullable();
    });

    Schema::create('jadwal_pelajaran', function (Blueprint $table): void {
        $table->id('id_jadwal');
        $table->unsignedBigInteger('id_kelas');
        $table->unsignedBigInteger('id_semester');
        $table->unsignedBigInteger('id_mata_pelajaran');
        $table->unsignedBigInteger('id_guru')->nullable();
        $table->unsignedBigInteger('id_penugasan_mengajar')->nullable();
        $table->unsignedSmallInteger('jam_ke');
        $table->unsignedSmallInteger('hari');
        $table->time('jam_mulai');
        $table->time('jam_selesai');
        $table->unsignedBigInteger('id_ruang')->nullable();
        $table->string('ruang')->nullable();
    });

    DB::table('tahun_ajaran')->insert([
        ['id_tahun_ajaran' => 1, 'nama_tahun_ajaran' => '2026/2027', 'tanggal_mulai' => '2026-07-01', 'tanggal_selesai' => '2027-06-30'],
        ['id_tahun_ajaran' => 2, 'nama_tahun_ajaran' => '2027/2028', 'tanggal_mulai' => '2027-07-01', 'tanggal_selesai' => '2028-06-30'],
    ]);

    DB::table('semester')->insert([
        ['id_semester' => 1, 'id_tahun_ajaran' => 1, 'nama_semester' => 'Ganjil', 'tanggal_mulai' => '2026-07-01', 'tanggal_selesai' => '2026-12-31', 'is_aktif' => true],
        ['id_semester' => 2, 'id_tahun_ajaran' => 1, 'nama_semester' => 'Genap', 'tanggal_mulai' => '2027-01-01', 'tanggal_selesai' => '2027-06-30', 'is_aktif' => false],
        ['id_semester' => 3, 'id_tahun_ajaran' => 2, 'nama_semester' => 'Ganjil', 'tanggal_mulai' => '2027-07-01', 'tanggal_selesai' => '2027-12-31', 'is_aktif' => false],
    ]);

    DB::table('penugasan_mengajar')->insert([
        'id_penugasan_mengajar' => 11,
        'id_guru' => 21,
        'id_rumpun' => 31,
        'id_mata_pelajaran' => 41,
        'id_kelas' => 51,
        'id_semester' => 1,
        'jam_per_minggu' => 4,
    ]);
    DB::table('penugasan_wali_kelas')->insert([
        'id_penugasan_wali_kelas' => 61,
        'id_kelas' => 51,
        'id_guru' => 21,
        'id_semester' => 1,
        'ditugaskan_pada' => '2026-07-01 08:00:00',
    ]);
    DB::table('jadwal_pelajaran')->insert([
        'id_jadwal' => 71,
        'id_kelas' => 51,
        'id_semester' => 1,
        'id_mata_pelajaran' => 41,
        'id_guru' => 21,
        'id_penugasan_mengajar' => 11,
        'jam_ke' => 1,
        'hari' => 1,
        'jam_mulai' => '07:30:00',
        'jam_selesai' => '08:15:00',
        'id_ruang' => 81,
        'ruang' => 'Ruang Uji',
    ]);
});

it('previews and copies all three academic datasets to the empty next semester', function (): void {
    $service = app(SalinSemesterService::class);
    $preview = $service->pratinjau(1);

    expect((int) $preview['tujuan']->id_semester)->toBe(2)
        ->and($preview['jumlah_asal'])->toBe(['mengajar' => 1, 'wali' => 1, 'jadwal' => 1])
        ->and($preview['dapat_disalin'])->toBeTrue();

    $hasil = $service->salin(1);

    expect($hasil['status'])->toBe('disalin')
        ->and(DB::table('penugasan_mengajar')->where('id_semester', 2)->count())->toBe(1)
        ->and(DB::table('penugasan_wali_kelas')->where('id_semester', 2)->count())->toBe(1)
        ->and(DB::table('jadwal_pelajaran')->where('id_semester', 2)->count())->toBe(1);

    $assignmentId = DB::table('penugasan_mengajar')
        ->where('id_semester', 2)
        ->value('id_penugasan_mengajar');
    expect((int) DB::table('jadwal_pelajaran')->where('id_semester', 2)->value('id_penugasan_mengajar'))
        ->toBe((int) $assignmentId);
});

it('does not duplicate data when the same semester copy is requested again', function (): void {
    $service = app(SalinSemesterService::class);
    $service->salin(1);

    $hasil = $service->salin(1);

    expect($hasil['status'])->toBe('tujuan_sudah_terisi')
        ->and(DB::table('penugasan_mengajar')->where('id_semester', 2)->count())->toBe(1)
        ->and(DB::table('penugasan_wali_kelas')->where('id_semester', 2)->count())->toBe(1)
        ->and(DB::table('jadwal_pelajaran')->where('id_semester', 2)->count())->toBe(1);
});

it('leaves a partially populated target unchanged and does not copy other datasets', function (): void {
    DB::table('penugasan_wali_kelas')->insert([
        'id_penugasan_wali_kelas' => 62,
        'id_kelas' => 52,
        'id_guru' => 22,
        'id_semester' => 2,
    ]);

    $hasil = app(SalinSemesterService::class)->salin(1);

    expect($hasil['status'])->toBe('tujuan_sudah_terisi')
        ->and(DB::table('penugasan_mengajar')->where('id_semester', 2)->count())->toBe(0)
        ->and(DB::table('penugasan_wali_kelas')->where('id_semester', 2)->count())->toBe(1)
        ->and(DB::table('jadwal_pelajaran')->where('id_semester', 2)->count())->toBe(0);
});

it('does not select a semester from another academic year as the next semester', function (): void {
    expect(app(SalinSemesterService::class)->pratinjau(2)['tujuan'])->toBeNull();
});

it('renders the selected semester copy preview', function (): void {
    $response = $this->withoutMiddleware([EnsureRole::class, CheckPermission::class])
        ->withoutVite()
        ->get(route('akademik.semester.salin', ['semester_asal' => 1]));

    $response->assertOk()
        ->assertSee('Ganjil 2026/2027')
        ->assertSee('Genap 2026/2027')
        ->assertSee('Penugasan mengajar')
        ->assertSee('1 baris akan disalin');
});
