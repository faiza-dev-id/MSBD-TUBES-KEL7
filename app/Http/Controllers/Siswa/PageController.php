<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Concerns\PageControllerSupport;
use App\Http\Controllers\Controller;
use App\Models\Siswa;
use App\Services\BerkasPreviewService;
use App\Services\PengumumanService;
use App\Services\PpdbService;
use App\Services\RaporLifecycleService;
use App\Support\MapelNonAkademik;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class PageController extends Controller
{
    use PageControllerSupport;

    // ---- SISWA ----
    public function siswaDashboard(PengumumanService $pengumuman)
    {
        $siswa = $this->siswaSesi();

        $kelas = null;
        $status = '-';

        if ($siswa) {
            $semester = $this->semesterAktif();

            $kelas = DB::table('keanggotaan_kelas as kk')
                ->join('kelas as k', 'k.id_kelas', '=', 'kk.id_kelas')
                ->where('kk.id_siswa', $siswa->id_siswa)
                ->where('kk.status', 'aktif')
                ->when($semester, fn ($q) => $q->where('kk.id_semester', $semester->id_semester))
                ->orderByDesc('kk.id_keanggotaan')
                ->value('k.nama_kelas');

            $status = DB::table('status_siswa')
                ->where('id_status_siswa', $siswa->id_status_siswa)
                ->value('nama_status') ?? '-';
        }

        return view('siswa.dashboard', [
            'siswa' => [
                'nama_lengkap' => $siswa->nama_lengkap ?? session('nama', 'Siswa'),
                'kelas' => $kelas ?? '-',
                'status' => $status,
            ],
            'pengajuan' => $this->pengajuanMilikSiswa($siswa?->id_siswa),
            'periode' => $this->periodeUpdateBerjalan(),
            'fotoSekolah' => $this->gambarPublik('images/sekolah.jpeg'),
            'pengumumanAktif' => DB::getDriverName() === 'pgsql'
                ? $pengumuman->aktifUntuk((int) session('id_pengguna'), 'siswa')
                : collect(),
        ]);
    }

    public function profil(PpdbService $ppdb): View
    {
        $siswa = $this->siswaSesi();
        $idPendaftaran = $siswa ? $this->idPendaftaranSiswa($siswa) : null;

        $dokumen = $siswa
            ? $this->dokumenSiswaQuery()
                ->where('id_siswa', $siswa->id_siswa)
                ->orderByDesc('diunggah_pada')
                ->get(['id_dokumen', 'jenis_dokumen', 'nama_file_asli', 'path_file', 'status_verifikasi', 'diunggah_pada'])
            : collect();

        return view('siswa.profil', [
            's' => $this->siswaTampilan(),
            'ppdb' => $idPendaftaran ? $ppdb->dataPendaftaran((int) $idPendaftaran) : null,
            'agamaOptions' => $ppdb->agamaOptions(),
            'dokumen' => $dokumen,
            'terhubung' => (bool) $siswa,
        ]);
    }

    public function dokumenPreviewSiswa(
        Request $request,
        int $idDokumen,
        BerkasPreviewService $berkas
    ): Response {
        $siswa = $this->siswaSesi();
        abort_unless($siswa, 403);

        $dokumen = $this->dokumenSiswaQuery()
            ->where('id_dokumen', $idDokumen)
            ->first(['id_siswa', 'id_pendaftaran', 'path_file', 'nama_file_asli', 'jenis_dokumen']);

        abort_unless($dokumen, 404);

        $idPendaftaran = $this->idPendaftaranSiswa($siswa);
        $milikSiswa = $dokumen->id_siswa !== null
            && (int) $dokumen->id_siswa === (int) $siswa->id_siswa;
        $milikPendaftaran = $idPendaftaran !== null
            && $dokumen->id_pendaftaran !== null
            && (int) $dokumen->id_pendaftaran === $idPendaftaran;

        abort_unless($milikSiswa || $milikPendaftaran, 403);

        $nama = $berkas->namaAman(
            $dokumen->nama_file_asli ?: basename((string) $dokumen->path_file)
        );

        if (empty($dokumen->path_file)) {
            return $berkas->tidakTersedia($nama);
        }

        return $berkas->response($request, (string) $dokumen->path_file, $nama);
    }

    public function pengajuan()
    {
        $siswa = $this->siswaSesi();

        $fieldDapatDiubah = DB::table('ref_field_data')
            ->where('boleh_diubah_siswa', true)
            ->whereIn('nama_tabel', ['siswa', 'alamat_siswa', 'orang_tua_wali'])
            ->where(function ($query) {
                $query->where('nama_tabel', '!=', 'siswa')
                    ->orWhere('nama_kolom', '!=', 'jenis_kelamin');
            })
            ->orderBy('label_field')
            ->get(['id_field', 'nama_tabel', 'nama_kolom', 'label_field', 'perlu_bukti']);

        return view('siswa.pengajuan', [
            's' => $this->siswaTampilan(),
            'pengajuan' => $this->daftarPengajuanSiswa($siswa?->id_siswa),
            'periode' => $this->periodeBerjalan(),
            'fieldDapatDiubah' => $fieldDapatDiubah,
            'terhubung' => (bool) $siswa,
        ]);
    }

    public function konfirmasi()
    {
        return view('siswa.konfirmasi', [
            's' => $this->siswaTampilan(),
            'periode' => $this->periodeBerjalan(),
            'terhubung' => (bool) $this->siswaSesi(),
        ]);
    }

    public function jadwalSiswa()
    {
        $siswa = $this->siswaSesi();
        $semester = $this->semesterAktif();
        $kelas = null;
        $jadwal = [];
        $jadwalHarian = [];
        $hariAktif = self::daftarHariJadwal();
        $daftarHari = self::daftarHariJadwal();
        $daftarSlot = self::daftarSlotJadwal();

        $matriks = [];
        foreach (array_keys($daftarHari) as $h) {
            foreach (array_keys($daftarSlot) as $s) {
                $matriks[$h][$s] = null;
            }
        }

        if ($siswa && $semester) {
            $anggota = DB::table('keanggotaan_kelas as kk')
                ->join('kelas as k', 'k.id_kelas', '=', 'kk.id_kelas')
                ->where('kk.id_siswa', $siswa->id_siswa)
                ->where('kk.id_semester', $semester->id_semester)
                ->orderByDesc('kk.id_keanggotaan')
                ->select('kk.id_kelas', 'k.nama_kelas')
                ->first();

            if ($anggota) {
                $kelas = $anggota->nama_kelas;
                $hari = self::daftarHariJadwal();

                $rows = DB::table('jadwal_pelajaran as j')
                    ->join('mata_pelajaran as m', 'm.id_mata_pelajaran', '=', 'j.id_mata_pelajaran')
                    ->join('kelas as k', 'k.id_kelas', '=', 'j.id_kelas')
                    ->leftJoin('guru as g', 'g.id_guru', '=', 'j.id_guru')
                    ->leftJoin('ruang as r', 'r.id_ruang', '=', 'k.id_ruang')
                    ->where('j.id_kelas', $anggota->id_kelas)
                    ->where('j.id_semester', $semester->id_semester)
                    ->whereIn('j.hari', self::daftarNomorHariJadwal())
                    ->orderBy('j.hari')
                    ->orderBy('j.jam_mulai')
                    ->get(array_merge(
                        ['j.hari', 'j.jam_mulai', 'j.jam_selesai', 'r.nama as nama_ruang', 'm.nama_mapel', 'g.nama_guru'],
                        Schema::hasColumn('mata_pelajaran', 'jenis') ? ['m.jenis'] : [],
                    ));

                foreach ($rows as $r) {
                    $nomorHari = (int) $r->hari;
                    if (! isset($hari[$nomorHari])) {
                        continue;
                    }

                    $label = $hari[$nomorHari];
                    $mulai = substr((string) $r->jam_mulai, 0, 5);
                    $selesai = substr((string) $r->jam_selesai, 0, 5);

                    $kegiatan = MapelNonAkademik::adalah($r->jenis ?? $r->nama_mapel);
                    $item = [
                        'mapel' => $r->nama_mapel,
                        'guru' => $kegiatan ? '-' : ($r->nama_guru ?? '-'),
                        'kegiatan_non_akademik' => $kegiatan,
                        'mulai' => $mulai,
                        'selesai' => $selesai,
                        'ruang' => $r->nama_ruang ?: '-',
                    ];
                    $jadwal[$label][] = $item;
                    $jadwalHarian[$nomorHari][] = $item;

                    if (! isset($hariAktif[$nomorHari])) {
                        $hariAktif[$nomorHari] = mb_strtoupper($label);
                    }

                    $h = $nomorHari;
                    if (isset($daftarHari[$h])) {
                        $slotDitemukan = null;
                        foreach ($daftarSlot as $s => $info) {
                            if ($info['mulai'] === $mulai) {
                                $slotDitemukan = $s;
                                break;
                            }
                        }

                        if ($slotDitemukan === null) {
                            foreach ($daftarSlot as $s => $info) {
                                if ($matriks[$h][$s] === null) {
                                    $slotDitemukan = $s;
                                    break;
                                }
                            }
                        }

                        if ($slotDitemukan !== null) {
                            $matriks[$h][$slotDitemukan] = $item;
                        }
                    }
                }
            }
        }

        ksort($hariAktif);

        return view('siswa.jadwal', compact(
            'jadwal',
            'jadwalHarian',
            'hariAktif',
            'kelas',
            'semester',
            'daftarHari',
            'daftarSlot',
            'matriks'
        ));
    }

    public function absensiSiswa()
    {
        $siswa = $this->siswaSesi();
        $rekap = ['hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0];
        $riwayat = [];
        $persentaseKehadiran = null;

        if ($siswa) {
            if (DB::getDriverName() === 'pgsql') {
                $ringkasan = DB::table('vw_rekap_absensi_siswa')
                    ->where('id_siswa', $siswa->id_siswa)
                    ->selectRaw('COALESCE(SUM(hadir), 0) AS hadir, COALESCE(SUM(terlambat), 0) AS terlambat, COALESCE(SUM(sakit), 0) AS sakit, COALESCE(SUM(izin), 0) AS izin, COALESCE(SUM(alpa), 0) AS alpha')
                    ->first();

                $rekap = [
                    'hadir' => (int) $ringkasan->hadir,
                    'terlambat' => (int) $ringkasan->terlambat,
                    'izin' => (int) $ringkasan->izin,
                    'sakit' => (int) $ringkasan->sakit,
                    'alpha' => (int) $ringkasan->alpha,
                ];

                $persentaseKehadiran = (float) DB::selectOne(
                    'SELECT public.fn_persen_kehadiran(?) AS persentase',
                    [$siswa->id_siswa]
                )->persentase;
            }

            $rows = DB::table('detail_absensi as da')
                ->join('sesi_absensi as sa', 'sa.id_sesi', '=', 'da.id_sesi')
                ->join('status_kehadiran as sh', 'sh.id_status_hadir', '=', 'da.id_status_hadir')
                ->leftJoin('jadwal_pelajaran as j', 'j.id_jadwal', '=', 'sa.id_jadwal')
                ->leftJoin('mata_pelajaran as m', 'm.id_mata_pelajaran', '=', 'j.id_mata_pelajaran')
                ->leftJoin('guru as g', 'g.id_guru', '=', 'j.id_guru')
                ->where('da.id_siswa', $siswa->id_siswa)
                ->orderByDesc('sa.tanggal')
                ->orderByDesc('sa.id_sesi')
                ->limit(200)
                ->get(['sa.tanggal', 'sh.kode', 'sh.nama_status', 'da.keterangan', 'm.nama_mapel', 'g.nama_guru']);

            foreach ($rows as $r) {
                $kode = $this->kodeKehadiran($r->kode);

                if (DB::getDriverName() !== 'pgsql' && isset($rekap[$kode])) {
                    $rekap[$kode]++;
                }

                $riwayat[] = [
                    'tanggal' => Carbon::parse($r->tanggal)->locale('id')->translatedFormat('d M Y'),
                    'status' => $r->nama_status,
                    'kode' => $kode,
                    'keterangan' => $r->keterangan ?: '-',
                    'mapel' => $r->nama_mapel ?? '-',
                    'guru' => $r->nama_guru ?? '-',
                ];
            }
        }

        return view('siswa.absensi', compact('rekap', 'riwayat', 'persentaseKehadiran'));
    }

    public function raporSiswa(Request $request, RaporLifecycleService $raporLifecycle): View
    {
        $siswa = $this->siswaSesi();
        abort_unless($siswa, 404);

        $filters = $request->validate([
            'semester' => ['nullable', 'integer', 'min:1'],
            'periode' => ['nullable', 'integer', 'min:1'],
        ]);

        $semesters = DB::table('keanggotaan_kelas as kk')
            ->join('semester as sm', 'sm.id_semester', '=', 'kk.id_semester')
            ->where('kk.id_siswa', $siswa->id_siswa)
            ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 'sm.id_tahun_ajaran')
            ->select([
                'sm.id_semester',
                'sm.nama_semester',
                'sm.tanggal_mulai',
                'ta.nama_tahun_ajaran',
            ])
            ->distinct()
            ->orderByDesc('sm.tanggal_mulai')
            ->get();

        if ($semesters->isEmpty()) {
            return view('siswa.rapor', [
                'semesters' => $semesters,
                'selectedSemester' => null,
                'periods' => collect(),
                'selectedPeriod' => null,
                'content' => null,
            ]);
        }

        if (isset($filters['semester'])) {
            $semesterId = (int) $filters['semester'];
        } else {
            $latestReleasedSemesterId = DB::table('rapor as r')
                ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'r.id_keanggotaan')
                ->where('kk.id_siswa', $siswa->id_siswa)
                ->where('r.status', 'dirilis')
                ->orderByDesc('r.dirilis_pada')
                ->orderByDesc('r.id_rapor')
                ->value('r.id_semester');
            $semesterId = (int) ($latestReleasedSemesterId ?? $semesters->first()->id_semester);
        }
        $selectedSemester = $semesters->first(
            static fn ($semester): bool => (int) $semester->id_semester === $semesterId
        );
        abort_unless($selectedSemester, 404);

        $periods = DB::table('periode_penilaian as pp')
            ->join('semester as sm', 'sm.id_semester', '=', 'pp.id_semester')
            ->join('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 'sm.id_tahun_ajaran')
            ->where('pp.id_semester', $semesterId)
            ->orderBy('pp.urutan')
            ->get([
                'pp.id_periode_penilaian',
                'pp.urutan',
                'pp.label',
                'pp.judul_rapor',
                'pp.templat',
                'pp.tanggal_rapor',
                'sm.nama_semester',
                'ta.nama_tahun_ajaran',
            ]);

        $releasedReports = DB::table('rapor as r')
            ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'r.id_keanggotaan')
            ->where('kk.id_siswa', $siswa->id_siswa)
            ->where('r.id_semester', $semesterId)
            ->where('r.status', 'dirilis')
            ->orderByDesc('r.dirilis_pada')
            ->orderByDesc('r.id_rapor')
            ->get(['r.id_rapor', 'r.id_periode_penilaian'])
            ->unique('id_periode_penilaian')
            ->keyBy('id_periode_penilaian');

        $periods = $periods->map(function ($period) use ($releasedReports): object {
            $report = $releasedReports->get($period->id_periode_penilaian);

            return (object) array_merge((array) $period, [
                'id_rapor' => $report ? (int) $report->id_rapor : null,
            ]);
        });

        $selectedPeriod = null;
        if (isset($filters['periode'])) {
            $periodId = (int) $filters['periode'];
            $selectedPeriod = $periods->first(
                static fn ($period): bool => (int) $period->id_periode_penilaian === $periodId
            );
            abort_unless($selectedPeriod && $selectedPeriod->id_rapor, 404);
        } else {
            $latestReleasedReport = $releasedReports->first();
            $selectedPeriod = $latestReleasedReport
                ? $periods->first(
                    static fn ($period): bool => (int) $period->id_periode_penilaian
                        === (int) $latestReleasedReport->id_periode_penilaian
                )
                : null;
        }

        $content = $selectedPeriod
            ? ($selectedPeriod->templat === 'lengkap'
                ? $raporLifecycle->presentationContent($selectedPeriod->id_rapor)
                : $raporLifecycle->content($selectedPeriod->id_rapor))
            : null;

        return view('siswa.rapor', compact(
            'semesters',
            'selectedSemester',
            'periods',
            'selectedPeriod',
            'content'
        ));
    }
}
