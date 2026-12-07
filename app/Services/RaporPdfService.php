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

class RaporPdfService
{
    public function __construct(
        private readonly RaporLifecycleService $raporLifecycle,
        private readonly PengaturanService $pengaturan,
    ) {}

    public function response(int $idRapor, Request $request): Response
    {
        $role = (string) session('role_aktif', session('role', ''));
        abort_unless(
            in_array($role, ['wali_kelas', 'tu', 'kepsek', 'pks_kurikulum'], true),
            404
        );

        $report = DB::table('rapor')
            ->where('id_rapor', $idRapor)
            ->first([
                'id_rapor',
                'status',
                'id_periode_penilaian',
                'nomor_dokumen',
                'kode_verifikasi',
                'hash_dokumen',
            ]);

        abort_unless($report, 404);

        $official = $role === 'tu' && in_array($report->status, ['disahkan', 'dirilis'], true);

        $period = DB::table('periode_penilaian as pp')
            ->join('semester as sm', 'sm.id_semester', '=', 'pp.id_semester')
            ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 'sm.id_tahun_ajaran')
            ->where('pp.id_periode_penilaian', $report->id_periode_penilaian)
            ->first([
                'pp.judul_rapor',
                'pp.jenis',
                'pp.tanggal_rapor',
                'pp.templat',
                'sm.nama_semester',
                'ta.nama_tahun_ajaran',
            ]);

        if (! $period) {
            throw new RuntimeException('Periode rapor tidak ditemukan.');
        }

        $completeTemplate = $period->templat === 'lengkap'
            || in_array(strtolower((string) $period->jenis), ['uts', 'uas'], true);
        $content = $completeTemplate
            ? $this->raporLifecycle->presentationContent($idRapor)
            : $this->raporLifecycle->content($idRapor);
        $signatures = [];
        $qrData = null;
        $stampData = null;
        $logoData = $this->logoData();

        if ($official) {
            if (! is_string($report->hash_dokumen) || ! is_string($report->kode_verifikasi)) {
                throw new RuntimeException('Dokumen resmi belum memiliki hash dan kode verifikasi.');
            }

            $signatures = $this->signatureData($idRapor, $report->hash_dokumen);
            $stampData = $this->stampData();
            $verificationUrl = route('rapor.verifikasi', ['kode' => $report->kode_verifikasi], true);
            $qr = (new PngWriter)->write(new QrCode($verificationUrl, size: 160, margin: 4));
            $qrData = 'data:image/png;base64,'.base64_encode($qr->getString());
        }

        $pdf = Pdf::loadView($completeTemplate ? 'rapor.pdf-lengkap' : 'rapor.pdf', [
            'content' => $content,
            'period' => $period,
            'report' => $report,
            'official' => $official,
            'signatures' => $signatures,
            'qrData' => $qrData,
            'stampData' => $stampData,
            'logoData' => $logoData,
            'identitasSekolah' => [
                'nama' => $this->pengaturan->nilai('sekolah_nama') ?? '',
                'alamat' => $this->pengaturan->nilai('sekolah_alamat') ?? '',
                'kota' => $this->pengaturan->nilai('sekolah_kota_ttd') ?? '',
            ],
        ])->setOptions([
            'isRemoteEnabled' => false,
            'isPhpEnabled' => false,
            'isJavascriptEnabled' => false,
            'defaultFont' => 'DejaVu Sans',
        ])->setPaper('a4');

        $bytes = $pdf->output();
        if (! str_starts_with($bytes, '%PDF')) {
            throw new RuntimeException('Dokumen rapor gagal dirender sebagai PDF.');
        }

        if ($official) {
            DB::table('cetak_dokumen')->insert([
                'jenis_dokumen' => 'rapor',
                'id_dokumen' => $idRapor,
                'id_pencetak' => (int) session('id_pengguna'),
                'role_saat_cetak' => $role,
                'dicetak_pada' => now(),
                'jumlah_lembar' => max(1, (int) $pdf->getDomPDF()->getCanvas()->get_page_count()),
                'ip' => $request->ip(),
                'hash_dokumen' => $report->hash_dokumen,
            ]);
        }

        $filenameLabel = preg_replace('/[^A-Za-z0-9._-]/', '-', $report->nomor_dokumen ?: (string) $idRapor);
        $filename = 'rapor-'.$filenameLabel.'.pdf';

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($official ? 'attachment' : 'inline').'; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function signatureData(int $idRapor, string $hash): array
    {
        $rows = DB::table('tanda_tangan_dokumen')
            ->where('jenis_dokumen', 'rapor')
            ->where('id_dokumen', $idRapor)
            ->where('status', 'berlaku')
            ->orderBy('peran')
            ->get([
                'peran',
                'nama_snapshot',
                'jabatan_snapshot',
                'path_berkas_salinan',
                'hash_dokumen',
            ]);

        if ($rows->count() !== 2 || $rows->contains(
            static fn ($row): bool => $row->hash_dokumen !== $hash
        )) {
            throw new RuntimeException('Kedua tanda tangan aktif belum cocok dengan hash dokumen.');
        }

        return $rows->map(function ($row): array {
            if (! Storage::disk('private')->exists($row->path_berkas_salinan)) {
                throw new RuntimeException('Salinan tanda tangan resmi tidak ditemukan.');
            }

            return [
                'role' => $row->peran,
                'name' => $row->nama_snapshot,
                'title' => $row->jabatan_snapshot,
                'image' => 'data:image/png;base64,'.base64_encode(
                    Storage::disk('private')->get($row->path_berkas_salinan)
                ),
            ];
        })->all();
    }

    private function logoData(): ?string
    {
        $path = DB::selectOne(
            'SELECT public.fn_path_dokumen(?) AS path',
            ['logo_path']
        )->path ?? null;

        if (! is_string($path) || trim($path) === '') {
            $path = 'images/logo.png';
        } elseif (str_starts_with($path, 'public/')) {
            $path = substr($path, 7);
        }

        if (str_contains($path, '..')) {
            throw new RuntimeException('Lokasi logo sekolah tidak valid.');
        }

        if (Storage::disk('public')->exists($path)) {
            $bytes = Storage::disk('public')->get($path);
            $mime = Storage::disk('public')->mimeType($path) ?: 'image/png';

            return 'data:'.$mime.';base64,'.base64_encode($bytes);
        }

        $absolutePath = public_path($path);
        if (is_file($absolutePath)) {
            $mime = mime_content_type($absolutePath) ?: 'image/png';

            return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($absolutePath));
        }

        return null;
    }

    private function stampData(): string
    {
        $path = DB::selectOne(
            'SELECT public.fn_path_dokumen(?) AS path',
            ['stempel_path']
        )->path ?? null;

        if (
            ! is_string($path)
            || trim($path) === ''
            || str_contains($path, '..')
            || ! Storage::disk('private')->exists($path)
        ) {
            throw new RuntimeException('Stempel sekolah belum dikonfigurasi pada pengaturan sistem.');
        }

        $mime = Storage::disk('private')->mimeType($path);
        if (! in_array($mime, ['image/png', 'image/jpeg'], true)) {
            throw new RuntimeException('Berkas stempel sekolah harus berupa PNG atau JPEG.');
        }

        return 'data:'.$mime.';base64,'.base64_encode(Storage::disk('private')->get($path));
    }
}
