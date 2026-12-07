<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalinSemesterService
{
    public function daftarSemester(): Collection
    {
        return DB::table('semester as s')
            ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 's.id_tahun_ajaran')
            ->orderByDesc('ta.tanggal_mulai')
            ->orderBy('s.tanggal_mulai')
            ->get([
                's.id_semester',
                's.id_tahun_ajaran',
                's.nama_semester',
                's.tanggal_mulai',
                's.tanggal_selesai',
                's.is_aktif',
                'ta.nama_tahun_ajaran',
            ]);
    }

    /**
     * @return array{
     *     asal: object,
     *     tujuan: object|null,
     *     jumlah_asal: array{mengajar: int, wali: int, jadwal: int},
     *     jumlah_tujuan: array{mengajar: int, wali: int, jadwal: int},
     *     dapat_disalin: bool
     * }
     */
    public function pratinjau(int $idSemesterAsal): array
    {
        $asal = DB::table('semester as s')
            ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 's.id_tahun_ajaran')
            ->where('s.id_semester', $idSemesterAsal)
            ->first([
                's.id_semester',
                's.id_tahun_ajaran',
                's.nama_semester',
                's.tanggal_mulai',
                'ta.nama_tahun_ajaran',
            ]);

        if ($asal === null) {
            throw ValidationException::withMessages([
                'id_semester_asal' => 'Semester asal tidak ditemukan.',
            ]);
        }

        $tujuan = DB::table('semester')
            ->where('id_tahun_ajaran', $asal->id_tahun_ajaran)
            ->where('tanggal_mulai', '>', $asal->tanggal_mulai)
            ->orderBy('tanggal_mulai')
            ->orderBy('id_semester')
            ->first(['id_semester', 'nama_semester', 'tanggal_mulai']);

        $jumlahAsal = $this->jumlahData((int) $asal->id_semester);
        $jumlahTujuan = $tujuan === null
            ? ['mengajar' => 0, 'wali' => 0, 'jadwal' => 0]
            : $this->jumlahData((int) $tujuan->id_semester);

        return [
            'asal' => $asal,
            'tujuan' => $tujuan,
            'jumlah_asal' => $jumlahAsal,
            'jumlah_tujuan' => $jumlahTujuan,
            'dapat_disalin' => $tujuan !== null && array_sum($jumlahTujuan) === 0,
        ];
    }

    /**
     * @return array{status: 'disalin'|'tujuan_sudah_terisi', jumlah: array{mengajar: int, wali: int, jadwal: int}}
     */
    public function salin(int $idSemesterAsal): array
    {
        return DB::transaction(function () use ($idSemesterAsal): array {
            $preview = $this->pratinjau($idSemesterAsal);

            if ($preview['tujuan'] === null) {
                throw ValidationException::withMessages([
                    'semester_tujuan' => 'Tidak ada semester berikutnya dalam tahun ajaran yang sama.',
                ]);
            }

            $tujuan = DB::table('semester')
                ->where('id_semester', $preview['tujuan']->id_semester)
                ->lockForUpdate()
                ->first(['id_semester']);

            if ($tujuan === null) {
                throw ValidationException::withMessages([
                    'semester_tujuan' => 'Semester tujuan tidak ditemukan. Muat ulang halaman.',
                ]);
            }

            $jumlahTujuan = $this->jumlahData((int) $tujuan->id_semester);
            if (array_sum($jumlahTujuan) > 0) {
                return ['status' => 'tujuan_sudah_terisi', 'jumlah' => $jumlahTujuan];
            }

            $penugasanIds = [];
            $penugasan = DB::table('penugasan_mengajar')
                ->where('id_semester', $idSemesterAsal)
                ->orderBy('id_penugasan_mengajar')
                ->get([
                    'id_penugasan_mengajar',
                    'id_guru',
                    'id_rumpun',
                    'id_mata_pelajaran',
                    'id_kelas',
                    'jam_per_minggu',
                ]);

            foreach ($penugasan as $baris) {
                $idBaru = DB::table('penugasan_mengajar')->insertGetId([
                    'id_guru' => $baris->id_guru,
                    'id_rumpun' => $baris->id_rumpun,
                    'id_mata_pelajaran' => $baris->id_mata_pelajaran,
                    'id_kelas' => $baris->id_kelas,
                    'id_semester' => $tujuan->id_semester,
                    'jam_per_minggu' => $baris->jam_per_minggu,
                ], 'id_penugasan_mengajar');
                $penugasanIds[(int) $baris->id_penugasan_mengajar] = (int) $idBaru;
            }

            $wali = DB::table('penugasan_wali_kelas')
                ->where('id_semester', $idSemesterAsal)
                ->orderBy('id_penugasan_wali_kelas')
                ->get(['id_kelas', 'id_guru']);

            foreach ($wali as $baris) {
                DB::table('penugasan_wali_kelas')->insert([
                    'id_kelas' => $baris->id_kelas,
                    'id_guru' => $baris->id_guru,
                    'id_semester' => $tujuan->id_semester,
                    'ditugaskan_pada' => now(),
                ]);
            }

            $jadwal = DB::table('jadwal_pelajaran')
                ->where('id_semester', $idSemesterAsal)
                ->orderBy('id_jadwal')
                ->get([
                    'id_kelas',
                    'id_mata_pelajaran',
                    'id_guru',
                    'id_penugasan_mengajar',
                    'jam_ke',
                    'hari',
                    'jam_mulai',
                    'jam_selesai',
                    'id_ruang',
                    'ruang',
                ]);

            foreach ($jadwal as $baris) {
                $idPenugasan = $baris->id_penugasan_mengajar === null
                    ? null
                    : ($penugasanIds[(int) $baris->id_penugasan_mengajar] ?? null);

                if ($baris->id_penugasan_mengajar !== null && $idPenugasan === null) {
                    throw ValidationException::withMessages([
                        'jadwal' => 'Penugasan pada jadwal asal tidak ditemukan; tidak ada data yang disalin.',
                    ]);
                }

                DB::table('jadwal_pelajaran')->insert([
                    'id_kelas' => $baris->id_kelas,
                    'id_semester' => $tujuan->id_semester,
                    'id_mata_pelajaran' => $baris->id_mata_pelajaran,
                    'id_guru' => $baris->id_guru,
                    'id_penugasan_mengajar' => $idPenugasan,
                    'jam_ke' => $baris->jam_ke,
                    'hari' => $baris->hari,
                    'jam_mulai' => $baris->jam_mulai,
                    'jam_selesai' => $baris->jam_selesai,
                    'id_ruang' => $baris->id_ruang,
                    'ruang' => $baris->ruang,
                ]);
            }

            return ['status' => 'disalin', 'jumlah' => $preview['jumlah_asal']];
        });
    }

    /**
     * @return array{mengajar: int, wali: int, jadwal: int}
     */
    private function jumlahData(int $idSemester): array
    {
        return [
            'mengajar' => DB::table('penugasan_mengajar')->where('id_semester', $idSemester)->count(),
            'wali' => DB::table('penugasan_wali_kelas')->where('id_semester', $idSemester)->count(),
            'jadwal' => DB::table('jadwal_pelajaran')->where('id_semester', $idSemester)->count(),
        ];
    }
}
