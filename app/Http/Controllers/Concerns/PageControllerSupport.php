<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Role;
use App\Models\Siswa;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

trait PageControllerSupport
{
    /** Cache label field pengajuan per request (nama_kolom => label). */
    private static array $labelFieldCache = [];

    /** Jumlah siswa berstatus aktif; 0 bila tabel kosong atau query gagal. */
    private function jumlahSiswaAktif(): int
    {
        try {
            $aktif = DB::table('siswa as s')
                ->join('status_siswa as st', 'st.id_status_siswa', '=', 's.id_status_siswa')
                ->whereRaw("lower(st.nama_status) = 'aktif'")
                ->count();

            return $aktif > 0 ? $aktif : DB::table('siswa')->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /** Path gambar di folder public bila filenya ada, selain itu null (dipakai gradasi). */
    private function gambarPublik(string $path): ?string
    {
        return is_file(public_path($path)) ? $path : null;
    }

    private function gabungOldPpdb(array $data, Request $request): array
    {
        if (! $request->hasSession()) {
            return $data;
        }

        $lama = $request->old();

        if (! is_array($lama) || $lama === []) {
            return $data;
        }

        foreach ($data as $kunci => $nilai) {
            if (! is_array($nilai) && array_key_exists($kunci, $lama) && ! is_array($lama[$kunci])) {
                $data[$kunci] = $lama[$kunci];
            }
        }

        foreach (['provinsi' => 'prov', 'kecamatan' => 'kec', 'kelurahan' => 'kel'] as $tujuan => $asal) {
            if (array_key_exists($asal, $lama) && ! is_array($lama[$asal])) {
                $data[$tujuan] = $lama[$asal];
            }
        }

        $petaOrtu = [
            'nama' => 'ortu_nama_',
            'nik' => 'ortu_nik_',
            'tanggal_lahir' => 'ortu_tanggal_lahir_',
            'tempat_lahir' => 'ortu_tempat_lahir_',
            'pendidikan' => 'ortu_pendidikan_',
            'pekerjaan' => 'ortu_kerja_',
            'penghasilan' => 'ortu_penghasilan_',
            'kebutuhan' => 'ortu_kebutuhan_',
            'hp' => 'ortu_hp_',
            'alamat' => 'ortu_alamat_',
        ];

        foreach ([0, 1, 2] as $i) {
            foreach ($petaOrtu as $tujuan => $awal) {
                $kunci = $awal.$i;
                if (array_key_exists($kunci, $lama) && ! is_array($lama[$kunci])) {
                    $data['ortu'][$i][$tujuan] = $lama[$kunci];
                }
            }
        }

        if (isset($lama['prestasi_nama']) && is_array($lama['prestasi_nama'])) {
            $data['prestasi'] = [];
            foreach ($lama['prestasi_nama'] as $i => $nama) {
                $data['prestasi'][] = [
                    'jenis' => $lama['prestasi_jenis'][$i] ?? '',
                    'tingkat' => $lama['prestasi_tingkat'][$i] ?? '',
                    'nama' => $nama,
                    'tahun' => $lama['prestasi_tahun'][$i] ?? '',
                    'penyelenggara' => $lama['prestasi_penyelenggara'][$i] ?? '',
                ];
            }
        } elseif (($lama['prestasi_dikelola'] ?? null) === '1') {
            $data['prestasi'] = [];
        }

        if (isset($lama['beasiswa_keterangan']) && is_array($lama['beasiswa_keterangan'])) {
            $data['beasiswa'] = [];
            foreach ($lama['beasiswa_keterangan'] as $i => $keterangan) {
                $data['beasiswa'][] = [
                    'jenis' => $lama['beasiswa_jenis'][$i] ?? '',
                    'keterangan' => $keterangan,
                    'tahun_mulai' => $lama['beasiswa_tahun_mulai'][$i] ?? '',
                    'tahun_selesai' => $lama['beasiswa_tahun_selesai'][$i] ?? '',
                ];
            }
        } elseif (($lama['beasiswa_dikelola'] ?? null) === '1') {
            $data['beasiswa'] = [];
        }

        return $data;
    }

    private function decodeNilai(?string $nilai): mixed
    {
        if ($nilai === null) {
            return null;
        }

        $hasil = json_decode($nilai, true);

        return json_last_error() === JSON_ERROR_NONE ? $hasil : $nilai;
    }

    // ---- SISWA: akademik ----

    public static function daftarSlotJadwal(): array
    {
        return [
            1 => ['label' => '( 1 )', 'waktu' => '07:00 - 07:40', 'mulai' => '07:00', 'selesai' => '07:40'],
            2 => ['label' => '( 2 )', 'waktu' => '07:40 - 08:20', 'mulai' => '07:40', 'selesai' => '08:20'],
            3 => ['label' => '( 3 )', 'waktu' => '08:20 - 09:00', 'mulai' => '08:20', 'selesai' => '09:00'],
            4 => ['label' => '( 4 )', 'waktu' => '09:20 - 10:00', 'mulai' => '09:20', 'selesai' => '10:00'],
            5 => ['label' => '( 5 )', 'waktu' => '10:00 - 10:40', 'mulai' => '10:00', 'selesai' => '10:40'],
            6 => ['label' => '( 6 )', 'waktu' => '10:40 - 11:20', 'mulai' => '10:40', 'selesai' => '11:20'],
            7 => ['label' => '( 7 )', 'waktu' => '11:30 - 12:10', 'mulai' => '11:30', 'selesai' => '12:10'],
            8 => ['label' => '( 8 )', 'waktu' => '12:10 - 12:50', 'mulai' => '12:10', 'selesai' => '12:50'],
        ];
    }

    public static function daftarHariJadwal(): array
    {
        return [
            1 => 'SENIN',
            2 => 'SELASA',
            3 => 'RABU',
            4 => 'KAMIS',
            5 => 'JUMAT',
        ];
    }

    /** Nomor hari sekolah aktif (Senin–Jumat) untuk filter query dan validasi. */
    public static function daftarNomorHariJadwal(): array
    {
        return array_keys(self::daftarHariJadwal());
    }

    private function halamanMutasi(string $role)
    {
        $rows = DB::table('mutasi_siswa as m')
            ->leftJoin('siswa as s', 's.id_siswa', '=', 'm.id_siswa')
            ->leftJoin('sekolah as st', 'st.id_sekolah', '=', 'm.id_sekolah_tujuan')
            ->leftJoin('sekolah as sa', 'sa.id_sekolah', '=', 'm.id_sekolah_asal')
            ->leftJoin('pengguna as pj', 'pj.id_pengguna', '=', 'm.id_pengaju')
            ->leftJoin('pengguna as pt', 'pt.id_pengguna', '=', 'm.id_penyetuju')
            ->leftJoin('pengguna as pr', 'pr.id_pengguna', '=', 'm.id_perekomendasi')
            ->orderByDesc('m.tgl_pengajuan')
            ->get([
                'm.id_mutasi', 'm.id_siswa', 'm.id_pengaju', 'm.id_penyetuju', 'm.jenis', 'm.alasan',
                'm.status', 'm.tgl_pengajuan', 'm.tgl_keputusan', 'm.tanggal_efektif',
                'm.status_rekomendasi', 'm.catatan_rekomendasi', 'm.direkomendasikan_pada',
                'm.catatan_keputusan', 'm.path_lampiran', 'm.nama_lampiran',
                'm.nisn_baru', 'm.nama_siswa_baru', 'm.nama_sekolah_tujuan as sekolah_tujuan_input',
                'st.nama_sekolah as sekolah_tujuan',
                'sa.nama_sekolah as sekolah_asal', 's.nama_lengkap', 's.nisn',
                'pj.username as pengaju', 'pt.username as penyetuju', 'pr.username as perekomendasi',
            ])
            ->map(fn ($r) => [
                'id' => $r->id_mutasi,
                'id_siswa' => $r->id_siswa,
                'sekolah_tujuan' => ($r->sekolah_tujuan_input ?: $r->sekolah_tujuan) ?? '',
                'jenis_kode' => $r->jenis,
                'nama' => $r->nama_lengkap ?? $r->nama_siswa_baru ?? '-',
                'nisn' => $r->nisn ?? $r->nisn_baru ?? '-',
                'jenis' => match ($r->jenis) {
                    'pindah_masuk' => 'Pindah Masuk',
                    'pindah_keluar' => 'Pindah Keluar',
                    'mengundurkan_diri' => 'Mengundurkan Diri',
                    'dikeluarkan' => 'Dikeluarkan',
                    'putus_sekolah' => 'Putus Sekolah',
                    'meninggal_dunia' => 'Meninggal Dunia',
                    default => $r->jenis,
                },
                'alasan' => $r->alasan ?: '-',
                'status' => $r->status,
                'status_rekomendasi' => $r->status_rekomendasi,
                'catatan_rekomendasi' => $r->catatan_rekomendasi,
                'perekomendasi' => $r->perekomendasi ?? '-',
                'tanggal_efektif_raw' => $r->tanggal_efektif,
                'tanggal_efektif' => $r->tanggal_efektif
                    ? Carbon::parse($r->tanggal_efektif)->locale('id')->translatedFormat('d M Y')
                    : '-',
                'catatan_keputusan' => $r->catatan_keputusan,
                'tgl' => $r->tgl_pengajuan
                    ? Carbon::parse($r->tgl_pengajuan)->locale('id')->translatedFormat('d M Y')
                    : '-',
                'keputusan' => $r->tgl_keputusan
                    ? Carbon::parse($r->tgl_keputusan)->locale('id')->translatedFormat('d M Y')
                    : '-',
                'pengaju' => $r->pengaju ?? '-',
                'penyetuju' => $r->penyetuju ?? '-',
                'sekolah_label' => match ($r->jenis) {
                    'pindah_masuk' => 'Sekolah Asal',
                    'pindah_keluar' => 'Sekolah Tujuan',
                    default => null,
                },
                'sekolah' => match ($r->jenis) {
                    'pindah_masuk' => $r->sekolah_asal ?? '-',
                    'pindah_keluar' => ($r->sekolah_tujuan_input ?: $r->sekolah_tujuan) ?? '-',
                    default => '-',
                },
                'ada_lampiran' => (bool) $r->path_lampiran,
                'nama_lampiran' => $r->nama_lampiran,
                'bisa_revisi' => $role === 'tu' && $r->status === 'menunggu' && $r->jenis !== 'pindah_masuk',
                'bisa_rekomendasikan' => $role === 'pks_kesiswaan'
                    && $r->status === 'menunggu'
                    && $r->status_rekomendasi === 'menunggu'
                    && in_array($r->jenis, ['pindah_keluar', 'mengundurkan_diri', 'dikeluarkan', 'putus_sekolah', 'meninggal_dunia'], true),
                'bisa_putuskan' => $role === 'kepsek' && $r->status === 'menunggu'
                    && $r->status_rekomendasi === 'direkomendasikan'
                    && in_array($r->jenis, ['pindah_keluar', 'mengundurkan_diri', 'dikeluarkan', 'putus_sekolah', 'meninggal_dunia'], true),
            ])
            ->all();

        $sekolah = DB::table('sekolah')
            ->orderBy('nama_sekolah')
            ->get(['id_sekolah', 'nama_sekolah'])
            ->map(fn ($s) => ['id' => $s->id_sekolah, 'nama' => $s->nama_sekolah])
            ->all();

        $siswaAktif = DB::table('siswa as s')
            ->join('status_siswa as st', 'st.id_status_siswa', '=', 's.id_status_siswa')
            ->where('st.kode_status', 'aktif')
            ->orderBy('s.nama_lengkap')
            ->get(['s.id_siswa', 's.nama_lengkap', 's.nisn'])
            ->map(fn ($s) => ['id' => $s->id_siswa, 'nama' => $s->nama_lengkap, 'nisn' => $s->nisn ?? '-'])
            ->all();

        $semesterAktif = DB::table('semester')
            ->where('is_aktif', true)
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id_semester')
            ->first(['id_tahun_ajaran']);
        $kelasTujuan = DB::table('kelas')
            ->where('is_aktif', true)
            ->when(
                $semesterAktif?->id_tahun_ajaran,
                fn ($query) => $query->where('id_tahun_ajaran', $semesterAktif->id_tahun_ajaran),
                fn ($query) => $query->whereRaw('1 = 0')
            )
            ->orderBy('nama_kelas')
            ->get(['id_kelas', 'nama_kelas'])
            ->map(fn ($k) => ['id' => $k->id_kelas, 'nama' => $k->nama_kelas])
            ->all();

        $prefix = match ($role) {
            'kepsek' => 'kepsek',
            'pks_kesiswaan' => 'kesiswaan',
            default => 'tu',
        };
        $ruteMutasi = match ($role) {
            'kepsek' => 'kepsek.mutasi',
            'pks_kesiswaan' => 'kesiswaan.mutasi',
            default => 'tu.mutasi',
        };

        return view('mutasi.index', [
            'mutasi' => $rows,
            'siswa' => $siswaAktif,
            'sekolah' => $sekolah,
            'kelasTujuan' => $kelasTujuan,
            'roleMutasi' => $role,
            'judul' => match ($role) {
                'kepsek' => 'Persetujuan Mutasi Siswa',
                'pks_kesiswaan' => 'Rekomendasi Mutasi Siswa',
                default => 'Mutasi Siswa',
            },
            'sub' => match ($role) {
                'kepsek' => 'Tinjau pengajuan yang telah direkomendasikan PKS 2 sebelum memberi keputusan akhir.',
                'pks_kesiswaan' => 'Tinjau pengajuan mutasi keluar dan kirim rekomendasi kepada Kepala Sekolah.',
                default => 'Ajukan Pindah Masuk secara administratif, dan pantau status pengajuan mutasi siswa.',
            },
            'bisaAjukan' => $role === 'tu',
            'bisaPutuskan' => $role === 'kepsek',
            'bisaRekomendasikan' => $role === 'pks_kesiswaan',
            'simpanRoute' => 'tu.mutasi.simpan',
            'putuskanRoute' => 'kepsek.mutasi.putuskan',
            'rekomendasiRoute' => 'kesiswaan.mutasi.rekomendasi',
            'revisiRoute' => 'tu.mutasi.revisi',
            'batalkanRoute' => 'tu.mutasi.batalkan',
            'lampiranRoute' => $prefix.'.mutasi.lampiran',
            'kembaliRoute' => $ruteMutasi,
        ]);
    }

    /* ---------------- data tampilan dari database ---------------- */

    /** Data siswa milik akun yang sedang masuk (null bila belum terhubung). */
    private function siswaSesi(): ?Siswa
    {
        if (! session('id_pengguna')) {
            return null;
        }

        return Siswa::where('id_pengguna', session('id_pengguna'))->first();
    }

    /** Data siswa untuk halaman profil/konfirmasi, dengan data contoh bila kosong. */
    private function siswaTampilan(): array
    {
        $s = $this->siswaSesi();

        if (! $s) {
            return array_fill_keys([
                'nama_lengkap', 'nis', 'nisn', 'nik', 'no_kk', 'jenis_kelamin',
                'tempat_lahir', 'tanggal_lahir', 'agama', 'no_hp', 'email',
                'sekolah_asal', 'kelas', 'status', 'alamat', 'alamat_rt',
                'alamat_rw', 'alamat_kelurahan', 'alamat_kecamatan', 'alamat_kota',
                'alamat_provinsi', 'alamat_kode_pos', 'ayah', 'ayah_no_telepon',
                'ayah_email', 'ayah_alamat', 'ibu', 'ibu_no_telepon', 'ibu_email',
                'ibu_alamat', 'wali', 'wali_no_telepon', 'wali_email', 'wali_alamat',
            ], '-');
        }

        $idPendaftaran = $this->idPendaftaranSiswa($s);
        $pendaftaran = $idPendaftaran
            ? DB::table('pendaftaran_ppdb')
                ->where('id_pendaftaran', $idPendaftaran)
                ->first(['no_kk', 'sekolah_asal'])
            : null;
        $alamat = DB::table('alamat_siswa')
            ->where('id_siswa', $s->id_siswa)
            ->orderBy('id_alamat')
            ->first();
        $orangTua = DB::table('orang_tua_wali')
            ->where('id_siswa', $s->id_siswa)
            ->orderBy('id_orang_tua_wali')
            ->get(['id_orang_tua_wali', 'id_siswa', 'hubungan', 'nama_lengkap', 'no_telepon', 'email', 'alamat'])
            ->unique(fn ($orang) => mb_strtolower($orang->hubungan))
            ->keyBy(fn ($orang) => mb_strtolower($orang->hubungan));
        $ayah = $orangTua->get('ayah');
        $ibu = $orangTua->get('ibu');
        $wali = $orangTua->get('wali');
        $kelas = DB::table('keanggotaan_kelas as kk')
            ->join('kelas as k', 'k.id_kelas', '=', 'kk.id_kelas')
            ->where('kk.id_siswa', $s->id_siswa)
            ->orderByDesc('kk.id_keanggotaan')
            ->value('k.nama_kelas');
        $sekolahAsal = $pendaftaran->sekolah_asal ?? null;

        if (! $sekolahAsal && $s->id_sekolah_asal) {
            $sekolahAsal = DB::table('sekolah')
                ->where('id_sekolah', $s->id_sekolah_asal)
                ->value('nama_sekolah');
        }

        return [
            'nama_lengkap' => $s->nama_lengkap,
            'nis' => $s->nis ?? '-',
            'nisn' => $s->nisn ?? '-',
            'nik' => $s->nik ?? '-',
            'no_kk' => $pendaftaran->no_kk ?? '-',
            'jenis_kelamin' => match ($s->jenis_kelamin) {
                'L' => 'Laki-laki',
                'P' => 'Perempuan',
                default => '-',
            },
            'tempat_lahir' => $s->tempat_lahir ?? '-',
            'tanggal_lahir' => $s->tanggal_lahir
                ? Carbon::parse($s->tanggal_lahir)->locale('id')->translatedFormat('d F Y')
                : '-',
            'agama' => DB::table('agama')->where('id_agama', $s->id_agama)->value('nama_agama') ?? '-',
            'no_hp' => $s->no_telepon ?? '-',
            'email' => $s->email ?? '-',
            'sekolah_asal' => $sekolahAsal ?: '-',
            'kelas' => $kelas ?? '-',
            'status' => DB::table('status_siswa')->where('id_status_siswa', $s->id_status_siswa)->value('nama_status') ?? '-',
            'alamat' => $alamat->alamat ?? '-',
            'alamat_rt' => $alamat->rt ?? '-',
            'alamat_rw' => $alamat->rw ?? '-',
            'alamat_kelurahan' => $alamat->kelurahan ?? '-',
            'alamat_kecamatan' => $alamat->kecamatan ?? '-',
            'alamat_kota' => $alamat->kota ?? '-',
            'alamat_provinsi' => $alamat->provinsi ?? '-',
            'alamat_kode_pos' => $alamat->kode_pos ?? '-',
            'ayah' => $ayah->nama_lengkap ?? '-',
            'ayah_no_telepon' => $ayah->no_telepon ?? '-',
            'ayah_email' => $ayah->email ?? '-',
            'ayah_alamat' => $ayah->alamat ?? '-',
            'ibu' => $ibu->nama_lengkap ?? '-',
            'ibu_no_telepon' => $ibu->no_telepon ?? '-',
            'ibu_email' => $ibu->email ?? '-',
            'ibu_alamat' => $ibu->alamat ?? '-',
            'wali' => $wali->nama_lengkap ?? '-',
            'wali_no_telepon' => $wali->no_telepon ?? '-',
            'wali_email' => $wali->email ?? '-',
            'wali_alamat' => $wali->alamat ?? '-',
        ];
    }

    /**
     * role_siswa tidak memiliki SELECT pada dokumen_siswa, sehingga metadata
     * dokumen dibaca lewat koneksi aplikasi. Kepemilikan tetap divalidasi di PHP.
     */
    private function dokumenSiswaQuery(): Builder
    {
        // Koneksi role_siswa hanya diperlukan saat aplikasi benar-benar memakai
        // PostgreSQL. Pada lingkungan SQLite (test) tidak ada pembatasan hak
        // per-role, jadi pakai koneksi utama yang sama dengan skema aktif.
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return DB::table('dokumen_siswa');
        }

        return DB::connection('pgsql_login')->table('dokumen_siswa');
    }

    private function idPendaftaranSiswa(Siswa $siswa): ?int
    {
        $idPendaftaran = $this->dokumenSiswaQuery()
            ->where('id_siswa', $siswa->id_siswa)
            ->whereNotNull('id_pendaftaran')
            ->orderByDesc('id_pendaftaran')
            ->value('id_pendaftaran');

        if (! $idPendaftaran && $siswa->nisn) {
            $idPendaftaran = DB::table('pendaftaran_ppdb')
                ->where('nisn', $siswa->nisn)
                ->orderByDesc('id_pendaftaran')
                ->value('id_pendaftaran');
        }

        return $idPendaftaran ? (int) $idPendaftaran : null;
    }

    /** Periode update yang sedang berjalan; data contoh dipakai bila tabel masih kosong. */
    private function periodeBerjalan(): array
    {
        $periode = DB::table('periode_update')
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id_periode_update')
            ->first();

        if (! $periode) {
            return ['dibuka' => false, 'id' => null, 'tahun' => '-', 'tutup' => '-'];
        }

        $tahun = DB::table('tahun_ajaran')
            ->where('id_tahun_ajaran', $periode->id_tahun_ajaran)
            ->value('nama_tahun_ajaran');

        return [
            'dibuka' => $periode->status === 'aktif',
            'id' => $periode->id_periode_update,
            'tahun' => $tahun ?? $periode->nama_periode,
            'tutup' => Carbon::parse($periode->tanggal_selesai)->locale('id')->translatedFormat('d M Y'),
        ];
    }

    /** Periode update yang aktif menurut status dan rentang tanggalnya (null bila tidak ada). */
    private function periodeAktifSekarang(): ?object
    {
        $hariIni = now()->toDateString();

        return DB::table('periode_update')
            ->where('status', 'aktif')
            ->whereDate('tanggal_mulai', '<=', $hariIni)
            ->whereDate('tanggal_selesai', '>=', $hariIni)
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id_periode_update')
            ->first();
    }

    /** Periode update berjalan untuk tampilan siswa (tanpa data contoh). */
    private function periodeUpdateBerjalan(): array
    {
        $periode = $this->periodeAktifSekarang();

        if (! $periode) {
            return ['dibuka' => false, 'id' => null, 'tahun' => null, 'tutup' => '-'];
        }

        $tahun = DB::table('tahun_ajaran')
            ->where('id_tahun_ajaran', $periode->id_tahun_ajaran)
            ->value('nama_tahun_ajaran');

        return [
            'dibuka' => true,
            'id' => $periode->id_periode_update,
            'tahun' => $tahun ?? $periode->nama_periode,
            'tutup' => Carbon::parse($periode->tanggal_selesai)->locale('id')->translatedFormat('d M Y'),
        ];
    }

    /** Pengajuan perubahan milik satu siswa (kosong bila tidak ada). */
    private function pengajuanMilikSiswa(?int $idSiswa): array
    {
        if (! $idSiswa) {
            return [];
        }

        return DB::table('pengajuan_perubahan as pp')
            ->join('detail_pengajuan as dp', 'dp.id_pengajuan', '=', 'pp.id_pengajuan')
            ->leftJoin('siswa as s', 's.id_siswa', '=', 'pp.id_siswa')
            ->where('pp.id_siswa', $idSiswa)
            ->select(
                'pp.id_pengajuan',
                'pp.status_pengajuan',
                'pp.tgl_pengajuan',
                'dp.nama_field',
                'dp.nilai_lama',
                'dp.nilai_baru',
                's.nama_lengkap'
            )
            ->orderByDesc('pp.tgl_pengajuan')
            ->get()
            ->map(fn ($p) => $this->barisPengajuan($p))
            ->all();
    }

    /**
     * Rekap kelengkapan data per kelas aktif pada periode update berjalan (tanpa data contoh).
     *
     * @return array{kelas: LengthAwarePaginator, tingkat: string, jurusan: string, opsi_tingkat: array<int, string>, opsi_jurusan: array<int, string>, total: int}
     */
    private function rekapKelengkapanKelas(Request $request, ?object $periode = null, string $pageName = 'kelas_page', string $fragment = 'kelas'): array
    {
        $periode ??= $this->periodeAktifSekarang();
        $rekap = collect();

        if ($periode) {
            $rekap = DB::table('keanggotaan_kelas as kk')
                ->where('kk.status', 'aktif')
                ->leftJoin('konfirmasi_data as cd', function ($join) use ($periode) {
                    $join->on('cd.id_siswa', '=', 'kk.id_siswa')
                        ->where('cd.id_periode_update', '=', $periode->id_periode_update);
                })
                ->leftJoin('pengajuan_perubahan as pp', function ($join) use ($periode) {
                    $join->on('pp.id_siswa', '=', 'kk.id_siswa')
                        ->where('pp.id_periode_update', '=', $periode->id_periode_update);
                })
                ->groupBy('kk.id_kelas')
                ->select(
                    'kk.id_kelas',
                    DB::raw('COUNT(DISTINCT kk.id_siswa) AS total_siswa'),
                    DB::raw("COUNT(DISTINCT kk.id_siswa) FILTER (WHERE cd.status = 'dikonfirmasi') AS sudah_konfirmasi"),
                    DB::raw("COUNT(DISTINCT kk.id_siswa) FILTER (WHERE pp.status_pengajuan = 'menunggu') AS mengajukan_perubahan")
                )
                ->get()
                ->keyBy('id_kelas');
        }

        $semuaKelas = Kelas::urutAlami(
            Kelas::query()
                ->where('is_aktif', true)
                ->get(['id_kelas', 'nama_kelas'])
        );

        $opsiTingkat = ['X', 'XI', 'XII'];
        $opsiJurusan = $semuaKelas
            ->map(fn (Kelas $kelas) => $kelas->jurusanLabel())
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        $tingkat = $request->query('tingkat');
        $tingkat = is_string($tingkat) && in_array($tingkat, $opsiTingkat, true) ? $tingkat : 'X';

        $jurusanDefault = in_array('MIA', $opsiJurusan, true) ? 'MIA' : '';
        $jurusan = $request->query('jurusan');
        $jurusan = is_string($jurusan) && ($jurusan === '' || in_array($jurusan, $opsiJurusan, true))
            ? $jurusan
            : $jurusanDefault;

        $kelas = $semuaKelas
            ->filter(fn (Kelas $k) => $k->tingkatLabel() === $tingkat
                && ($jurusan === '' || $k->jurusanLabel() === $jurusan))
            ->map(function (Kelas $k) use ($rekap, $periode) {
                $baris = $periode ? $rekap->get($k->id_kelas) : null;
                $total = (int) ($baris->total_siswa ?? 0);
                $konfirmasi = (int) ($baris->sudah_konfirmasi ?? 0);
                $pengajuan = (int) ($baris->mengajukan_perubahan ?? 0);

                return [
                    'nama_kelas' => $k->nama_kelas,
                    'total_siswa' => $total,
                    'sudah_konfirmasi' => $konfirmasi,
                    'mengajukan_perubahan' => $pengajuan,
                    'belum_respons' => max($total - $konfirmasi - $pengajuan, 0),
                ];
            })
            ->values();

        $total = $kelas->count();
        $perHalaman = 10;
        $halamanTerakhir = max((int) ceil($total / $perHalaman), 1);
        $halaman = min(max((int) $request->query($pageName, 1), 1), $halamanTerakhir);

        $paginator = new LengthAwarePaginator(
            $kelas->forPage($halaman, $perHalaman)->values(),
            $total,
            $perHalaman,
            $halaman,
            ['path' => $request->url(), 'pageName' => $pageName]
        );
        $paginator->withQueryString()->fragment($fragment);

        return [
            'kelas' => $paginator,
            'tingkat' => $tingkat,
            'jurusan' => $jurusan,
            'opsi_tingkat' => $opsiTingkat,
            'opsi_jurusan' => $opsiJurusan,
            'total' => $total,
        ];
    }

    private function daftarTahunAjaran(): array
    {
        $rows = DB::table('tahun_ajaran')
            ->orderByDesc('tanggal_mulai')
            ->get(['id_tahun_ajaran', 'nama_tahun_ajaran']);

        return $rows->map(fn ($r) => [
            'id' => $r->id_tahun_ajaran,
            'nama' => $r->nama_tahun_ajaran,
        ])->all();
    }

    private function daftarPengajuanSiswa(?int $idSiswa): array
    {
        $query = DB::table('pengajuan_perubahan as pp')
            ->join('detail_pengajuan as dp', 'dp.id_pengajuan', '=', 'pp.id_pengajuan')
            ->leftJoin('siswa as s', 's.id_siswa', '=', 'pp.id_siswa')
            ->select(
                'pp.id_pengajuan',
                'pp.status_pengajuan',
                'pp.tgl_pengajuan',
                'dp.nama_field',
                'dp.nilai_lama',
                'dp.nilai_baru',
                's.nama_lengkap'
            )
            ->orderByDesc('pp.tgl_pengajuan');

        if ($idSiswa) {
            $query->where('pp.id_siswa', $idSiswa);
        }

        return $query->get()
            ->reject(fn ($p) => in_array(strtolower((string) $p->nama_field), ['jenis_kelamin', 'jenis kelamin'], true))
            ->map(fn ($p) => $this->barisPengajuan($p))
            ->all();
    }

    private function barisPengajuan(object $p): array
    {
        $teks = function ($nilai): string {
            if ($nilai === null) {
                return '-';
            }

            if (is_string($nilai)) {
                $decoded = json_decode($nilai, true);

                if (json_last_error() === JSON_ERROR_NONE) {
                    $nilai = $decoded;
                }
            }

            if (is_array($nilai)) {
                return json_encode($nilai, JSON_UNESCAPED_UNICODE) ?: '-';
            }

            return (string) $nilai;
        };

        return [
            'id' => $p->id_pengajuan,
            'nama' => $p->nama_lengkap ?? 'Siswa',
            'field' => $this->labelFieldPengajuan($p->nama_field),
            'lama' => $teks($p->nilai_lama),
            'baru' => $teks($p->nilai_baru),
            'tgl' => $p->tgl_pengajuan
                ? Carbon::parse($p->tgl_pengajuan)->locale('id')->translatedFormat('d M Y')
                : '-',
            'status' => $this->statusTampilan($p->status_pengajuan),
        ];
    }

    /** Label tampilan untuk nama_field yang sudah memakai nama kolom database. */
    private function labelFieldPengajuan(?string $nama): string
    {
        $nama = (string) $nama;

        if ($nama === '') {
            return '-';
        }

        if (! array_key_exists($nama, self::$labelFieldCache)) {
            $label = DB::table('ref_field_data')
                ->where('nama_kolom', $nama)
                ->value('label_field');

            self::$labelFieldCache[$nama] = $label ?: $nama;
        }

        return self::$labelFieldCache[$nama];
    }

    private function daftarAntrean(int $limit = 0): array
    {
        $query = $this->queryAntrean(sertakanDisahkan: false);

        if ($limit > 0) {
            $query->limit($limit);
        }

        return $query
            ->get(['id_pendaftaran', 'nama_calon_siswa', 'nisn', 'diajukan_pada', 'status_pendaftaran'])
            ->map(fn ($r) => $this->barisAntrean($r))
            ->all();
    }

    private function queryAntrean(string $cari = '', string $status = 'semua', bool $sertakanDisahkan = true): Builder
    {
        $statusAktif = ['menunggu', 'perlu_perbaikan', 'diverifikasi'];
        $statusDatabase = [
            'menunggu' => 'menunggu',
            'disetujui' => 'diverifikasi',
            'dikembalikan' => 'perlu_perbaikan',
            'disahkan' => 'diterima',
        ];

        return DB::table('pendaftaran_ppdb')
            ->whereIn(
                'status_pendaftaran',
                $sertakanDisahkan ? [...$statusAktif, 'diterima'] : $statusAktif
            )
            ->when(
                $status !== 'semua' && isset($statusDatabase[$status]),
                fn ($query) => $query->where('status_pendaftaran', $statusDatabase[$status])
            )
            ->when($cari !== '', function ($query) use ($cari) {
                $kataKunci = '%'.mb_strtolower($cari).'%';

                $query->where(function ($query) use ($kataKunci) {
                    $query->whereRaw('LOWER(nama_calon_siswa) LIKE ?', [$kataKunci])
                        ->orWhereRaw('LOWER(nisn) LIKE ?', [$kataKunci]);
                });
            })
            ->orderByDesc('diajukan_pada')
            ->orderByDesc('id_pendaftaran');
    }

    /** @return array<string, int> */
    private function hitungAntrean(string $cari = ''): array
    {
        $jumlahPerStatus = $this->queryAntrean($cari)
            ->reorder()
            ->select('status_pendaftaran', DB::raw('COUNT(*) AS jumlah'))
            ->groupBy('status_pendaftaran')
            ->pluck('jumlah', 'status_pendaftaran');

        $hitung = ['semua' => (int) $jumlahPerStatus->sum()];

        foreach ($jumlahPerStatus as $statusDatabase => $jumlah) {
            $status = $this->statusTampilan((string) $statusDatabase);
            $hitung[$status] = ($hitung[$status] ?? 0) + (int) $jumlah;
        }

        return $hitung;
    }

    private function barisAntrean(object $r): array
    {
        return [
            'id' => $r->id_pendaftaran,
            'nama' => $r->nama_calon_siswa,
            'nisn' => $r->nisn ?? '-',
            'jenis' => 'PPDB baru',
            'tgl' => Carbon::parse($r->diajukan_pada)->locale('id')->translatedFormat('d M Y'),
            'status' => $this->statusTampilan($r->status_pendaftaran),
        ];
    }

    private function daftarKelasRingkas(): array
    {
        $semester = DB::table('semester')
            ->where('is_aktif', true)
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id_semester')
            ->first(['id_tahun_ajaran']);

        $rows = DB::table('kelas')
            ->where('is_aktif', true)
            ->when($semester?->id_tahun_ajaran, fn ($query) => $query->where(function ($kelasQuery) use ($semester) {
                $kelasQuery->whereNull('id_tahun_ajaran')
                    ->orWhere('id_tahun_ajaran', $semester->id_tahun_ajaran);
            }))
            ->orderBy('nama_kelas')
            ->get(['id_kelas', 'nama_kelas']);

        return $rows->map(fn ($k) => [
            'id' => $k->id_kelas,
            'nama' => $k->nama_kelas,
        ])->all();
    }

    /** Data guru milik akun yang sedang masuk. */
    private function guruSesi(): ?object
    {
        if (! session('id_pengguna')) {
            return null;
        }

        return DB::table('guru')
            ->where('id_pengguna', session('id_pengguna'))
            ->first(['id_guru']);
    }

    /** Semester aktif; bila belum ada, semester terbaru dipakai untuk tampilan. */
    private function semesterAktif(): ?object
    {
        $idSemesterAktif = DB::getDriverName() === 'pgsql'
            ? DB::selectOne('SELECT public.fn_semester_aktif() AS id_semester')?->id_semester
            : DB::table('semester')
                ->where('is_aktif', true)
                ->orderByDesc('tanggal_mulai')
                ->orderByDesc('id_semester')
                ->value('id_semester');

        return ($idSemesterAktif
            ? DB::table('semester')->where('id_semester', $idSemesterAktif)->first()
            : null)
            ?? DB::table('semester')
                ->orderByDesc('tanggal_mulai')
                ->orderByDesc('id_semester')
                ->first();
    }

    /** Kelas yang diwalikan guru pada semester tertentu. */
    private function kelasWali(int $idGuru, int $idSemester): array
    {
        return DB::table('penugasan_wali_kelas as pw')
            ->join('kelas as k', 'k.id_kelas', '=', 'pw.id_kelas')
            ->where('pw.id_guru', $idGuru)
            ->where('pw.id_semester', $idSemester)
            ->orderBy('k.nama_kelas')
            ->get(['k.id_kelas', 'k.nama_kelas'])
            ->map(fn ($k) => ['id' => $k->id_kelas, 'nama' => $k->nama_kelas])
            ->all();
    }

    /**
     * Petakan tiga komponen nilai yang dipakai form rapor ke komponen
     * penilaian yang tersedia tanpa mengubah konfigurasi akademik.
     */
    private function komponenRapor(): array
    {
        $rows = DB::table('komponen_penilaian')
            ->orderBy('id_komponen')
            ->get(['id_komponen', 'nama_komponen'])
            ->map(fn ($row) => [
                'id' => (int) $row->id_komponen,
                'nama' => mb_strtolower((string) $row->nama_komponen),
            ])
            ->all();

        $pilih = function (array $kataKunci, array $dipakai) use ($rows): ?int {
            foreach ($kataKunci as $kunci) {
                foreach ($rows as $row) {
                    if (! in_array($row['id'], $dipakai, true) && str_contains($row['nama'], $kunci)) {
                        return $row['id'];
                    }
                }
            }

            foreach ($rows as $row) {
                if (! in_array($row['id'], $dipakai, true)) {
                    return $row['id'];
                }
            }

            return null;
        };

        $tugas = $pilih(['tugas'], []);
        $keterampilan = $pilih(
            ['keterampilan', 'praktik', 'praktikum', 'proyek', 'quiz', 'kuis'],
            array_values(array_filter([$tugas], fn ($id) => $id !== null))
        );
        $ujian = $pilih(
            ['ujian', 'uts', 'pts', 'uas', 'pas'],
            array_values(array_filter([$tugas, $keterampilan], fn ($id) => $id !== null))
        );

        return [
            'tugas' => $tugas,
            'keterampilan' => $keterampilan,
            'ujian' => $ujian,
        ];
    }

    /** Bobot tiap komponen yang dipetakan ke form rapor. */
    private function bobotKomponenRapor(array $komponen): array
    {
        $ids = array_values(array_filter($komponen, fn ($id) => $id !== null));
        $bobot = $ids
            ? DB::table('komponen_penilaian')
                ->whereIn('id_komponen', $ids)
                ->pluck('bobot_persen', 'id_komponen')
                ->all()
            : [];

        $hasil = [];

        foreach ($komponen as $jenis => $idKomponen) {
            $hasil[$jenis] = $idKomponen !== null ? (float) ($bobot[$idKomponen] ?? 0) : 0.0;
        }

        return $hasil;
    }

    /** Rata-rata berbobot dari komponen yang sudah diisi. */
    private function nilaiAkhirKomponen(array $nilai, array $bobot): ?float
    {
        $jumlah = 0.0;
        $totalBobot = 0.0;

        foreach ($nilai as $jenis => $angka) {
            if ($angka === null || $angka === '') {
                continue;
            }

            $bobotKomponen = (float) ($bobot[$jenis] ?? 0);

            if ($bobotKomponen <= 0) {
                continue;
            }

            $jumlah += (float) $angka * $bobotKomponen;
            $totalBobot += $bobotKomponen;
        }

        return $totalBobot > 0 ? round($jumlah / $totalBobot, 2) : null;
    }

    /** Normalisasi kode kehadiran ke kunci rekap huruf kecil. */
    private function kodeKehadiran($kode): string
    {
        $kode = strtolower(trim((string) $kode));

        return match ($kode) {
            'h', 'hadir' => 'hadir',
            'i', 'izin' => 'izin',
            's', 'sakit' => 'sakit',
            'a', 'alpa', 'alpha' => 'alpha',
            't', 'terlambat' => 'terlambat',
            default => $kode,
        };
    }

    /** Kode huruf yang dipakai pilihan form absensi. */
    private function kodeKehadiranForm($kode): string
    {
        return match ($this->kodeKehadiran($kode)) {
            'hadir' => 'H',
            'izin' => 'I',
            'sakit' => 'S',
            'alpha' => 'A',
            'terlambat' => 'T',
            default => 'H',
        };
    }

    /** Tanggal dari query string; kembali ke hari ini bila tidak valid. */
    private function tanggalValid($nilai): string
    {
        try {
            return Carbon::parse($nilai ?: now()->toDateString())->toDateString();
        } catch (\Throwable $e) {
            return now()->toDateString();
        }
    }

    /** Samakan status database dengan label/badge yang dipakai tampilan. */
    private function statusTampilan(?string $status): string
    {
        return match ($status) {
            'perlu_perbaikan' => 'dikembalikan',
            'diterima' => 'disahkan',
            'diverifikasi' => 'disetujui',
            default => $status ?: 'menunggu',
        };
    }

    private function langkahStatusPendaftaran(object $row): array
    {
        $status = $row->status_pendaftaran;
        $diperiksa = $status !== 'menunggu';
        $catatan = $row->catatan_verifikasi;

        $verifikasi = match ($status) {
            'perlu_perbaikan' => [
                'judul' => 'Pengajuan perlu diperbaiki',
                'ket' => $catatan ?: 'Perbaiki data atau berkas melalui formulir, lalu kirim ulang.',
                'state' => 'perhatian',
            ],
            'ditolak' => [
                'judul' => 'Pengajuan perlu diperbaiki',
                'ket' => $catatan ?: 'Perbaiki data atau berkas melalui formulir, lalu kirim ulang.',
                'state' => 'perhatian',
            ],
            'diverifikasi', 'diterima' => [
                'judul' => 'Berkas diterima',
                'ket' => $catatan ?: 'Berkas sudah sesuai.',
                'state' => 'selesai',
            ],
            default => [
                'judul' => 'Pemeriksaan berkas',
                'ket' => 'Menunggu pemeriksaan Tata Usaha.',
                'state' => 'belum',
            ],
        };

        return [
            [
                'judul' => 'Formulir terkirim',
                'ket' => Carbon::parse($row->diajukan_pada)->locale('id')->translatedFormat('d M Y'),
                'state' => 'selesai',
            ],
            [
                'judul' => 'Diperiksa Tata Usaha',
                'ket' => $diperiksa ? 'Sudah diperiksa' : 'Menunggu',
                'state' => $diperiksa ? 'selesai' : 'belum',
            ],
            $verifikasi,
            [
                'judul' => 'Pengesahan',
                'ket' => $status === 'diterima'
                    ? 'Diterima sebagai siswa.'
                    : (in_array($status, ['ditolak', 'perlu_perbaikan'], true) ? 'Menunggu perbaikan pengajuan.' : 'Menunggu'),
                'state' => $status === 'diterima' ? 'selesai' : 'belum',
            ],
            [
                'judul' => 'Akun siswa dibuat',
                'ket' => $status === 'diterima'
                    ? 'Akun dibuat otomatis memakai NISN.'
                    : 'Menunggu',
                'state' => $status === 'diterima' ? 'selesai' : 'belum',
            ],
        ];
    }
}
