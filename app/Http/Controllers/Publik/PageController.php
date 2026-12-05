<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Concerns\PageControllerSupport;
use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use App\Models\Pengguna;
use App\Models\Role;
use App\Models\Siswa;
use App\Services\PengaturanService;
use App\Services\PpdbService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PageController extends Controller
{
    use PageControllerSupport;

    /** Arahkan ke beranda sesuai role. */
    public function beranda()
    {
        return match (session('role')) {
            'siswa' => redirect()->route('siswa.dashboard'),
            'wali_kelas' => redirect()->route('guru.kelas'),
            'tu' => redirect()->route('tu.dashboard'),
            'kepsek' => redirect()->route('kepsek.dashboard'),
            default => redirect()->route('login'),
        };
    }

    /** Daftar notifikasi milik pengguna yang sedang login. */
    public function notifikasi()
    {
        $idPengguna = session('id_pengguna');

        abort_unless($idPengguna, 404);

        $daftar = Notifikasi::where('id_pengguna', $idPengguna)
            ->orderByDesc('dibuat_pada')
            ->orderByDesc('id_notifikasi')
            ->paginate(15);

        $belumDibaca = Notifikasi::where('id_pengguna', $idPengguna)
            ->where('dibaca', false)
            ->count();

        return view('notifikasi', [
            'daftar' => $daftar,
            'belumDibaca' => $belumDibaca,
        ]);
    }

    /** Beranda publik (hero slider + statistik singkat). */
    public function home()
    {
        $slides = [
            [
                'awal' => 'Gerbang PPDB',
                'miring' => '& Layanan Data Siswa',
                'akhir' => '',
                'deskripsi' => 'Portal informasi resmi sekolah: pendaftaran peserta didik baru, cek status seleksi, dan layanan informasi akademik resmi SMA Methodist 2 Medan.',
                'gambar' => $this->gambarPublik('images/sekolah.jpeg'),
                'tombol' => [
                    ['label' => 'Daftar PPDB', 'url' => route('ppdb')],
                    ['label' => 'Cek status pendaftaran', 'url' => route('ppdb.status')],
                ],
            ],
            [
                'awal' => 'Penerimaan Peserta Didik',
                'miring' => 'Baru',
                'akhir' => ' sedang dibuka',
                'deskripsi' => 'Isi formulir secara online, unggah berkas, lalu pantau hasil verifikasi dari Tata Usaha kapan saja.',
                'gambar' => $this->gambarPublik('images/sekolah.jpeg'),
                'tombol' => [
                    ['label' => 'Mulai mendaftar', 'url' => route('ppdb')],
                    ['label' => 'Masuk ke SIAKAD', 'url' => route('login')],
                ],
            ],
        ];

        $statistik = array_values(array_filter([
            ['ikon' => 'gedung', 'nilai' => '',           'label' => 'Gedung 3 Lantai'],
            ['ikon' => 'buku',   'nilai' => '',           'label' => 'Kurikulum Merdeka'],
            ['ikon' => 'piala',  'nilai' => '',           'label' => 'Prestasi Tinggi'],
            ($n = $this->jumlahSiswaAktif()) > 0
                ? ['ikon' => 'siswa', 'nilai' => number_format($n, 0, ',', '.'), 'label' => 'Siswa Aktif']
                : null,
        ]));

        return view('home', [
            'slides' => $slides,
            'statistik' => $statistik,
            'akreditasi' => config('sekolah.akreditasi'),
            'npsn' => config('sekolah.npsn'),
        ]);
    }

    // public halaman login
    public function masuk(): View
    {
        return view('auth.login');
    }

    // ---- PUBLIK (calon siswa) ----
    public function ppdb(Request $request, PpdbService $ppdb)
    {
        $hasil = $ppdb->form($request->query('draf'));
        $form = $this->gabungOldPpdb($hasil['data'], $request);
        $kelasTujuan = $ppdb->kelasTujuan();

        if ($hasil['perbaikan'] && filled($hasil['data']['kelas_tujuan'] ?? null)) {
            $form['kelas_tujuan'] = $hasil['data']['kelas_tujuan'];
            $kelasTujuan[] = $hasil['data']['kelas_tujuan'];
            $kelasTujuan = array_values(array_unique($kelasTujuan));
        }

        return view('siswa.ppdb', [
            'form' => $form,
            'token_draf' => $hasil['token'],
            'berkas' => $hasil['berkas'],
            'modePerbaikan' => $hasil['perbaikan'],
            'kelasTujuan' => $kelasTujuan,
            'agamaOptions' => $ppdb->agamaOptions(),
            'maksBerkasMb' => (int) (app(PengaturanService::class)->nilai('ukuran_berkas_mb') ?: 2),
        ]);
    }

    public function status(Request $request)
    {
        $langkah = [];
        $hasil = null;
        $berkas = collect();
        $bolehPerbaiki = false;

        if ($request->filled('cek_nisn') || $request->filled('cek_kode')) {
            $query = DB::table('pendaftaran_ppdb');

            if ($request->filled('cek_kode')) {
                $query->where('nomor_pendaftaran', trim((string) $request->query('cek_kode')));
            }

            if ($request->filled('cek_nisn')) {
                $query->where('nisn', trim((string) $request->query('cek_nisn')));
            }

            $baris = $query->orderByDesc('diajukan_pada')->first();

            if ($baris) {
                $hasil = $baris;
                $bolehPerbaiki = $request->filled('cek_nisn')
                    && $request->filled('cek_kode')
                    && trim((string) $request->query('cek_nisn')) === (string) $baris->nisn
                    && trim((string) $request->query('cek_kode')) === (string) $baris->nomor_pendaftaran
                    && ! empty($baris->token_draf)
                    && in_array($baris->status_pendaftaran, ['perlu_perbaikan', 'ditolak'], true);
                $berkas = DB::table('dokumen_siswa')
                    ->where('id_pendaftaran', $baris->id_pendaftaran)
                    ->orderBy('id_dokumen')
                    ->get();
                $langkah = $this->langkahStatusPendaftaran($baris);
                $request->flash();
            } else {
                session()->now('error', 'Pendaftaran tidak ditemukan. Periksa kembali NISN dan kode pendaftaran.');
            }
        }

        return view('siswa.status', [
            'langkah' => $langkah,
            'hasil' => $hasil,
            'berkas' => $berkas,
            'bolehPerbaiki' => $bolehPerbaiki,
        ]);
    }

    // ---- SEMUA ROLE ----
    public function sandi()
    {
        return view('akun.sandi');
    }
}
