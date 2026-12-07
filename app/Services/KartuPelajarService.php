<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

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

        return $idKartu ? $this->cards([(int) $idKartu])[0] : null;
    }

    /**
     * @param  list<int>  $idKartu
     * @return list<array<string, mixed>>
     */
    private function cards(array $idKartu): array
    {
        $rowsQuery = DB::table('kartu_pelajar as kp')
            ->join('siswa as s', 's.id_siswa', '=', 'kp.id_siswa')
            ->whereIn('kp.id_kartu', $idKartu)
            ->select([
                'kp.id_kartu',
                'kp.id_siswa',
                'kp.nomor_kartu',
                'kp.tahun_terbit',
                'kp.berlaku_sampai',
                'kp.status',
                'kp.kode_verifikasi',
                's.nama_lengkap',
                's.nis',
                's.nisn',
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
                    ->selectRaw('COALESCE(k.nama_cetak, k.nama_kelas)'),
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
        if ($row->path_foto && Storage::disk('private')->exists($row->path_foto)) {
            $contents = Storage::disk('private')->get($row->path_foto);
            $mime = Storage::disk('private')->mimeType($row->path_foto) ?: 'image/jpeg';
            $photo = 'data:'.$mime.';base64,'.base64_encode($contents);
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
            'foto' => $photo,
            'qr' => 'data:image/png;base64,'.base64_encode($qr->getString()),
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
     * @param  list<array<string, mixed>>  $cards
     */
    private function pdf(array $cards): string
    {
        $logoPath = public_path((string) config('sekolah.logo', 'images/logo.png'));
        $logo = is_file($logoPath)
            ? 'data:'.(mime_content_type($logoPath) ?: 'image/png').';base64,'.base64_encode((string) file_get_contents($logoPath))
            : null;
        $sheets = array_map(
            static fn (array $sheet): array => array_pad($sheet, 8, null),
            array_chunk($cards, 8)
        );
        $alamat = (string) config('sekolah.alamat', '');

        $pdf = Pdf::loadView('kartu.pdf', compact('sheets', 'logo', 'alamat'))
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
