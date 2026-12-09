<?php

namespace App\Services;

use App\Support\AuditCatat;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TahunAjaranWizardService
{
    public const TINGKAT = ['X', 'XI', 'XII'];

    public const JURUSAN = ['MIA', 'IIS'];

    public function buat(array $data): array
    {
        $this->validasiRentang($data);

        return DB::transaction(function () use ($data): array {
            $tahun = DB::table('tahun_ajaran')->where('nama_tahun_ajaran', $data['nama_tahun_ajaran'])->lockForUpdate()->first();
            if ($tahun) {
                throw ValidationException::withMessages([
                    'nama_tahun_ajaran' => 'Nama tahun ajaran sudah digunakan.',
                ]);
            }

            $bentrok = DB::table('tahun_ajaran')
                ->where('tanggal_mulai', '<=', $data['genap_selesai'])
                ->where('tanggal_selesai', '>=', $data['ganjil_mulai'])
                ->exists();
            if ($bentrok) {
                throw ValidationException::withMessages([
                    'ganjil_mulai' => 'Rentang tahun ajaran bertumpang tindih dengan tahun ajaran yang sudah ada.',
                ]);
            }

            $idTahun = DB::table('tahun_ajaran')->insertGetId([
                'nama_tahun_ajaran' => $data['nama_tahun_ajaran'],
                'tanggal_mulai' => $data['ganjil_mulai'],
                'tanggal_selesai' => $data['genap_selesai'],
                'is_aktif' => false,
                'dibuat_via_wizard' => true,
            ], 'id_tahun_ajaran');

            $semesterGanjilId = DB::table('semester')->insertGetId([
                'id_tahun_ajaran' => $idTahun,
                'nama_semester' => 'Ganjil',
                'tanggal_mulai' => $data['ganjil_mulai'],
                'tanggal_selesai' => $data['ganjil_selesai'],
                'is_aktif' => false,
            ], 'id_semester');

            $semesterGenapId = DB::table('semester')->insertGetId([
                'id_tahun_ajaran' => $idTahun,
                'nama_semester' => 'Genap',
                'tanggal_mulai' => $data['genap_mulai'],
                'tanggal_selesai' => $data['genap_selesai'],
                'is_aktif' => false,
            ], 'id_semester');

            foreach ([$semesterGanjilId, $semesterGenapId] as $idSemester) {
                if (DB::connection()->getDriverName() === 'pgsql') {
                    DB::statement('CALL public.sp_buat_periode_standar(?)', [$idSemester]);
                } else {
                    $this->buatPeriodeStandarSqlite($idSemester);
                }
            }

            $tingkat = DB::table('tingkat')->pluck('id_tingkat', 'nama_tingkat');
            $jurusan = DB::table('jurusan')->pluck('id_jurusan', 'kode_jurusan');
            $dibuat = 0;
            $dilewati = 0;

            foreach (self::TINGKAT as $namaTingkat) {
                $tingkatKey = strtolower($namaTingkat);
                if (! $tingkat->has($namaTingkat) || ! isset($data["tingkat_{$tingkatKey}_mia"])) {
                    continue;
                }

                foreach (self::JURUSAN as $kodeJurusan) {
                    $kunciInput = 'tingkat_'.$tingkatKey.'_'.strtolower($kodeJurusan);
                    $jumlah = (int) ($data[$kunciInput] ?? 0);
                    $idTingkat = $tingkat[$namaTingkat] ?? null;
                    $idJurusan = $jurusan[$kodeJurusan] ?? null;
                    if (! $idTingkat || ! $idJurusan) {
                        throw ValidationException::withMessages([
                            'tingkat' => "Referensi tingkat atau jurusan {$namaTingkat} {$kodeJurusan} belum tersedia.",
                        ]);
                    }

                    for ($nomor = 1; $nomor <= $jumlah; $nomor++) {
                        $namaKelas = "{$namaTingkat} {$kodeJurusan} {$nomor}";
                        $ada = DB::table('kelas')
                            ->where('id_tahun_ajaran', $idTahun)
                            ->where('nama_kelas', $namaKelas)
                            ->exists();
                        if ($ada) {
                            $dilewati++;

                            continue;
                        }

                        $idKelas = DB::table('kelas')->insertGetId([
                            'nama_kelas' => $namaKelas,
                            'id_tahun_ajaran' => $idTahun,
                            'id_tingkat' => $idTingkat,
                            'id_jurusan' => $idJurusan,
                            'tingkat' => $namaTingkat,
                            'jurusan' => $kodeJurusan,
                            'nomor_paralel' => $nomor,
                            'kapasitas' => 32,
                            'is_aktif' => true,
                        ], 'id_kelas');
                        $dibuat++;
                        AuditCatat::tulis('kelas', 'INSERT', $idKelas, null, [
                            'nama_kelas' => $namaKelas,
                            'id_tahun_ajaran' => $idTahun,
                        ]);
                    }
                }
            }

            return [
                'id_tahun_ajaran' => $idTahun,
                'dibuat_kelas' => $dibuat,
                'dilewati_kelas' => $dilewati,
            ];
        });
    }

    private function validasiRentang(array $data): void
    {
        $kunci = [
            'ganjil_mulai',
            'ganjil_selesai',
            'genap_mulai',
            'genap_selesai',
        ];
        foreach ($kunci as $nama) {
            if (empty($data[$nama])) {
                throw ValidationException::withMessages([$nama => 'Tanggal semester wajib diisi.']);
            }
        }
        if ($data['ganjil_mulai'] > $data['ganjil_selesai']) {
            throw ValidationException::withMessages(['ganjil_mulai' => 'Tanggal Ganjil tidak valid.']);
        }
        if ($data['ganjil_selesai'] >= $data['genap_mulai']) {
            throw ValidationException::withMessages(['genap_mulai' => 'Semester Ganjil dan Genap tidak boleh tumpang tindih atau berurutan.']);
        }
        if ($data['genap_mulai'] > $data['genap_selesai']) {
            throw ValidationException::withMessages(['genap_mulai' => 'Tanggal Genap tidak valid.']);
        }
    }

    private function buatPeriodeStandarSqlite(int $idSemester): void
    {
        $semesterNumber = DB::table('semester')
            ->where('id_semester', $idSemester)
            ->value('nama_semester') === 'Ganjil' ? 1 : 2;
        $periode = [
            ['Laporan Sumatif 1', 'sumatif_1', 1, 1, 'ringkas'],
            ['Laporan Sumatif 2', 'sumatif_2', 1, 2, 'ringkas'],
            ['UAS', 'uas', 2, 3, 'lengkap'],
        ];
        foreach ($periode as [$label, $jenis, $paruh, $urutan, $templat]) {
            if ($jenis === 'uas') {
                $label = 'UAS Semester '.$semesterNumber;
            }

            DB::table('periode_penilaian')->insert([
                'id_semester' => $idSemester,
                'urutan' => $urutan,
                'jenis' => $jenis,
                'paruh' => $paruh,
                'label' => $label,
                'judul_rapor' => $label,
                'templat' => $templat,
                'status' => 'belum_dibuka',
            ]);
        }
    }
}
