<?php

namespace App\Services;

use App\Support\AuditCatat;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pemetaan dan proses kenaikan kelas massal untuk seluruh kelas pada satu tahun ajaran.
 * Tujuan otomatis: tingkat berikutnya, jurusan sama, rombel sama, pada semester ganjil tahun ajaran berikutnya.
 */
class KenaikanKelasService
{
    public function tahunAjaran(): Collection
    {
        return DB::table('tahun_ajaran')
            ->orderByDesc('tanggal_mulai')
            ->get(['id_tahun_ajaran', 'nama_tahun_ajaran', 'tanggal_mulai', 'tanggal_selesai', 'is_aktif']);
    }

    public function tahunAjaranAktifId(): ?int
    {
        $id = DB::table('tahun_ajaran')->where('is_aktif', true)->orderByDesc('tanggal_mulai')->value('id_tahun_ajaran');

        return $id !== null
            ? (int) $id
            : (($x = DB::table('tahun_ajaran')->orderByDesc('tanggal_mulai')->value('id_tahun_ajaran')) !== null ? (int) $x : null);
    }

    public function pratinjau(int $idTahunAjaranAsal, array $pemetaanKelas = []): array
    {
        $asal = DB::table('tahun_ajaran')->where('id_tahun_ajaran', $idTahunAjaranAsal)->first();
        if (! $asal) {
            throw ValidationException::withMessages(['id_tahun_ajaran' => 'Tahun ajaran asal tidak ditemukan.']);
        }

        $tujuan = DB::table('tahun_ajaran')
            ->where('tanggal_mulai', '>', $asal->tanggal_mulai)
            ->orderBy('tanggal_mulai')
            ->first();

        $semesterTujuan = $tujuan ? $this->semesterGanjil((int) $tujuan->id_tahun_ajaran) : null;

        $peringatan = [];
        if (! $tujuan) {
            $peringatan[] = 'Tahun ajaran berikutnya belum ada. Tambahkan tahun ajaran dan semester ganjil-nya di Konfigurasi Akademik.';
        } elseif (! $semesterTujuan) {
            $peringatan[] = 'Semester ganjil pada tahun ajaran '.$tujuan->nama_tahun_ajaran.' belum ada.';
        }

        $kelasAsal = DB::table('kelas as k')
            ->leftJoin('tingkat as t', 't.id_tingkat', '=', 'k.id_tingkat')
            ->leftJoin('jurusan as j', 'j.id_jurusan', '=', 'k.id_jurusan')
            ->where('k.id_tahun_ajaran', $asal->id_tahun_ajaran)
            ->where('k.is_aktif', true)
            ->orderByRaw('COALESCE(t.urutan, 99)')
            ->orderBy('k.nama_kelas')
            ->get(['k.id_kelas', 'k.nama_kelas', 'k.id_tingkat', 'k.id_jurusan', 'k.nomor_paralel', 't.nama_tingkat', 't.urutan', 'j.kode_jurusan']);

        $kelasTujuanTersedia = $tujuan
            ? DB::table('kelas')
                ->where('id_tahun_ajaran', $tujuan->id_tahun_ajaran)
                ->get(['id_tingkat', 'id_jurusan', 'nomor_paralel', 'nama_kelas'])
                ->map(fn (object $kelas): ?string => $this->kunciKelas($kelas))
                ->filter()
                ->values()
                ->all()
            : [];
        $jurusanTujuan = DB::table('jurusan')
            ->where('is_aktif', true)
            ->orderBy('kode_jurusan')
            ->get(['id_jurusan', 'kode_jurusan', 'nama_jurusan']);

        $baris = [];
        $jumlahSiswa = 0;
        $jumlahSiswaDipindah = 0;
        $jumlahSiswaLulus = 0;
        $kelasAkanDibuat = [];

        foreach ($kelasAsal as $k) {
            $tingkatTujuan = $this->tingkatBerikutnya($k->urutan !== null ? (int) $k->urutan : null);
            $tingkatAkhir = strtoupper((string) $k->nama_tingkat) === 'XII';
            $pemetaan = $pemetaanKelas[(int) $k->id_kelas] ?? [];
            $identitasNaik = $tingkatAkhir
                ? null
                : $this->identitasTujuan($k, $tingkatTujuan, $pemetaan);
            $identitasTinggal = $this->identitasTujuan($k, null, []);
            $tujuanNaik = $tujuan
                ? $this->pratinjauKelasTujuan((int) $tujuan->id_tahun_ajaran, $identitasNaik)
                : null;
            $tujuanTinggal = $tujuan
                ? $this->pratinjauKelasTujuan((int) $tujuan->id_tahun_ajaran, $identitasTinggal)
                : null;
            $siswa = $this->siswaAktifKelas((int) $k->id_kelas, (int) $asal->id_tahun_ajaran);
            $jumlahSiswa += $siswa->count();

            if ($tingkatAkhir) {
                $jumlahSiswaLulus += $siswa->count();
            } else {
                $jumlahSiswaDipindah += $siswa->count();
            }

            if ($tujuan && $siswa->isNotEmpty() && ! $tingkatAkhir) {
                if (! $identitasNaik) {
                    $peringatan[] = 'Identitas kelas tujuan untuk '.$k->nama_kelas.' belum lengkap; lengkapi tingkat, jurusan, dan nomor paralel sebelum diproses.';
                } elseif (! $tujuanNaik['ada']) {
                    $kelasAkanDibuat[$this->kunciIdentitas($identitasNaik)] = true;
                } elseif (! $tujuanNaik['aktif']) {
                    $peringatan[] = 'Kelas tujuan '.$tujuanNaik['nama'].' tersedia tetapi tidak aktif.';
                }
            }

            if ($tujuan && $siswa->isNotEmpty() && ! $tingkatAkhir && ! $tingkatTujuan) {
                $peringatan[] = 'Tingkat berikutnya untuk kelas '.$k->nama_kelas.' tidak tersedia.';
            }

            $baris[] = [
                'kelas_asal' => [
                    'id' => (int) $k->id_kelas,
                    'nama' => $k->nama_kelas,
                    'tingkat' => $k->nama_tingkat,
                    'urutan' => $k->urutan,
                    'kode_jurusan' => $k->kode_jurusan,
                ],
                'kelas_tujuan' => $tujuanNaik,
                'kelas_tujuan_tinggal' => $tujuanTinggal,
                'tingkat_akhir' => $tingkatAkhir,
                'siswa' => $siswa,
            ];
        }

        return [
            'tahun_asal' => $asal,
            'tahun_tujuan' => $tujuan,
            'semester_tujuan' => $semesterTujuan,
            'baris' => $baris,
            'jumlah_siswa' => $jumlahSiswa,
            'jumlah_siswa_dipindah' => $jumlahSiswaDipindah,
            'jumlah_siswa_lulus' => $jumlahSiswaLulus,
            'jumlah_kelas_akan_dibuat' => count($kelasAkanDibuat),
            'kunci_kelas_tujuan_tersedia' => $kelasTujuanTersedia,
            'jurusan_tujuan' => $jurusanTujuan,
            'peringatan' => $peringatan,
        ];
    }

    /**
     * @param  array<int,int|string>  $idSiswaNaik
     */
    public function proses(
        int $idTahunAjaranAsal,
        array $idSiswaNaik,
        ?string $tingkat = null,
        ?string $program = null,
        array $pemetaanKelas = []
    ): array {
        return DB::transaction(function () use (
            $idTahunAjaranAsal,
            $idSiswaNaik,
            $tingkat,
            $program,
            $pemetaanKelas
        ): array {
            $asal = DB::table('tahun_ajaran')
                ->where('id_tahun_ajaran', $idTahunAjaranAsal)
                ->lockForUpdate()
                ->first(['id_tahun_ajaran', 'tanggal_mulai']);
            if (! $asal) {
                throw ValidationException::withMessages(['id_tahun_ajaran' => 'Tahun ajaran asal tidak ditemukan.']);
            }

            $tujuan = DB::table('tahun_ajaran')
                ->where('tanggal_mulai', '>', $asal->tanggal_mulai)
                ->orderBy('tanggal_mulai')
                ->first(['id_tahun_ajaran']);
            if ($tujuan) {
                DB::table('tahun_ajaran')
                    ->where('id_tahun_ajaran', $tujuan->id_tahun_ajaran)
                    ->lockForUpdate()
                    ->first();
            }

            $rencana = $this->pratinjau($idTahunAjaranAsal, $pemetaanKelas);
            $rencana['baris'] = array_values(array_filter($rencana['baris'], fn (array $baris) => (! $tingkat || $baris['kelas_asal']['tingkat'] === $tingkat)
                && (! $program || $baris['kelas_asal']['kode_jurusan'] === $program)
            ));

            if (! $rencana['tahun_tujuan'] || ! $rencana['semester_tujuan']) {
                throw ValidationException::withMessages([
                    'id_tahun_ajaran' => 'Tahun ajaran berikutnya beserta semester ganjilnya belum tersedia. Lengkapi di Konfigurasi Akademik.',
                ]);
            }

            $idSemesterTujuan = (int) $rencana['semester_tujuan']->id_semester;
            $idSiswaNaik = array_values(array_unique(array_map('intval', $idSiswaNaik)));
            $naikSet = array_flip($idSiswaNaik);
            $siswaSumber = collect($rencana['baris'])->flatMap(fn (array $baris) => $baris['siswa']);
            $idSiswaTersedia = $siswaSumber
                ->map(fn ($s): int => (int) ($s->id_siswa ?? $s['id_siswa']))
                ->all();
            $idSiswaTidakValid = array_diff($idSiswaNaik, $idSiswaTersedia);
            foreach ($idSiswaTidakValid as $idSiswa) {
                $sudahDiproses = DB::table('keanggotaan_kelas')
                    ->where('id_siswa', $idSiswa)
                    ->where('id_semester', $idSemesterTujuan)
                    ->where('status', 'aktif')
                    ->exists();
                $sudahLulus = DB::table('siswa as s')
                    ->join('status_siswa as st', 'st.id_status_siswa', '=', 's.id_status_siswa')
                    ->where('s.id_siswa', $idSiswa)
                    ->where('st.kode_status', 'lulus')
                    ->exists();

                if ($sudahDiproses || $sudahLulus) {
                    unset($naikSet[$idSiswa]);

                    continue;
                }
            }

            $idSiswaTidakValid = array_diff(array_keys($naikSet), $idSiswaTersedia);
            if ($idSiswaTidakValid !== []) {
                throw ValidationException::withMessages([
                    'id_siswa' => 'Daftar siswa berubah atau memuat siswa yang bukan bagian dari tahun ajaran terpilih. Muat ulang halaman.',
                ]);
            }

            $tanggalTujuan = $rencana['semester_tujuan']->tanggal_mulai
                ? Carbon::parse($rencana['semester_tujuan']->tanggal_mulai)->toDateString()
                : now()->toDateString();
            $hasil = [
                'naik' => 0,
                'tidak_naik' => 0,
                'lulus' => 0,
                'tanpa_tujuan' => 0,
                'kelas_dibuat' => 0,
                'siswa_dipindah' => 0,
            ];
            $kelasTujuan = [];

            foreach ($rencana['baris'] as $baris) {
                foreach ($baris['siswa'] as $s) {
                    $idSiswa = (int) ($s->id_siswa ?? $s['id_siswa']);
                    $naik = isset($naikSet[$idSiswa]);

                    if ($baris['tingkat_akhir'] && $naik) {
                        continue;
                    }

                    $identitasTujuan = $naik ? $baris['kelas_tujuan'] : $baris['kelas_tujuan_tinggal'];
                    if (! $identitasTujuan) {
                        throw ValidationException::withMessages([
                            'kelas_tujuan' => 'Identitas kelas tujuan untuk siswa '.($s->nama_lengkap ?? $s['nama_lengkap'] ?? $idSiswa).' tidak lengkap. Proses dibatalkan.',
                        ]);
                    }

                    $kunci = $this->kunciIdentitas($identitasTujuan);
                    if (! isset($kelasTujuan[$kunci])) {
                        [$kelasTujuan[$kunci], $dibuat] = $this->temukanAtauBuatKelasTujuan(
                            (int) $rencana['tahun_tujuan']->id_tahun_ajaran,
                            $identitasTujuan
                        );
                        $hasil['kelas_dibuat'] += $dibuat ? 1 : 0;
                    }
                }
            }

            $idStatusLulus = null;
            foreach ($rencana['baris'] as $baris) {
                if ($baris['tingkat_akhir'] && collect($baris['siswa'])->contains(
                    fn ($s): bool => isset($naikSet[(int) ($s->id_siswa ?? $s['id_siswa'])])
                )) {
                    $idStatusLulus = DB::table('status_siswa')->where('kode_status', 'lulus')->value('id_status_siswa');
                    if ($idStatusLulus === null) {
                        throw ValidationException::withMessages([
                            'id_tahun_ajaran' => 'Status siswa lulus belum tersedia pada data referensi.',
                        ]);
                    }

                    break;
                }
            }

            foreach ($rencana['baris'] as $baris) {
                foreach ($baris['siswa'] as $s) {
                    $idSiswa = (int) ($s->id_siswa ?? $s['id_siswa']);
                    $naik = isset($naikSet[$idSiswa]);
                    $tanggalMulai = $s->tanggal_mulai ?? ($s['tanggal_mulai'] ?? null);
                    $tanggalSelesai = $tanggalTujuan;
                    if ($tanggalMulai && $tanggalSelesai < $tanggalMulai) {
                        $tanggalSelesai = $tanggalMulai;
                    }

                    if ($baris['tingkat_akhir'] && $naik) {
                        $this->tutupKeanggotaanTahunAjaran(
                            $idSiswa,
                            $idTahunAjaranAsal,
                            'lulus',
                            $tanggalSelesai
                        );
                        $this->tandaiSiswaLulus($idSiswa, (int) $idStatusLulus);
                        $hasil['lulus']++;

                        continue;
                    }

                    $identitasTujuan = $naik ? $baris['kelas_tujuan'] : $baris['kelas_tujuan_tinggal'];

                    $this->tutupKeanggotaanTahunAjaran(
                        $idSiswa,
                        $idTahunAjaranAsal,
                        $naik ? 'naik_kelas' : 'tidak_naik_kelas',
                        $tanggalSelesai
                    );
                    $this->bukaKeanggotaan(
                        $idSiswa,
                        (int) $kelasTujuan[$this->kunciIdentitas($identitasTujuan)],
                        $idSemesterTujuan,
                        $tanggalTujuan
                    );

                    $hasil[$naik ? 'naik' : 'tidak_naik']++;
                    $hasil['siswa_dipindah']++;
                }
            }

            return $hasil;
        });
    }

    private function tutupKeanggotaanTahunAjaran(
        int $idSiswa,
        int $idTahunAjaran,
        string $status,
        string $tanggalSelesai
    ): void {
        $keanggotaan = DB::table('keanggotaan_kelas as kk')
            ->join('semester as sm', 'sm.id_semester', '=', 'kk.id_semester')
            ->where('kk.id_siswa', $idSiswa)
            ->where('sm.id_tahun_ajaran', $idTahunAjaran)
            ->where('kk.status', 'aktif')
            ->lock('for update of kk')
            ->get(['kk.id_keanggotaan']);

        foreach ($keanggotaan as $baris) {
            DB::table('keanggotaan_kelas')
                ->where('id_keanggotaan', $baris->id_keanggotaan)
                ->update(['status' => $status, 'tanggal_selesai' => $tanggalSelesai]);

            AuditCatat::tulis('keanggotaan_kelas', 'UPDATE', $baris->id_keanggotaan, null, [
                'status' => $status,
                'tanggal_selesai' => $tanggalSelesai,
            ]);
        }
    }

    private function tandaiSiswaLulus(int $idSiswa, int $idStatusLulus): void
    {
        $siswa = DB::table('siswa')->where('id_siswa', $idSiswa)->first(['id_status_siswa']);
        if (! $siswa) {
            throw ValidationException::withMessages(['id_siswa' => 'Data siswa tidak ditemukan saat proses kelulusan.']);
        }

        if ((int) $siswa->id_status_siswa === $idStatusLulus) {
            return;
        }

        DB::table('siswa')->where('id_siswa', $idSiswa)->update([
            'id_status_siswa' => $idStatusLulus,
            'diubah_pada' => now(),
        ]);

        AuditCatat::tulis('siswa', 'UPDATE', $idSiswa, [
            'id_status_siswa' => $siswa->id_status_siswa,
        ], [
            'id_status_siswa' => $idStatusLulus,
        ]);
    }

    private function bukaKeanggotaan(int $idSiswa, int $idKelas, int $idSemester, string $tanggalMulai): void
    {
        $ada = DB::table('keanggotaan_kelas')
            ->where('id_siswa', $idSiswa)
            ->where('id_semester', $idSemester)
            ->where('status', 'aktif')
            ->orderByDesc('tanggal_mulai')
            ->lockForUpdate()
            ->first();

        if ($ada) {
            DB::table('keanggotaan_kelas')->where('id_keanggotaan', $ada->id_keanggotaan)->update([
                'id_kelas' => $idKelas,
                'tanggal_mulai' => $tanggalMulai,
                'tanggal_selesai' => null,
                'status' => 'aktif',
            ]);
            AuditCatat::tulis('keanggotaan_kelas', 'UPDATE', (int) $ada->id_keanggotaan, null, [
                'id_kelas' => $idKelas, 'id_semester' => $idSemester, 'status' => 'aktif', 'sumber' => 'kenaikan',
            ]);

            return;
        }

        $id = DB::table('keanggotaan_kelas')->insertGetId([
            'id_siswa' => $idSiswa,
            'id_kelas' => $idKelas,
            'id_semester' => $idSemester,
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_selesai' => null,
            'status' => 'aktif',
        ], 'id_keanggotaan');

        AuditCatat::tulis('keanggotaan_kelas', 'INSERT', $id, null, [
            'id_siswa' => $idSiswa, 'id_kelas' => $idKelas, 'id_semester' => $idSemester, 'status' => 'aktif', 'sumber' => 'kenaikan',
        ]);
    }

    private function semesterGanjil(int $idTahunAjaran): ?object
    {
        return DB::table('semester')
            ->where('id_tahun_ajaran', $idTahunAjaran)
            ->whereRaw('LOWER(nama_semester) LIKE ?', ['%ganjil%'])
            ->orderBy('tanggal_mulai')
            ->first()
            ?? DB::table('semester')
                ->where('id_tahun_ajaran', $idTahunAjaran)
                ->orderBy('tanggal_mulai')
                ->first();
    }

    private function tingkatBerikutnya(?int $urutan): ?object
    {
        if ($urutan === null) {
            return null;
        }

        return DB::table('tingkat')->where('urutan', '>', $urutan)->orderBy('urutan')->first(['id_tingkat', 'nama_tingkat', 'urutan']);
    }

    private function identitasTujuan(object $kelasAsal, ?object $tingkatTujuan, array $pemetaan): ?array
    {
        if ($pemetaan !== []
            && (! array_key_exists('id_jurusan', $pemetaan) || ! array_key_exists('nomor_paralel', $pemetaan))) {
            throw ValidationException::withMessages([
                'pemetaan_kelas' => 'Pemetaan tujuan harus memilih jurusan dan nomor paralel.',
            ]);
        }

        $namaAsal = trim((string) $kelasAsal->nama_kelas);
        $bagian = [];
        preg_match('/^(XII|XI|X) (MIA|IIS) ([1-9][0-9]*)$/i', $namaAsal, $bagian);

        $idTingkat = $tingkatTujuan?->id_tingkat ?? $kelasAsal->id_tingkat;
        $namaTingkat = $tingkatTujuan?->nama_tingkat ?? $kelasAsal->nama_tingkat;
        $idJurusan = $pemetaan['id_jurusan'] ?? $kelasAsal->id_jurusan;
        $nomorParalel = $pemetaan['nomor_paralel'] ?? $this->nomorParalel($kelasAsal);

        if ($idJurusan === null && isset($bagian[2])) {
            $idJurusan = DB::table('jurusan')
                ->whereRaw('UPPER(kode_jurusan) = ?', [strtoupper($bagian[2])])
                ->value('id_jurusan');
        }
        if ($nomorParalel === null && isset($bagian[3])) {
            $nomorParalel = (int) $bagian[3];
        }
        if ($namaTingkat === null && isset($bagian[1])) {
            $namaTingkat = strtoupper($bagian[1]);
        }

        if ($idTingkat === null || $idJurusan === null || $nomorParalel === null || $namaTingkat === null) {
            return null;
        }

        $nomorParalel = (int) $nomorParalel;
        if ($nomorParalel < 1 || $nomorParalel > 32767) {
            throw ValidationException::withMessages([
                'pemetaan_kelas' => 'Nomor paralel tujuan harus berada di antara 1 dan 32767.',
            ]);
        }

        $jurusan = DB::table('jurusan')
            ->where('id_jurusan', $idJurusan)
            ->where('is_aktif', true)
            ->first(['id_jurusan', 'kode_jurusan']);
        if (! $jurusan) {
            throw ValidationException::withMessages([
                'pemetaan_kelas' => 'Jurusan tujuan tidak ditemukan atau tidak aktif.',
            ]);
        }

        $kodeJurusan = strtoupper((string) $jurusan->kode_jurusan);
        $namaTingkat = strtoupper((string) $namaTingkat);

        return [
            'id_tingkat' => (int) $idTingkat,
            'nama_tingkat' => $namaTingkat,
            'id_jurusan' => (int) $jurusan->id_jurusan,
            'kode_jurusan' => $kodeJurusan,
            'nomor_paralel' => $nomorParalel,
            'nama' => "{$namaTingkat} {$kodeJurusan} {$nomorParalel}",
        ];
    }

    private function pratinjauKelasTujuan(int $idTahunTujuan, ?array $identitas): ?array
    {
        if (! $identitas) {
            return null;
        }

        $kelas = $this->cariKelasTujuan($idTahunTujuan, $identitas);

        return $identitas + [
            'id' => $kelas ? (int) $kelas->id_kelas : null,
            'ada' => $kelas !== null,
            'aktif' => $kelas ? (bool) $kelas->is_aktif : null,
        ];
    }

    /**
     * @return array{0: int, 1: bool}
     */
    private function temukanAtauBuatKelasTujuan(int $idTahunTujuan, array $identitas): array
    {
        $kelas = $this->cariKelasTujuan($idTahunTujuan, $identitas);
        if ($kelas) {
            if (! $kelas->is_aktif) {
                throw ValidationException::withMessages([
                    'kelas_tujuan' => 'Kelas tujuan '.$kelas->nama_kelas.' sudah ada tetapi tidak aktif.',
                ]);
            }

            return [(int) $kelas->id_kelas, false];
        }

        $idKelas = DB::table('kelas')->insertGetId([
            'nama_kelas' => $identitas['nama'],
            'nomor_paralel' => $identitas['nomor_paralel'],
            'nama_cetak' => $identitas['nama'],
            'id_tahun_ajaran' => $idTahunTujuan,
            'id_tingkat' => $identitas['id_tingkat'],
            'id_jurusan' => $identitas['id_jurusan'],
            'kapasitas' => KelasMassalService::KAPASITAS,
            'is_aktif' => true,
        ], 'id_kelas');

        AuditCatat::tulis('kelas', 'INSERT', $idKelas, null, [
            'nama_kelas' => $identitas['nama'],
            'nomor_paralel' => $identitas['nomor_paralel'],
            'nama_cetak' => $identitas['nama'],
            'id_tahun_ajaran' => $idTahunTujuan,
            'id_tingkat' => $identitas['id_tingkat'],
            'id_jurusan' => $identitas['id_jurusan'],
            'kapasitas' => KelasMassalService::KAPASITAS,
        ]);

        return [(int) $idKelas, true];
    }

    private function cariKelasTujuan(int $idTahunTujuan, array $identitas): ?object
    {
        $kandidat = DB::table('kelas')
            ->where('id_tahun_ajaran', $idTahunTujuan)
            ->where('id_tingkat', $identitas['id_tingkat'])
            ->where('id_jurusan', $identitas['id_jurusan'])
            ->get(['id_kelas', 'nama_kelas', 'nomor_paralel', 'is_aktif']);

        return $kandidat->first(fn (object $kelas): bool => $this->nomorParalel($kelas) === $identitas['nomor_paralel']);
    }

    private function kunciKelas(object $kelas): ?string
    {
        $nomorParalel = $this->nomorParalel($kelas);
        if ($kelas->id_tingkat === null || $kelas->id_jurusan === null || $nomorParalel === null) {
            return null;
        }

        return implode(':', [(int) $kelas->id_tingkat, (int) $kelas->id_jurusan, $nomorParalel]);
    }

    private function kunciIdentitas(array $identitas): string
    {
        return implode(':', [
            $identitas['id_tingkat'],
            $identitas['id_jurusan'],
            $identitas['nomor_paralel'],
        ]);
    }

    private function nomorParalel(object $kelas): ?int
    {
        return $kelas->nomor_paralel !== null
            ? (int) $kelas->nomor_paralel
            : $this->rombel($kelas->nama_kelas);
    }

    private function rombel(?string $nama): ?int
    {
        return preg_match('/(\d+)\s*$/', trim((string) $nama), $m) ? (int) $m[1] : null;
    }

    private function siswaAktifKelas(int $idKelas, int $idTahunAjaran): Collection
    {
        return DB::table('keanggotaan_kelas as kk')
            ->join('siswa as s', 's.id_siswa', '=', 'kk.id_siswa')
            ->join('semester as sm', 'sm.id_semester', '=', 'kk.id_semester')
            ->where('kk.id_kelas', $idKelas)
            ->where('sm.id_tahun_ajaran', $idTahunAjaran)
            ->where('kk.status', 'aktif')
            ->orderByRaw('sm.tanggal_mulai DESC NULLS LAST')
            ->orderByDesc('kk.id_keanggotaan')
            ->lock('for update of kk')
            ->get(['kk.id_keanggotaan', 's.id_siswa', 's.nama_lengkap', 's.nisn', 'kk.id_semester', 'kk.tanggal_mulai'])
            ->unique('id_siswa')
            ->sortBy('nama_lengkap')
            ->values();
    }
}
