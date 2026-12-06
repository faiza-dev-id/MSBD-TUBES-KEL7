<?php

use App\Services\IdentitasDokumenService;
use App\Services\PengaturanService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    Schema::create('pengaturan_sistem', function (Blueprint $table): void {
        $table->id('id_pengaturan');
        $table->string('kunci')->unique();
        $table->text('nilai')->nullable();
        $table->text('deskripsi')->nullable();
        $table->unsignedBigInteger('id_pengguna_pengubah')->nullable();
        $table->timestamp('tgl_diubah')->nullable();
    });
    Schema::create('log_audit', function (Blueprint $table): void {
        $table->id('id_log');
        $table->string('nama_tabel');
        $table->string('operasi');
        $table->text('id_data')->nullable();
        $table->json('nilai_lama')->nullable();
        $table->json('nilai_baru')->nullable();
        $table->unsignedBigInteger('id_pengguna_pengubah')->nullable();
        $table->text('username_pengubah')->nullable();
        $table->timestamp('waktu')->nullable();
    });
    Schema::create('role', function (Blueprint $table): void {
        $table->id('id_role');
        $table->string('nama_role')->unique();
    });
    if (! Schema::hasTable('pengguna_role')) {
        Schema::create('pengguna_role', function (Blueprint $table): void {
            $table->unsignedBigInteger('id_pengguna');
            $table->unsignedBigInteger('id_role');
            $table->primary(['id_pengguna', 'id_role']);
        });
    }
    Schema::create('notifikasi', function (Blueprint $table): void {
        $table->id('id_notifikasi');
        $table->unsignedBigInteger('id_pengguna');
        $table->string('judul', 150);
        $table->text('pesan');
        $table->boolean('dibaca')->default(false);
        $table->timestampTz('dibuat_pada')->useCurrent();
    });

    $roleKepsek = DB::table('role')->insertGetId(['nama_role' => 'kepsek'], 'id_role');
    DB::table('pengguna_role')->insert([
        'id_pengguna' => 81,
        'id_role' => $roleKepsek,
        'sumber' => 'manual',
    ]);
    Storage::fake('private');
    Storage::fake('public');
});

it('stores a normalized private cap, audits changes and notifies the principal only on change', function (): void {
    $data = [
        'sekolah_nama' => 'Sekolah Fiktif Uji',
        'sekolah_alamat' => 'Jalan Contoh Nomor 1',
        'sekolah_kota_ttd' => 'Medan',
        'cap' => UploadedFile::fake()->createWithContent('cap.png', gambarCapDokumen()),
        'logo' => UploadedFile::fake()->createWithContent('logo.png', gambarCapDokumen()),
    ];
    $service = new IdentitasDokumenService(app(PengaturanService::class));

    $service->simpan($data, 82);

    $path = DB::table('pengaturan_sistem')->where('kunci', 'stempel_path')->value('nilai');
    $pathLogo = DB::table('pengaturan_sistem')->where('kunci', 'logo_path')->value('nilai');
    expect($path)->toStartWith('cap-sekolah/')
        ->and($pathLogo)->toStartWith('public/identitas/')
        ->and(Storage::disk('private')->exists($path))->toBeTrue()
        ->and(Storage::disk('public')->exists(substr($pathLogo, 7)))->toBeTrue()
        ->and(Storage::disk('public')->exists($path))->toBeFalse()
        ->and(DB::table('notifikasi')->where('id_pengguna', 81)->count())->toBe(1)
        ->and(DB::table('log_audit')->where('nama_tabel', 'pengaturan_sistem')->count())->toBe(5);

    $png = Storage::disk('private')->get($path);
    $hasil = imagecreatefromstring($png);
    $alphaLatar = (imagecolorat($hasil, 0, 0) >> 24) & 0x7F;
    $alphaTinta = (imagecolorat($hasil, 16, 16) >> 24) & 0x7F;
    imagedestroy($hasil);
    expect($alphaLatar)->toBe(127)->and($alphaTinta)->toBe(0);

    $data['cap'] = UploadedFile::fake()->createWithContent('cap.png', gambarCapDokumen());
    $service->simpan($data, 82);

    expect(DB::table('notifikasi')->count())->toBe(1)
        ->and(Storage::disk('private')->allFiles('cap-sekolah'))->toHaveCount(1)
        ->and(Storage::disk('public')->allFiles('identitas'))->toHaveCount(1)
        ->and(DB::table('log_audit')->where('nama_tabel', 'pengaturan_sistem')->count())->toBe(6);

    $this->get('/storage/'.$path)->assertStatus(403);
});

it('rejects invalid and over-dimension document images without saving partial settings', function (): void {
    $service = new IdentitasDokumenService(app(PengaturanService::class));
    $data = [
        'sekolah_nama' => 'Sekolah Fiktif Uji',
        'sekolah_alamat' => 'Jalan Contoh Nomor 1',
        'sekolah_kota_ttd' => 'Medan',
        'cap' => UploadedFile::fake()->createWithContent('cap.png', 'bukan gambar'),
    ];

    expect(fn () => $service->simpan($data, 82))
        ->toThrow(ValidationException::class);
    expect(DB::table('pengaturan_sistem')->count())->toBe(0)
        ->and(DB::table('notifikasi')->count())->toBe(0);

    $data['cap'] = UploadedFile::fake()->createWithContent('cap.png', str_repeat('x', 2 * 1024 * 1024 + 1));
    expect(fn () => $service->simpan($data, 82))
        ->toThrow(ValidationException::class, 'paling banyak 2 MB');
    expect(DB::table('pengaturan_sistem')->count())->toBe(0)
        ->and(DB::table('notifikasi')->count())->toBe(0);

    $data['cap'] = UploadedFile::fake()->createWithContent('cap.png', gambarCapDokumen(1601, 1));
    expect(fn () => $service->simpan($data, 82))
        ->toThrow(ValidationException::class, 'Dimensi gambar');
    expect(DB::table('pengaturan_sistem')->count())->toBe(0)
        ->and(DB::table('notifikasi')->count())->toBe(0);
});

function gambarCapDokumen(int $lebar = 32, int $tinggi = 32): string
{
    $kanvas = imagecreatetruecolor($lebar, $tinggi);
    $putih = imagecolorallocate($kanvas, 255, 255, 255);
    $biru = imagecolorallocate($kanvas, 0, 45, 160);
    imagefill($kanvas, 0, 0, $putih);
    imagefilledellipse($kanvas, intdiv($lebar, 2), intdiv($tinggi, 2), max(1, $lebar - 4), max(1, $tinggi - 4), $biru);
    ob_start();
    imagepng($kanvas);
    $png = ob_get_clean();
    imagedestroy($kanvas);

    return $png;
}
