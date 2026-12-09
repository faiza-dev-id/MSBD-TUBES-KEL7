<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Process\Exception\ProcessStartFailedException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

class KartuPelajarService
{
    /**
     * @param  list<int>  $idKartu
     */
    public function downloadUntukTu(array $idKartu, Request $request): Response
    {
        abort_unless(session('role_aktif', session('role')) === 'tu', 403);

        return DB::transaction(function () use ($idKartu, $request): Response {
            $locked = DB::table('kartu_pelajar')
                ->whereIn('id_kartu', $idKartu)
                ->lockForUpdate()
                ->get(['id_kartu', 'status']);

            abort_unless($locked->count() === count(array_unique($idKartu)), 404);
            abort_if($locked->contains(fn ($card) => ! in_array($card->status, ['antrean', 'tercetak'], true)), 422);

            $cards = $this->cards($idKartu);
            $bytes = $this->pdf($cards);
            $printedAt = now();

            foreach ($cards as $card) {
                DB::table('kartu_pelajar')->where('id_kartu', $card['id'])->update([
                    'status' => 'aktif',
                    'jumlah_cetak' => DB::raw('jumlah_cetak + 1'),
                    'dicetak_oleh' => (int) session('id_pengguna'),
                    'dicetak_pada' => $printedAt,
                ]);
                $this->recordPrint($card, 'tu', $request);
            }

            return $this->pdfResponse($bytes, 'kartu-pelajar.pdf');
        });
    }

    public function downloadMilikSiswa(int $idPengguna, Request $request): Response
    {
        abort_unless(session('role_aktif', session('role')) === 'siswa', 403);
        $idSiswa = DB::table('siswa')->where('id_pengguna', $idPengguna)->value('id_siswa');
        abort_unless($idSiswa, 404);

        $idKartu = DB::table('kartu_pelajar')
            ->where('id_siswa', $idSiswa)
            ->where('status', 'aktif')
            ->orderByDesc('id_kartu')
            ->value('id_kartu');
        abort_unless($idKartu, 404);

        $card = $this->cards([(int) $idKartu])[0];
        $bytes = $this->pdf([$card]);
        $this->recordPrint($card, 'siswa', $request);

        return $this->pdfResponse($bytes, 'kartu-pelajar.pdf');
    }

    public function digitalMilikSiswa(int $idPengguna): ?array
    {
        $idSiswa = DB::table('siswa')->where('id_pengguna', $idPengguna)->value('id_siswa');
        if (! $idSiswa) {
            return null;
        }

        $idKartu = DB::table('kartu_pelajar')
            ->where('id_siswa', $idSiswa)
            ->where('status', 'aktif')
            ->orderByDesc('id_kartu')
            ->value('id_kartu');

        return $idKartu
            ? $this->cards([(int) $idKartu])[0] + ['assets' => $this->schoolAssets()]
            : null;
    }

    /**
     * @param  list<int>  $idKartu
     * @return list<array<string, mixed>>
     */
    private function cards(array $idKartu): array
    {
        $rowsQuery = DB::table('kartu_pelajar as kp')
            ->join('siswa as s', 's.id_siswa', '=', 'kp.id_siswa')
            ->leftJoin('alamat_siswa as als', 'als.id_siswa', '=', 's.id_siswa')
            ->whereIn('kp.id_kartu', $idKartu)
            ->select([
                'kp.id_kartu',
                'kp.id_siswa',
                'kp.nomor_kartu',
                'kp.tahun_terbit',
                'kp.berlaku_sampai',
                'kp.status',
                'kp.kode_verifikasi',
                'kp.dicetak_pada',
                's.nama_lengkap',
                's.nis',
                's.nisn',
                's.tempat_lahir',
                's.tanggal_lahir',
                's.jenis_kelamin',
                'als.alamat',
            ])
            ->selectSub(
                DB::table('keanggotaan_kelas as kk')
                    ->join('kelas as k', 'k.id_kelas', '=', 'kk.id_kelas')
                    ->join('semester as sm', 'sm.id_semester', '=', 'kk.id_semester')
                    ->whereColumn('kk.id_siswa', 's.id_siswa')
                    ->where('kk.status', 'aktif')
                    ->where('sm.is_aktif', true)
                    ->orderByDesc('kk.id_keanggotaan')
                    ->limit(1)
                    ->select('k.nama_kelas'),
                'nama_kelas'
            );

        if (DB::connection()->getDriverName() === 'pgsql') {
            $rowsQuery->selectRaw('public.fn_path_foto_kartu_siswa(kp.id_siswa) AS path_foto');
        } else {
            $rowsQuery->selectSub(
                DB::table('dokumen_siswa')
                    ->whereColumn('id_siswa', 'kp.id_siswa')
                    ->where('jenis_dokumen', 'Pas Foto 3x4')
                    ->where('is_aktif', true)
                    ->orderByDesc('diunggah_pada')
                    ->limit(1)
                    ->select('path_file'),
                'path_foto'
            );
        }

        $rows = $rowsQuery->orderBy('s.nama_lengkap')->get();

        if ($rows->count() !== count(array_unique($idKartu))) {
            abort(404);
        }

        return $rows->map(fn ($row) => $this->presentCard($row))->all();
    }

    private function presentCard(object $row): array
    {
        $photo = null;
        $photoNotice = null;
        if ($row->path_foto) {
            $disk = Storage::disk('private');
            if (! $disk->exists($row->path_foto)) {
                $photoNotice = 'Foto profil aktif tidak ditemukan pada penyimpanan. Silakan minta Tata Usaha memperbaruinya.';
            } else {
                $absolutePath = $disk->path($row->path_foto);
                $image = @getimagesize($absolutePath);
                $mime = is_array($image) ? ($image['mime'] ?? '') : '';

                if (in_array($mime, ['image/png', 'image/jpeg'], true)) {
                    $photo = 'data:'.$mime.';base64,'.base64_encode($disk->get($row->path_foto));
                } elseif (($disk->mimeType($row->path_foto) ?: '') === 'application/pdf') {
                    [$photo, $photoNotice] = $this->renderPdfPhoto($absolutePath);
                } else {
                    $photoNotice = 'Dokumen pas foto aktif tidak didukung. Gunakan foto JPG/PNG atau PDF satu halaman.';
                }
            }
        }

        $verificationUrl = route('dokumen.verifikasi', ['kode' => $row->kode_verifikasi], true);
        $qr = (new PngWriter)->write(new QrCode($verificationUrl, size: 160, margin: 4));

        return [
            'id' => (int) $row->id_kartu,
            'id_siswa' => (int) $row->id_siswa,
            'nomor' => $row->nomor_kartu,
            'tahun' => (int) $row->tahun_terbit,
            'berlaku_sampai' => $row->berlaku_sampai,
            'status' => $row->status,
            'kode_verifikasi' => $row->kode_verifikasi,
            'nama' => $row->nama_lengkap,
            'nis' => $row->nis,
            'nisn' => $row->nisn,
            'kelas' => $row->nama_kelas ?: '-',
            'tempat_lahir' => $row->tempat_lahir ?: '-',
            'tanggal_lahir' => $row->tanggal_lahir
                ? Carbon::parse($row->tanggal_lahir)->locale('id')->translatedFormat('d F Y')
                : '-',
            'tempat_tanggal_lahir' => $this->formatTempatTanggalLahir($row),
            'jenis_kelamin' => match ($row->jenis_kelamin) {
                'L' => 'Laki-laki',
                'P' => 'Perempuan',
                default => '-',
            },
            'alamat' => $row->alamat ?: '-',
            'foto' => $photo,
            'foto_pesan' => $photoNotice,
            'qr' => 'data:image/png;base64,'.base64_encode($qr->getString()),
            'bulan_tahun_terbit' => Carbon::parse($row->dicetak_pada ?? now())
                ->locale('id')
                ->translatedFormat('F Y'),
            'berlaku_sampai_tampilan' => $row->berlaku_sampai
                ? Carbon::parse($row->berlaku_sampai)->locale('id')->translatedFormat('d F Y')
                : 'Tidak ditentukan',
            'hash' => hash('sha256', json_encode([
                $row->id_kartu,
                $row->nomor_kartu,
                $row->id_siswa,
                $row->nama_lengkap,
                $row->nis,
                $row->tahun_terbit,
                $row->berlaku_sampai,
                $row->kode_verifikasi,
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)),
        ];
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function renderPdfPhoto(string $sourcePath): array
    {
        $prefix = tempnam(sys_get_temp_dir(), 'msbd-kartu-foto-');
        if ($prefix === false) {
            Log::warning('Sistem tidak dapat menyiapkan berkas sementara untuk foto kartu.');

            return [null, 'PDF pas foto belum dapat diproses otomatis. Silakan minta Tata Usaha memeriksa berkas.'];
        }

        $renderedPath = $prefix.'.jpg';

        try {
            $process = new Process([
                (string) config('services.pdf_to_image.binary', 'pdftoppm'),
                '-f',
                '1',
                '-l',
                '1',
                '-singlefile',
                '-jpeg',
                '-scale-to',
                '1200',
                $sourcePath,
                $prefix,
            ]);
            $process->setTimeout(30);

            try {
                $process->run();
            } catch (ProcessStartFailedException|ProcessTimedOutException $exception) {
                Log::warning('Konversi PDF pas foto tidak tersedia atau melewati batas waktu.', [
                    'exception' => $exception::class,
                ]);

                return [null, 'PDF pas foto belum dapat diproses otomatis. Silakan minta Tata Usaha memeriksa berkas.'];
            }

            if (! $process->isSuccessful() || ! is_file($renderedPath)) {
                Log::warning('Konversi PDF pas foto gagal.', [
                    'exit_code' => $process->getExitCode(),
                ]);

                return [null, 'PDF pas foto belum dapat diproses otomatis. Silakan minta Tata Usaha memeriksa berkas.'];
            }

            $image = @getimagesize($renderedPath);
            if (! is_array($image) || ($image['mime'] ?? null) !== 'image/jpeg') {
                Log::warning('Hasil konversi PDF pas foto bukan gambar JPEG yang valid.');

                return [null, 'PDF pas foto belum dapat diproses otomatis. Silakan minta Tata Usaha memeriksa berkas.'];
            }

            $contents = is_readable($renderedPath) ? file_get_contents($renderedPath) : false;
            if (! is_string($contents) || $contents === '') {
                Log::warning('Hasil konversi PDF pas foto tidak dapat dibaca.');

                return [null, 'PDF pas foto belum dapat diproses otomatis. Silakan minta Tata Usaha memeriksa berkas.'];
            }

            return ['data:image/jpeg;base64,'.base64_encode($contents), null];
        } finally {
            foreach ([$renderedPath, $prefix] as $temporaryPath) {
                if (is_file($temporaryPath) && ! @unlink($temporaryPath)) {
                    Log::warning('Berkas sementara konversi foto kartu tidak dapat dihapus.');
                }
            }
        }
    }

    private function formatTempatTanggalLahir(object $row): string
    {
        $parts = array_filter([
            trim((string) ($row->tempat_lahir ?? '')),
            $row->tanggal_lahir
                ? Carbon::parse($row->tanggal_lahir)->locale('id')->translatedFormat('d F Y')
                : null,
        ], static fn (?string $value): bool => $value !== null && $value !== '');

        return $parts === [] ? '-' : implode(', ', $parts);
    }

    /**
     * @return array{logoSekolah: string, gedungSekolah: string, namaKepsek: ?string, ttdKepsek: ?string, stempelSekolah: ?string}
     */
    private function schoolAssets(): array
    {
        $signing = DB::getDriverName() === 'pgsql'
            ? DB::selectOne('SELECT * FROM public.fn_data_pengesahan_kartu()')
            : null;

        if (DB::getDriverName() === 'pgsql' && ! $signing) {
            throw new RuntimeException('Data pengesahan kartu pelajar tidak dapat dibaca.');
        }

        return [
            'logoSekolah' => $this->publicImageData((string) config('sekolah.logo', 'images/logo.png')),
            'gedungSekolah' => $this->publicImageData('images/sekolah.jpeg'),
            'namaKepsek' => $signing?->nama_kepsek,
            'ttdKepsek' => $this->privateImageData($signing?->path_ttd, 'tanda tangan Kepala Sekolah'),
            'stempelSekolah' => $this->privateImageData($signing?->path_stempel, 'stempel sekolah'),
        ];
    }

    private function publicImageData(string $relativePath): string
    {
        if (str_contains($relativePath, '..')) {
            throw new RuntimeException('Lokasi aset sekolah tidak valid.');
        }

        $absolutePath = public_path($relativePath);
        if (! is_file($absolutePath)) {
            throw new RuntimeException('Aset sekolah tidak ditemukan: '.$relativePath);
        }

        $bytes = file_get_contents($absolutePath);
        if ($bytes === false) {
            throw new RuntimeException('Aset sekolah tidak dapat dibaca: '.$relativePath);
        }

        $mime = mime_content_type($absolutePath) ?: '';
        if (! in_array($mime, ['image/png', 'image/jpeg'], true)) {
            throw new RuntimeException('Aset sekolah harus berupa PNG atau JPEG.');
        }

        return 'data:'.$mime.';base64,'.base64_encode($bytes);
    }

    private function privateImageData(?string $path, string $label): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        if (str_contains($path, '..') || str_starts_with($path, '/') || str_starts_with($path, '\\')) {
            throw new RuntimeException('Lokasi '.$label.' tidak valid.');
        }

        $disk = Storage::disk('private');
        if (! $disk->exists($path)) {
            throw new RuntimeException('Berkas '.$label.' tidak ditemukan.');
        }

        $mime = $disk->mimeType($path) ?: '';
        if (! in_array($mime, ['image/png', 'image/jpeg'], true)) {
            throw new RuntimeException('Berkas '.$label.' harus berupa PNG atau JPEG.');
        }

        return 'data:'.$mime.';base64,'.base64_encode($disk->get($path));
    }

    /**
     * @param  list<array<string, mixed>>  $cards
     */
    private function pdf(array $cards): string
    {
        $assets = $this->schoolAssets();
        $sheets = array_map(
            static fn (array $sheet): array => array_pad($sheet, 8, null),
            array_chunk($cards, 8)
        );

        $pdf = Pdf::loadView('kartu.pdf', compact('sheets', 'assets'))
            ->setOptions([
                'isRemoteEnabled' => false,
                'isPhpEnabled' => false,
                'isJavascriptEnabled' => false,
                'defaultFont' => 'DejaVu Sans',
            ])
            ->setPaper('a4');
        $bytes = $pdf->output();
        if (! str_starts_with($bytes, '%PDF')) {
            throw new RuntimeException('Kartu pelajar gagal dirender sebagai PDF.');
        }

        return $bytes;
    }

    private function recordPrint(array $card, string $role, Request $request): void
    {
        DB::table('cetak_dokumen')->insert([
            'jenis_dokumen' => 'kartu_pelajar',
            'id_dokumen' => $card['id'],
            'id_pencetak' => (int) session('id_pengguna'),
            'role_saat_cetak' => $role,
            'dicetak_pada' => now(),
            'jumlah_lembar' => 1,
            'ip' => $request->ip(),
            'hash_dokumen' => $card['hash'],
        ]);
    }

    private function pdfResponse(string $bytes, string $filename): Response
    {
        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
