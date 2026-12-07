<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    foreach ([
        'detail_absensi',
        'sesi_absensi',
        'izin_hari_penuh',
        'kalender_akademik',
        'jadwal_pelajaran',
        'status_kehadiran',
        'keanggotaan_kelas',
        'penugasan_wali_kelas',
        'mata_pelajaran',
        'kelas',
        'semester',
        'guru',
        'siswa',
        'pengguna',
        'role',
    ] as $table) {
        Schema::dropIfExists($table);
    }

    DB::table('role_hak_akses')->delete();
    DB::table('pengguna_role')->delete();
    DB::table('hak_akses')->delete();
    Cache::flush();

    Schema::create('role', function (Blueprint $table): void {
        $table->id('id_role');
        $table->string('nama_role');
        $table->string('kode_role');
    });
    Schema::create('pengguna', function (Blueprint $table): void {
        $table->id('id_pengguna');
        $table->unsignedBigInteger('id_role');
        $table->string('username');
        $table->string('password_hash');
        $table->boolean('is_aktif')->default(true);
    });
    Schema::create('guru', function (Blueprint $table): void {
        $table->id('id_guru');
        $table->unsignedBigInteger('id_pengguna');
        $table->string('nama_guru');
        $table->boolean('is_aktif')->default(true);
    });
    Schema::create('semester', function (Blueprint $table): void {
        $table->id('id_semester');
        $table->string('nama_semester');
        $table->date('tanggal_mulai');
        $table->date('tanggal_selesai')->nullable();
        $table->boolean('is_aktif')->default(true);
    });
    Schema::create('kelas', function (Blueprint $table): void {
        $table->id('id_kelas');
        $table->string('nama_kelas');
    });
    Schema::create('siswa', function (Blueprint $table): void {
        $table->id('id_siswa');
        $table->unsignedBigInteger('id_pengguna')->nullable();
        $table->string('nama_lengkap');
        $table->string('nisn')->nullable();
    });
    Schema::create('keanggotaan_kelas', function (Blueprint $table): void {
        $table->id('id_keanggotaan');
        $table->unsignedBigInteger('id_siswa');
        $table->unsignedBigInteger('id_kelas');
        $table->unsignedBigInteger('id_semester');
        $table->date('tanggal_mulai')->nullable();
        $table->date('tanggal_selesai')->nullable();
        $table->string('status');
    });
    Schema::create('penugasan_wali_kelas', function (Blueprint $table): void {
        $table->id('id_penugasan_wali_kelas');
        $table->unsignedBigInteger('id_guru');
        $table->unsignedBigInteger('id_kelas');
        $table->unsignedBigInteger('id_semester');
    });
    Schema::create('mata_pelajaran', function (Blueprint $table): void {
        $table->id('id_mata_pelajaran');
        $table->string('nama_mapel');
        $table->string('jenis');
    });
    Schema::create('jadwal_pelajaran', function (Blueprint $table): void {
        $table->id('id_jadwal');
        $table->unsignedBigInteger('id_kelas');
        $table->unsignedBigInteger('id_semester');
        $table->unsignedBigInteger('id_mata_pelajaran');
        $table->unsignedBigInteger('id_guru');
        $table->unsignedBigInteger('id_penugasan_mengajar');
        $table->unsignedSmallInteger('hari');
        $table->unsignedSmallInteger('jam_ke');
        $table->time('jam_mulai');
        $table->time('jam_selesai');
    });
    Schema::create('kalender_akademik', function (Blueprint $table): void {
        $table->date('tanggal')->primary();
        $table->string('jenis');
    });
    Schema::create('status_kehadiran', function (Blueprint $table): void {
        $table->id('id_status_hadir');
        $table->string('kode')->unique();
        $table->string('nama_status');
    });
    Schema::create('sesi_absensi', function (Blueprint $table): void {
        $table->id('id_sesi');
        $table->unsignedBigInteger('id_jadwal')->nullable();
        $table->unsignedBigInteger('id_kelas');
        $table->unsignedBigInteger('id_semester');
        $table->unsignedBigInteger('id_guru_pencatat');
        $table->date('tanggal');
        $table->time('jam_dibuka')->nullable();
        $table->time('jam_ditutup')->nullable();
        $table->string('status_sesi');
        $table->unique(['id_jadwal', 'tanggal']);
    });
    Schema::create('detail_absensi', function (Blueprint $table): void {
        $table->id('id_detail_absensi');
        $table->unsignedBigInteger('id_sesi');
        $table->unsignedBigInteger('id_siswa');
        $table->unsignedBigInteger('id_status_hadir');
        $table->time('waktu_tiba')->nullable();
        $table->date('tanggal');
        $table->text('keterangan')->nullable();
        $table->timestamp('waktu_dicatat')->nullable();
        $table->unique(['id_sesi', 'id_siswa']);
    });
    Schema::create('izin_hari_penuh', function (Blueprint $table): void {
        $table->id('id_izin');
        $table->unsignedBigInteger('id_siswa');
        $table->date('tanggal');
        $table->string('status');
        $table->text('keterangan');
        $table->unsignedBigInteger('id_pencatat');
        $table->unique(['id_siswa', 'tanggal']);
    });

    DB::table('role')->insert([
        ['id_role' => 1, 'nama_role' => 'wali_kelas', 'kode_role' => 'wali_kelas'],
        ['id_role' => 2, 'nama_role' => 'guru_mapel', 'kode_role' => 'guru_mapel'],
        ['id_role' => 3, 'nama_role' => 'siswa', 'kode_role' => 'siswa'],
    ]);
    DB::table('pengguna')->insert([
        ['id_pengguna' => 1, 'id_role' => 1, 'username' => 'wali-p4', 'password_hash' => 'hash', 'is_aktif' => true],
        ['id_pengguna' => 2, 'id_role' => 2, 'username' => 'guru-p4', 'password_hash' => 'hash', 'is_aktif' => true],
    ]);
    DB::table('pengguna_role')->insert([
        ['id_pengguna' => 1, 'id_role' => 1, 'sumber' => 'manual', 'dibuat_pada' => now()],
        ['id_pengguna' => 2, 'id_role' => 2, 'sumber' => 'manual', 'dibuat_pada' => now()],
    ]);
    DB::table('hak_akses')->insert([
        ['id_hak_akses' => 1, 'kode' => 'absensi.izin_hari_penuh', 'nama' => 'Izin sehari', 'modul' => 'absensi'],
        ['id_hak_akses' => 2, 'kode' => 'absensi.isi_sesi', 'nama' => 'Isi sesi', 'modul' => 'absensi'],
        ['id_hak_akses' => 3, 'kode' => 'absensi.koreksi', 'nama' => 'Koreksi absensi', 'modul' => 'absensi'],
    ]);
    DB::table('role_hak_akses')->insert([
        ['id_role' => 1, 'id_hak_akses' => 1],
        ['id_role' => 1, 'id_hak_akses' => 3],
        ['id_role' => 2, 'id_hak_akses' => 2],
    ]);
    DB::table('guru')->insert([
        ['id_guru' => 1, 'id_pengguna' => 1, 'nama_guru' => 'Wali Fiktif', 'is_aktif' => true],
        ['id_guru' => 2, 'id_pengguna' => 2, 'nama_guru' => 'Guru Fiktif', 'is_aktif' => true],
    ]);

    $tanggalMulai = today()->subDays(30)->toDateString();
    $tanggalSelesai = today()->addDays(30)->toDateString();
    DB::table('semester')->insert([
        'id_semester' => 1,
        'nama_semester' => 'Semester Fiktif',
        'tanggal_mulai' => $tanggalMulai,
        'tanggal_selesai' => $tanggalSelesai,
        'is_aktif' => true,
    ]);
    DB::table('kelas')->insert(['id_kelas' => 1, 'nama_kelas' => 'X Fiktif']);
    DB::table('siswa')->insert([
        'id_siswa' => 11,
        'nama_lengkap' => 'Siswa Fiktif',
        'nisn' => '0000000011',
    ]);
    DB::table('keanggotaan_kelas')->insert([
        'id_siswa' => 11,
        'id_kelas' => 1,
        'id_semester' => 1,
        'tanggal_mulai' => $tanggalMulai,
        'tanggal_selesai' => $tanggalSelesai,
        'status' => 'aktif',
    ]);
    DB::table('penugasan_wali_kelas')->insert([
        'id_guru' => 1,
        'id_kelas' => 1,
        'id_semester' => 1,
    ]);
    DB::table('mata_pelajaran')->insert(['id_mata_pelajaran' => 1, 'nama_mapel' => 'Matematika', 'jenis' => 'akademik']);
    DB::table('status_kehadiran')->insert([
        ['id_status_hadir' => 1, 'kode' => 'H', 'nama_status' => 'Hadir'],
        ['id_status_hadir' => 2, 'kode' => 'S', 'nama_status' => 'Sakit'],
        ['id_status_hadir' => 3, 'kode' => 'I', 'nama_status' => 'Izin'],
        ['id_status_hadir' => 4, 'kode' => 'A', 'nama_status' => 'Alpa'],
        ['id_status_hadir' => 5, 'kode' => 'T', 'nama_status' => 'Terlambat'],
    ]);

    $date = Carbon::parse(today()->subDay());
    while ($date->isWeekend()) {
        $date->subDay();
    }
    $this->attendanceDate = $date->toDateString();

    DB::table('jadwal_pelajaran')->insert([
        [
            'id_jadwal' => 1,
            'id_kelas' => 1,
            'id_semester' => 1,
            'id_mata_pelajaran' => 1,
            'id_guru' => 2,
            'id_penugasan_mengajar' => 1,
            'hari' => $date->dayOfWeekIso,
            'jam_ke' => 1,
            'jam_mulai' => '07:00',
            'jam_selesai' => '07:40',
        ],
        [
            'id_jadwal' => 2,
            'id_kelas' => 1,
            'id_semester' => 1,
            'id_mata_pelajaran' => 1,
            'id_guru' => 2,
            'id_penugasan_mengajar' => 1,
            'hari' => $date->dayOfWeekIso,
            'jam_ke' => 2,
            'jam_mulai' => '07:40',
            'jam_selesai' => '08:20',
        ],
    ]);
});

it('records all students and copies the first session to the contiguous same-subject slot', function () {
    $this->withSession([
        'id_pengguna' => 2,
        'username' => 'guru-p4',
        'role' => 'guru_mapel',
    ])->get(route('guru.absensi', [
        'tanggal' => $this->attendanceDate,
        'id_jadwal' => 1,
    ]))
        ->assertOk()
        ->assertSee('Absensi per Jam')
        ->assertSee('Siswa Fiktif')
        ->assertSee('value="H" selected', false);

    $this->withSession([
        'id_pengguna' => 2,
        'username' => 'guru-p4',
        'role' => 'guru_mapel',
    ])->from(route('guru.absensi', ['tanggal' => $this->attendanceDate, 'id_jadwal' => 1]))
        ->post(route('guru.absensi.simpan'), [
            'id_jadwal' => 1,
            'tanggal' => $this->attendanceDate,
            'status' => [11 => 'T'],
            'waktu_tiba' => [11 => '07:12'],
            'keterangan' => [11 => 'Datang terlambat'],
            'salin_ke_jam_berikutnya' => 1,
        ])
        ->assertRedirect(route('guru.absensi', ['tanggal' => $this->attendanceDate, 'id_jadwal' => 2]))
        ->assertSessionHas('success', 'Absensi tersimpan dan diterapkan ke jam berikutnya.');

    $this->assertDatabaseCount('sesi_absensi', 2);
    $this->assertDatabaseCount('detail_absensi', 2);
    $this->assertDatabaseHas('detail_absensi', [
        'id_sesi' => DB::table('sesi_absensi')->where('id_jadwal', 2)->value('id_sesi'),
        'id_siswa' => 11,
        'id_status_hadir' => 5,
        'waktu_tiba' => '07:12',
    ]);
});

it('prefills a full-day sick note in each teacher attendance session', function () {
    DB::table('izin_hari_penuh')->insert([
        'id_siswa' => 11,
        'tanggal' => $this->attendanceDate,
        'status' => 'S',
        'keterangan' => 'Sakit sepanjang hari',
        'id_pencatat' => 1,
    ]);

    $this->withSession([
        'id_pengguna' => 2,
        'username' => 'guru-p4',
        'role' => 'guru_mapel',
    ])->get(route('guru.absensi', [
        'tanggal' => $this->attendanceDate,
        'id_jadwal' => 1,
    ]))
        ->assertOk()
        ->assertSee('Prefill sakit sehari')
        ->assertSee('value="S" selected', false);
});

it('rejects a future attendance date without creating a session', function () {
    $tanggal = today()->addDay()->toDateString();

    $this->withSession([
        'id_pengguna' => 2,
        'username' => 'guru-p4',
        'role' => 'guru_mapel',
    ])->from(route('guru.absensi'))
        ->post(route('guru.absensi.simpan'), [
            'id_jadwal' => 1,
            'tanggal' => $tanggal,
            'status' => [11 => 'H'],
        ])
        ->assertSessionHasErrors('tanggal');

    $this->assertDatabaseCount('sesi_absensi', 0);
});

it('allows a homeroom teacher to record full-day leave for their own student', function () {
    $this->withSession([
        'id_pengguna' => 1,
        'username' => 'wali-p4',
        'role' => 'wali_kelas',
    ])->from(route('wali.izin-hari-penuh', ['tanggal' => $this->attendanceDate]))
        ->post(route('wali.izin-hari-penuh.simpan'), [
            'id_kelas' => 1,
            'id_siswa' => 11,
            'tanggal' => $this->attendanceDate,
            'status' => 'I',
            'keterangan' => 'Izin keluarga',
        ])
        ->assertRedirect(route('wali.izin-hari-penuh', [
            'tanggal' => $this->attendanceDate,
            'id_kelas' => 1,
        ]))
        ->assertSessionHas('success', 'Izin/sakit sehari berhasil disimpan.');

    $this->assertDatabaseHas('izin_hari_penuh', [
        'id_siswa' => 11,
        'tanggal' => $this->attendanceDate,
        'status' => 'I',
        'id_pencatat' => 1,
    ]);
});
