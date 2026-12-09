<?php

namespace App\Services;

use App\Models\PengaturanSistem;
use App\Support\TahunAjaranStatus;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TahunAjaranTargetPpdbService
{
    public const KUNCI = 'ppdb.tahun_ajaran_target';

    public function idTarget(): ?int
    {
        $nilai = DB::table('pengaturan_sistem')->where('kunci', self::KUNCI)->value('nilai');
        $id = filter_var($nilai, FILTER_VALIDATE_INT);

        if (! is_int($id) || $id < 1) {
            return null;
        }

        return DB::table('tahun_ajaran')->where('id_tahun_ajaran', $id)->exists() ? $id : null;
    }

    public function pilihan(): Collection
    {
        return DB::table('tahun_ajaran')
            ->orderByDesc('tanggal_mulai')
            ->get(['id_tahun_ajaran', 'nama_tahun_ajaran', 'tanggal_mulai', 'tanggal_selesai', 'is_aktif'])
            ->map(function (object $tahun): object {
                $tahun->status_tanggal = TahunAjaranStatus::dariRentang(
                    $tahun->tanggal_mulai,
                    $tahun->tanggal_selesai,
                );

                return $tahun;
            })
            ->reject(fn (object $tahun): bool => $tahun->status_tanggal === TahunAjaranStatus::SELESAI)
            ->values();
    }

    public function simpan(int $idTahunAjaran, ?int $idPengguna): void
    {
        if (! $this->pilihan()->contains(
            fn (object $tahun): bool => (int) $tahun->id_tahun_ajaran === $idTahunAjaran
        )) {
            throw ValidationException::withMessages([
                'id_tahun_ajaran' => 'Tahun ajaran target PPDB harus sedang berjalan atau direncanakan.',
            ]);
        }

        DB::transaction(function () use ($idTahunAjaran, $idPengguna): void {
            PengaturanSistem::query()->updateOrCreate(
                ['kunci' => self::KUNCI],
                [
                    'nilai' => (string) $idTahunAjaran,
                    'deskripsi' => 'Tahun ajaran tujuan untuk pendaftaran PPDB baru.',
                    'id_pengguna_pengubah' => $idPengguna,
                    'tgl_diubah' => now(),
                ]
            );
        });
    }
}
