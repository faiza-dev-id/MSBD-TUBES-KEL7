<?php

namespace App\Services;

use App\Models\PengaturanSistem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class IdentitasDokumenService
{
    private const MAX_BYTES = 2 * 1024 * 1024;
    private const MAX_WIDTH = 1600;
    private const MAX_HEIGHT = 1000;

    public function __construct(private readonly PengaturanService $pengaturan) {}

    public function nilaiForm(): array
    {
        return [
            'sekolah_nama' => $this->pengaturan->nilai('sekolah_nama'),
            'sekolah_alamat' => $this->pengaturan->nilai('sekolah_alamat'),
            'sekolah_kota_ttd' => $this->pengaturan->nilai('sekolah_kota_ttd'),
        ];
    }

    public function logoPreviewUrl(): ?string
    {
        $path = PengaturanSistem::query()->where('kunci', 'logo_path')->value('nilai');
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        $path = str_starts_with($path, 'public/') ? substr($path, 7) : $path;
        if (str_contains($path, '..') || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        return Storage::disk('public')->url($path);
    }

    public function simpan(array $data, ?int $idPengguna): void
    {
        $filePaths = [];
        $pathsLama = [];

        try {
            DB::transaction(function () use ($data, $idPengguna, &$filePaths, &$pathsLama): void {
                foreach (['sekolah_nama', 'sekolah_alamat', 'sekolah_kota_ttd'] as $kunci) {
                    if (array_key_exists($kunci, $data)) {
                        $this->simpanNilai($kunci, trim((string) $data[$kunci]), $idPengguna);
                    }
                }

                $capBerubah = false;
                foreach (['logo' => 'logo_path', 'cap' => 'stempel_path'] as $input => $kunci) {
                    $unggahan = $data[$input] ?? null;
                    if (! $unggahan instanceof UploadedFile) {
                        continue;
                    }

                    try {
                        $png = $this->normalisasiPng($unggahan);
                    } catch (RuntimeException $exception) {
                        throw ValidationException::withMessages([$input => $exception->getMessage()]);
                    }
                    $disk = $input === 'cap' ? 'private' : 'public';
                    $folder = $input === 'cap' ? 'cap-sekolah' : 'identitas';
                    $pathLama = PengaturanSistem::query()->where('kunci', $kunci)->value('nilai');

                    if (
                        $input === 'cap'
                        && is_string($pathLama)
                        && $pathLama !== ''
                        && Storage::disk('private')->exists($pathLama)
                        && hash_equals(hash('sha256', Storage::disk('private')->get($pathLama)), hash('sha256', $png))
                    ) {
                        continue;
                    }

                    $path = $folder.'/'.bin2hex(random_bytes(24)).'.png';
                    if (! Storage::disk($disk)->put($path, $png)) {
                        throw new RuntimeException('Berkas identitas gagal disimpan.');
                    }
                    $filePaths[] = [$disk, $path];
                    if (is_string($pathLama) && $pathLama !== '') {
                        $pathsLama[] = [
                            $input === 'logo' && str_starts_with($pathLama, 'public/') ? 'public' : $disk,
                            $input === 'logo' && str_starts_with($pathLama, 'public/') ? substr($pathLama, 7) : $pathLama,
                        ];
                    }

                    $this->simpanNilai(
                        $kunci,
                        $input === 'logo' ? 'public/'.$path : $path,
                        $idPengguna
                    );
                    $capBerubah = $capBerubah || $input === 'cap';
                }

                if ($capBerubah) {
                    $this->beriNotifikasiKepalaSekolah();
                }
            });
        } catch (Throwable $exception) {
            foreach ($filePaths as [$disk, $path]) {
                if (Storage::disk($disk)->exists($path) && ! Storage::disk($disk)->delete($path)) {
                    Log::error('Gagal membersihkan berkas identitas setelah transaksi gagal.', [
                        'path' => $path,
                        'exception' => $exception::class,
                    ]);
                }
            }

            throw $exception;
        }

        foreach ($pathsLama as [$disk, $path]) {
            if (Storage::disk($disk)->exists($path) && ! Storage::disk($disk)->delete($path)) {
                Log::error('Gagal menghapus berkas identitas lama setelah penggantian.', [
                    'path' => $path,
                    'disk' => $disk,
                ]);
            }
        }

        Cache::forget('pengaturan_sistem');
    }

    private function simpanNilai(string $kunci, string $nilai, ?int $idPengguna): void
    {
        $baris = PengaturanSistem::query()->firstOrNew(['kunci' => $kunci]);
        if ($baris->exists && $baris->nilai === $nilai) {
            return;
        }

        $baris->fill([
            'nilai' => $nilai,
            'deskripsi' => match ($kunci) {
                'sekolah_nama' => 'Nama sekolah pada dokumen resmi.',
                'sekolah_alamat' => 'Alamat sekolah pada dokumen resmi.',
                'sekolah_kota_ttd' => 'Kota pada blok tanda tangan dokumen resmi.',
                'logo_path' => 'Logo publik untuk kop dokumen sekolah.',
                'stempel_path' => 'Cap sekolah privat untuk PDF resmi.',
                default => null,
            },
            'id_pengguna_pengubah' => $idPengguna,
            'tgl_diubah' => now(),
        ]);
        $baris->save();
    }

    private function beriNotifikasiKepalaSekolah(): void
    {
        $idRole = DB::table('role')->where('nama_role', 'kepsek')->value('id_role');
        $penerima = $idRole === null
            ? collect()
            : DB::table('pengguna_role')
                ->where('id_role', $idRole)
                ->distinct()
                ->pluck('id_pengguna');

        if ($penerima->isEmpty()) {
            throw new RuntimeException('Notifikasi cap tidak dapat dikirim karena akun Kepala Sekolah tidak ditemukan.');
        }

        foreach ($penerima as $idPengguna) {
            DB::table('notifikasi')->insert([
                'id_pengguna' => $idPengguna,
                'judul' => 'Cap sekolah diperbarui',
                'pesan' => 'Tata Usaha telah mengganti cap sekolah. Perubahan tercatat pada jejak audit.',
                'dibaca' => false,
                'dibuat_pada' => now(),
            ]);
        }
    }

    private function normalisasiPng(UploadedFile $unggahan): string
    {
        $isi = file_get_contents($unggahan->getRealPath());
        if (! is_string($isi) || $isi === '' || strlen($isi) > self::MAX_BYTES) {
            throw new RuntimeException('Ukuran gambar harus lebih dari 0 dan paling banyak 2 MB.');
        }

        $info = getimagesizefromstring($isi);
        if ($info === false || ! in_array($info['mime'] ?? null, ['image/png', 'image/jpeg'], true)) {
            throw new RuntimeException('Cap dan logo harus berupa gambar PNG atau JPEG yang valid.');
        }

        [$lebar, $tinggi] = [$info[0], $info[1]];
        if (
            $lebar < 1
            || $tinggi < 1
            || $lebar > self::MAX_WIDTH
            || $tinggi > self::MAX_HEIGHT
        ) {
            throw new RuntimeException('Dimensi gambar tidak boleh melebihi 1600 × 1000 piksel.');
        }

        $sumber = imagecreatefromstring($isi);
        if ($sumber === false) {
            throw new RuntimeException('Gambar tidak dapat didekode.');
        }

        $kanvas = imagecreatetruecolor($lebar, $tinggi);
        if ($kanvas === false) {
            imagedestroy($sumber);
            throw new RuntimeException('Kanvas PNG transparan tidak dapat dibuat.');
        }

        try {
            imagealphablending($kanvas, false);
            imagesavealpha($kanvas, true);
            imagefill($kanvas, 0, 0, imagecolorallocatealpha($kanvas, 0, 0, 0, 127));
            $adaIsi = false;

            for ($y = 0; $y < $tinggi; $y++) {
                for ($x = 0; $x < $lebar; $x++) {
                    $warna = imagecolorsforindex($sumber, imagecolorat($sumber, $x, $y));
                    $merah = (int) $warna['red'];
                    $hijau = (int) $warna['green'];
                    $biru = (int) $warna['blue'];
                    $alpha = (int) $warna['alpha'];

                    if ($merah >= 245 && $hijau >= 245 && $biru >= 245) {
                        $alpha = 127;
                    } elseif ($alpha < 127) {
                        $adaIsi = true;
                    }

                    imagesetpixel(
                        $kanvas,
                        $x,
                        $y,
                        imagecolorallocatealpha($kanvas, $merah, $hijau, $biru, $alpha)
                    );
                }
            }

            if (! $adaIsi) {
                throw new RuntimeException('Gambar tidak boleh kosong atau hanya berlatar putih.');
            }

            ob_start();
            $berhasil = imagepng($kanvas, null, 6);
            $png = ob_get_clean();
            if (! $berhasil || ! is_string($png) || $png === '') {
                throw new RuntimeException('Gambar gagal dinormalisasi menjadi PNG.');
            }

            return $png;
        } finally {
            imagedestroy($sumber);
            imagedestroy($kanvas);
        }
    }
}
