<?php

namespace App\Services;

use App\Models\PengaturanSistem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * DFD 1.4 Atur Pengaturan Sistem (D27). Tabel pengaturan_sistem berisi pasangan kunci/nilai.
 * "tahun_ajaran_aktif" TIDAK disimpan di sini: sumber kebenarannya tahun_ajaran.is_aktif.
 */
class PengaturanService
{
    public const FORMAT_BOLEH = ['pdf', 'jpg', 'jpeg', 'png'];

    private const CACHE = 'pengaturan_sistem';

    /** Urutan, label, keterangan, dan nilai bawaan tiap pengaturan. */
    public function definisi(): array
    {
        return [
            'max_login_gagal' => ['Batas login gagal', 'Akun dikunci sementara setelah gagal sebanyak ini', '5'],
            'durasi_kunci' => ['Lama penguncian (menit)', 'Lama akun terkunci setelah gagal beruntun', '15'],
            'ukuran_berkas_mb' => ['Ukuran maksimal berkas (MB)', 'Batas unggah per berkas', '2'],
            'format_berkas' => ['Format berkas diizinkan', 'Pisahkan dengan koma. Yang tersedia: pdf, jpg, jpeg, png', 'pdf,jpg,png'],
        ];
    }

    /** Baca satu nilai (dengan cache). Jatuh ke nilai bawaan bila tabel/DB bermasalah. */
    public function nilai(string $kunci): ?string
    {
        $semua = Cache::remember(self::CACHE, 300, function (): array {
            $query = DB::getDriverName() === 'pgsql'
                ? DB::connection('pgsql_login')->table('pengaturan_sistem')
                : PengaturanSistem::query();

            return $query->pluck('nilai', 'kunci')->all();
        });

        $nilaiBawaan = match ($kunci) {
            'sekolah_nama', 'nama_sekolah' => config('sekolah.nama_dokumen', config('sekolah.nama')),
            'sekolah_alamat' => config('sekolah.alamat_dokumen'),
            'sekolah_kota_ttd' => config('sekolah.kota'),
            default => $this->definisi()[$kunci][2] ?? null,
        };

        return $semua[$kunci] ?? $nilaiBawaan;
    }

    /** Bentuk [label, kunci, nilai, keterangan] seperti yang dipakai view. */
    public function untukForm(): array
    {
        $baris = [];
        foreach ($this->definisi() as $kunci => [$label, $ket]) {
            $baris[] = [$label, $kunci, $this->nilai($kunci), $ket];
        }

        return $baris;
    }

    /** Rapikan "PDF, jpg ,png" -> "pdf,jpg,png" (sudah divalidasi controller). */
    public function rapikanFormat(string $v): string
    {
        return collect(explode(',', strtolower($v)))->map(fn ($x) => trim($x))->filter()->unique()->values()->implode(',');
    }

    public function formatBerkasDiizinkan(): array
    {
        return array_values(array_intersect(
            self::FORMAT_BOLEH,
            array_filter(array_map('trim', explode(',', strtolower($this->nilai('format_berkas') ?? ''))))
        ));
    }

    public function simpan(array $d, ?int $idPengguna): void
    {
        DB::transaction(function () use ($d, $idPengguna) {
            foreach ($this->definisi() as $kunci => [$label, $ket]) {
                if (! array_key_exists($kunci, $d)) {
                    continue;
                }

                $nilai = (string) ($kunci === 'format_berkas' ? $this->rapikanFormat($d[$kunci]) : $d[$kunci]);
                $baris = PengaturanSistem::query()->where('kunci', $kunci)->first();
                if ($baris && $baris->nilai === $nilai) {
                    continue;
                } // tidak berubah: tidak perlu audit

                PengaturanSistem::updateOrCreate(['kunci' => $kunci], [
                    'nilai' => $nilai,
                    'deskripsi' => $ket,
                    'id_pengguna_pengubah' => $idPengguna,
                    'tgl_diubah' => now(),
                ]);
            }

        });

        Cache::forget(self::CACHE);
    }
}
