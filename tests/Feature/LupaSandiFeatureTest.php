<?php

use App\Models\Pengguna;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Skema minimal yang dipakai alur lupa sandi. Seluruh tabel dibuat di SQLite
 * :memory: oleh TestCase, sehingga test tidak menyentuh database PostgreSQL.
 */
function lupaSandiSchema(): void
{
    Schema::create('role', function (Blueprint $table): void {
        $table->id('id_role');
        $table->string('nama_role');
        $table->string('kode_role');
    });

    Schema::create('pengguna', function (Blueprint $table): void {
        $table->id('id_pengguna');
        $table->unsignedBigInteger('id_role');
        $table->string('username')->unique();
        $table->string('password_hash');
        $table->boolean('is_aktif')->default(true);
        $table->timestamp('terakhir_login')->nullable();
        $table->timestamp('diubah_pada')->nullable();
    });

    Schema::create('siswa', function (Blueprint $table): void {
        $table->id('id_siswa');
        $table->unsignedBigInteger('id_pengguna')->nullable();
        $table->string('nama_lengkap');
        $table->string('nisn')->nullable();
        $table->string('nik')->nullable();
        $table->string('email')->nullable();
        $table->string('no_telepon')->nullable();
    });

    Schema::create('guru', function (Blueprint $table): void {
        $table->id('id_guru');
        $table->unsignedBigInteger('id_pengguna')->nullable();
        $table->string('nama_guru');
        $table->string('nip')->nullable();
        $table->string('email')->nullable();
        $table->string('no_telepon')->nullable();
    });

    Schema::create('staf', function (Blueprint $table): void {
        $table->id('id_staf');
        $table->unsignedBigInteger('id_pengguna')->nullable();
        $table->string('nama_staf');
        $table->string('nip')->nullable();
        $table->string('email')->nullable();
        $table->string('no_telepon')->nullable();
    });

    Schema::create('password_reset_tokens', function (Blueprint $table): void {
        $table->string('email')->primary();
        $table->string('token');
        $table->timestamp('created_at')->nullable();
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
}

/**
 * @return array{id:int,username:string,email:string,hp:string,nip:string,identitas:string,nama:string,role:string}
 */
function lupaSandiAkun(string $role): array
{
    lupaSandiSchema();

    $namaRole = match ($role) {
        'tu' => 'Tata Usaha',
        'wali_kelas' => 'Wali Kelas',
        'kepsek' => 'Kepala Sekolah',
        default => 'Siswa',
    };

    $idRole = DB::table('role')->insertGetId([
        'nama_role' => $namaRole,
        'kode_role' => $role,
    ]);

    $username = 'demo_'.$role;
    $email = $role.'@sekolah.test';
    $hp = '081234567890';
    $nip = '198001012020011001';
    $nama = 'Nama '.$namaRole;

    $id = DB::table('pengguna')->insertGetId([
        'id_role' => $idRole,
        'username' => $username,
        'password_hash' => Hash::make('Lama-Password-123'),
        'is_aktif' => true,
    ]);

    $identitas = $username;

    if ($role === 'siswa') {
        DB::table('siswa')->insert([
            'id_pengguna' => $id,
            'nama_lengkap' => $nama,
            'nisn' => '1234567890',
            'nik' => '3171010101010001',
            'email' => $email,
            'no_telepon' => $hp,
        ]);
        $identitas = '1234567890';
    } elseif ($role === 'wali_kelas') {
        DB::table('guru')->insert([
            'id_pengguna' => $id,
            'nama_guru' => $nama,
            'nip' => $nip,
            'email' => $email,
            'no_telepon' => $hp,
        ]);
        $identitas = $nip;
    } else {
        DB::table('staf')->insert([
            'id_pengguna' => $id,
            'nama_staf' => $nama,
            'nip' => $nip,
            'email' => $email,
            'no_telepon' => $hp,
        ]);
        $identitas = $nip;
    }

    return [
        'id' => $id,
        'username' => $username,
        'email' => $email,
        'hp' => $hp,
        'nip' => $nip,
        'identitas' => $identitas,
        'nama' => $nama,
        'role' => $role,
    ];
}

function lupaSandiTokenDariRedirect($response): string
{
    return basename(parse_url((string) $response->headers->get('Location'), PHP_URL_PATH));
}

it('menampilkan formulir lupa sandi dengan verifikasi identitas dan notifikasi toast dari layout', function () {
    lupaSandiSchema();

    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee('Lupa kata sandi?')
        ->assertSee('Data verifikasi terdaftar')
        ->assertSee('Verifikasi identitas')
        ->assertSee('Kembali ke halaman masuk')
        ->assertSee('Tautan verifikasi hanya berlaku 15 menit dan dapat dipakai satu kali.')
        ->assertSee(route('password.verify'), false)
        ->assertSee('x-data="window.siakadToastNotification()"', false)
        ->assertSee('aria-live="polite"', false);
});

it('mengarahkan pengguna yang sudah masuk menjauhi halaman lupa sandi', function () {
    $akun = lupaSandiAkun('siswa');
    Auth::login(Pengguna::findOrFail($akun['id']));

    $this->get(route('password.request'))->assertRedirect(route('home'));
    $this->post(route('password.verify'), [
        'identitas' => $akun['identitas'],
        'verifikasi' => $akun['email'],
    ])->assertRedirect(route('home'));
    $this->get(route('password.reset', '1.'.str_repeat('a', 64)))->assertRedirect(route('home'));
});

it('memberi token reset lewat username, NISN, NIP guru, atau NIP staf', function (string $role) {
    $akun = lupaSandiAkun($role);

    $response = $this->post(route('password.verify'), [
        'identitas' => $akun['identitas'],
        'verifikasi' => $akun['email'],
    ]);

    $token = lupaSandiTokenDariRedirect($response);
    $response->assertRedirect(route('password.reset', $token))
        ->assertSessionHas('success', 'Identitas terverifikasi. Silakan buat kata sandi baru.');

    $kunci = 'reset-'.$akun['id'].'@lupasandi.internal';
    $baris = DB::table('password_reset_tokens')->where('email', $kunci)->first();

    expect($baris)->not->toBeNull();
    expect($baris->token)->not->toBe(substr($token, strpos($token, '.') + 1));
    expect(Hash::check(substr($token, strpos($token, '.') + 1), $baris->token))->toBeTrue();

    $this->get(route('password.reset', $token))
        ->assertOk()
        ->assertSee('Atur kata sandi baru')
        ->assertSee($akun['nama'])
        ->assertSee($akun['username'])
        ->assertSee(':type="showPassword ? \'text\' : \'password\'"', false);
})->with(['siswa', 'wali_kelas', 'tu', 'kepsek']);

it('menerima nomor HP dengan format beda dan NIK siswa sebagai verifikasi', function (string $verifikasi) {
    $akun = lupaSandiAkun('siswa');

    $response = $this->post(route('password.verify'), [
        'identitas' => $akun['username'],
        'verifikasi' => $verifikasi,
    ]);

    $response->assertRedirect(route('password.reset', lupaSandiTokenDariRedirect($response)))
        ->assertSessionHas('success', 'Identitas terverifikasi. Silakan buat kata sandi baru.');

    $this->get(route('password.reset', lupaSandiTokenDariRedirect($response)))
        ->assertOk()
        ->assertSee('Identitas terverifikasi. Silakan buat kata sandi baru.');
})->with([
    'HP dengan kode negara dan tanda baca' => '+62 812-3456-7890',
    'NIK siswa' => '3171010101010001',
]);

it('mencocokkan email tanpa menghapus tanda baca dan tetap mengabaikan kapitalisasi', function () {
    $akun = lupaSandiAkun('siswa');
    DB::table('siswa')
        ->where('id_pengguna', $akun['id'])
        ->update(['email' => 'nama.tes@sekolah.test']);

    $this->from(route('password.request'))
        ->post(route('password.verify'), [
            'identitas' => $akun['username'],
            'verifikasi' => 'namates@sekolah.test',
        ])
        ->assertRedirect(route('password.request'))
        ->assertSessionHasErrors([
            'verifikasi' => 'Akun tidak ditemukan, tidak aktif, atau data verifikasi tidak cocok. '
                .'Periksa kembali username/NISN serta email, nomor HP, atau NIK yang terdaftar.',
        ]);

    expect(DB::table('password_reset_tokens')->count())->toBe(0);

    $response = $this->post(route('password.verify'), [
        'identitas' => $akun['username'],
        'verifikasi' => 'NAMA.TES@SEKOLAH.TEST',
    ]);

    $response->assertRedirect(route('password.reset', lupaSandiTokenDariRedirect($response)))
        ->assertSessionHas('success', 'Identitas terverifikasi. Silakan buat kata sandi baru.');
});

it('menolak format data verifikasi yang bukan email, nomor HP, atau NIK', function () {
    $akun = lupaSandiAkun('siswa');

    $this->followingRedirects()
        ->from(route('password.request'))
        ->post(route('password.verify'), [
            'identitas' => $akun['username'],
            'verifikasi' => 'email@example.test OR 1=1',
        ])
        ->assertOk()
        ->assertSee('Data verifikasi harus berupa email, nomor HP, atau NIK.');

    expect(DB::table('password_reset_tokens')->count())->toBe(0);
});

it('memperlakukan identitas sebagai nilai literal dan tidak menemukan akun melalui SQL injection', function () {
    $akun = lupaSandiAkun('siswa');

    $this->from(route('password.request'))
        ->post(route('password.verify'), [
            'identitas' => "' OR 1=1 --",
            'verifikasi' => $akun['email'],
        ])
        ->assertRedirect(route('password.request'))
        ->assertSessionHasErrors([
            'verifikasi' => 'Akun tidak ditemukan, tidak aktif, atau data verifikasi tidak cocok. '
                .'Periksa kembali username/NISN serta email, nomor HP, atau NIK yang terdaftar.',
        ]);

    expect(DB::table('password_reset_tokens')->count())->toBe(0);
});

it('memberi pesan generik dan membatasi percobaan verifikasi yang salah', function () {
    $akun = lupaSandiAkun('siswa');

    for ($i = 0; $i < 5; $i++) {
        $this->from(route('password.request'))
            ->post(route('password.verify'), [
                'identitas' => $akun['identitas'],
                'verifikasi' => 'salah@example.com',
            ])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors([
                'verifikasi' => 'Akun tidak ditemukan, tidak aktif, atau data verifikasi tidak cocok. '
                    .'Periksa kembali username/NISN serta email, nomor HP, atau NIK yang terdaftar.',
            ]);
    }

    expect(DB::table('password_reset_tokens')->count())->toBe(0);

    $response = $this->from(route('password.request'))
        ->post(route('password.verify'), [
            'identitas' => $akun['identitas'],
            'verifikasi' => $akun['email'],
        ]);
    $response->assertRedirect()->assertSessionHasErrors('verifikasi');

    $message = $response->getSession()->get('errors')->getBag('default')->first('verifikasi');
    $this->assertMatchesRegularExpression(
        '/^Terlalu banyak percobaan verifikasi\\. Coba lagi dalam (\\d+) detik\\.$/',
        $message
    );
    preg_match('/dalam (\\d+) detik\\.$/', $message, $matches);
    $this->assertGreaterThanOrEqual(1, (int) $matches[1]);
    $this->assertLessThanOrEqual(900, (int) $matches[1]);
});

it('menolak tautan reset yang tidak valid, kedaluwarsa, atau akunnya dinonaktifkan', function () {
    $akun = lupaSandiAkun('siswa');

    $this->get(route('password.reset', 'bukan-token'))
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('error');

    $this->post(route('password.update', 'bukan-token'), [
        'password' => 'Baru-Password-123',
        'password_confirmation' => 'Baru-Password-123',
    ])->assertSessionHasErrors(['password' => 'Tautan tidak valid. Silakan verifikasi identitas lagi.']);

    $token = lupaSandiTokenDariRedirect($this->post(route('password.verify'), [
        'identitas' => $akun['identitas'],
        'verifikasi' => $akun['email'],
    ]));

    DB::table('password_reset_tokens')
        ->where('email', 'reset-'.$akun['id'].'@lupasandi.internal')
        ->update(['created_at' => now()->subMinutes(16)]);

    $this->get(route('password.reset', $token))
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('error');

    DB::table('password_reset_tokens')
        ->where('email', 'reset-'.$akun['id'].'@lupasandi.internal')
        ->update(['created_at' => now()]);
    DB::table('pengguna')->where('id_pengguna', $akun['id'])->update(['is_aktif' => false]);

    $this->get(route('password.reset', $token))
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('error');
});

it('mengganti kata sandi sekali pakai, mencatat audit satu kali, dan menghanguskan token', function () {
    $akun = lupaSandiAkun('kepsek');
    $hashLama = DB::table('pengguna')->where('id_pengguna', $akun['id'])->value('password_hash');

    $token = lupaSandiTokenDariRedirect($this->post(route('password.verify'), [
        'identitas' => $akun['identitas'],
        'verifikasi' => $akun['email'],
    ]));

    $this->post(route('password.update', $token), [
        'password' => 'Baru-Password-123',
        'password_confirmation' => 'Baru-Password-123',
    ])
        ->assertRedirect(route('login'))
        ->assertSessionHas('success', 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru.');

    $pengguna = DB::table('pengguna')->where('id_pengguna', $akun['id'])->first();
    expect($pengguna->password_hash)->not->toBe($hashLama);
    expect(Hash::check('Baru-Password-123', $pengguna->password_hash))->toBeTrue();
    expect($pengguna->diubah_pada)->not->toBeNull();
    expect(DB::table('password_reset_tokens')->where('email', 'reset-'.$akun['id'].'@lupasandi.internal')->count())->toBe(0);

    $log = DB::table('log_audit')->where('nama_tabel', 'pengguna')->where('operasi', 'UPDATE')->get();
    expect($log)->toHaveCount(1);
    expect((int) $log->first()->id_pengguna_pengubah)->toBe($akun['id']);
    expect($log->first()->username_pengubah)->toBe($akun['username']);
    expect(json_encode($log->first()->nilai_lama))->not->toContain('password_hash');
    expect(json_encode($log->first()->nilai_baru))->not->toContain('password_hash');

    $this->get(route('password.reset', $token))
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('error');
});

it('menolak kata sandi lemah dan konfirmasi yang tidak sama', function (
    array $input,
    string $kolom,
    string $pesan
) {
    $akun = lupaSandiAkun('siswa');
    $token = lupaSandiTokenDariRedirect($this->post(route('password.verify'), [
        'identitas' => $akun['identitas'],
        'verifikasi' => $akun['email'],
    ]));

    $this->post(route('password.update', $token), $input)
        ->assertSessionHasErrors([$kolom => $pesan]);

    expect(Hash::check($input['password'], DB::table('pengguna')->where('id_pengguna', $akun['id'])->value('password_hash')))
        ->not->toBeTrue();
    expect(DB::table('password_reset_tokens')->count())->toBe(1);
})->with([
    'terlalu pendek' => [
        ['password' => 'pendek1', 'password_confirmation' => 'pendek1'],
        'password',
        'Kata sandi baru minimal 8 karakter.',
    ],
    'tanpa angka' => [
        ['password' => 'tanpaangka', 'password_confirmation' => 'tanpaangka'],
        'password',
        'Kata sandi baru harus mengandung huruf dan angka.',
    ],
    'tanpa huruf' => [
        ['password' => '12345678', 'password_confirmation' => '12345678'],
        'password',
        'Kata sandi baru harus mengandung huruf dan angka.',
    ],
    'konfirmasi beda' => [
        ['password' => 'Baru-Password-123', 'password_confirmation' => 'Lain-Password-123'],
        'password_confirmation',
        'Ulangi kata sandi tidak sama.',
    ],
]);
