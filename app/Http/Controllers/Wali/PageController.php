<?php

namespace App\Http\Controllers\Wali;

use App\Http\Controllers\Concerns\PageControllerSupport;
use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Services\BerkasPreviewService;
use App\Services\PengajuanPerubahanService;
use App\Support\MapelNonAkademik;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class PageController extends Controller
{
    use PageControllerSupport;

    // ---- GURU ----
    public function jadwalGuru()
    {
        $guru = $this->guruSesi();
        $semester = $this->semesterAktif();
        $jadwalHarian = [];
        $hariAktif = self::daftarHariJadwal();

        if ($guru && $semester) {
            $idKelasTerkait = DB::table('jadwal_pelajaran')
                ->where('id_guru', $guru->id_guru)
                ->where('id_semester', $semester->id_semester)
                ->pluck('id_kelas')
                ->concat(DB::table('penugasan_wali_kelas')
                    ->where('id_guru', $guru->id_guru)
                    ->where('id_semester', $semester->id_semester)
                    ->pluck('id_kelas'))
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            $rows = DB::table('jadwal_pelajaran as j')
                ->join('mata_pelajaran as m', 'm.id_mata_pelajaran', '=', 'j.id_mata_pelajaran')
                ->join('kelas as k', 'k.id_kelas', '=', 'j.id_kelas')
                ->leftJoin('guru as g', 'g.id_guru', '=', 'j.id_guru')
                ->where('j.id_semester', $semester->id_semester)
                ->whereIn('j.hari', self::daftarNomorHariJadwal())
                ->where(function ($q) use ($guru, $idKelasTerkait) {
                    $q->where('j.id_guru', $guru->id_guru);

                    if ($idKelasTerkait) {
                        $q->orWhere(function ($q2) use ($idKelasTerkait) {
                            MapelNonAkademik::filterQuery($q2, 'm');
                            $q2->whereIn('j.id_kelas', $idKelasTerkait);
                        });
                    }
                })
                ->orderBy('j.hari')
                ->orderBy('j.jam_mulai')
                ->get([
                    'j.hari',
                    'j.jam_mulai',
                    'j.jam_selesai',
                    'j.ruang',
                    'm.nama_mapel',
                    'g.nama_guru',
                    'k.nama_kelas',
                ]);

            $hari = self::daftarHariJadwal();

            foreach ($rows as $row) {
                $nomorHari = (int) $row->hari;
                if (! isset($hari[$nomorHari])) {
                    continue;
                }

                $hariAktif[$nomorHari] = mb_strtoupper($hari[$nomorHari]);
                $jadwalHarian[$nomorHari][] = [
                    'mulai' => substr((string) $row->jam_mulai, 0, 5),
                    'selesai' => substr((string) $row->jam_selesai, 0, 5),
                    'kelas' => $row->nama_kelas,
                    'mapel' => $row->nama_mapel,
                    'guru' => $row->nama_guru ?? '-',
                    'ruang' => $row->ruang ?: '-',
                ];
            }
        }

        ksort($hariAktif);

        return view('guru.jadwal', compact('jadwalHarian', 'hariAktif'));
    }

    public function guruKelas()
    {
        $guru = $this->guruSesi();
        $semester = $this->semesterAktif();
        $kelasWali = ($guru && $semester) ? $this->kelasWali((int) $guru->id_guru, (int) $semester->id_semester) : [];
        $idKelas = (int) request()->query('kelas', $kelasWali[0]['id'] ?? 0);
        $kelas = collect($kelasWali)->firstWhere('id', $idKelas) ?? ($kelasWali[0] ?? null);
        $siswa = [];

        if ($kelas && $semester) {
            $siswa = DB::table('keanggotaan_kelas as kk')
                ->join('siswa as s', 's.id_siswa', '=', 'kk.id_siswa')
                ->where('kk.id_kelas', $kelas['id'])
                ->where('kk.id_semester', $semester->id_semester)
                ->where('kk.status', 'aktif')
                ->orderBy('s.nama_lengkap')
                ->paginate(10)
                ->through(fn ($s) => ['id' => $s->id_siswa, 'nama' => $s->nama_lengkap, 'nisn' => $s->nisn ?? '-'])
                ->withQueryString();
        }

        return view('guru.kelas', compact('kelasWali', 'kelas', 'siswa'));
    }

    /** Pengajuan perubahan data siswa di kelas yang diwalikan. */
    public function guruPengajuan(Request $request)
    {
        $guru = $this->guruSesi();
        $semester = DB::table('semester')
            ->where('is_aktif', true)
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id_semester')
            ->first();
        $kelasWali = ($guru && $semester) ? $this->kelasWali((int) $guru->id_guru, (int) $semester->id_semester) : [];
        $idKelas = (int) $request->query('kelas', $kelasWali[0]['id'] ?? 0);
        $kelas = collect($kelasWali)->firstWhere('id', $idKelas) ?? ($kelasWali[0] ?? null);
        $pengajuan = [];

        if ($kelas && $semester) {
            $idSiswaKelas = DB::table('keanggotaan_kelas')
                ->where('id_kelas', $kelas['id'])
                ->where('id_semester', $semester->id_semester)
                ->where('status', 'aktif')
                ->pluck('id_siswa');

            if ($idSiswaKelas->isNotEmpty()) {
                $pengajuan = DB::table('pengajuan_perubahan as pp')
                    ->join('siswa as s', 's.id_siswa', '=', 'pp.id_siswa')
                    ->join('detail_pengajuan as d', 'd.id_pengajuan', '=', 'pp.id_pengajuan')
                    ->whereIn('pp.id_siswa', $idSiswaKelas)
                    ->orderByDesc('pp.tgl_pengajuan')
                    ->get([
                        'pp.id_pengajuan', 'pp.tgl_pengajuan', 'pp.status_pengajuan', 'pp.catatan_pemeriksa',
                        's.nama_lengkap', 's.nisn', 'd.id_detail_pengajuan', 'd.nama_field',
                        'd.nilai_lama', 'd.nilai_baru', 'd.bukti_path',
                    ])
                    ->groupBy('id_pengajuan')
                    ->map(function ($details) {
                        $pengajuan = $details->first();

                        return [
                            'id' => $pengajuan->id_pengajuan,
                            'tgl' => $pengajuan->tgl_pengajuan
                                ? Carbon::parse($pengajuan->tgl_pengajuan)->locale('id')->translatedFormat('d M Y H:i')
                                : '-',
                            'siswa' => $pengajuan->nama_lengkap,
                            'nisn' => $pengajuan->nisn ?? '-',
                            'status' => $pengajuan->status_pengajuan,
                            'catatan' => $pengajuan->catatan_pemeriksa,
                            'detail' => $details->map(fn ($detail) => [
                                'id' => $detail->id_detail_pengajuan,
                                'field' => $detail->nama_field,
                                'lama' => $this->decodeNilai($detail->nilai_lama),
                                'baru' => $this->decodeNilai($detail->nilai_baru),
                                'bukti' => $detail->bukti_path,
                            ])->all(),
                        ];
                    })
                    ->all();
            }
        }

        return view('guru.pengajuan', compact('kelasWali', 'kelas', 'pengajuan', 'semester'));
    }

    public function guruPengajuanBukti(
        Request $request,
        int $id,
        int $idDetail,
        PengajuanPerubahanService $pengajuanService,
        BerkasPreviewService $berkas
    ): Response {
        $detail = DB::table('detail_pengajuan as d')
            ->join('pengajuan_perubahan as pp', 'pp.id_pengajuan', '=', 'd.id_pengajuan')
            ->where('d.id_pengajuan', $id)
            ->where('d.id_detail_pengajuan', $idDetail)
            ->first(['d.bukti_path', 'pp.id_siswa']);

        abort_unless(
            $detail
                && $detail->bukti_path
                && $pengajuanService->waliKelasMenanganiSiswa(
                    (int) $request->session()->get('id_pengguna'),
                    (int) $detail->id_siswa
                ),
            404
        );

        $nama = $berkas->namaAman(basename((string) $detail->bukti_path));

        return $berkas->response($request, (string) $detail->bukti_path, $nama);
    }

    /** Kelengkapan data (konfirmasi/perubahan) siswa di kelas yang diwalikan. */
    public function guruKelengkapan(Request $request)
    {
        $guru = $this->guruSesi();
        $semester = $this->semesterAktif();
        $kelasWali = ($guru && $semester) ? $this->kelasWali((int) $guru->id_guru, (int) $semester->id_semester) : [];
        $idKelas = (int) $request->query('kelas', $kelasWali[0]['id'] ?? 0);
        $kelas = collect($kelasWali)->firstWhere('id', $idKelas) ?? ($kelasWali[0] ?? null);
        $periode = $this->periodeAktifSekarang();
        $siswa = [];

        if ($kelas && $semester) {
            $baris = DB::table('keanggotaan_kelas as kk')
                ->join('siswa as s', 's.id_siswa', '=', 'kk.id_siswa')
                ->leftJoin('konfirmasi_data as cd', function ($join) use ($periode) {
                    $join->on('cd.id_siswa', '=', 'kk.id_siswa');
                    if ($periode) {
                        $join->where('cd.id_periode_update', '=', $periode->id_periode_update);
                    }
                })
                ->where('kk.id_kelas', $kelas['id'])
                ->where('kk.id_semester', $semester->id_semester)
                ->where('kk.status', 'aktif')
                ->groupBy('s.id_siswa', 's.nama_lengkap', 's.nisn')
                ->select(
                    's.id_siswa',
                    's.nama_lengkap',
                    's.nisn',
                    DB::raw('MAX(cd.status) AS status_konfirmasi'),
                    DB::raw('MAX(cd.dikonfirmasi_pada) AS tgl_konfirmasi')
                )
                ->orderBy('s.nama_lengkap')
                ->get();

            $pengajuanTerbaru = DB::table('pengajuan_perubahan')
                ->whereIn('id_siswa', $baris->pluck('id_siswa'))
                ->when($periode, fn ($query) => $query->where('id_periode_update', $periode->id_periode_update))
                ->orderByDesc('tgl_pengajuan')
                ->orderByDesc('id_pengajuan')
                ->get(['id_siswa', 'status_pengajuan', 'tgl_pengajuan'])
                ->unique('id_siswa')
                ->keyBy('id_siswa');

            $siswa = $baris->map(function ($s) use ($pengajuanTerbaru) {
                $pengajuan = $pengajuanTerbaru->get($s->id_siswa);

                if ($pengajuan) {
                    $status = match ($pengajuan->status_pengajuan) {
                        'menunggu' => 'menunggu',
                        'disetujui' => 'disetujui',
                        'ditolak' => 'ditolak',
                        default => 'ubah',
                    };
                    $tgl = $pengajuan->tgl_pengajuan;
                } elseif ($s->status_konfirmasi === 'perlu_perubahan') {
                    $status = 'ubah';
                    $tgl = $s->tgl_konfirmasi;
                } elseif ($s->status_konfirmasi === 'dikonfirmasi') {
                    $status = 'konfirmasi';
                    $tgl = $s->tgl_konfirmasi;
                } else {
                    $status = 'belum';
                    $tgl = null;
                }

                return [
                    'nama' => $s->nama_lengkap,
                    'nisn' => $s->nisn ?? '-',
                    'status' => $status,
                    'tgl' => $tgl ? Carbon::parse($tgl)->locale('id')->translatedFormat('d M Y') : '-',
                ];
            })->all();
        }

        return view('guru.kelengkapan', compact('kelasWali', 'kelas', 'siswa', 'semester', 'periode'));
    }

    public function catatan()
    {
        $idGuru = Guru::where('id_pengguna', session('id_pengguna'))->value('id_guru');
        $semester = DB::table('semester')
            ->where('is_aktif', true)
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id_semester')
            ->first(['id_semester']);
        $kelasWali = $idGuru && $semester
            ? $this->kelasWali((int) $idGuru, (int) $semester->id_semester)
            : [];
        $idKelasWali = collect($kelasWali)->pluck('id')->all();
        $siswa = [];

        if ($semester && $idKelasWali !== []) {
            $siswa = DB::table('keanggotaan_kelas as kk')
                ->join('siswa as s', 's.id_siswa', '=', 'kk.id_siswa')
                ->whereIn('kk.id_kelas', $idKelasWali)
                ->where('kk.id_semester', $semester->id_semester)
                ->where('kk.status', 'aktif')
                ->orderBy('s.nama_lengkap')
                ->get(['s.id_siswa', 's.nama_lengkap', 's.nisn'])
                ->map(fn ($s) => [
                    'id' => (int) $s->id_siswa,
                    'nama' => $s->nama_lengkap,
                    'nisn' => $s->nisn ?? '-',
                ])
                ->all();
        }

        $catatan = DB::table('catatan_wali_kelas as c')
            ->join('siswa as s', 's.id_siswa', '=', 'c.id_siswa')
            ->when($idGuru, fn ($q) => $q->where('c.id_guru', $idGuru))
            ->orderByDesc('c.tgl_dibuat')
            ->paginate(10)
            ->through(fn ($c) => [
                'siswa' => $c->nama_lengkap,
                'isi' => $c->isi_catatan,
                'tgl' => Carbon::parse($c->tgl_dibuat)->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i').' WIB',
            ])
            ->withQueryString();

        return view('guru.catatan', [
            'siswa' => $siswa,
            'catatan' => $catatan,
        ]);
    }

    /** Presensi harian kelas yang diwalikan. */
    public function guruAbsensi(Request $request)
    {
        $guru = $this->guruSesi();
        $semester = $this->semesterAktif();
        $kelasWali = ($guru && $semester) ? $this->kelasWali((int) $guru->id_guru, (int) $semester->id_semester) : [];
        $kelas = $kelasWali[0] ?? null;
        $tanggal = $this->tanggalValid($request->query('tanggal'));
        $siswa = [];
        $presensi = [];

        if ($kelas && $semester) {
            $siswa = DB::table('keanggotaan_kelas as kk')
                ->join('siswa as s', 's.id_siswa', '=', 'kk.id_siswa')
                ->where('kk.id_kelas', $kelas['id'])
                ->where('kk.id_semester', $semester->id_semester)
                ->where('kk.status', 'aktif')
                ->orderBy('s.nama_lengkap')
                ->get(['s.id_siswa', 's.nama_lengkap', 's.nisn'])
                ->map(fn ($s) => [
                    'id' => $s->id_siswa,
                    'nama' => $s->nama_lengkap,
                    'nisn' => $s->nisn ?? '-',
                ])
                ->all();

            $sesi = DB::table('sesi_absensi')
                ->where('id_kelas', $kelas['id'])
                ->where('id_semester', $semester->id_semester)
                ->where('tanggal', $tanggal)
                ->first(['id_sesi']);

            if ($sesi) {
                $detail = DB::table('detail_absensi as da')
                    ->join('status_kehadiran as sh', 'sh.id_status_hadir', '=', 'da.id_status_hadir')
                    ->where('da.id_sesi', $sesi->id_sesi)
                    ->get(['da.id_siswa', 'sh.kode', 'da.keterangan']);

                foreach ($detail as $d) {
                    $presensi[$d->id_siswa] = [
                        'kode' => $this->kodeKehadiranForm($d->kode),
                        'keterangan' => $d->keterangan ?? '',
                    ];
                }
            }
        }

        return view('guru.absensi', compact('kelasWali', 'kelas', 'semester', 'tanggal', 'siswa', 'presensi'));
    }

    /** Rapor seluruh siswa di kelas yang diwalikan (nilai diisi sekaligus per mata pelajaran). */
    public function guruRapor(Request $request)
    {
        $guru = $this->guruSesi();
        $semester = $this->semesterAktif();
        $kelasWali = ($guru && $semester) ? $this->kelasWali((int) $guru->id_guru, (int) $semester->id_semester) : [];
        $kelas = $kelasWali[0] ?? null;
        $siswa = [];
        $mapel = [];
        $idMapel = 0;
        $mapelTerpilih = null;
        $komponenRapor = $this->komponenRapor();
        $bobotKomponen = $this->bobotKomponenRapor($komponenRapor);
        $nilaiMentah = [];
        $nilaiAkhir = [];
        $nilaiTampil = [];
        $catatanSiswa = [];
        $statusSiswa = [];
        $idRaporPerSiswa = [];
        $idRaporSiapDikunci = [];
        $rekapKelas = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0];
        $idKegiatan = MapelNonAkademik::ids();

        if ($kelas && $semester) {
            $siswa = DB::table('keanggotaan_kelas as kk')
                ->join('siswa as s', 's.id_siswa', '=', 'kk.id_siswa')
                ->where('kk.id_kelas', $kelas['id'])
                ->where('kk.id_semester', $semester->id_semester)
                ->where('kk.status', 'aktif')
                ->orderBy('s.nama_lengkap', 'asc')
                ->get(['kk.id_keanggotaan', 's.id_siswa', 's.nama_lengkap', 's.nisn'])
                ->map(fn ($s) => [
                    'id' => $s->id_siswa,
                    'id_keanggotaan' => $s->id_keanggotaan,
                    'nama' => $s->nama_lengkap,
                    'nisn' => $s->nisn ?? '-',
                ])
                ->all();

            $queryMapel = DB::table('jadwal_pelajaran as j')
                ->join('mata_pelajaran as m', 'm.id_mata_pelajaran', '=', 'j.id_mata_pelajaran')
                ->where('j.id_kelas', $kelas['id'])
                ->where('j.id_semester', $semester->id_semester)
                ->whereIn('j.hari', self::daftarNomorHariJadwal());
            MapelNonAkademik::filterQuery($queryMapel, 'm');

            $mapel = $queryMapel
                ->distinct()
                ->orderBy('m.nama_mapel')
                ->get(array_merge(
                    ['m.id_mata_pelajaran', 'm.nama_mapel'],
                    Schema::hasColumn('mata_pelajaran', 'jenis') ? ['m.jenis'] : [],
                ))
                ->map(fn ($m) => ['id' => $m->id_mata_pelajaran, 'nama' => $m->nama_mapel])
                ->all();

            if (! $mapel) {
                $mapel = DB::table('mata_pelajaran')
                    ->where('is_aktif', true)
                    ->orderBy('nama_mapel')
                    ->get(array_merge(
                        ['id_mata_pelajaran', 'nama_mapel'],
                        Schema::hasColumn('mata_pelajaran', 'jenis') ? ['jenis'] : [],
                    ))
                    ->filter(fn ($m) => ! MapelNonAkademik::adalah($m->jenis ?? $m->nama_mapel))
                    ->map(fn ($m) => ['id' => $m->id_mata_pelajaran, 'nama' => $m->nama_mapel])
                    ->values()
                    ->all();
            }

            $idMapel = (int) $request->query('mapel', $mapel[0]['id'] ?? 0);
            $mapelTerpilih = collect($mapel)->firstWhere('id', $idMapel) ?? ($mapel[0] ?? null);

            if ($mapelTerpilih) {
                $idMapel = (int) $mapelTerpilih['id'];
            }

            foreach ($siswa as $s) {
                $nilaiMentah[$s['id']] = ['tugas' => null, 'keterampilan' => null, 'ujian' => null];
                $nilaiAkhir[$s['id']] = null;
                $nilaiTampil[$s['id']] = null;
                $catatanSiswa[$s['id']] = null;
                $statusSiswa[$s['id']] = 'draft';
            }

            $idAnggota = array_map(fn ($s) => (int) $s['id_keanggotaan'], $siswa);
            $anggotaKeSiswa = [];

            foreach ($siswa as $s) {
                $anggotaKeSiswa[(int) $s['id_keanggotaan']] = (int) $s['id'];
            }

            if ($idAnggota) {
                $rowsRapor = DB::table('rapor')
                    ->whereIn('id_anggota', $idAnggota)
                    ->where('id_semester', $semester->id_semester)
                    ->get(['id_rapor', 'id_anggota', 'catatan_wali', 'status_rapor']);

                foreach ($rowsRapor as $row) {
                    $idSiswaRapor = $anggotaKeSiswa[(int) $row->id_anggota] ?? null;

                    if (! $idSiswaRapor) {
                        continue;
                    }

                    $idRaporPerSiswa[$idSiswaRapor] = (int) $row->id_rapor;
                    $catatanSiswa[$idSiswaRapor] = $row->catatan_wali;
                    $statusSiswa[$idSiswaRapor] = $row->status_rapor ?: 'draft';
                }

                if ($mapelTerpilih && $idRaporPerSiswa) {
                    $detailRows = DB::table('detail_rapor')
                        ->whereIn('id_rapor', array_values($idRaporPerSiswa))
                        ->where('id_mapel', $mapelTerpilih['id'])
                        ->whereNotIn('id_mapel', $idKegiatan)
                        ->get(['id_rapor', 'nilai_akhir']);
                    $detailPerRapor = $detailRows->pluck('nilai_akhir', 'id_rapor')->all();

                    foreach ($idRaporPerSiswa as $idSiswaRapor => $idRapor) {
                        if (isset($detailPerRapor[$idRapor])) {
                            $nilaiAkhir[$idSiswaRapor] = (float) $detailPerRapor[$idRapor];
                        }
                    }
                }
            }

            $komponenAda = array_values(array_filter($komponenRapor, fn ($id) => $id !== null));

            if ($mapelTerpilih && $idAnggota && $komponenAda) {
                $komponenKeJenis = [];

                foreach ($komponenRapor as $jenis => $idKomponen) {
                    if ($idKomponen !== null) {
                        $komponenKeJenis[(int) $idKomponen] = $jenis;
                    }
                }

                $rawRows = DB::table('nilai_siswa')
                    ->whereIn('id_anggota', $idAnggota)
                    ->where('id_mapel', $mapelTerpilih['id'])
                    ->whereNotIn('id_mapel', $idKegiatan)
                    ->where('id_semester', $semester->id_semester)
                    ->whereIn('id_komponen', $komponenAda)
                    ->get(['id_anggota', 'id_komponen', 'nilai']);

                foreach ($rawRows as $raw) {
                    $idSiswaRaw = $anggotaKeSiswa[(int) $raw->id_anggota] ?? null;
                    $jenis = $komponenKeJenis[(int) $raw->id_komponen] ?? null;

                    if ($idSiswaRaw && $jenis) {
                        $nilaiMentah[$idSiswaRaw][$jenis] = (float) $raw->nilai;
                    }
                }
            }

            foreach ($siswa as $s) {
                $raw = $nilaiMentah[$s['id']];
                $adaMentah = false;

                foreach ($raw as $angka) {
                    if ($angka !== null && $angka !== '') {
                        $adaMentah = true;
                        break;
                    }
                }

                $nilaiTampil[$s['id']] = $adaMentah
                    ? $this->nilaiAkhirKomponen($raw, $bobotKomponen)
                    : $nilaiAkhir[$s['id']];
            }

            if ($siswa) {
                $rekapRowsKelas = DB::table('detail_absensi as da')
                    ->join('sesi_absensi as sa', 'sa.id_sesi', '=', 'da.id_sesi')
                    ->join('status_kehadiran as sh', 'sh.id_status_hadir', '=', 'da.id_status_hadir')
                    ->whereIn('da.id_siswa', array_map(fn ($s) => (int) $s['id'], $siswa))
                    ->where('sa.id_kelas', $kelas['id'])
                    ->where('sa.id_semester', $semester->id_semester)
                    ->select('sh.kode', DB::raw('COUNT(*) AS jumlah'))
                    ->groupBy('sh.kode')
                    ->pluck('jumlah', 'kode')
                    ->all();

                foreach ($rekapRowsKelas as $kode => $jumlah) {
                    $kode = $this->kodeKehadiran($kode);

                    if (isset($rekapKelas[$kode])) {
                        $rekapKelas[$kode] += (int) $jumlah;
                    }
                }
            }

            $idRaporDraft = [];

            foreach ($idRaporPerSiswa as $idSiswaRapor => $idRapor) {
                if (($statusSiswa[$idSiswaRapor] ?? 'draft') !== 'final') {
                    $idRaporDraft[] = (int) $idRapor;
                }
            }

            if ($idRaporDraft) {
                $idRaporSiapDikunci = DB::table('detail_rapor')
                    ->whereIn('id_rapor', $idRaporDraft)
                    ->where('id_mapel', $idMapel)
                    ->whereNotIn('id_mapel', $idKegiatan)
                    ->distinct()
                    ->orderBy('id_rapor')
                    ->pluck('id_rapor')
                    ->map(fn ($id) => (int) $id)
                    ->all();
            }
        }

        return view('guru.rapor', compact(
            'kelasWali',
            'kelas',
            'semester',
            'siswa',
            'mapel',
            'idMapel',
            'mapelTerpilih',
            'komponenRapor',
            'bobotKomponen',
            'nilaiMentah',
            'nilaiAkhir',
            'nilaiTampil',
            'catatanSiswa',
            'statusSiswa',
            'idRaporPerSiswa',
            'idRaporSiapDikunci',
            'rekapKelas'
        ));
    }
}
