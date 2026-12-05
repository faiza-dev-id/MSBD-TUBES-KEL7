<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class TandaTanganService
{
    private const MAX_BYTES = 2 * 1024 * 1024;

    public function simpanUnggahan(int $idPengguna, UploadedFile $berkas): object
    {
        $isi = file_get_contents($berkas->getRealPath());
        if ($isi === false) {
            throw new RuntimeException('Berkas tanda tangan tidak dapat dibaca.');
        }

        return $this->simpan($idPengguna, 'unggah', $isi);
    }

    public function simpanGambar(int $idPengguna, string $dataUri): object
    {
        if (! preg_match('/^data:image\/png;base64,([A-Za-z0-9+\/=]+)$/', $dataUri, $matches)) {
            throw new RuntimeException('Data gambar tanda tangan tidak valid.');
        }

        $isi = base64_decode($matches[1], true);
        if ($isi === false) {
            throw new RuntimeException('Data gambar tanda tangan tidak valid.');
        }

        return $this->simpan($idPengguna, 'gambar', $isi);
    }

    public function simpan(int $idPengguna, string $metode, string $isi): object
    {
        $png = $this->normalisasiPng($isi);
        $path = 'ttd/'.bin2hex(random_bytes(24)).'.png';
        $tersimpan = false;

        try {
            return DB::transaction(function () use ($idPengguna, $metode, $png, $path, &$tersimpan): object {
                Storage::disk('private')->put($path, $png);
                $tersimpan = true;

                DB::table('tanda_tangan_pengguna')
                    ->where('id_pengguna', $idPengguna)
                    ->where('is_aktif', true)
                    ->update([
                        'is_aktif' => false,
                        'dicabut_pada' => now(),
                    ]);

                $id = DB::table('tanda_tangan_pengguna')->insertGetId([
                    'id_pengguna' => $idPengguna,
                    'metode' => $metode,
                    'path_berkas' => $path,
                    'mime' => 'image/png',
                    'ukuran' => strlen($png),
                    'sha256' => hash('sha256', $png),
                    'is_aktif' => true,
                    'dibuat_pada' => now(),
                ], 'id_tanda_tangan');

                return DB::table('tanda_tangan_pengguna')
                    ->where('id_tanda_tangan', $id)
                    ->firstOrFail();
            });
        } catch (Throwable $exception) {
            if ($tersimpan && ! Storage::disk('private')->delete($path)) {
                Log::error('Gagal membersihkan berkas tanda tangan setelah transaksi gagal.', [
                    'path' => $path,
                    'exception' => $exception::class,
                ]);
            }

            throw $exception;
        }
    }

    public function cabutAktif(int $idPengguna): void
    {
        DB::table('tanda_tangan_pengguna')
            ->where('id_pengguna', $idPengguna)
            ->where('is_aktif', true)
            ->update([
                'is_aktif' => false,
                'dicabut_pada' => now(),
            ]);
    }

    public function buatSalinanDokumen(string $pathSumber): string
    {
        $pathSalinan = 'ttd/salinan/'.bin2hex(random_bytes(24)).'.png';
        if (! Storage::disk('private')->copy($pathSumber, $pathSalinan)) {
            throw new RuntimeException('Salinan tanda tangan untuk dokumen tidak dapat dibuat.');
        }

        return $pathSalinan;
    }

    private function normalisasiPng(string $isi): string
    {
        if ($isi === '' || strlen($isi) > self::MAX_BYTES) {
            throw new RuntimeException('Ukuran berkas tanda tangan harus lebih dari 0 dan paling banyak 2 MB.');
        }

        $info = getimagesizefromstring($isi);
        if ($info === false || ! in_array($info['mime'] ?? null, ['image/png', 'image/jpeg'], true)) {
            throw new RuntimeException('Tanda tangan harus berupa gambar PNG atau JPEG yang valid.');
        }

        [$lebar, $tinggi] = [$info[0], $info[1]];
        if ($lebar < 1 || $tinggi < 1 || $lebar > 1200 || $tinggi > 600) {
            throw new RuntimeException('Dimensi tanda tangan tidak boleh melebihi 1200 × 600 piksel.');
        }

        $gambar = imagecreatefromstring($isi);
        if ($gambar === false) {
            throw new RuntimeException('Gambar tanda tangan tidak dapat didekode.');
        }

        try {
            imagealphablending($gambar, false);
            imagesavealpha($gambar, true);
            $adaTinta = false;

            for ($y = 0; $y < $tinggi; $y++) {
                for ($x = 0; $x < $lebar; $x++) {
                    $warna = imagecolorat($gambar, $x, $y);
                    $merah = ($warna >> 16) & 0xFF;
                    $hijau = ($warna >> 8) & 0xFF;
                    $biru = $warna & 0xFF;
                    $alpha = ($warna >> 24) & 0x7F;

                    if ($merah >= 245 && $hijau >= 245 && $biru >= 245) {
                        imagesetpixel($gambar, $x, $y, imagecolorallocatealpha($gambar, $merah, $hijau, $biru, 127));
                    } elseif ($alpha < 127) {
                        $adaTinta = true;
                    }
                }
            }

            if (! $adaTinta) {
                throw new RuntimeException('Gambar tanda tangan tidak boleh kosong.');
            }

            ob_start();
            $berhasil = imagepng($gambar, null, 6);
            $png = ob_get_clean();
            if (! $berhasil || $png === false || $png === '') {
                throw new RuntimeException('Gambar tanda tangan gagal disimpan sebagai PNG.');
            }

            return $png;
        } finally {
            imagedestroy($gambar);
        }
    }
}
