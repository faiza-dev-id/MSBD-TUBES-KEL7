<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PengumumanService
{
    public function aktifUntuk(int $idPengguna, string $role, int $limit = 5): Collection
    {
        $roleId = DB::table('role')->where('nama_role', $role)->value('id_role');
        $kelas = $this->kelasPengguna($idPengguna, $role);

        return DB::table('pengumuman as p')
            ->where('p.status', 'tayang')
            ->where('p.mulai_tayang', '<=', now())
            ->where(function ($query): void {
                $query->whereNull('p.akhir_tayang')
                    ->orWhere('p.akhir_tayang', '>', now());
            })
            ->where(function ($query) use ($roleId, $kelas): void {
                $query->where('p.target_semua', true);
                if ($roleId) {
                    $query->orWhereExists(function ($subquery) use ($roleId): void {
                        $subquery->selectRaw('1')
                            ->from('pengumuman_sasaran_role as sr')
                            ->whereColumn('sr.id_pengumuman', 'p.id_pengumuman')
                            ->where('sr.id_role', $roleId);
                    });
                }
                if ($kelas !== []) {
                    $query->orWhereExists(function ($subquery) use ($kelas): void {
                        $subquery->selectRaw('1')
                            ->from('pengumuman_sasaran_kelas as sk')
                            ->whereColumn('sk.id_pengumuman', 'p.id_pengumuman')
                            ->whereIn('sk.id_kelas', $kelas);
                    });
                }
            })
            ->orderByDesc('p.mulai_tayang')
            ->limit($limit)
            ->get(['p.id_pengumuman', 'p.judul', 'p.isi', 'p.mulai_tayang', 'p.akhir_tayang']);
    }

    /**
     * @return list<int>
     */
    private function kelasPengguna(int $idPengguna, string $role): array
    {
        if ($role === 'siswa') {
            $idSiswa = DB::table('siswa')->where('id_pengguna', $idPengguna)->value('id_siswa');

            return $idSiswa
                ? DB::table('keanggotaan_kelas')
                    ->join('semester as sm', 'sm.id_semester', '=', 'keanggotaan_kelas.id_semester')
                    ->where('id_siswa', $idSiswa)
                    ->where('status', 'aktif')
                    ->where('sm.is_aktif', true)
                    ->pluck('id_kelas')
                    ->map(static fn ($id): int => (int) $id)
                    ->all()
                : [];
        }

        if ($role === 'wali_kelas') {
            return DB::table('penugasan_wali_kelas as pw')
                ->join('guru as g', 'g.id_guru', '=', 'pw.id_guru')
                ->join('semester as sm', 'sm.id_semester', '=', 'pw.id_semester')
                ->where('g.id_pengguna', $idPengguna)
                ->where('g.is_aktif', true)
                ->where('sm.is_aktif', true)
                ->pluck('pw.id_kelas')
                ->map(static fn ($id): int => (int) $id)
                ->all();
        }

        if ($role === 'guru_mapel') {
            return DB::table('penugasan_mengajar as pm')
                ->join('guru as g', 'g.id_guru', '=', 'pm.id_guru')
                ->join('semester as sm', 'sm.id_semester', '=', 'pm.id_semester')
                ->where('g.id_pengguna', $idPengguna)
                ->where('g.is_aktif', true)
                ->where('sm.is_aktif', true)
                ->distinct()
                ->pluck('pm.id_kelas')
                ->map(static fn ($id): int => (int) $id)
                ->all();
        }

        return [];
    }
}
