<?php

namespace App\Http\Controllers\Tu;

use App\Http\Controllers\Controller;
use App\Models\Siswa;
use App\Services\KelasMassalService;
use App\Support\AuditCatat;
use App\Support\KelasOperasional;
use App\Support\TahunAjaranStatus;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Pengelolaan kelas dan penugasan wali kelas oleh PKS Kurikulum.
 * Aturan database: satu wali per kelas per semester (UNIQUE id_kelas, id_semester).
 * Seorang guru boleh menjadi wali di beberapa kelas; halaman hanya memberi peringatan.
 */
class KelasController extends Controller
{
    public function index(Request $r)
    {
        $arsip = $r->boolean('arsip');
        $semesters = $this->daftarSemester($arsip);
        $sem = $this->pilihSemester($r, $semesters);
        $filters = $r->validate([
            'tingkat' => ['nullable', Rule::in(['X', 'XI', 'XII'])],
            'jurusan' => ['nullable', Rule::in(['MIA', 'IIS'])],
            'semua_kelas' => ['sometimes', 'boolean'],
        ]);
        $filterTingkat = $filters['tingkat'] ?? null;
        $filterJurusan = $filters['jurusan'] ?? null;
        $semuaKelas = $r->boolean('semua_kelas');
        $kelas = $sem ? $this->daftarKelas($sem, $filterTingkat, $filterJurusan, $semuaKelas) : collect();
        $guru = DB::table('guru as g')
            ->join('pengguna as p', 'p.id_pengguna', '=', 'g.id_pengguna')
            ->join('pengguna_role as pr', 'pr.id_pengguna', '=', 'p.id_pengguna')
            ->join('role as r', 'r.id_role', '=', 'pr.id_role')
            ->where('g.is_aktif', true)
            ->where('p.is_aktif', true)
            ->where('r.nama_role', 'wali_kelas')
            ->distinct()
            ->orderBy('g.nama_guru')
            ->get(['g.id_guru', 'g.nama_guru', 'r.nama_role']);
        $tahunQuery = DB::table('tahun_ajaran');
        TahunAjaranStatus::batasiQuery(
            $tahunQuery,
            'tahun_ajaran',
            $arsip ? TahunAjaranStatus::SELESAI : TahunAjaranStatus::BERJALAN,
        );
        $tahunAjaran = $tahunQuery
            ->orderByDesc('tanggal_mulai')
            ->get(['id_tahun_ajaran', 'nama_tahun_ajaran', 'is_aktif']);
        $tingkat = DB::table('tingkat')->orderBy('urutan')->get(['id_tingkat', 'nama_tingkat', 'urutan']);
        $jurusan = DB::table('jurusan')->where('is_aktif', true)->orderBy('kode_jurusan')->get(['id_jurusan', 'kode_jurusan', 'nama_jurusan']);

        return view('tu.kelas', compact(
            'semesters', 'sem', 'kelas', 'guru', 'tahunAjaran', 'tingkat', 'jurusan', 'filterTingkat', 'filterJurusan', 'arsip', 'semuaKelas'
        ));
    }

    public function tetapkan(Request $r)
    {
        // Form Manajemen Kelas memakai endpoint yang sama agar route lama tidak berubah.
        if ($r->input('aksi') === 'kelas') {
            return $this->simpan($r);
        }
        if ($r->input('aksi') === 'buat') {
            return $this->buatOtomatis($r, app(KelasMassalService::class));
        }
        $d = $r->validate([
            'id_kelas' => 'required|integer|exists:kelas,id_kelas',
            'id_guru' => 'required|integer|exists:guru,id_guru',
            'id_semester' => 'required|integer|exists:semester,id_semester',
        ]);

        $kelas = DB::table('kelas')->where('id_kelas', $d['id_kelas'])->first();
        $guru = $this->waliKelasAktif((int) $d['id_guru']);
        $sem = DB::table('semester')->where('id_semester', $d['id_semester'])->first();

        $galat = match (true) {
            ! $kelas->is_aktif => 'Kelas ini sudah nonaktif.',
            ! $guru => 'Pilih akun Guru atau Wali Kelas yang aktif.',
            $kelas->id_tahun_ajaran !== null && (int) $kelas->id_tahun_ajaran !== (int) $sem->id_tahun_ajaran => 'Kelas ini milik tahun ajaran lain, bukan tahun ajaran semester yang dipilih.',
            default => null,
        };
        if ($galat) {
            return back()->withInput()->withErrors(['id_kelas' => $galat]);
        }

        try {
            $pesan = DB::transaction(function () use ($d, $kelas, $guru) {
                $ada = DB::table('penugasan_wali_kelas')
                    ->where('id_kelas', $d['id_kelas'])->where('id_semester', $d['id_semester'])
                    ->lockForUpdate()->first();

                if ($ada && (int) $ada->id_guru === (int) $d['id_guru']) {
                    return 'Wali Kelas tersebut sudah menjadi wali kelas ini. Tidak ada perubahan.';
                }

                if ($ada) {
                    $lamaNama = DB::table('guru')->where('id_guru', $ada->id_guru)->value('nama_guru');
                    DB::table('penugasan_wali_kelas')->where('id_penugasan_wali_kelas', $ada->id_penugasan_wali_kelas)
                        ->update(['id_guru' => $d['id_guru'], 'ditugaskan_pada' => now()]);
                    AuditCatat::tulis('penugasan_wali_kelas', 'UPDATE', $ada->id_penugasan_wali_kelas,
                        ['kelas' => $kelas->nama_kelas, 'wali' => $lamaNama],
                        ['kelas' => $kelas->nama_kelas, 'wali' => $guru->nama_guru]);

                    return "Wali kelas {$kelas->nama_kelas} diganti menjadi {$guru->nama_guru}.";
                }

                $id = DB::table('penugasan_wali_kelas')->insertGetId([
                    'id_kelas' => $d['id_kelas'], 'id_guru' => $d['id_guru'],
                    'id_semester' => $d['id_semester'], 'ditugaskan_pada' => now(),
                ], 'id_penugasan_wali_kelas');
                AuditCatat::tulis('penugasan_wali_kelas', 'INSERT', $id, null,
                    ['kelas' => $kelas->nama_kelas, 'wali' => $guru->nama_guru, 'id_semester' => (int) $d['id_semester']]);

                return "{$guru->nama_guru} ditetapkan sebagai wali kelas {$kelas->nama_kelas}.";
            });
        } catch (UniqueConstraintViolationException $e) {
            return back()->withInput()->withErrors(['id_kelas' => 'Kelas ini baru saja diberi wali oleh pengguna lain. Muat ulang halaman.']);
        }

        return redirect()->route('akademik.kelas', [
            'semester' => $d['id_semester'],
            'arsip' => $r->boolean('arsip') ? 1 : null,
        ])->with('success', $pesan);
    }

    public function cabut(Request $r, int $id)
    {
        // Hapus kelas memakai endpoint yang sama agar route lama tidak berubah.
        if ($r->input('jenis') === 'kelas') {
            return $this->hapus($id);
        }

        $baris = DB::transaction(function () use ($id) {
            $penugasan = DB::table('penugasan_wali_kelas')
                ->where('id_penugasan_wali_kelas', $id)
                ->lockForUpdate()
                ->first(['id_semester', 'id_kelas', 'id_guru']);
            if (! $penugasan) {
                return null;
            }

            $namaKelas = DB::table('kelas')->where('id_kelas', $penugasan->id_kelas)->value('nama_kelas');
            $namaGuru = DB::table('guru')->where('id_guru', $penugasan->id_guru)->value('nama_guru');
            if ($namaKelas === null || $namaGuru === null) {
                return null;
            }

            DB::table('penugasan_wali_kelas')->where('id_penugasan_wali_kelas', $id)->delete();
            AuditCatat::tulis('penugasan_wali_kelas', 'DELETE', $id, ['kelas' => $namaKelas, 'wali' => $namaGuru], null);

            return (object) [
                'id_semester' => $penugasan->id_semester,
                'nama_kelas' => $namaKelas,
                'nama_guru' => $namaGuru,
            ];
        });
        abort_unless($baris, 404);

        return redirect()->route('akademik.kelas', [
            'semester' => $baris->id_semester,
            'arsip' => $r->boolean('arsip') ? 1 : null,
        ])
            ->with('success', "Wali kelas {$baris->nama_kelas} dicabut.");
    }

    /** Ubah kelas yang sudah ada. */
    public function simpan(Request $r)
    {
        $r->merge(['nama_kelas' => trim((string) $r->input('nama_kelas'))]);
        $nomorParalel = $r->input('nomor_paralel');
        if (is_numeric($nomorParalel) && $r->filled('id_tingkat') && $r->filled('id_jurusan')) {
            $namaTingkat = DB::table('tingkat')->where('id_tingkat', $r->input('id_tingkat'))->value('nama_tingkat');
            $kodeJurusan = DB::table('jurusan')->where('id_jurusan', $r->input('id_jurusan'))->value('kode_jurusan');

            if ($namaTingkat && $kodeJurusan) {
                $r->merge([
                    'nama_kelas' => strtoupper($namaTingkat).' '.strtoupper($kodeJurusan).' '.(int) $nomorParalel,
                ]);
            }
        }
        if ($r->has('nama_cetak')) {
            $r->merge(['nama_cetak' => trim((string) $r->input('nama_cetak')) ?: null]);
        }
        $id = $r->input('id_kelas') ? (int) $r->input('id_kelas') : null;

        $d = $r->validate([
            'id_kelas' => 'required|integer|exists:kelas,id_kelas',
            'nama_kelas' => [
                'required', 'string', 'max:80',
                Rule::unique('kelas', 'nama_kelas')
                    ->where(fn ($q) => $q->where('id_tahun_ajaran', $r->input('id_tahun_ajaran')))
                    ->ignore($id, 'id_kelas'),
            ],
            'id_tahun_ajaran' => 'required|integer|exists:tahun_ajaran,id_tahun_ajaran',
            'id_tingkat' => 'required|integer|exists:tingkat,id_tingkat',
            'id_jurusan' => 'required|integer|exists:jurusan,id_jurusan',
            'nomor_paralel' => [
                'nullable', 'integer', 'min:1', 'max:32767',
                Rule::unique('kelas', 'nomor_paralel')
                    ->where(fn ($q) => $q
                        ->where('id_tahun_ajaran', $r->input('id_tahun_ajaran'))
                        ->where('id_tingkat', $r->input('id_tingkat'))
                        ->where('id_jurusan', $r->input('id_jurusan')))
                    ->ignore($id, 'id_kelas'),
            ],
            'nama_cetak' => 'nullable|string|max:80',
            'kapasitas' => 'nullable|integer|min:1|max:100',
            'id_guru' => 'nullable|integer|exists:guru,id_guru',
            'id_semester' => 'nullable|integer|exists:semester,id_semester',
        ]);

        $tahun = TahunAjaranStatus::batasiQuery(
            DB::table('tahun_ajaran')->where('id_tahun_ajaran', $d['id_tahun_ajaran']),
            'tahun_ajaran',
            $r->boolean('arsip') ? TahunAjaranStatus::SELESAI : TahunAjaranStatus::BERJALAN,
        );
        if (! $tahun->exists()) {
            throw ValidationException::withMessages([
                'id_tahun_ajaran' => 'Pilih tahun ajaran berjalan atau arsip yang sedang ditampilkan.',
            ]);
        }

        $id = (int) $d['id_kelas'];
        $sem = $this->semesterUntukTahun((int) $d['id_tahun_ajaran'], (int) ($d['id_semester'] ?? 0));
        $nama = trim($d['nama_kelas']);
        $idGuru = ! empty($d['id_guru']) ? (int) $d['id_guru'] : null;

        if ($idGuru !== null && ! $this->waliKelasAktif($idGuru)) {
            return back()->withInput()->withErrors(['id_guru' => 'Pilih akun Guru atau Wali Kelas yang aktif.']);
        }

        try {
            $pesan = DB::transaction(function () use ($id, $d, $sem, $nama, $idGuru) {
                $kelas = DB::table('kelas')->where('id_kelas', $id)->lockForUpdate()->first();
                abort_unless($kelas, 404);

                $identitasBerubah = $kelas->nama_kelas !== $nama
                    || (int) $kelas->id_tahun_ajaran !== (int) $d['id_tahun_ajaran']
                    || (int) $kelas->id_tingkat !== (int) $d['id_tingkat']
                    || (int) $kelas->id_jurusan !== (int) $d['id_jurusan']
                    || (int) $kelas->nomor_paralel !== (int) ($d['nomor_paralel'] ?? 0);

                if ($identitasBerubah && DB::table('keanggotaan_kelas')->where('id_kelas', $id)->exists()) {
                    throw ValidationException::withMessages([
                        'nama_kelas' => 'Identitas kelas yang sudah memiliki siswa tidak dapat diubah. Pemindahan siswa hanya dilakukan melalui proses kenaikan kelas.',
                    ]);
                }

                $pindahTahun = (int) $kelas->id_tahun_ajaran !== (int) $d['id_tahun_ajaran'];
                $namaCetak = array_key_exists('nama_cetak', $d)
                    ? ($d['nama_cetak'] ?: $nama)
                    : ($kelas->nama_cetak ?: $nama);
                if ($kelas->nama_cetak === $kelas->nama_kelas && $namaCetak === $kelas->nama_cetak) {
                    $namaCetak = $nama;
                }

                DB::table('kelas')->where('id_kelas', $id)->update([
                    'nama_kelas' => $nama,
                    'nama_cetak' => $namaCetak,
                    'id_tahun_ajaran' => (int) $d['id_tahun_ajaran'],
                    'id_tingkat' => (int) $d['id_tingkat'],
                    'id_jurusan' => (int) $d['id_jurusan'],
                    'nomor_paralel' => isset($d['nomor_paralel']) ? (int) $d['nomor_paralel'] : null,
                    'kapasitas' => ! empty($d['kapasitas']) ? (int) $d['kapasitas'] : null,
                ]);

                if ($pindahTahun) {
                    DB::table('penugasan_wali_kelas')->where('id_kelas', $id)->delete();
                }

                AuditCatat::tulis('kelas', 'UPDATE', $id,
                    [
                        'nama_kelas' => $kelas->nama_kelas,
                        'id_tahun_ajaran' => $kelas->id_tahun_ajaran,
                        'id_tingkat' => $kelas->id_tingkat,
                        'id_jurusan' => $kelas->id_jurusan,
                        'nomor_paralel' => $kelas->nomor_paralel,
                        'nama_cetak' => $kelas->nama_cetak,
                        'kapasitas' => $kelas->kapasitas,
                    ],
                    [
                        'nama_kelas' => $nama,
                        'nama_cetak' => $namaCetak,
                        'id_tahun_ajaran' => (int) $d['id_tahun_ajaran'],
                        'id_tingkat' => (int) $d['id_tingkat'],
                        'id_jurusan' => (int) $d['id_jurusan'],
                        'nomor_paralel' => isset($d['nomor_paralel']) ? (int) $d['nomor_paralel'] : null,
                        'kapasitas' => ! empty($d['kapasitas']) ? (int) $d['kapasitas'] : null,
                    ]);

                if ($sem) {
                    $this->terapkanWali($id, $idGuru, (int) $sem->id_semester);
                }

                return "Kelas {$nama} berhasil diperbarui.";
            });
        } catch (UniqueConstraintViolationException $e) {
            return back()->withInput()->withErrors(['nama_kelas' => 'Nama kelas ini sudah dipakai pada tahun ajaran tersebut.']);
        } catch (QueryException $e) {
            report($e);

            return back()->withInput()->withErrors(['nama_kelas' => 'Kelas tidak dapat disimpan karena masih terhubung dengan data lain.']);
        }

        return redirect()
            ->route('akademik.kelas', array_filter([
                'semester' => $sem?->id_semester ?? ($d['id_semester'] ?? null),
                'arsip' => $r->boolean('arsip') ? 1 : null,
            ]))
            ->with('success', $pesan);
    }

    public function hapus(int $id)
    {
        $kelas = DB::table('kelas')->where('id_kelas', $id)->first();
        abort_unless($kelas, 404);

        $dipakai = DB::table('keanggotaan_kelas')->where('id_kelas', $id)->exists()
            || DB::table('jadwal_pelajaran')->where('id_kelas', $id)->exists();

        if ($dipakai) {
            return back()->with('error', "Kelas {$kelas->nama_kelas} tidak bisa dihapus karena sudah memiliki siswa atau jadwal. Nonaktifkan kelas ini bila sudah tidak dipakai.");
        }

        try {
            DB::transaction(function () use ($id, $kelas) {
                DB::table('penugasan_wali_kelas')->where('id_kelas', $id)->delete();
                DB::table('kelas')->where('id_kelas', $id)->delete();

                AuditCatat::tulis('kelas', 'DELETE', $id,
                    ['nama_kelas' => $kelas->nama_kelas, 'id_tahun_ajaran' => $kelas->id_tahun_ajaran], null);
            });
        } catch (QueryException $e) {
            return back()->with('error', "Kelas {$kelas->nama_kelas} tidak bisa dihapus karena masih terhubung dengan data lain.");
        }

        return back()->with('success', "Kelas {$kelas->nama_kelas} dihapus.");
    }

    /** Buat struktur kelas standar (X–XII, MIA & IIS, 1–20) pada tahun ajaran terpilih. */
    public function buatOtomatis(Request $r, KelasMassalService $service)
    {
        $d = $r->validate([
            'id_tahun_ajaran' => 'required|integer|exists:tahun_ajaran,id_tahun_ajaran',
            'id_semester' => 'nullable|integer|exists:semester,id_semester',
        ]);

        $hasil = $service->buat((int) $d['id_tahun_ajaran']);

        $pesan = "{$hasil['dibuat']} kelas berhasil dibuat";
        if ($hasil['dilewati'] > 0) {
            $pesan .= ", {$hasil['dilewati']} kelas dilewati karena sudah ada";
        }
        $pesan .= ". Total kelas standar: {$hasil['total']}.";

        return redirect()
            ->route('akademik.kelas', array_filter([
                'semester' => $d['id_semester'] ?? null,
                'arsip' => $r->boolean('arsip') ? 1 : null,
            ]))
            ->with('success', $pesan);
    }

    public function detail(Request $r, int $id)
    {
        [$kelas, $semesters, $sem, $wali, $siswa, $cari] = $this->dataDetail($r, $id);
        $arsip = $r->boolean('arsip');

        return view('tu.kelas-detail', compact('kelas', 'semesters', 'sem', 'wali', 'siswa', 'cari', 'arsip'));
    }

    /** Rekap data induk & periodik siswa per kelas untuk pemutakhiran Dapodik (PDF A4 landscape). */
    public function unduh(Request $r, int $id)
    {
        // Filter semester dikirim dari halaman detail. Kata kunci pencarian ikut diteruskan
        // lewat URL, tetapi rekap resmi tetap memuat seluruh siswa aktif di rombel tersebut.
        [$kelas, , $sem, $wali] = $this->dataDetail($r, $id, true);
        abort_unless($sem, 404);

        $siswa = $this->dataSiswaPdf((int) $kelas->id_kelas, (int) $sem->id_semester);
        $logo = $this->logoSekolahDataUri();

        $pdf = Pdf::loadView('tu.pdf.daftar-siswa-kelas', [
            'kelas' => $kelas,
            'sem' => $sem,
            'wali' => $wali,
            'siswa' => $siswa,
            'logo' => $logo,
            'sekolah' => config('sekolah'),
            'tanggalCetak' => now()->locale('id')->translatedFormat('d F Y'),
        ])->setPaper('A4', 'landscape');

        return $pdf->download($this->namaFilePdf($kelas, $sem));
    }

    /* ---------------- helper ---------------- */

    private function daftarSemester(bool $arsip = false)
    {
        $query = DB::table('semester as s')
            ->join('tahun_ajaran as t', 't.id_tahun_ajaran', '=', 's.id_tahun_ajaran')
            ->orderByDesc('t.tanggal_mulai')->orderByDesc('s.tanggal_mulai');
        TahunAjaranStatus::batasiQuery(
            $query,
            't',
            $arsip ? TahunAjaranStatus::SELESAI : TahunAjaranStatus::BERJALAN,
        );

        return $query->get(['s.id_semester', 's.nama_semester', 's.is_aktif', 't.id_tahun_ajaran', 't.nama_tahun_ajaran']);
    }

    /** Semester dari ?semester=, jika tidak ada pakai yang aktif, lalu yang terbaru. */
    private function pilihSemester(Request $r, $semesters)
    {
        $dipilih = (int) $r->input('semester', 0);

        return $semesters->firstWhere('id_semester', $dipilih)
            ?? $semesters->firstWhere('is_aktif', true)
            ?? $semesters->first();
    }

    private function daftarKelas($sem, ?string $filterTingkat = null, ?string $filterJurusan = null, bool $semuaKelas = false)
    {
        $query = DB::table('kelas as k')
            ->leftJoin('tingkat as t', 't.id_tingkat', '=', 'k.id_tingkat')
            ->leftJoin('jurusan as j', 'j.id_jurusan', '=', 'k.id_jurusan')
            ->leftJoin('tahun_ajaran as ta', 'ta.id_tahun_ajaran', '=', 'k.id_tahun_ajaran')
            ->leftJoin('penugasan_wali_kelas as pw', function ($j) use ($sem) {
                $j->on('pw.id_kelas', '=', 'k.id_kelas')->where('pw.id_semester', '=', $sem->id_semester);
            })
            ->leftJoin('guru as g', 'g.id_guru', '=', 'pw.id_guru')
            ->where('k.is_aktif', true)
            ->where(fn ($q) => $q->where('k.id_tahun_ajaran', $sem->id_tahun_ajaran)->orWhereNull('k.id_tahun_ajaran'))
            ->when($filterTingkat, fn ($q, $tingkat) => $q->where('t.nama_tingkat', $tingkat))
            ->when($filterJurusan, fn ($q, $jurusan) => $q->where('j.kode_jurusan', $jurusan));
        if (! $semuaKelas) {
            KelasOperasional::batasi($query, 'k');
        }

        return $query->selectRaw("k.id_kelas, k.nama_kelas, k.nama_cetak, k.nomor_paralel, k.kapasitas, k.id_tahun_ajaran, k.id_tingkat, k.id_jurusan,
                ta.nama_tahun_ajaran, t.nama_tingkat, t.urutan as urutan_tingkat, j.nama_jurusan, j.kode_jurusan,
                pw.id_penugasan_wali_kelas, g.id_guru, g.nama_guru, r.nama_role as role_wali,
                (select count(*) from keanggotaan_kelas kk where kk.id_kelas = k.id_kelas and kk.id_semester = ? and kk.status = 'aktif') as jumlah",
            [$sem->id_semester])
            ->leftJoin('pengguna as p', 'p.id_pengguna', '=', 'g.id_pengguna')
            ->leftJoin('role as r', 'r.id_role', '=', 'p.id_role')
            ->get()
            ->sortBy(function ($kelas) {
                $urutanJurusan = match ($kelas->kode_jurusan) {
                    'MIA' => 0,
                    'IIS' => 1,
                    default => 99,
                };

                return sprintf(
                    '%02d-%02d-%02d',
                    $kelas->urutan_tingkat ?? 99,
                    $urutanJurusan,
                    $kelas->nomor_paralel ?? (int) preg_replace('/^.*\s/', '', $kelas->nama_kelas)
                );
            })
            ->values();
    }

    /** Semester yang cocok untuk tahun ajaran terpilih (utamakan semester dari halaman, lalu yang aktif). */
    private function semesterUntukTahun(int $idTahunAjaran, int $idSemester = 0)
    {
        if ($idSemester > 0) {
            $sem = DB::table('semester')->where('id_semester', $idSemester)->first();
            if ($sem && (int) $sem->id_tahun_ajaran === $idTahunAjaran) {
                return $sem;
            }
        }

        return DB::table('semester')
            ->where('id_tahun_ajaran', $idTahunAjaran)
            ->orderByDesc('is_aktif')
            ->orderBy('tanggal_mulai')
            ->first();
    }

    /** Tetapkan / ganti / cabut wali kelas pada satu semester tanpa mengganggu data lain. */
    private function terapkanWali(int $idKelas, ?int $idGuru, int $idSemester): void
    {
        $ada = DB::table('penugasan_wali_kelas')
            ->where('id_kelas', $idKelas)->where('id_semester', $idSemester)
            ->lockForUpdate()->first();

        if ($idGuru === null) {
            if ($ada) {
                DB::table('penugasan_wali_kelas')
                    ->where('id_penugasan_wali_kelas', $ada->id_penugasan_wali_kelas)->delete();
            }

            return;
        }

        if ($ada) {
            if ((int) $ada->id_guru !== $idGuru) {
                DB::table('penugasan_wali_kelas')
                    ->where('id_penugasan_wali_kelas', $ada->id_penugasan_wali_kelas)
                    ->update(['id_guru' => $idGuru, 'ditugaskan_pada' => now()]);
            }

            return;
        }

        DB::table('penugasan_wali_kelas')->insert([
            'id_kelas' => $idKelas,
            'id_guru' => $idGuru,
            'id_semester' => $idSemester,
            'ditugaskan_pada' => now(),
        ]);
    }

    private function waliKelasAktif(int $idGuru): ?object
    {
        return DB::table('guru as g')
            ->join('pengguna as p', 'p.id_pengguna', '=', 'g.id_pengguna')
            ->join('pengguna_role as pr', 'pr.id_pengguna', '=', 'p.id_pengguna')
            ->join('role as r', 'r.id_role', '=', 'pr.id_role')
            ->where('g.id_guru', $idGuru)
            ->where('g.is_aktif', true)
            ->where('p.is_aktif', true)
            ->where('r.nama_role', 'wali_kelas')
            ->first(['g.id_guru', 'g.nama_guru']);
    }

    /** Data lengkap siswa aktif rombel, siap dicetak sebagai rekap Dapodik. */
    private function dataSiswaPdf(int $idKelas, int $idSemester): array
    {
        $idSiswa = DB::table('keanggotaan_kelas')
            ->where('id_kelas', $idKelas)
            ->where('id_semester', $idSemester)
            ->where('status', 'aktif')
            ->orderBy('id_keanggotaan')
            ->pluck('id_siswa')
            ->filter()
            ->all();

        if ($idSiswa === []) {
            return [];
        }

        $baris = Siswa::query()
            ->whereIn('id_siswa', $idSiswa)
            ->with([
                'agama',
                'alamatSiswa' => fn ($q) => $q->orderBy('id_alamat'),
                'orangTuaWali' => fn ($q) => $q
                    ->orderByRaw("case when lower(hubungan) = 'ayah' then 0 when lower(hubungan) = 'ibu' then 1 else 2 end")
                    ->orderBy('id_orang_tua_wali'),
                'pendaftaranPpdb' => fn ($q) => $q->orderByDesc('diajukan_pada')->orderByDesc('id_pendaftaran'),
            ])
            ->orderBy('nama_lengkap', 'asc')
            ->get();

        return $baris->map(function (Siswa $s, int $i) {
            $alamat = $s->alamatSiswa?->first();
            $orangTua = $s->orangTuaWali ?? collect();
            $cariHubungan = fn (string $hubungan) => $orangTua->first(
                fn ($o) => strtolower(trim((string) ($o?->hubungan ?? ''))) === $hubungan
            );
            $ayah = $cariHubungan('ayah');
            $ibu = $cariHubungan('ibu');
            $wali = $cariHubungan('wali');

            $bagianAlamat = array_values(array_filter([
                trim((string) ($alamat?->alamat ?? '')),
                trim((string) ($alamat?->kelurahan ?? '')),
                trim((string) ($alamat?->kecamatan ?? '')),
            ], fn ($bagian) => $bagian !== ''));
            $alamatRingkas = $bagianAlamat !== [] ? implode(', ', $bagianAlamat) : '-';

            $namaAyah = trim((string) ($ayah?->nama_lengkap ?? ''));
            $namaIbu = trim((string) ($ibu?->nama_lengkap ?? ''));
            $namaWali = trim((string) ($wali?->nama_lengkap ?? ''));
            if ($namaAyah !== '' || $namaIbu !== '') {
                $namaOrtu = ($namaAyah !== '' ? $namaAyah : '-')
                    .' / '.($namaIbu !== '' ? $namaIbu : '-');
            } else {
                $namaOrtu = $namaWali !== '' ? 'Wali: '.$namaWali : '-';
            }

            $hp = trim((string) ($s->no_telepon ?? ''));
            if ($hp === '') {
                $hp = trim((string) ($ayah?->no_telepon ?? ''))
                    ?: trim((string) ($ibu?->no_telepon ?? ''))
                    ?: trim((string) ($wali?->no_telepon ?? ''));
            }

            $tanggalLahir = '-';
            if ($s->tanggal_lahir !== null && $s->tanggal_lahir !== '') {
                try {
                    $tanggalLahir = Carbon::parse($s->tanggal_lahir)->format('d-m-Y');
                } catch (\Throwable) {
                    $tanggalLahir = '-';
                }
            }
            $tempatLahir = trim((string) ($s->tempat_lahir ?? ''));
            $ttl = $tempatLahir !== '' ? $tempatLahir.', '.$tanggalLahir : $tanggalLahir;

            $layakPip = $s->nisn
                ? strtoupper(trim((string) ($s->pendaftaranPpdb?->layak_pip ?? '')))
                : '';
            $statusPip = match ($layakPip) {
                'YA', 'Y', '1', 'TRUE' => 'Layak',
                'TIDAK', 'N', '0', 'FALSE' => 'Tidak',
                default => '-',
            };

            return [
                'no' => $i + 1,
                'nis' => trim((string) ($s->nis ?? '')) ?: '-',
                'nisn' => trim((string) ($s->nisn ?? '')) ?: '-',
                'nik' => trim((string) ($s->nik ?? '')) ?: '-',
                'nama' => trim((string) ($s->nama_lengkap ?? '')) ?: '-',
                'jenis_kelamin' => trim((string) ($s->jenis_kelamin ?? '')) ?: '-',
                'ttl' => $ttl !== '' ? $ttl : '-',
                'agama' => trim((string) ($s->agama?->nama_agama ?? '')) ?: '-',
                'alamat' => $alamatRingkas,
                'orang_tua' => $namaOrtu,
                'hp' => $hp !== '' ? $hp : '-',
                'pip' => $statusPip,
            ];
        })->all();
    }

    /** Logo sekolah sebagai data URI agar DomPDF merender tanpa bergantung pada URL/path. */
    private function logoSekolahDataUri(): ?string
    {
        $path = public_path((string) config('sekolah.logo', 'images/logo.png'));
        if (! is_file($path)) {
            return null;
        }

        $mime = mime_content_type($path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($path));
    }

    /** Nama file unduhan: Data-Siswa-X-MIA-1-Ganjil-2026-2027.pdf. */
    private function namaFilePdf(object $kelas, object $sem): string
    {
        $slug = fn ($nilai) => trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', (string) $nilai), '-');
        $bagian = array_filter([
            'Data-Siswa',
            $slug($kelas->nama_kelas ?? ''),
            $slug($sem->nama_semester ?? ''),
            $slug($sem->nama_tahun_ajaran ?? ''),
        ], fn ($nilai) => $nilai !== '');

        return implode('-', $bagian).'.pdf';
    }

    private function dataDetail(Request $r, int $id, bool $semuaSiswa = false): array
    {
        $kelas = DB::table('kelas as k')
            ->leftJoin('tingkat as t', 't.id_tingkat', '=', 'k.id_tingkat')
            ->leftJoin('jurusan as j', 'j.id_jurusan', '=', 'k.id_jurusan')
            ->where('k.id_kelas', $id)
            ->first(['k.id_kelas', 'k.nama_kelas', 'k.kapasitas', 'k.id_tahun_ajaran',
                't.nama_tingkat', 'j.nama_jurusan', 'j.kode_jurusan']);
        abort_unless($kelas, 404);

        $semesters = $this->daftarSemester($r->boolean('arsip'));
        $sem = $this->pilihSemester($r, $semesters);
        $cari = $semuaSiswa ? '' : trim((string) $r->query('cari', ''));
        $like = '%'.addcslashes($cari, '%_\\').'%';

        $wali = $sem ? DB::table('penugasan_wali_kelas as pw')->join('guru as g', 'g.id_guru', '=', 'pw.id_guru')
            ->where('pw.id_kelas', $id)->where('pw.id_semester', $sem->id_semester)->value('g.nama_guru') : null;

        $siswa = $sem ? DB::table('keanggotaan_kelas as kk')->join('siswa as s', 's.id_siswa', '=', 'kk.id_siswa')
            ->where('kk.id_kelas', $id)->where('kk.id_semester', $sem->id_semester)->where('kk.status', 'aktif')
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w->where('s.nama_lengkap', 'ilike', $like)->orWhere('s.nisn', 'ilike', $like)->orWhere('s.nis', 'ilike', $like)))
            ->orderBy('s.nama_lengkap')
            ->get(['s.nama_lengkap', 's.nis', 's.nisn']) : collect();

        return [$kelas, $semesters, $sem, $wali, $siswa, $cari];
    }
}
