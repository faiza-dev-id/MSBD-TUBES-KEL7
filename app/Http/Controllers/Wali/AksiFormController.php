<?php

namespace App\Http\Controllers\Wali;

use App\Http\Controllers\Concerns\AksiFormControllerSupport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Wali\DecideDataChangeRequest;
use App\Http\Requests\Wali\FinalizeReportsRequest;
use App\Http\Requests\Wali\SaveAttendanceRequest;
use App\Http\Requests\Wali\SaveGuardianNoteRequest;
use App\Http\Requests\Wali\SaveReportRequest;
use App\Models\Guru;
use App\Services\PengajuanPerubahanService;
use App\Services\RaporService;
use App\Support\MapelNonAkademik;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AksiFormController extends Controller
{
    use AksiFormControllerSupport;

    /* ================= GURU ================= */

    public function catatanSimpan(SaveGuardianNoteRequest $request, PengajuanPerubahanService $pengajuanService)
    {
        $data = $request->validated();

        $idGuru = Guru::where('id_pengguna', session('id_pengguna'))->value('id_guru');

        if (! $idGuru) {
            return $this->gagal('Akunmu belum terhubung ke data wali kelas. Hubungi Tata Usaha.');
        }

        if (! $pengajuanService->waliKelasMenanganiSiswa((int) session('id_pengguna'), (int) $data['id_siswa'])) {
            return $this->gagal('Siswa yang dipilih bukan siswa di kelas yang kamu walikan pada semester aktif.', 'id_siswa');
        }

        $tahun = $this->tahunAjaranAktif();

        if (! $tahun) {
            return $this->gagal('Belum ada tahun ajaran. Tambahkan dulu di Konfigurasi Akademik.');
        }

        DB::transaction(function () use ($data, $idGuru, $tahun) {
            $idPenggunaSiswa = DB::table('siswa')
                ->where('id_siswa', $data['id_siswa'])
                ->value('id_pengguna');

            if (! $idPenggunaSiswa) {
                throw ValidationException::withMessages([
                    'id_siswa' => 'Akun siswa belum terhubung, sehingga notifikasi catatan tidak dapat dikirim. Hubungi Tata Usaha.',
                ]);
            }

            DB::table('catatan_wali_kelas')->insert([
                'id_siswa' => $data['id_siswa'],
                'id_guru' => $idGuru,
                'id_tahun_ajaran' => $tahun->id_tahun_ajaran,
                'isi_catatan' => $data['isi_catatan'],
                'tgl_dibuat' => now('Asia/Jakarta'),
            ]);

            DB::table('notifikasi')->insert([
                'id_pengguna' => $idPenggunaSiswa,
                'judul' => 'Catatan dari Wali Kelas',
                'pesan' => 'Wali kelas memberikan catatan: '.$data['isi_catatan'],
                'dibaca' => false,
                'dibuat_pada' => now('Asia/Jakarta'),
            ]);
        });

        return redirect()
            ->route('guru.catatan')
            ->with('success', 'Catatan wali kelas berhasil disimpan.');
    }

    public function absensiSimpan(SaveAttendanceRequest $request)
    {
        $data = $request->validated();

        $idGuru = Guru::where('id_pengguna', session('id_pengguna'))->value('id_guru');

        if (! $idGuru) {
            return $this->gagal('Akunmu belum terhubung ke data wali kelas. Hubungi Tata Usaha.');
        }

        $semester = $this->semesterAktif();

        if (! $semester) {
            return $this->gagal('Belum ada semester. Tambahkan dulu di Konfigurasi Akademik.');
        }

        $menjadiWali = DB::table('penugasan_wali_kelas')
            ->where('id_guru', $idGuru)
            ->where('id_kelas', $data['id_kelas'])
            ->where('id_semester', $semester->id_semester)
            ->exists();

        if (! $menjadiWali) {
            return $this->gagal('Kamu bukan wali kelas ini pada semester aktif.');
        }

        $anggota = DB::table('keanggotaan_kelas')
            ->where('id_kelas', $data['id_kelas'])
            ->where('id_semester', $semester->id_semester)
            ->where('status', 'aktif')
            ->pluck('id_siswa')
            ->all();

        if (! $anggota) {
            return $this->gagal('Belum ada siswa aktif di kelas ini.');
        }

        $statusIds = $this->statusKehadiranIds();

        DB::transaction(function () use ($data, $semester, $anggota, $statusIds, $idGuru) {
            $sesi = DB::table('sesi_absensi')
                ->where('id_kelas', $data['id_kelas'])
                ->where('id_semester', $semester->id_semester)
                ->where('tanggal', $data['tanggal'])
                ->lockForUpdate()
                ->first(['id_sesi']);

            if (! $sesi) {
                DB::table('sesi_absensi')->insertOrIgnore([
                    'id_jadwal' => null,
                    'id_kelas' => $data['id_kelas'],
                    'id_semester' => $semester->id_semester,
                    'id_guru_pencatat' => $idGuru,
                    'tanggal' => $data['tanggal'],
                    'topik_materi' => 'Presensi harian wali kelas',
                    'status_sesi' => 'dibuka',
                ]);

                $sesi = DB::table('sesi_absensi')
                    ->where('id_kelas', $data['id_kelas'])
                    ->where('id_semester', $semester->id_semester)
                    ->where('tanggal', $data['tanggal'])
                    ->lockForUpdate()
                    ->first(['id_sesi']);
            }

            if (! $sesi) {
                throw new \RuntimeException('Sesi absensi harian tidak dapat dibuat atau ditemukan.');
            }

            $idSesi = $sesi->id_sesi;

            foreach ($anggota as $idSiswa) {
                $kode = $data['status'][$idSiswa] ?? 'H';

                if (! isset($statusIds[$kode])) {
                    continue;
                }

                $keterangan = trim((string) ($data['keterangan'][$idSiswa] ?? ''));

                DB::table('detail_absensi')->updateOrInsert(
                    ['id_sesi' => $idSesi, 'id_siswa' => $idSiswa],
                    [
                        'id_status_hadir' => $statusIds[$kode],
                        'keterangan' => $keterangan !== '' ? $keterangan : null,
                        'waktu_dicatat' => now(),
                    ]
                );
            }
        });

        return redirect()
            ->route('guru.absensi', [
                'kelas' => $data['id_kelas'],
                'tanggal' => $data['tanggal'],
            ])
            ->with('success', 'Presensi kelas berhasil disimpan.');
    }

    public function raporSimpan(SaveReportRequest $request)
    {
        $nilaiInput = $request->input('nilai');
        $nilaiMassal = is_array($nilaiInput)
            && collect($nilaiInput)->contains(fn ($baris) => is_array($baris));

        if ($nilaiMassal || $request->has('nilai_mentah') || $request->has('catatan_siswa') || $request->has('status_siswa')) {
            return $this->raporSimpanBulk($request);
        }

        $data = $request->validated();

        $idGuru = Guru::where('id_pengguna', session('id_pengguna'))->value('id_guru');

        if (! $idGuru) {
            return $this->gagal('Akunmu belum terhubung ke data wali kelas. Hubungi Tata Usaha.');
        }

        $semester = $this->semesterAktif();

        if (! $semester) {
            return $this->gagal('Belum ada semester. Tambahkan dulu di Konfigurasi Akademik.');
        }

        $menjadiWali = DB::table('penugasan_wali_kelas')
            ->where('id_guru', $idGuru)
            ->where('id_kelas', $data['id_kelas'])
            ->where('id_semester', $semester->id_semester)
            ->exists();

        if (! $menjadiWali) {
            return $this->gagal('Kamu bukan wali kelas ini pada semester aktif.');
        }

        $anggota = DB::table('keanggotaan_kelas')
            ->where('id_kelas', $data['id_kelas'])
            ->where('id_semester', $semester->id_semester)
            ->where('id_siswa', $data['id_siswa'])
            ->first();

        if (! $anggota) {
            return $this->gagal('Siswa ini tidak terdaftar di kelas tersebut pada semester aktif.');
        }

        $semuaNilai = $data['nilai'] ?? [];
        $terisi = [];

        foreach ($semuaNilai as $idMapel => $nilai) {
            if ($nilai === null || $nilai === '') {
                continue;
            }

            $terisi[(int) $idMapel] = (float) $nilai;
        }

        if (! $terisi) {
            return $this->gagal('Isi minimal satu nilai mata pelajaran.');
        }

        $idKegiatan = MapelNonAkademik::ids();
        $mapelValid = DB::table('mata_pelajaran')
            ->whereNotIn('id_mata_pelajaran', $idKegiatan)
            ->pluck('id_mata_pelajaran')
            ->map(fn ($id) => (int) $id)
            ->all();

        $terisi = array_filter($terisi, fn ($id) => in_array($id, $mapelValid, true), ARRAY_FILTER_USE_KEY);

        if (! $terisi) {
            return $this->gagal('Mata pelajaran yang dipilih tidak ditemukan.');
        }

        $rataRata = round(array_sum($terisi) / count($terisi), 2);

        $rekapRows = DB::table('detail_absensi as da')
            ->join('sesi_absensi as sa', 'sa.id_sesi', '=', 'da.id_sesi')
            ->join('status_kehadiran as sh', 'sh.id_status_hadir', '=', 'da.id_status_hadir')
            ->where('da.id_siswa', $data['id_siswa'])
            ->where('sa.id_kelas', $data['id_kelas'])
            ->where('sa.id_semester', $semester->id_semester)
            ->select('sh.kode', DB::raw('COUNT(*) AS jumlah'))
            ->groupBy('sh.kode')
            ->pluck('jumlah', 'kode')
            ->all();

        $rekap = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0];

        foreach ($rekapRows as $kode => $jumlah) {
            $kode = $this->kodeKehadiran($kode);

            if (isset($rekap[$kode])) {
                $rekap[$kode] += (int) $jumlah;
            }
        }

        $mapelForm = array_values(array_filter(
            array_map('intval', array_keys($semuaNilai)),
            fn ($id) => ! in_array($id, $idKegiatan, true)
        ));
        $raporService = app(RaporService::class);

        DB::transaction(function () use ($data, $semester, $anggota, $terisi, $rataRata, $rekap, $mapelForm, $raporService) {
            $rapor = DB::table('rapor')
                ->where('id_anggota', $anggota->id_keanggotaan)
                ->where('id_semester', $semester->id_semester)
                ->lockForUpdate()
                ->first(['id_rapor', 'status_rapor']);

            if ($rapor?->status_rapor === 'final') {
                throw ValidationException::withMessages([
                    'rapor' => 'Nilai tidak dapat diubah setelah rapor dikunci.',
                ]);
            }

            $isi = [
                'id_penyusun' => session('id_pengguna'),
                'rata_rata' => $rataRata,
                'jumlah_sakit' => $rekap['sakit'],
                'jumlah_izin' => $rekap['izin'],
                'jumlah_alpa' => $rekap['alpha'],
                'catatan_wali' => $data['catatan_wali'] ?? null,
                'status_rapor' => $data['status_rapor'] ?? 'draft',
            ];

            if ($rapor) {
                DB::table('rapor')->where('id_rapor', $rapor->id_rapor)->update($isi);
                $idRapor = $rapor->id_rapor;
            } else {
                $idRapor = DB::table('rapor')->insertGetId($isi + [
                    'id_anggota' => $anggota->id_keanggotaan,
                    'id_semester' => $semester->id_semester,
                    'tgl_dibuat' => now(),
                ], 'id_rapor');
            }

            foreach ($terisi as $idMapel => $nilai) {
                $idPredikat = DB::table('skala_predikat')
                    ->where('nilai_min', '<=', $nilai)
                    ->where('nilai_maks', '>=', $nilai)
                    ->orderByDesc('nilai_min')
                    ->value('id_predikat');

                $raporService->simpanDetailRapor(
                    (int) $idRapor,
                    (int) $idMapel,
                    $idPredikat !== null ? (int) $idPredikat : null,
                    (float) $nilai
                );
            }

            $kosong = array_diff($mapelForm, array_keys($terisi));

            if ($kosong) {
                DB::table('detail_rapor')
                    ->where('id_rapor', $idRapor)
                    ->whereIn('id_mapel', $kosong)
                    ->delete();
            }
        });

        return redirect()
            ->route('guru.rapor', ['kelas' => $data['id_kelas'], 'siswa' => $data['id_siswa']])
            ->with('success', 'Rapor siswa berhasil disimpan.');
    }

    public function raporFinalisasi(FinalizeReportsRequest $request)
    {
        $data = $request->validated();

        $daftarIdRapor = collect(is_array($data['id_rapor']) ? $data['id_rapor'] : [$data['id_rapor']])
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        if (! $daftarIdRapor) {
            return $this->gagal('Pilih rapor yang akan dikunci.');
        }

        $idGuru = Guru::where('id_pengguna', session('id_pengguna'))->value('id_guru');

        if (! $idGuru) {
            return $this->gagal('Akunmu belum terhubung ke data wali kelas. Hubungi Tata Usaha.');
        }

        $terkunci = 0;
        $raporService = app(RaporService::class);
        $idKegiatan = MapelNonAkademik::ids();

        DB::transaction(function () use ($daftarIdRapor, $idGuru, $raporService, $idKegiatan, &$terkunci) {
            foreach ($daftarIdRapor as $idRapor) {
                $rapor = DB::table('rapor as r')
                    ->join('keanggotaan_kelas as kk', 'kk.id_keanggotaan', '=', 'r.id_anggota')
                    ->where('r.id_rapor', $idRapor)
                    ->lock('FOR UPDATE OF r')
                    ->first([
                        'r.id_rapor',
                        'r.id_semester',
                        'r.status_rapor',
                        'kk.id_kelas',
                    ]);

                abort_unless($rapor, 404);
                abort_unless(
                    DB::table('penugasan_wali_kelas')
                        ->where('id_guru', $idGuru)
                        ->where('id_kelas', $rapor->id_kelas)
                        ->where('id_semester', $rapor->id_semester)
                        ->exists(),
                    403
                );

                if ($rapor->status_rapor === 'final') {
                    continue;
                }

                if ($idKegiatan) {
                    DB::table('detail_rapor')
                        ->where('id_rapor', $rapor->id_rapor)
                        ->whereIn('id_mapel', $idKegiatan)
                        ->delete();

                    DB::table('rapor')
                        ->where('id_rapor', $rapor->id_rapor)
                        ->update(['rata_rata' => $raporService->rataRataRapor((int) $rapor->id_rapor)]);
                }

                if (! DB::table('detail_rapor')->where('id_rapor', $rapor->id_rapor)->exists()) {
                    continue;
                }

                DB::statement(
                    'CALL public.sp_finalisasi_rapor(?, ?)',
                    [$rapor->id_rapor, 'final']
                );

                $terkunci++;
            }
        });

        $redirectParams = array_filter([
            'mapel' => $request->integer('id_mapel') ?: null,
        ]);

        return redirect()
            ->route('guru.rapor', $redirectParams)
            ->with('success', $terkunci > 0
                ? "{$terkunci} rapor berhasil dikunci."
                : 'Tidak ada rapor yang perlu dikunci.');
    }

    public function persetujuanSimpan(DecideDataChangeRequest $request, PengajuanPerubahanService $pengajuanService)
    {
        $data = $request->validated();

        $status = $data['keputusan'] === 'setujui' ? 'disetujui' : 'ditolak';

        $idPengajuan = (int) $data['id_pengajuan'];

        try {
            DB::transaction(function () use ($idPengajuan, $status, $data, $pengajuanService) {
                // Kunci baris agar dua petugas tidak memproses pengajuan yang sama.
                $pengajuan = DB::table('pengajuan_perubahan')
                    ->where('id_pengajuan', $idPengajuan)
                    ->lockForUpdate()
                    ->first(['id_pengajuan', 'id_siswa', 'status_pengajuan']);

                if (! $pengajuan) {
                    throw ValidationException::withMessages([
                        'id_pengajuan' => 'Pengajuan tidak ditemukan.',
                    ]);
                }

                if ($pengajuan->status_pengajuan !== 'menunggu') {
                    throw ValidationException::withMessages([
                        'id_pengajuan' => 'Pengajuan ini sudah diproses sebelumnya dan tidak dapat diproses ulang.',
                    ]);
                }

                abort_unless(
                    $pengajuanService->waliKelasMenanganiSiswa(
                        (int) session('id_pengguna'),
                        (int) $pengajuan->id_siswa
                    ),
                    404
                );

                if ($status === 'disetujui') {
                    // sp_setujui_pengajuan membaca nama kolom, bukan label tampilan.
                    $this->samakanNamaFieldPengajuan($idPengajuan);
                }

                // Penerapan perubahan disetujui memakai stored procedure agar
                // semua jenis field pada ref_field_data ikut diproses.
                $pengajuanService->putuskan(
                    $idPengajuan,
                    (int) session('id_pengguna'),
                    $status,
                    $data['catatan'] ?? null
                );
            }, 3);
        } catch (QueryException $e) {
            report($e);

            // Tampilkan pesan RAISE EXCEPTION dari stored procedure agar wali kelas tahu penyebabnya.
            $baris = explode("\n", trim((string) ($e->errorInfo[2] ?? '')));
            $pesanDb = trim($baris[0] ?? '');
            $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
            $pesan = match ($sqlState) {
                'P0001' => $pesanDb !== '' ? $pesanDb : 'Pengajuan tidak dapat diproses.',
                '23505' => 'Nilai tertentu pada perubahan sudah digunakan dan harus berbeda.',
                default => 'Pengajuan tidak dapat diproses karena terjadi kendala sistem. Silakan coba kembali atau hubungi Tata Usaha.',
            };

            return $this->gagal($pesan, 'id_pengajuan');
        }

        try {
            $idPenggunaTujuan = DB::table('pengajuan_perubahan as pp')
                ->join('siswa as s', 's.id_siswa', '=', 'pp.id_siswa')
                ->where('pp.id_pengajuan', $idPengajuan)
                ->value('s.id_pengguna');

            if ($idPenggunaTujuan) {
                $catatanNotif = trim((string) ($data['catatan'] ?? ''));
                [$judulNotif, $pesanNotif] = match ($status) {
                    'disetujui' => [
                        'Pengajuan perubahan data disetujui',
                        'Pengajuan perubahan data kamu telah disetujui dan data diperbarui.'.($catatanNotif !== '' ? ' Catatan: '.$catatanNotif : ''),
                    ],
                    default => [
                        'Pengajuan perubahan data ditolak',
                        'Pengajuan perubahan data kamu ditolak.'.($catatanNotif !== '' ? ' Catatan: '.$catatanNotif : ''),
                    ],
                };

                $sudahAda = DB::table('notifikasi')
                    ->where('id_pengguna', $idPenggunaTujuan)
                    ->where('judul', $judulNotif)
                    ->where('pesan', $pesanNotif)
                    ->exists();

                if (! $sudahAda) {
                    DB::table('notifikasi')->insert([
                        'id_pengguna' => $idPenggunaTujuan,
                        'judul' => $judulNotif,
                        'pesan' => $pesanNotif,
                        'dibaca' => false,
                        'dibuat_pada' => now('Asia/Jakarta'),
                    ]);
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        $pesan = match ($status) {
            'disetujui' => 'Pengajuan disetujui dan data siswa diperbarui.',
            'ditolak' => 'Pengajuan ditolak.',
        };

        return redirect()
            ->route('guru.pengajuan')
            ->with('success', $pesan);
    }
}
