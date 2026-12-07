<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class AbsensiService
{
    public function assertSchemaAvailable(): void
    {
        foreach (['sesi_absensi', 'detail_absensi', 'status_kehadiran'] as $t) {
            if (! DB::getSchemaBuilder()->hasTable($t)) {
                throw new RuntimeException("Tabel target {$t} belum ada; lihat docs/SCHEMA_AUDIT.md");
            }
        }
    }

    public function rekap(int $semesterId): array
    {
        $this->assertSchemaAvailable();

        $semester = DB::table('semester')
            ->where('id_semester', $semesterId)
            ->first(['tanggal_mulai', 'tanggal_selesai']);

        if (! $semester || ! $semester->tanggal_mulai) {
            throw new InvalidArgumentException('Semester tidak ditemukan atau belum memiliki tanggal mulai.');
        }

        $tanggalSampai = $semester->tanggal_selesai ?? now()->toDateString();
        $siswa = DB::table('keanggotaan_kelas')
            ->where('id_semester', $semesterId)
            ->where('status', 'aktif')
            ->distinct()
            ->orderBy('id_siswa')
            ->pluck('id_siswa');

        return $siswa->map(function ($idSiswa) use ($semester, $tanggalSampai): array {
            $rekap = DB::selectOne(
                'SELECT sakit, izin, alpa, terlambat
                 FROM public.fn_rekap_kehadiran(?, ?::date, ?::date)',
                [(int) $idSiswa, $semester->tanggal_mulai, $tanggalSampai]
            );

            return [
                'id_siswa' => (int) $idSiswa,
                'sakit' => (int) $rekap->sakit,
                'izin' => (int) $rekap->izin,
                'alpa' => (int) $rekap->alpa,
                'terlambat' => (int) $rekap->terlambat,
            ];
        })->all();
    }
}
