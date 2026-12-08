<?php

use App\Services\RaporLifecycleService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    DB::statement('DROP VIEW IF EXISTS vw_nilai_rata_siswa');

    foreach ([
        'detail_rapor',
        'skala_predikat',
        'mata_pelajaran',
        'periode_penilaian',
        'rapor',
        'keanggotaan_kelas',
        'kelas',
        'semester',
        'tahun_ajaran',
        'siswa',
        'notifikasi',
        'pengguna',
        'role',
    ] as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('siswa', function (Blueprint $table) {
        $table->id('id_siswa');
        $table->unsignedBigInteger('id_pengguna');
    });
    Schema::create('role', function (Blueprint $table) {
        $table->id('id_role');
        $table->string('nama_role');
        $table->string('kode_role');
    });
    Schema::create('pengguna', function (Blueprint $table) {
        $table->id('id_pengguna');
        $table->unsignedBigInteger('id_role');
        $table->string('username');
        $table->string('password_hash');
        $table->boolean('is_aktif')->default(true);
    });
    Schema::create('tahun_ajaran', function (Blueprint $table) {
        $table->id('id_tahun_ajaran');
        $table->string('nama_tahun_ajaran');
    });
    Schema::create('semester', function (Blueprint $table) {
        $table->id('id_semester');
        $table->unsignedBigInteger('id_tahun_ajaran');
        $table->string('nama_semester');
        $table->date('tanggal_mulai');
    });
    Schema::create('kelas', function (Blueprint $table) {
        $table->id('id_kelas');
        $table->string('nama_kelas');
    });
    Schema::create('keanggotaan_kelas', function (Blueprint $table) {
        $table->id('id_keanggotaan');
        $table->unsignedBigInteger('id_siswa');
        $table->unsignedBigInteger('id_kelas');
        $table->unsignedBigInteger('id_semester');
    });
    Schema::create('periode_penilaian', function (Blueprint $table) {
        $table->id('id_periode_penilaian');
        $table->unsignedBigInteger('id_semester');
        $table->unsignedSmallInteger('urutan');
        $table->string('jenis');
        $table->string('label');
        $table->string('judul_rapor');
        $table->string('templat')->default('ringkas');
        $table->date('tanggal_rapor')->nullable();
    });
    Schema::create('rapor', function (Blueprint $table) {
        $table->id('id_rapor');
        $table->unsignedBigInteger('id_keanggotaan');
        $table->unsignedBigInteger('id_semester');
        $table->unsignedBigInteger('id_periode_penilaian');
        $table->string('status');
        $table->timestamp('dirilis_pada')->nullable();
    });

    DB::table('role')->insert(['id_role' => 1, 'nama_role' => 'siswa', 'kode_role' => 'siswa']);
    DB::table('pengguna')->insert([
        ['id_pengguna' => 1, 'id_role' => 1, 'username' => 'student-one', 'password_hash' => 'hash'],
        ['id_pengguna' => 2, 'id_role' => 1, 'username' => 'student-two', 'password_hash' => 'hash'],
    ]);
    DB::table('siswa')->insert([
        ['id_siswa' => 11, 'id_pengguna' => 1],
        ['id_siswa' => 22, 'id_pengguna' => 2],
    ]);
    DB::table('tahun_ajaran')->insert([
        ['id_tahun_ajaran' => 1, 'nama_tahun_ajaran' => '2026/2027'],
        ['id_tahun_ajaran' => 2, 'nama_tahun_ajaran' => '2027/2028'],
    ]);
    DB::table('semester')->insert([
        ['id_semester' => 1, 'id_tahun_ajaran' => 1, 'nama_semester' => 'Ganjil', 'tanggal_mulai' => '2026-07-01'],
        ['id_semester' => 2, 'id_tahun_ajaran' => 2, 'nama_semester' => 'Ganjil', 'tanggal_mulai' => '2027-07-01'],
    ]);
    DB::table('kelas')->insert([
        ['id_kelas' => 1, 'nama_kelas' => 'X IPA 1'],
        ['id_kelas' => 2, 'nama_kelas' => 'X IPA 2'],
    ]);
    DB::table('keanggotaan_kelas')->insert([
        ['id_keanggotaan' => 101, 'id_siswa' => 11, 'id_kelas' => 1, 'id_semester' => 1],
        ['id_keanggotaan' => 202, 'id_siswa' => 22, 'id_kelas' => 2, 'id_semester' => 1],
        ['id_keanggotaan' => 102, 'id_siswa' => 11, 'id_kelas' => 1, 'id_semester' => 2],
    ]);

    $periods = [];
    $standardPeriods = [
        ['sumatif_1', 'Laporan Sumatif 1', 'Laporan Sumatif 1', 'ringkas'],
        ['sumatif_2', 'Laporan Sumatif 2', 'Laporan Sumatif 2', 'ringkas'],
        ['uas', 'UAS', 'UAS (Semester 1)', 'lengkap'],
    ];
    foreach ([1, 2] as $semesterId) {
        foreach ($standardPeriods as $index => [$jenis, $label, $judul, $templat]) {
            $periodId = (($semesterId - 1) * 3) + $index + 1;
            $periods[] = [
                'id_periode_penilaian' => $periodId,
                'id_semester' => $semesterId,
                'urutan' => $index + 1,
                'jenis' => $jenis,
                'label' => $label,
                'judul_rapor' => $semesterId === 2 && $jenis === 'uas'
                    ? 'UAS (Semester 2)'
                    : $judul,
                'templat' => $templat,
            ];
        }
    }
    DB::table('periode_penilaian')->insert($periods);

    DB::table('rapor')->insert([
        [
            'id_rapor' => 100,
            'id_keanggotaan' => 101,
            'id_semester' => 1,
            'id_periode_penilaian' => 1,
            'status' => 'dirilis',
            'dirilis_pada' => '2026-11-01 10:00:00',
        ],
        [
            'id_rapor' => 200,
            'id_keanggotaan' => 202,
            'id_semester' => 1,
            'id_periode_penilaian' => 2,
            'status' => 'dirilis',
            'dirilis_pada' => '2026-11-02 10:00:00',
        ],
    ]);
});

it('shows only its own released report snapshot without averages, predicates, or print actions', function () {
    $this->mock(RaporLifecycleService::class)
        ->shouldReceive('content')
        ->once()
        ->with(100)
        ->andReturn([
            'identitas' => [
                'nama_siswa' => 'Siswa Pertama Fiktif',
                'nis' => 'NIS-001',
                'nisn' => 'NISN-001',
                'nama_kelas' => 'X IPA 1',
                'fase' => 'A',
                'nomor_urut' => 1,
            ],
            'nilai' => [
                [
                    'jenis_baris' => 'mapel',
                    'kelompok' => 'wajib',
                    'urutan' => 1,
                    'nama_mapel' => 'Matematika',
                    'kktp' => 75,
                    'nilai_pengetahuan' => 88,
                    'nilai_tugas' => 92,
                    'deskripsi' => 'Baik dan sudah melebihi capaian tujuan pembelajaran',
                ],
                [
                    'jenis_baris' => 'praktikum',
                    'kelompok' => 'pilihan',
                    'urutan' => 1,
                    'nama_mapel' => 'Biologi',
                    'kktp' => 75,
                    'nilai_pengetahuan' => 93,
                    'nilai_tugas' => null,
                    'deskripsi' => null,
                ],
            ],
            'kepribadian' => [
                'perilaku' => 'A',
                'kerajinan' => 'A',
                'kerapian' => 'A',
                'kebersihan' => 'A',
            ],
            'kehadiran' => ['sakit' => 0, 'izin' => 1, 'alpa' => 0, 'terlambat' => 2],
            'ekstrakurikuler' => [],
            'prestasi' => [],
            'catatan_wali' => 'Catatan untuk siswa pertama.',
        ]);

    $this->withSession([
        'id_pengguna' => 1,
        'username' => 'student-one',
        'role' => 'siswa',
    ])->get(route('siswa.rapor', ['semester' => 1, 'periode' => 1]))
        ->assertOk()
        ->assertSeeText([
            'Siswa Pertama Fiktif',
            'Laporan Sumatif 1',
            'X IPA 1',
            'Fase A',
            'Matematika',
            'Biologi',
            'KKTP',
            'KEPRIBADIAN',
            'Terlambat',
            'Catatan untuk siswa pertama.',
            'Tampilan informasi, bukan dokumen resmi.',
        ])
        ->assertDontSeeText([
            'Catatan untuk siswa kedua.',
            'Rata-rata',
            'Predikat',
            'Verifikasi dokumen',
            'Unduh',
            'Cetak',
        ]);
});

it('shows three semester periods and disables periods that have not been released', function () {
    $this->mock(RaporLifecycleService::class)
        ->shouldReceive('content')
        ->once()
        ->with(100)
        ->andReturn([
            'identitas' => ['nama_siswa' => 'Siswa Pertama Fiktif', 'nama_kelas' => 'X IPA 1'],
            'nilai' => [],
            'kepribadian' => [],
            'kehadiran' => [],
            'ekstrakurikuler' => [],
            'prestasi' => [],
            'catatan_wali' => null,
        ]);

    $response = $this->withSession([
        'id_pengguna' => 1,
        'username' => 'student-one',
        'role' => 'siswa',
    ])->get(route('siswa.rapor'));

    $response->assertOk()
        ->assertSeeText([
            'Laporan Sumatif 1',
            'Laporan Sumatif 2',
            'UAS',
            'Belum dirilis',
        ])
        ->assertDontSeeText(['Harian', 'UTS'])
        ->assertDontSee('periode=2');
});

it('rejects direct requests for another student report and unreleased periods', function () {
    $session = [
        'id_pengguna' => 1,
        'username' => 'student-one',
        'role' => 'siswa',
    ];

    $this->withSession($session)
        ->get('/siswa/rapor/200')
        ->assertNotFound();

    $this->withSession($session)
        ->get(route('siswa.rapor', ['semester' => 1, 'periode' => 2]))
        ->assertNotFound();

    $this->withSession($session)
        ->get(route('siswa.rapor', ['semester' => 2, 'periode' => 7]))
        ->assertNotFound();

    $this->withSession($session)
        ->get(route('siswa.rapor', ['semester' => 999]))
        ->assertNotFound();
});

it('rejects the student PDF report route', function () {
    $this->withSession([
        'id_pengguna' => 1,
        'username' => 'student-one',
        'role' => 'siswa',
    ])->get(route('siswa.rapor.pdf', ['id' => 100]))
        ->assertNotFound();
});
