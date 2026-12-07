<?php

namespace App\Http\Controllers\Tu;

use App\Http\Controllers\Concerns\PageControllerSupport;
use App\Http\Controllers\Controller;
use App\Models\Siswa;
use App\Services\BerkasPreviewService;
use App\Services\KenaikanKelasService;
use App\Services\PengumumanService;
use App\Services\PpdbService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class PageController extends Controller
{
    use PageControllerSupport;

    // ---- TU ----
    public function tuDashboard(Request $request, PengumumanService $pengumuman)
    {
        $statistikPpdb = DB::getDriverName() === 'pgsql'
            ? DB::table('vw_statistik_ppdb')->pluck('jumlah', 'status_pendaftaran')
            : collect();

        $statistik = [
            'menunggu' => DB::getDriverName() === 'pgsql'
                ? (int) $statistikPpdb->get('menunggu', 0)
                : DB::table('pendaftaran_ppdb')->where('status_pendaftaran', 'menunggu')->count(),
            'perlu_perbaikan' => DB::getDriverName() === 'pgsql'
                ? (int) $statistikPpdb->get('perlu_perbaikan', 0)
                : DB::table('pendaftaran_ppdb')->where('status_pendaftaran', 'perlu_perbaikan')->count(),
            'disahkan' => DB::getDriverName() === 'pgsql'
                ? (int) $statistikPpdb->get('diterima', 0)
                : DB::table('pendaftaran_ppdb')->where('status_pendaftaran', 'diterima')->count('id_pendaftaran'),
            'pengajuan' => DB::table('pengajuan_perubahan')
                ->where('status_pengajuan', 'menunggu')
                ->count('id_pengajuan'),
        ];

        $periode = $this->periodeAktifSekarang();
        $filterKelas = $this->rekapKelengkapanKelas($request, $periode, 'kelas_tu_page', 'kelas-tu');

        return view('tu.dashboard', [
            'antrean' => $this->daftarAntrean(5),
            'kelas' => $filterKelas['kelas'],
            'filterKelas' => $filterKelas,
            'statistik' => $statistik,
            'periode' => $periode,
            'pengumumanAktif' => DB::getDriverName() === 'pgsql'
                ? $pengumuman->aktifUntuk((int) session('id_pengguna'), 'tu')
                : collect(),
        ]);
    }

    public function verifikasi(int $id, PpdbService $ppdb, BerkasPreviewService $berkas)
    {
        $pendaftaran = DB::table('pendaftaran_ppdb')->where('id_pendaftaran', $id)->first();

        if (! $pendaftaran) {
            abort(404);
        }

        $row = [
            'id' => $pendaftaran->id_pendaftaran,
            'nama' => $pendaftaran->nama_calon_siswa,
            'nisn' => $pendaftaran->nisn ?? '-',
            'jenis' => 'PPDB baru',
            'tgl' => Carbon::parse($pendaftaran->diajukan_pada)->locale('id')->translatedFormat('d M Y'),
            'status' => $this->statusTampilan($pendaftaran->status_pendaftaran),
        ];

        $daftarBerkas = [];

        if ($pendaftaran) {
            $daftarBerkas = DB::table('dokumen_siswa')
                ->where('id_pendaftaran', $pendaftaran->id_pendaftaran)
                ->orderBy('diunggah_pada')
                ->get(['id_dokumen', 'jenis_dokumen', 'nama_file_asli', 'path_file', 'status_verifikasi', 'diunggah_pada'])
                ->map(function ($d) use ($berkas) {
                    $url = route('tu.dokumen.preview', ['idDokumen' => $d->id_dokumen]);

                    return [
                        'id' => $d->id_dokumen,
                        'jenis' => $d->jenis_dokumen,
                        'nama' => $d->nama_file_asli ?: basename((string) $d->path_file),
                        'url' => $url,
                        'unduhUrl' => $url.'?download=1',
                        'tipe' => $berkas->tipe((string) $d->path_file),
                        'status' => $d->status_verifikasi,
                        'tgl' => Carbon::parse($d->diunggah_pada)->locale('id')->translatedFormat('d M Y'),
                    ];
                })
                ->all();
        }

        $alasan = DB::table('ref_alasan_pengembalian')
            ->orderBy('nama_alasan')
            ->pluck('nama_alasan')
            ->all();

        return view('tu.verifikasi', [
            'row' => $row,
            'berkas' => $daftarBerkas,
            'alasan' => $alasan,
            'detail' => $ppdb->dataPendaftaran((int) $pendaftaran->id_pendaftaran),
            'agamaOptions' => $ppdb->agamaOptions(),
        ]);
    }

    public function antrean(Request $request)
    {
        $cari = $request->query('cari', '');
        $cari = is_string($cari) ? trim($cari) : '';

        $status = $request->query('status', 'semua');
        $status = is_string($status) && in_array($status, ['semua', 'menunggu', 'disetujui', 'dikembalikan', 'disahkan'], true)
            ? $status
            : 'semua';

        $antrean = $this->queryAntrean($cari, $status)
            ->paginate(10)
            ->withQueryString()
            ->through(fn ($r) => $this->barisAntrean($r));

        return view('tu.antrean', [
            'antrean' => $antrean,
            'cari' => $cari,
            'status' => $status,
            'hitung' => $this->hitungAntrean($cari),
        ]);
    }

    public function kelulusan()
    {
        return view('tu.kelulusan', ['pendaftar' => []]);
    }

    public function dokumenSiswa(int $id)
    {
        $activeStateAvailable = Schema::hasColumn('dokumen_siswa', 'is_aktif');

        // Nama diambil dari database bila tersedia; kalau tidak, halaman tetap tampil dengan data contoh.
        try {
            $nama = DB::table('siswa')->where('id_siswa', $id)->value('nama_lengkap');
        } catch (\Throwable $e) {
            $nama = null;
        }

        $dokumen = DB::table('dokumen_siswa')
            ->where('id_siswa', $id)
            ->orderByDesc('diunggah_pada')
            ->get()
            ->map(function ($d) use ($activeStateAvailable) {
                $path = $d->path_file;
                $ext = strtoupper(pathinfo($path, PATHINFO_EXTENSION) ?: '-');
                $ukuran = '-';

                try {
                    $disk = null;
                    foreach (['private', 'public'] as $candidate) {
                        if ($path && Storage::disk($candidate)->exists($path)) {
                            $disk = $candidate;
                            break;
                        }
                    }

                    if ($disk) {
                        $ukuran = number_format(Storage::disk($disk)->size($path) / 1024, 0).' KB';
                    }
                } catch (\Throwable $e) {
                    $ukuran = '-';
                }

                $catatan = (string) ($d->catatan ?? '');
                $fisik = str_contains($catatan, 'fisik sudah diterima');
                $nomor = trim(str_replace('· fisik sudah diterima', '', $catatan));
                $nomor = trim($nomor, " \t\n\r\0\x0B·");

                return [
                    'id_dokumen' => $d->id_dokumen,
                    'jenis' => $d->jenis_dokumen,
                    'is_aktif' => $activeStateAvailable
                        ? (bool) $d->is_aktif
                        : $d->status_verifikasi !== 'ditolak',
                    'nama' => $d->nama_file_asli ?: basename((string) $path),
                    'nomor' => $nomor !== '' ? $nomor : '-',
                    'format' => $ext,
                    'tipe' => strtolower(pathinfo((string) $path, PATHINFO_EXTENSION)) === 'pdf' ? 'pdf' : 'gambar',
                    'ukuran' => $ukuran,
                    'fisik' => $fisik,
                    'tgl' => Carbon::parse($d->diunggah_pada)->locale('id')->translatedFormat('d M Y'),
                ];
            })
            ->all();

        $jenis = DB::table('jenis_dokumen')
            ->whereNotIn('nama_dokumen', PpdbService::CHECKLIST_TIDAK_DIPERIKSA)
            ->orderBy('nama_dokumen')
            ->pluck('nama_dokumen')
            ->all();

        return view('tu.siswa-dokumen', [
            'id' => $id,
            'nama' => $nama,
            'dokumen' => $dokumen,
            'jenis' => $jenis,
            'activeStateAvailable' => $activeStateAvailable,
        ]);
    }

    public function dokumenPreview(
        Request $request,
        int $idDokumen,
        BerkasPreviewService $berkas
    ): Response {
        $dokumen = DB::table('dokumen_siswa')->where('id_dokumen', $idDokumen)->first();

        abort_unless($dokumen, 404);

        $nama = $berkas->namaAman(
            $dokumen->nama_file_asli ?: basename((string) $dokumen->path_file)
        );

        if (empty($dokumen->path_file)) {
            return $berkas->tidakTersedia($nama);
        }

        return $berkas->response($request, (string) $dokumen->path_file, $nama);
    }

    public function resetSandi()
    {
        return view('tu.reset-sandi', ['pengguna' => []]);
    }

    public function dataSiswa()
    {
        $daftar = DB::table('siswa as s')
            ->leftJoin(
                'status_siswa as st',
                's.id_status_siswa',
                '=',
                'st.id_status_siswa'
            )
            ->leftJoin(
                'keanggotaan_kelas as kk',
                's.id_siswa',
                '=',
                'kk.id_siswa'
            )
            ->leftJoin(
                'kelas as k',
                'kk.id_kelas',
                '=',
                'k.id_kelas'
            )
            ->select(
                's.id_siswa as id',
                's.nama_lengkap as nama',
                's.nisn',
                'k.nama_kelas as kelas',
                'st.nama_status as status'
            )
            ->orderBy('s.nama_lengkap')
            ->get()
            ->map(function ($siswa) {
                return [
                    'id' => $siswa->id,
                    'nama' => $siswa->nama,
                    'nisn' => $siswa->nisn ?? '-',
                    'kelas' => $siswa->kelas ?? '-',
                    'status' => $siswa->status ?? '-',
                ];
            });

        return view('tu.siswa', [
            'daftar' => $daftar,
        ]);
    }

    public function detailSiswa(int $id)
    {
        $siswa = DB::table('siswa as s')
            ->leftJoin('status_siswa as st', 's.id_status_siswa', '=', 'st.id_status_siswa')
            ->leftJoin('keanggotaan_kelas as kk', 's.id_siswa', '=', 'kk.id_siswa')
            ->leftJoin('kelas as k', 'kk.id_kelas', '=', 'k.id_kelas')
            ->leftJoin('pengguna as p', 's.id_pengguna', '=', 'p.id_pengguna')
            ->where('s.id_siswa', $id)
            ->select(
                's.id_siswa as id',
                's.nis',
                's.nisn',
                's.nik',
                's.nama_lengkap as nama',
                's.jenis_kelamin',
                's.tempat_lahir',
                's.tanggal_lahir',
                's.email',
                's.no_telepon',
                's.tanggal_masuk',
                'st.nama_status as status',
                'k.nama_kelas as kelas',
                'p.username'
            )
            ->first();

        abort_if(! $siswa, 404);

        $row = [
            'id' => $siswa->id,
            'nama' => $siswa->nama,
            'nisn' => $siswa->nisn ?? '-',
            'kelas' => $siswa->kelas ?? '-',
            'status' => $siswa->status ?? '-',
        ];

        $s = [
            'nik' => $siswa->nik ?? '-',
            'no_kk' => '-',
            'jenis_kelamin' => $siswa->jenis_kelamin ?? '-',
            'tempat_lahir' => $siswa->tempat_lahir ?? '-',
            'tanggal_lahir' => $siswa->tanggal_lahir ?? '-',
            'agama' => '-',
            'no_hp' => $siswa->no_telepon ?? '-',
            'sekolah_asal' => '-',
            'alamat' => '-',
            'ayah' => '-',
            'ibu' => '-',
        ];

        return view('tu.siswa-detail', [
            'row' => $row,
            's' => $s,
            'dokumen' => [],
        ]);
    }

    public function periode()
    {
        $periode = DB::table('periode_update as p')
            ->leftJoin('tahun_ajaran as t', 't.id_tahun_ajaran', '=', 'p.id_tahun_ajaran')
            ->orderByDesc('p.tanggal_mulai')
            ->select('p.id_periode_update', 'p.tanggal_mulai', 'p.tanggal_selesai', 'p.status', 't.nama_tahun_ajaran', 'p.nama_periode')
            ->when(
                DB::getDriverName() === 'pgsql',
                fn ($query) => $query->addSelect(DB::raw('public.fn_persen_konfirmasi_periode(p.id_periode_update) AS persentase_konfirmasi'))
            )
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id_periode_update,
                'tahun' => $p->nama_tahun_ajaran ?? $p->nama_periode,
                'buka' => Carbon::parse($p->tanggal_mulai)->locale('id')->translatedFormat('d M Y'),
                'tutup' => Carbon::parse($p->tanggal_selesai)->locale('id')->translatedFormat('d M Y'),
                'status' => $p->status === 'aktif' ? 'Dibuka' : 'Ditutup',
                'persentase_konfirmasi' => isset($p->persentase_konfirmasi) ? (float) $p->persentase_konfirmasi : null,
            ])
            ->all();

        return view('tu.periode', [
            'periode' => $periode,
            'tahunAjaran' => $this->daftarTahunAjaran(),
        ]);
    }

    public function kelas()
    {
        return view('tu.kelas', ['kelas' => []]);
    }

    public function kelasDetail(int $id)
    {
        abort(404);
    }

    public function kenaikan(Request $request, KenaikanKelasService $kenaikan)
    {
        $filter = $request->validate([
            'tingkat' => ['nullable', 'in:X,XI,XII'],
            'program' => ['nullable', 'in:MIA,IIS'],
        ]);
        $tahunAjaran = $kenaikan->tahunAjaran();
        $idTahunAsal = (int) $request->query('tahun_ajaran', 0);

        if (! $tahunAjaran->firstWhere('id_tahun_ajaran', $idTahunAsal)) {
            $idTahunAsal = (int) ($kenaikan->tahunAjaranAktifId() ?? 0);
        }

        $rencana = $idTahunAsal > 0 ? $kenaikan->pratinjau($idTahunAsal) : null;
        if ($rencana) {
            $rencana['baris'] = array_values(array_filter($rencana['baris'], fn (array $baris) => (! ($filter['tingkat'] ?? null) || $baris['kelas_asal']['tingkat'] === $filter['tingkat'])
                && (! ($filter['program'] ?? null) || $baris['kelas_asal']['kode_jurusan'] === $filter['program'])
            ));
            $rencana['jumlah_siswa'] = array_sum(array_map(fn (array $baris) => count($baris['siswa']), $rencana['baris']));
            $rencana['jumlah_siswa_dipindah'] = array_sum(array_map(
                fn (array $baris) => $baris['tingkat_akhir'] ? 0 : count($baris['siswa']),
                $rencana['baris']
            ));
            $rencana['jumlah_siswa_lulus'] = array_sum(array_map(
                fn (array $baris) => $baris['tingkat_akhir'] ? count($baris['siswa']) : 0,
                $rencana['baris']
            ));
            $kelasAkanDibuat = [];
            foreach ($rencana['baris'] as $baris) {
                if (count($baris['siswa']) > 0
                    && ! $baris['tingkat_akhir']
                    && $baris['kelas_tujuan']
                    && ! $baris['kelas_tujuan']['ada']) {
                    $kelasAkanDibuat[implode(':', [
                        $baris['kelas_tujuan']['id_tingkat'],
                        $baris['kelas_tujuan']['id_jurusan'],
                        $baris['kelas_tujuan']['nomor_paralel'],
                    ])] = true;
                }
            }
            $rencana['jumlah_kelas_akan_dibuat'] = count($kelasAkanDibuat);
        }

        return view('tu.kenaikan', [
            'tahunAjaran' => $tahunAjaran,
            'idTahunAsal' => $idTahunAsal,
            'rencana' => $rencana,
            'tingkatTerpilih' => $filter['tingkat'] ?? '',
            'programTerpilih' => $filter['program'] ?? '',
        ]);
    }

    // ---- DATA MASTER (TU) ----
    public function referensi(string $tab = 'agama')
    {
        abort(404);
    }

    public function checklistRef()
    {
        return view('admin.checklist', ['checklist' => [], 'alasan' => []]);
    }

    public function aturan()
    {
        return view('admin.aturan-field', ['field' => []]);
    }

    // ---- AKADEMIK (TU) ----
    public function konfigurasi(string $tab = 'tahun-ajaran')
    {
        abort(404);
    }

    // ---- MUTASI SISWA ----
    public function mutasiTu()
    {
        return $this->halamanMutasi('tu');
    }
}
