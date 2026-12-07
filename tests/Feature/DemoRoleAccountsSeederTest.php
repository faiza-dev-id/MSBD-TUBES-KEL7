<?php

use Database\Seeders\DemoRoleAccountsSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    app()->detectEnvironment(fn () => 'local');
    Config::set('demo.role_password', str_repeat('D', 24));

    Schema::dropIfExists('siswa');
    Schema::dropIfExists('status_siswa');
    Schema::dropIfExists('pengguna_role');
    Schema::dropIfExists('guru');
    Schema::dropIfExists('staf');
    Schema::dropIfExists('pengguna');
    Schema::dropIfExists('role');
    foreach ([
        'ppdb_orang_tua',
        'ppdb_periodik',
        'ppdb_alamat',
        'pendaftaran_ppdb',
        'pekerjaan',
        'agama',
        'kelas',
        'tahun_ajaran',
    ] as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('role', function (Blueprint $table) {
        $table->id('id_role');
        $table->string('nama_role')->unique();
        $table->string('deskripsi')->nullable();
    });

    Schema::create('pengguna', function (Blueprint $table) {
        $table->id('id_pengguna');
        $table->unsignedBigInteger('id_role');
        $table->string('username')->unique();
        $table->string('password_hash');
        $table->boolean('is_aktif')->default(true);
        $table->timestamp('terakhir_login')->nullable();
        $table->timestamp('dibuat_pada')->nullable();
        $table->timestamp('diubah_pada')->nullable();
    });

    Schema::create('pengguna_role', function (Blueprint $table) {
        $table->unsignedBigInteger('id_pengguna');
        $table->unsignedBigInteger('id_role');
        $table->string('sumber');
        $table->timestamp('dibuat_pada')->nullable();
        $table->primary(['id_pengguna', 'id_role']);
    });

    Schema::create('staf', function (Blueprint $table) {
        $table->id('id_staf');
        $table->unsignedBigInteger('id_pengguna')->unique();
        $table->string('nama_staf');
        $table->string('jabatan');
        $table->boolean('is_aktif')->default(true);
    });

    Schema::create('guru', function (Blueprint $table) {
        $table->id('id_guru');
        $table->unsignedBigInteger('id_pengguna')->unique();
        $table->string('nip')->nullable()->unique();
        $table->string('nama_guru');
        $table->boolean('is_aktif')->default(true);
    });

    Schema::create('status_siswa', function (Blueprint $table) {
        $table->id('id_status_siswa');
        $table->string('kode_status')->unique();
    });

    Schema::create('siswa', function (Blueprint $table) {
        $table->id('id_siswa');
        $table->unsignedBigInteger('id_pengguna')->nullable()->unique();
        $table->unsignedBigInteger('id_status_siswa')->nullable();
        $table->string('nis')->nullable()->unique();
        $table->string('nisn')->nullable()->unique();
        $table->string('nama_lengkap');
        $table->char('jenis_kelamin', 1)->nullable();
        $table->timestamp('dibuat_pada')->nullable();
        $table->timestamp('diubah_pada')->nullable();
    });

    Schema::create('tahun_ajaran', function (Blueprint $table) {
        $table->id('id_tahun_ajaran');
        $table->string('nama_tahun_ajaran');
    });

    Schema::create('kelas', function (Blueprint $table) {
        $table->id('id_kelas');
        $table->unsignedBigInteger('id_tahun_ajaran');
        $table->string('nama_kelas');
    });

    Schema::create('agama', function (Blueprint $table) {
        $table->id('id_agama');
        $table->string('nama_agama');
    });

    Schema::create('pekerjaan', function (Blueprint $table) {
        $table->id('id_pekerjaan');
        $table->string('nama_pekerjaan');
    });

    Schema::create('pendaftaran_ppdb', function (Blueprint $table) {
        $table->id('id_pendaftaran');
        $table->string('nomor_pendaftaran');
        $table->string('nama_calon_siswa');
        $table->string('nisn');
        $table->date('tanggal_lahir');
        $table->string('sekolah_asal');
        $table->text('alamat');
        $table->string('no_telepon');
        $table->string('status_pendaftaran');
        $table->text('catatan_verifikasi')->nullable();
        $table->unsignedBigInteger('id_pengguna_pemeriksa')->nullable();
        $table->timestampTz('diajukan_pada')->nullable();
        $table->timestampTz('diperiksa_pada')->nullable();
        $table->string('jenis_kelamin');
        $table->string('nik');
        $table->string('no_kk');
        $table->string('tempat_lahir');
        $table->string('email');
        $table->unsignedBigInteger('id_agama');
        $table->string('jenjang_tujuan');
        $table->string('kelas_tujuan');
        $table->string('tahun_pelajaran');
        $table->string('nis');
        $table->string('nama_ortu_wali');
        $table->boolean('persetujuan_ortu');
        $table->boolean('pernyataan');
        $table->unsignedBigInteger('id_kelas_diterima');
        $table->string('pendaftaran_untuk');
        $table->string('no_seri_skhun');
        $table->string('tahun_skhun');
        $table->string('no_seri_ijazah');
        $table->string('tahun_ijazah');
        $table->string('no_peserta_ujian');
        $table->string('hobi');
        $table->string('cita_cita');
        $table->integer('anak_ke');
        $table->string('status_keluarga');
        $table->string('berkebutuhan_khusus');
        $table->string('tempat_tinggal');
        $table->string('moda_transportasi');
        $table->string('penerima_kps');
        $table->string('no_kps')->nullable();
        $table->string('kewarganegaraan');
        $table->string('negara')->nullable();
        $table->string('layak_pip');
        $table->string('alasan_pip');
        $table->integer('langkah_terakhir');
    });

    Schema::create('ppdb_alamat', function (Blueprint $table) {
        $table->unsignedBigInteger('id_pendaftaran')->primary();
        $table->string('jalan');
        $table->string('rt');
        $table->string('rw');
        $table->string('kelurahan');
        $table->string('kecamatan');
        $table->string('kota');
        $table->string('provinsi');
        $table->string('dusun')->nullable();
        $table->string('kode_pos');
        $table->string('telp');
        $table->string('no_hp');
    });

    Schema::create('ppdb_periodik', function (Blueprint $table) {
        $table->unsignedBigInteger('id_pendaftaran')->primary();
        $table->integer('tinggi_badan');
        $table->integer('berat_badan');
        $table->string('gol_darah');
        $table->string('jarak');
        $table->decimal('jarak_km', 5, 2);
        $table->integer('waktu_tempuh_jam');
        $table->integer('waktu_tempuh_menit');
        $table->integer('jumlah_saudara');
    });

    Schema::create('ppdb_orang_tua', function (Blueprint $table) {
        $table->id('id_ppdb_orang_tua');
        $table->unsignedBigInteger('id_pendaftaran');
        $table->string('hubungan');
        $table->string('nama_lengkap');
        $table->string('nik');
        $table->string('tempat_lahir');
        $table->date('tanggal_lahir');
        $table->string('pendidikan');
        $table->unsignedBigInteger('id_pekerjaan')->nullable();
        $table->string('penghasilan');
        $table->string('berkebutuhan_khusus');
        $table->string('no_telepon');
        $table->text('alamat');
    });
});

it('creates idempotent demo accounts and links the student account to its student record', function () {
    $roleNames = ['siswa', 'tu', 'kepsek', 'wali_kelas', 'admin', 'pks_kurikulum', 'pks_kesiswaan', 'pks_sarpras', 'guru_mapel'];
    foreach ($roleNames as $index => $roleName) {
        DB::table('role')->insert([
            'id_role' => $index + 1,
            'nama_role' => $roleName,
            'deskripsi' => $roleName,
        ]);
    }
    DB::table('status_siswa')->insert(['id_status_siswa' => 1, 'kode_status' => 'aktif']);
    DB::table('tahun_ajaran')->insert(['id_tahun_ajaran' => 1, 'nama_tahun_ajaran' => '2026/2027']);
    DB::table('kelas')->insert(['id_kelas' => 1, 'id_tahun_ajaran' => 1, 'nama_kelas' => 'XII MIA 7']);
    DB::table('agama')->insert(['id_agama' => 1, 'nama_agama' => 'Kristen']);
    DB::table('pekerjaan')->insert([
        ['id_pekerjaan' => 1, 'nama_pekerjaan' => 'Karyawan Swasta'],
        ['id_pekerjaan' => 2, 'nama_pekerjaan' => 'Ibu Rumah Tangga'],
    ]);

    $this->seed(DemoRoleAccountsSeeder::class);
    $this->seed(DemoRoleAccountsSeeder::class);

    $studentUser = DB::table('pengguna')->where('username', 'demo_siswa')->first();

    $this->assertDatabaseCount('pengguna', 17);
    $this->assertDatabaseCount('siswa', 2);
    $this->assertDatabaseHas('pengguna', ['username' => 'demo_tu', 'id_role' => 2, 'is_aktif' => true]);
    $this->assertDatabaseHas('pengguna', ['username' => 'demo_kepsek', 'id_role' => 3, 'is_aktif' => true]);
    $this->assertDatabaseHas('pengguna', ['username' => 'demo_wali_kelas', 'id_role' => 4, 'is_aktif' => true]);
    $this->assertDatabaseHas('pengguna_role', ['id_pengguna' => DB::table('pengguna')->where('username', 'demo_kepsek')->value('id_pengguna'), 'id_role' => 9, 'sumber' => 'manual']);
    $this->assertDatabaseHas('staf', ['nama_staf' => 'Drs. Kusno', 'jabatan' => 'Kepala Sekolah']);
    $this->assertDatabaseHas('siswa', [
        'id_pengguna' => $studentUser->id_pengguna,
        'id_status_siswa' => 1,
        'nis' => 'DEMO-0001',
        'nisn' => '9999999999',
    ]);
    $this->assertDatabaseHas('pendaftaran_ppdb', [
        'nisn' => '9999999998',
        'status_pendaftaran' => 'diterima',
        'kelas_tujuan' => 'XII MIA 7',
        'id_kelas_diterima' => 1,
    ]);
    $this->assertDatabaseCount('ppdb_orang_tua', 2);

    expect(Hash::check(str_repeat('D', 24), $studentUser->password_hash))->toBeTrue();
});

it('refuses to create demo accounts outside the local environment', function () {
    app()->detectEnvironment(fn () => 'testing');

    expect(fn () => $this->seed(DemoRoleAccountsSeeder::class))
        ->toThrow(RuntimeException::class, 'Akun demo hanya boleh dibuat');

    $this->assertDatabaseCount('pengguna', 0);
    $this->assertDatabaseCount('siswa', 0);
});

it('requires a non-empty demo password before creating accounts', function () {
    Config::set('demo.role_password', '');

    expect(fn () => $this->seed(DemoRoleAccountsSeeder::class))
        ->toThrow(RuntimeException::class, 'DEMO_ROLE_PASSWORD');

    $this->assertDatabaseCount('pengguna', 0);
    $this->assertDatabaseCount('siswa', 0);
});

it('rolls back demo accounts when the demo student identity belongs to another account', function () {
    DB::table('role')->insert([
        ['id_role' => 1, 'nama_role' => 'siswa', 'deskripsi' => 'siswa'],
        ['id_role' => 2, 'nama_role' => 'tu', 'deskripsi' => 'tu'],
        ['id_role' => 3, 'nama_role' => 'kepsek', 'deskripsi' => 'kepsek'],
        ['id_role' => 4, 'nama_role' => 'wali_kelas', 'deskripsi' => 'wali_kelas'],
        ['id_role' => 5, 'nama_role' => 'admin', 'deskripsi' => 'admin'],
        ['id_role' => 6, 'nama_role' => 'pks_kurikulum', 'deskripsi' => 'pks_kurikulum'],
        ['id_role' => 7, 'nama_role' => 'pks_kesiswaan', 'deskripsi' => 'pks_kesiswaan'],
        ['id_role' => 8, 'nama_role' => 'pks_sarpras', 'deskripsi' => 'pks_sarpras'],
        ['id_role' => 9, 'nama_role' => 'guru_mapel', 'deskripsi' => 'guru_mapel'],
    ]);
    DB::table('status_siswa')->insert(['id_status_siswa' => 1, 'kode_status' => 'aktif']);
    DB::table('pengguna')->insert([
        'id_pengguna' => 99,
        'id_role' => 1,
        'username' => 'existing_student',
        'password_hash' => 'existing-hash',
        'is_aktif' => true,
    ]);
    DB::table('siswa')->insert([
        'id_siswa' => 99,
        'id_pengguna' => 99,
        'nis' => 'OTHER-0001',
        'nisn' => '9999999999',
        'nama_lengkap' => 'Siswa Existing',
    ]);

    expect(fn () => $this->seed(DemoRoleAccountsSeeder::class))
        ->toThrow(RuntimeException::class, 'Identitas siswa demo_siswa sudah terhubung');

    $this->assertDatabaseCount('pengguna', 1);
    $this->assertDatabaseMissing('pengguna', ['username' => 'demo_siswa']);
    $this->assertDatabaseMissing('pengguna', ['username' => 'demo_tu']);
    $this->assertDatabaseMissing('pengguna', ['username' => 'demo_kepsek']);
    $this->assertDatabaseMissing('pengguna', ['username' => 'demo_wali_kelas']);
});
