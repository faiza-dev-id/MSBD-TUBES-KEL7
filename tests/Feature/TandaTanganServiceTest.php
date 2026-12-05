<?php

use App\Services\TandaTanganService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

beforeEach(function () {
    Schema::create('tanda_tangan_pengguna', function (Blueprint $table) {
        $table->id('id_tanda_tangan');
        $table->unsignedBigInteger('id_pengguna');
        $table->string('metode');
        $table->string('path_berkas')->unique();
        $table->string('mime');
        $table->integer('ukuran');
        $table->string('sha256');
        $table->boolean('is_aktif')->default(true);
        $table->timestampTz('dibuat_pada');
        $table->timestampTz('dicabut_pada')->nullable();
    });
    Storage::fake('private');
    Storage::fake('public');
});

it('keeps normalized signatures private and only one active per user', function () {
    $service = new TandaTanganService;
    $first = $service->simpan(17, 'gambar', sampleSignaturePng());
    $second = $service->simpan(17, 'unggah', sampleSignaturePng());

    expect(DB::table('tanda_tangan_pengguna')->where('id_pengguna', 17)->where('is_aktif', true)->count())->toBe(1)
        ->and(DB::table('tanda_tangan_pengguna')->where('id_pengguna', 17)->where('is_aktif', false)->count())->toBe(1)
        ->and($second->mime)->toBe('image/png')
        ->and(Storage::disk('private')->exists($second->path_berkas))->toBeTrue()
        ->and(Storage::disk('public')->exists($second->path_berkas))->toBeFalse();

    $stored = Storage::disk('private')->get($second->path_berkas);
    $decoded = imagecreatefromstring($stored);
    expect($decoded)->not->toBeFalse();
    $whiteAlpha = (imagecolorat($decoded, 0, 0) >> 24) & 0x7F;
    $inkAlpha = (imagecolorat($decoded, 1, 1) >> 24) & 0x7F;
    imagedestroy($decoded);

    expect($whiteAlpha)->toBe(127)
        ->and($inkAlpha)->toBe(0);
});

it('rejects invalid signature image dimensions and formats', function () {
    $service = new TandaTanganService;

    expect(fn () => $service->simpan(17, 'unggah', 'not-an-image'))
        ->toThrow(RuntimeException::class, 'PNG atau JPEG');
    expect(fn () => $service->simpan(17, 'unggah', sampleSignaturePng(1201, 1)))
        ->toThrow(RuntimeException::class, '1200 × 600');
});

function sampleSignaturePng(int $width = 4, int $height = 4): string
{
    $image = imagecreatetruecolor($width, $height);
    $white = imagecolorallocate($image, 255, 255, 255);
    $black = imagecolorallocate($image, 0, 0, 0);
    imagefill($image, 0, 0, $white);
    imagesetpixel($image, 1, 1, $black);
    ob_start();
    imagepng($image);
    $png = ob_get_clean();
    imagedestroy($image);

    return $png;
}
