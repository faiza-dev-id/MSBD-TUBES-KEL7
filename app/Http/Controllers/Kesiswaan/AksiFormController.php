<?php

namespace App\Http\Controllers\Kesiswaan;

use App\Http\Controllers\Concerns\AksiFormControllerSupport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Kesiswaan\DecideStudentTransferRequest;
use App\Http\Requests\Kesiswaan\VerifyPpdbApplicationRequest;
use App\Services\BerkasPreviewService;
use App\Services\PengaturanService;
use App\Services\PpdbService;
use App\Support\AuditCatat;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AksiFormController extends Controller
{
    use AksiFormControllerSupport;

    /* ================= TATA USAHA ================= */

    public function mutasiSimpan(Request $request, PengaturanService $pengaturan)
    {
        if (! session('id_pengguna')) {
            return $this->gagal('Sesi masuk tidak dikenali. Silakan masuk ulang.');
        }

        $data = $this->validasiDataMutasi($request, $pengaturan);
        $pathLampiran = $this->simpanLampiranMutasi($request);

        try {
            DB::transaction(function () use ($data, $pathLampiran, $request) {
                $idPengguna = (int) session('id_pengguna');
                $pindahMasuk = $data['jenis'] === 'pindah_masuk';
                $siswa = $pindahMasuk ? null : $this->siswaAktifUntukMutasi((int) $data['id_siswa']);
                $status = $pindahMasuk ? 'disetujui' : 'menunggu';
                $waktuKeputusan = $pindahMasuk ? now() : null;

                $idMutasi = DB::table('mutasi_siswa')->insertGetId([
                    'id_siswa' => $siswa?->id_siswa,
                    'id_pengaju' => $idPengguna,
                    'id_penyetuju' => $pindahMasuk ? $idPengguna : null,
                    'id_sekolah_tujuan' => null,
                    'nama_sekolah_tujuan' => $data['jenis'] === 'pindah_keluar'
                        ? ($data['sekolah_tujuan'] ?? null)
                        : null,
                    'id_sekolah_asal' => $data['id_sekolah_asal'] ?? null,
                    'id_kelas_tujuan' => $data['id_kelas_tujuan'] ?? null,
                    'nisn_baru' => $data['nisn_baru'] ?? null,
                    'nama_siswa_baru' => $data['nama_siswa_baru'] ?? null,
                    'jenis_kelamin_baru' => $data['jenis_kelamin_baru'] ?? null,
                    'tempat_lahir_baru' => $data['tempat_lahir_baru'] ?? null,
                    'tanggal_lahir_baru' => $data['tanggal_lahir_baru'] ?? null,
                    'email_baru' => $data['email_baru'] ?? null,
                    'no_telepon_baru' => $data['no_telepon_baru'] ?? null,
                    'tanggal_efektif' => $data['tanggal_efektif'],
                    'path_lampiran' => $pathLampiran,
                    'nama_lampiran' => $request->file('lampiran')?->getClientOriginalName(),
                    'jenis' => $data['jenis'],
                    'alasan' => $data['alasan'],
                    'status' => $status,
                    'tgl_pengajuan' => now(),
                    'tgl_keputusan' => $waktuKeputusan,
                ], 'id_mutasi');

                if ($pindahMasuk) {
                    $idSiswa = $this->daftarkanSiswaMutasiMasuk($data);
                    DB::table('mutasi_siswa')->where('id_mutasi', $idMutasi)->update([
                        'id_siswa' => $idSiswa,
                    ]);
                    $siswa = DB::table('siswa')->where('id_siswa', $idSiswa)->first();
                }

                AuditCatat::tulis('mutasi_siswa', 'INSERT', $idMutasi, null, [
                    'id_siswa' => $siswa?->id_siswa,
                    'nama_siswa' => $siswa?->nama_lengkap ?? $data['nama_siswa_baru'],
                    'nisn' => $siswa?->nisn ?? $data['nisn_baru'],
                    'jenis' => $data['jenis'],
                    'sekolah_tujuan' => $data['sekolah_tujuan'] ?? null,
                    'status' => $status,
                    'id_pengaju' => $idPengguna,
                    'id_penyetuju' => $pindahMasuk ? $idPengguna : null,
                    'tanggal_efektif' => $data['tanggal_efektif'],
                ]);

                if (! $pindahMasuk) {
                    $this->notifikasiPeran(
                        'pks_kesiswaan',
                        'Pengajuan mutasi siswa',
                        session('nama', 'Tata Usaha').' mengajukan '.$this->labelJenisMutasi($data['jenis'])
                            .' untuk '.$siswa->nama_lengkap.' dan menunggu rekomendasi.'
                    );
                }
            });
        } catch (\Throwable $exception) {
            if ($pathLampiran) {
                Storage::disk('private')->delete($pathLampiran);
            }

            throw $exception;
        }

        return redirect()
            ->route($this->ruteMutasi())
            ->with('success', $data['jenis'] === 'pindah_masuk'
                ? 'Siswa pindahan berhasil didaftarkan dan langsung aktif di kelas tujuan.'
                : 'Pengajuan mutasi berhasil dikirim untuk rekomendasi PKS 2.');
    }

    public function mutasiRekomendasi(Request $request, int $id)
    {
        abort_unless(session('role_aktif', session('role')) === 'pks_kesiswaan', 403);

        $data = $request->validate([
            'keputusan' => ['required', 'in:rekomendasikan,tolak'],
            'catatan_rekomendasi' => ['nullable', 'string', 'max:2000'],
        ]);
        if ($data['keputusan'] === 'tolak' && trim((string) ($data['catatan_rekomendasi'] ?? '')) === '') {
            throw ValidationException::withMessages([
                'catatan_rekomendasi' => 'Catatan wajib diisi jika rekomendasi ditolak.',
            ]);
        }

        DB::transaction(function () use ($data, $id): void {
            $mutasi = DB::table('mutasi_siswa')
                ->where('id_mutasi', $id)
                ->lockForUpdate()
                ->first();

            if (
                ! $mutasi
                || $mutasi->status !== 'menunggu'
                || $mutasi->status_rekomendasi !== 'menunggu'
                || ! in_array($mutasi->jenis, [
                    'pindah_keluar',
                    'mengundurkan_diri',
                    'dikeluarkan',
                    'putus_sekolah',
                    'meninggal_dunia',
                ], true)
            ) {
                throw ValidationException::withMessages([
                    'keputusan' => 'Pengajuan ini tidak lagi menunggu rekomendasi PKS 2.',
                ]);
            }

            $direkomendasikan = $data['keputusan'] === 'rekomendasikan';
            $statusRekomendasi = $direkomendasikan ? 'direkomendasikan' : 'ditolak';
            $perubahan = [
                'id_perekomendasi' => session('id_pengguna'),
                'status_rekomendasi' => $statusRekomendasi,
                'catatan_rekomendasi' => $data['catatan_rekomendasi'] ?? null,
                'direkomendasikan_pada' => now(),
            ];
            if (! $direkomendasikan) {
                $perubahan['status'] = 'ditolak';
                $perubahan['tgl_keputusan'] = now();
            }

            DB::table('mutasi_siswa')
                ->where('id_mutasi', $id)
                ->update($perubahan);

            AuditCatat::tulis('mutasi_siswa', 'UPDATE', $id, [
                'status_rekomendasi' => 'menunggu',
                'status' => $mutasi->status,
            ], [
                ...$perubahan,
                'status' => $perubahan['status'] ?? $mutasi->status,
            ]);

            $namaSiswa = DB::table('siswa')
                ->where('id_siswa', $mutasi->id_siswa)
                ->value('nama_lengkap') ?? 'siswa';
            $pesan = $direkomendasikan
                ? 'PKS 2 merekomendasikan pengajuan mutasi '.$namaSiswa.' untuk diputuskan Kepala Sekolah.'
                : 'PKS 2 menolak rekomendasi mutasi '.$namaSiswa.'.';
            $this->notifikasiPengguna((int) $mutasi->id_pengaju, 'Rekomendasi mutasi siswa', $pesan);

            if ($direkomendasikan) {
                $this->notifikasiPeran('kepsek', 'Mutasi menunggu keputusan', $pesan);
            }
        });

        return redirect()
            ->route('kesiswaan.mutasi')
            ->with('success', $data['keputusan'] === 'rekomendasikan'
                ? 'Rekomendasi mutasi dikirim kepada Kepala Sekolah.'
                : 'Pengajuan mutasi ditolak pada tahap rekomendasi.');
    }

    public function mutasiPutuskan(DecideStudentTransferRequest $request, int $id)
    {
        $data = $request->validated();

        if (session('role') !== 'kepsek') {
            abort(403);
        }

        try {
            $jenisMutasi = null;
            $status = DB::transaction(function () use ($data, $id, &$jenisMutasi) {
                $mutasi = DB::table('mutasi_siswa')
                    ->where('id_mutasi', $id)
                    ->lockForUpdate()
                    ->first([
                        'id_mutasi',
                        'id_siswa',
                        'id_pengaju',
                        'jenis',
                        'status',
                        'status_rekomendasi',
                        'tanggal_efektif',
                    ]);

                if (! $mutasi) {
                    throw ValidationException::withMessages(['keputusan' => 'Pengajuan mutasi tidak ditemukan.']);
                }
                if ($mutasi->status !== 'menunggu') {
                    throw ValidationException::withMessages(['keputusan' => 'Pengajuan mutasi ini sudah diputuskan.']);
                }
                if ($mutasi->status_rekomendasi !== 'direkomendasikan') {
                    throw ValidationException::withMessages([
                        'keputusan' => 'Pengajuan mutasi harus direkomendasikan PKS 2 sebelum diputuskan.',
                    ]);
                }
                $jenisMutasi = $mutasi->jenis;
                if (! in_array($mutasi->jenis, ['pindah_keluar', 'mengundurkan_diri', 'dikeluarkan', 'putus_sekolah', 'meninggal_dunia'], true)) {
                    abort(403);
                }

                $status = $data['keputusan'] === 'setujui' ? 'disetujui' : 'ditolak';
                $mutasiUpdate = [
                    'status' => $status,
                    'id_penyetuju' => session('id_pengguna'),
                    'tgl_keputusan' => now(),
                    'catatan_keputusan' => $data['catatan_keputusan'] ?? null,
                ];

                DB::table('mutasi_siswa')->where('id_mutasi', $id)->update($mutasiUpdate);

                $siswa = DB::table('siswa')
                    ->where('id_siswa', $mutasi->id_siswa)
                    ->lockForUpdate()
                    ->first(['id_siswa', 'nama_lengkap']);
                if (! $siswa) {
                    throw ValidationException::withMessages(['keputusan' => 'Data siswa yang dimutasi tidak ditemukan.']);
                }

                if ($status === 'disetujui') {
                    $kodeStatus = $mutasi->jenis === 'pindah_keluar' ? 'mutasi' : $mutasi->jenis;
                    $idStatus = DB::table('status_siswa')->where('kode_status', $kodeStatus)->value('id_status_siswa');
                    if (! $idStatus) {
                        throw ValidationException::withMessages([
                            'keputusan' => 'Status siswa '.$kodeStatus.' belum tersedia. Jalankan migrasi mutasi terlebih dahulu.',
                        ]);
                    }

                    DB::table('siswa')->where('id_siswa', $mutasi->id_siswa)->update([
                        'id_status_siswa' => $idStatus,
                        'diubah_pada' => now(),
                    ]);
                    DB::table('keanggotaan_kelas')
                        ->where('id_siswa', $mutasi->id_siswa)
                        ->where('status', 'aktif')
                        ->update([
                            'status' => $this->statusKeanggotaanMutasi($mutasi->jenis),
                            'tanggal_selesai' => $mutasi->tanggal_efektif ?: now()->toDateString(),
                        ]);
                }

                AuditCatat::tulis('mutasi_siswa', 'UPDATE', $id, [
                    'status' => 'menunggu',
                    'jenis' => $mutasi->jenis,
                    'nama_siswa' => $siswa->nama_lengkap,
                ], [
                    'status' => $status,
                    'jenis' => $mutasi->jenis,
                    'nama_siswa' => $siswa->nama_lengkap,
                    'id_pengaju' => $mutasi->id_pengaju,
                    'id_penyetuju' => session('id_pengguna'),
                    'catatan_keputusan' => $data['catatan_keputusan'] ?? null,
                    'tanggal_efektif' => $mutasi->tanggal_efektif,
                ]);

                $pesan = 'Pengajuan '.$this->labelJenisMutasi($mutasi->jenis).' untuk '.$siswa->nama_lengkap
                    .' telah '.($status === 'disetujui' ? 'disetujui' : 'ditolak').'.';
                $this->notifikasiPengguna((int) $mutasi->id_pengaju, 'Keputusan mutasi siswa', $pesan);

                return $status;
            });
        } catch (QueryException $e) {
            $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
            Log::error('Keputusan mutasi gagal diproses.', [
                'mutasi_id' => $id,
                'jenis_mutasi' => $jenisMutasi,
                'sqlstate' => $sqlState,
            ]);

            $pesan = match (true) {
                str_starts_with($sqlState, '23') => 'Data mutasi bertentangan dengan aturan integritas. Periksa data siswa dan riwayat kelas.',
                $sqlState === '42501' => 'Hak akses database tidak mencukupi untuk memproses mutasi. Hubungi administrator.',
                default => 'Mutasi tidak dapat diproses saat ini. Silakan coba kembali atau hubungi Tata Usaha.',
            };

            return $this->gagal($pesan);
        }

        return redirect()
            ->route($this->ruteMutasi())
            ->with('success', $status === 'disetujui' ? 'Mutasi disetujui.' : 'Mutasi ditolak.');
    }

    public function mutasiRevisi(Request $request, int $id, PengaturanService $pengaturan)
    {
        $mutasi = DB::table('mutasi_siswa')->where('id_mutasi', $id)->first();
        if (! $mutasi || $mutasi->status !== 'menunggu' || $mutasi->jenis === 'pindah_masuk') {
            return $this->gagal('Pengajuan ini tidak dapat direvisi.');
        }
        if ($request->input('jenis') === 'pindah_masuk') {
            return $this->gagal('Jenis mutasi Pindah Masuk tidak dapat dipilih saat merevisi pengajuan.');
        }

        $data = $this->validasiDataMutasi($request, $pengaturan);

        $pathBaru = $this->simpanLampiranMutasi($request);

        try {
            $pathLama = DB::transaction(function () use ($data, $id, $pathBaru, $request) {
                $mutasi = DB::table('mutasi_siswa')
                    ->where('id_mutasi', $id)
                    ->lockForUpdate()
                    ->first();
                if (! $mutasi || $mutasi->status !== 'menunggu' || $mutasi->jenis === 'pindah_masuk') {
                    throw ValidationException::withMessages(['jenis' => 'Pengajuan ini tidak lagi dapat direvisi.']);
                }

                $siswa = $this->siswaAktifUntukMutasi((int) $data['id_siswa']);
                $lama = [
                    'jenis' => $mutasi->jenis,
                    'id_siswa' => $mutasi->id_siswa,
                    'alasan' => $mutasi->alasan,
                ];
                $update = [
                    'id_siswa' => $siswa->id_siswa,
                    'id_sekolah_tujuan' => null,
                    'nama_sekolah_tujuan' => $data['jenis'] === 'pindah_keluar'
                        ? ($data['sekolah_tujuan'] ?? null)
                        : null,
                    'id_sekolah_asal' => null,
                    'jenis' => $data['jenis'],
                    'alasan' => $data['alasan'],
                    'tanggal_efektif' => $data['tanggal_efektif'],
                ];
                if ($pathBaru) {
                    $update['path_lampiran'] = $pathBaru;
                    $update['nama_lampiran'] = $request->file('lampiran')->getClientOriginalName();
                }

                DB::table('mutasi_siswa')->where('id_mutasi', $id)->update($update);
                AuditCatat::tulis('mutasi_siswa', 'UPDATE', $id, $lama, [
                    'jenis' => $data['jenis'],
                    'id_siswa' => $siswa->id_siswa,
                    'nama_siswa' => $siswa->nama_lengkap,
                    'sekolah_tujuan' => $data['sekolah_tujuan'] ?? null,
                    'status' => 'menunggu',
                ]);

                return $mutasi->path_lampiran;
            });
        } catch (\Throwable $exception) {
            if ($pathBaru) {
                Storage::disk('private')->delete($pathBaru);
            }

            throw $exception;
        }

        if ($pathBaru && $pathLama) {
            Storage::disk('private')->delete($pathLama);
        }

        return redirect()->route('tu.mutasi')->with('success', 'Pengajuan mutasi berhasil direvisi.');
    }

    public function mutasiBatalkan(int $id)
    {
        DB::transaction(function () use ($id) {
            $mutasi = DB::table('mutasi_siswa')
                ->where('id_mutasi', $id)
                ->lockForUpdate()
                ->first();
            if (! $mutasi || $mutasi->status !== 'menunggu' || $mutasi->jenis === 'pindah_masuk') {
                throw ValidationException::withMessages(['mutasi' => 'Pengajuan ini tidak lagi dapat dibatalkan.']);
            }

            DB::table('mutasi_siswa')->where('id_mutasi', $id)->update(['status' => 'dibatalkan']);
            AuditCatat::tulis('mutasi_siswa', 'UPDATE', $id, [
                'status' => 'menunggu',
                'jenis' => $mutasi->jenis,
            ], [
                'status' => 'dibatalkan',
                'jenis' => $mutasi->jenis,
                'id_siswa' => $mutasi->id_siswa,
                'nama_siswa' => DB::table('siswa')->where('id_siswa', $mutasi->id_siswa)->value('nama_lengkap'),
            ]);
        });

        return redirect()->route('tu.mutasi')->with('success', 'Pengajuan mutasi berhasil dibatalkan.');
    }

    public function mutasiLampiran(Request $request, int $id, BerkasPreviewService $berkas)
    {
        $mutasi = DB::table('mutasi_siswa')->where('id_mutasi', $id)->first(['path_lampiran', 'nama_lampiran']);

        abort_unless($mutasi, 404);

        $nama = $berkas->namaAman(
            $mutasi->nama_lampiran ?: basename((string) $mutasi->path_lampiran)
        );

        if (empty($mutasi->path_lampiran)) {
            return $berkas->tidakTersedia($nama);
        }

        return $berkas->response($request, (string) $mutasi->path_lampiran, $nama);
    }

    public function verifikasiSimpan(VerifyPpdbApplicationRequest $request, PpdbService $ppdb)
    {
        $data = $request->validated();

        $pendaftaran = DB::table('pendaftaran_ppdb')
            ->where('id_pendaftaran', $data['id_pendaftaran'])
            ->first();

        if (! $pendaftaran) {
            return $this->gagal('Data pendaftaran tidak ditemukan.', 'id_pendaftaran');
        }

        if ($data['hasil'] === 'sahkan' && ! $pendaftaran->nisn) {
            return $this->gagal('NISN pendaftar belum diisi, akun siswa tidak dapat dibuat.', 'nisn');
        }

        $status = match ($data['hasil']) {
            'terima' => 'diverifikasi',
            'kembalikan' => 'perlu_perbaikan',
            'sahkan' => 'diterima',
        };

        $boleh = [
            'menunggu' => ['diverifikasi', 'perlu_perbaikan'],
            'perlu_perbaikan' => ['diverifikasi'],
            'diverifikasi' => ['diterima', 'perlu_perbaikan'],
            'ditolak' => ['perlu_perbaikan'],
        ];

        if (! in_array($status, $boleh[$pendaftaran->status_pendaftaran] ?? [], true)) {
            return $this->gagal('Status pendaftaran saat ini tidak dapat diubah menjadi keputusan tersebut.', 'hasil');
        }

        if (in_array($status, ['diverifikasi', 'diterima'], true)
            && ! $ppdb->punyaSemuaBerkasId((int) $pendaftaran->id_pendaftaran)) {
            return $this->gagal('Berkas wajib belum lengkap. Semua berkas harus diunggah sebelum diterima atau disahkan.', 'hasil');
        }

        $idAlasan = null;

        if (! empty($data['id_alasan'])) {
            $idAlasan = DB::table('ref_alasan_pengembalian')
                ->where('nama_alasan', $data['id_alasan'])
                ->value('id_alasan');
        }

        $idDokumenPerbaikan = null;

        if ($data['hasil'] === 'kembalikan' && ! empty($data['id_dokumen_perbaikan'])) {
            $dokumenPerbaikan = DB::table('dokumen_siswa')
                ->where('id_dokumen', $data['id_dokumen_perbaikan'])
                ->where('id_pendaftaran', $pendaftaran->id_pendaftaran)
                ->first();

            if (! $dokumenPerbaikan) {
                return $this->gagal('Pilih dokumen dari pendaftaran ini untuk diperbaiki.', 'id_dokumen_perbaikan');
            }

            $idDokumenPerbaikan = (int) $dokumenPerbaikan->id_dokumen;
        }

        $catatanVerifikasi = $data['catatan'] ?? null;

        if ($data['hasil'] === 'kembalikan') {
            $catatanVerifikasi = 'Alasan: '.$data['id_alasan'];

            if (! empty($data['catatan'])) {
                $catatanVerifikasi .= ' Catatan: '.$data['catatan'];
            }
        }

        DB::transaction(function () use ($data, $pendaftaran, $status, $idAlasan, $idDokumenPerbaikan, $catatanVerifikasi) {
            if (DB::getDriverName() === 'pgsql') {
                DB::select(
                    'SELECT public.fn_record_verifikasi_pendaftaran(?, ?, ?, ?, ?)',
                    [
                        $pendaftaran->id_pendaftaran,
                        $idAlasan,
                        $status,
                        $data['catatan'] ?? null,
                        now(),
                    ]
                );
            } else {
                DB::table('verifikasi_pendaftaran')->insert([
                    'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                    'id_petugas' => session('id_pengguna'),
                    'id_alasan' => $idAlasan,
                    'hasil' => $status,
                    'catatan' => $data['catatan'] ?? null,
                    'tgl_verifikasi' => now(),
                ]);
            }

            DB::table('pendaftaran_ppdb')
                ->where('id_pendaftaran', $pendaftaran->id_pendaftaran)
                ->update([
                    'status_pendaftaran' => $status,
                    'catatan_verifikasi' => $catatanVerifikasi,
                    'id_pengguna_pemeriksa' => session('id_pengguna'),
                    'diperiksa_pada' => now(),
                ]);

            if ($data['hasil'] === 'kembalikan') {
                $catatanDokumen = $data['id_alasan'];

                if (! empty($data['catatan'])) {
                    $catatanDokumen .= ' — '.$data['catatan'];
                }

                if ($pendaftaran->status_pendaftaran === 'ditolak') {
                    DB::table('dokumen_siswa')
                        ->where('id_pendaftaran', $pendaftaran->id_pendaftaran)
                        ->where('status_verifikasi', 'ditolak')
                        ->update(['status_verifikasi' => 'menunggu']);
                }

                if ($idDokumenPerbaikan !== null) {
                    DB::table('dokumen_siswa')
                        ->where('id_dokumen', $idDokumenPerbaikan)
                        ->update([
                            'status_verifikasi' => 'perlu_perbaikan',
                            'catatan' => $catatanDokumen,
                        ]);
                }
            } elseif (in_array($data['hasil'], ['terima', 'sahkan'], true)) {
                DB::table('dokumen_siswa')
                    ->where('id_pendaftaran', $pendaftaran->id_pendaftaran)
                    ->update(['status_verifikasi' => 'valid']);
            }

            if ($data['hasil'] === 'sahkan') {
                $this->sahkanPendaftaran($pendaftaran);
            }
        });

        $pesan = match ($data['hasil']) {
            'terima' => 'Berkas diterima dan menunggu pengesahan.',
            'kembalikan' => 'Berkas dikembalikan untuk diperbaiki.',
            'sahkan' => 'Pendaftaran disahkan dan akun siswa berhasil dibuat.',
        };

        return redirect()
            ->route('tu.verifikasi', $pendaftaran->id_pendaftaran)
            ->with('success', $pesan);
    }
}
