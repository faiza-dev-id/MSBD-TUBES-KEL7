<?php

use App\Http\Controllers\Tu\KelasController;
use App\Support\KelasOperasional;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    Carbon::setTestNow('2026-12-07 12:00:00');
    foreach ([
        'keanggotaan_kelas',
        'kelas_mapel',
        'penugasan_mengajar',
        'penugasan_wali_kelas',
        'jadwal_pelajaran',
        'kelas',
        'tahun_ajaran',
        'semester',
        'tingkat',
        'jurusan',
        'guru',
        'pengguna_role',
        'pengguna',
        'role',
    ] as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('tahun_ajaran', function (Blueprint $table): void {
        $table->id('id_tahun_ajaran');
        $table->string('nama_tahun_ajaran');
        $table->date('tanggal_mulai');
        $table->date('tanggal_selesai');
        $table->boolean('is_aktif');
    });
    Schema::create('semester', function (Blueprint $table): void {
        $table->id('id_semester');
        $table->unsignedBigInteger('id_tahun_ajaran');
        $table->string('nama_semester');
        $table->date('tanggal_mulai');
        $table->date('tanggal_selesai');
        $table->boolean('is_aktif');
    });
    Schema::create('tingkat', function (Blueprint $table): void {
        $table->id('id_tingkat');
        $table->string('nama_tingkat');
        $table->unsignedInteger('urutan');
    });
    Schema::create('jurusan', function (Blueprint $table): void {
        $table->id('id_jurusan');
        $table->string('kode_jurusan');
        $table->string('nama_jurusan');
        $table->boolean('is_aktif');
    });
    Schema::create('kelas', function (Blueprint $table): void {
        $table->id('id_kelas');
        $table->unsignedBigInteger('id_tahun_ajaran');
        $table->unsignedBigInteger('id_tingkat');
        $table->unsignedBigInteger('id_jurusan');
        $table->string('nama_kelas');
        $table->string('nama_cetak');
        $table->unsignedSmallInteger('nomor_paralel');
        $table->unsignedInteger('kapasitas')->nullable();
        $table->boolean('is_aktif');
    });
    foreach (['keanggotaan_kelas', 'kelas_mapel', 'penugasan_mengajar', 'jadwal_pelajaran'] as $tableName) {
        Schema::create($tableName, function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('id_kelas');
            $table->unsignedBigInteger('id_semester')->nullable();
            $table->unsignedBigInteger('id_guru')->nullable();
            $table->unsignedBigInteger('id_siswa')->nullable();
            $table->string('status')->nullable();
            $table->timestamp('ditugaskan_pada')->nullable();
        });
    }
    Schema::create('penugasan_wali_kelas', function (Blueprint $table): void {
        $table->id('id_penugasan_wali_kelas');
        $table->unsignedBigInteger('id_kelas');
        $table->unsignedBigInteger('id_semester')->nullable();
        $table->unsignedBigInteger('id_guru')->nullable();
        $table->timestamp('ditugaskan_pada')->nullable();
    });
    Schema::create('guru', function (Blueprint $table): void {
        $table->id('id_guru');
        $table->unsignedBigInteger('id_pengguna');
        $table->string('nama_guru');
        $table->boolean('is_aktif');
    });
    Schema::create('pengguna', function (Blueprint $table): void {
        $table->id('id_pengguna');
        $table->unsignedBigInteger('id_role');
        $table->boolean('is_aktif');
    });
    Schema::create('pengguna_role', function (Blueprint $table): void {
        $table->unsignedBigInteger('id_pengguna');
        $table->unsignedBigInteger('id_role');
        $table->string('sumber');
    });
    Schema::create('role', function (Blueprint $table): void {
        $table->id('id_role');
        $table->string('nama_role');
    });

    DB::table('tahun_ajaran')->insert([
        'id_tahun_ajaran' => 1,
        'nama_tahun_ajaran' => '2026/2027',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2027-06-30',
        'is_aktif' => true,
    ]);
    DB::table('semester')->insert([
        'id_semester' => 1,
        'id_tahun_ajaran' => 1,
        'nama_semester' => 'Ganjil',
        'tanggal_mulai' => '2026-07-01',
        'tanggal_selesai' => '2026-12-31',
        'is_aktif' => true,
    ]);
    DB::table('tingkat')->insert([
        'id_tingkat' => 1,
        'nama_tingkat' => 'X',
        'urutan' => 1,
    ]);
    DB::table('jurusan')->insert([
        'id_jurusan' => 1,
        'kode_jurusan' => 'MIA',
        'nama_jurusan' => 'Matematika dan Ilmu Alam',
        'is_aktif' => true,
    ]);
    DB::table('kelas')->insert([
        ['id_kelas' => 1, 'id_tahun_ajaran' => 1, 'id_tingkat' => 1, 'id_jurusan' => 1, 'nama_kelas' => 'X MIA 1', 'nama_cetak' => 'X MIA 1', 'nomor_paralel' => 1, 'is_aktif' => true],
        ['id_kelas' => 2, 'id_tahun_ajaran' => 1, 'id_tingkat' => 1, 'id_jurusan' => 1, 'nama_kelas' => 'X MIA 2', 'nama_cetak' => 'X MIA 2', 'nomor_paralel' => 2, 'is_aktif' => true],
        ['id_kelas' => 3, 'id_tahun_ajaran' => 1, 'id_tingkat' => 1, 'id_jurusan' => 1, 'nama_kelas' => 'X MIA 3', 'nama_cetak' => 'X MIA 3', 'nomor_paralel' => 3, 'is_aktif' => true],
        ['id_kelas' => 4, 'id_tahun_ajaran' => 1, 'id_tingkat' => 1, 'id_jurusan' => 1, 'nama_kelas' => 'X MIA 4', 'nama_cetak' => 'X MIA 4', 'nomor_paralel' => 4, 'is_aktif' => true],
        ['id_kelas' => 5, 'id_tahun_ajaran' => 1, 'id_tingkat' => 1, 'id_jurusan' => 1, 'nama_kelas' => 'X MIA 5', 'nama_cetak' => 'X MIA 5', 'nomor_paralel' => 5, 'is_aktif' => true],
        ['id_kelas' => 6, 'id_tahun_ajaran' => 1, 'id_tingkat' => 1, 'id_jurusan' => 1, 'nama_kelas' => 'X MIA 6', 'nama_cetak' => 'X MIA 6', 'nomor_paralel' => 6, 'is_aktif' => true],
    ]);
    DB::table('keanggotaan_kelas')->insert(['id_kelas' => 1, 'id_semester' => 1, 'id_siswa' => 1, 'status' => 'aktif']);
    DB::table('kelas_mapel')->insert(['id_kelas' => 2]);
    DB::table('penugasan_mengajar')->insert(['id_kelas' => 3]);
    DB::table('penugasan_wali_kelas')->insert(['id_kelas' => 4, 'id_semester' => 1]);
    DB::table('jadwal_pelajaran')->insert(['id_kelas' => 5, 'id_semester' => 1]);

    DB::table('role')->insert(['id_role' => 1, 'nama_role' => 'wali_kelas']);
    DB::table('pengguna')->insert(['id_pengguna' => 1, 'id_role' => 1, 'is_aktif' => true]);
    DB::table('pengguna_role')->insert(['id_pengguna' => 1, 'id_role' => 1, 'sumber' => 'manual']);
    DB::table('guru')->insert(['id_guru' => 1, 'id_pengguna' => 1, 'nama_guru' => 'Guru Uji', 'is_aktif' => true]);
    DB::table('penugasan_wali_kelas')->insert(['id_kelas' => 1, 'id_semester' => 1, 'id_guru' => 1]);
});

afterEach(function (): void {
    Carbon::setTestNow();
});

it('treats a class as operational when any membership or academic assignment exists', function (): void {
    $query = DB::table('kelas as k')->select('k.id_kelas');
    KelasOperasional::batasi($query, 'k');

    expect($query->orderBy('k.id_kelas')->pluck('id_kelas')->all())->toBe([1, 2, 3, 4, 5]);
});

it('shows empty classes only when the class management all-classes filter is selected', function (): void {
    $controller = app(KelasController::class);
    $operational = $controller->index(Request::create('/akademik/kelas', 'GET', ['semester' => 1]));
    $allClasses = $controller->index(Request::create('/akademik/kelas', 'GET', [
        'semester' => 1,
        'semua_kelas' => 1,
    ]));

    expect($operational->getData()['kelas']->pluck('id_kelas')->all())->toBe([1, 2, 3, 4, 5])
        ->and($allClasses->getData()['kelas']->pluck('id_kelas')->all())->toBe([1, 2, 3, 4, 5, 6])
        ->and($allClasses->getData()['semuaKelas'])->toBeTrue();
});
