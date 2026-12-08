<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Guru;
use App\Models\Siswa;
use App\Services\PengaturanService;
use App\Services\RaporService;
use App\Support\MapelNonAkademik;
use App\Support\TahunAjaranStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

trait AksiFormControllerSupport
{
    private function nilaiLamaPengajuan(int $idSiswa, string $tabel, string $kolom): mixed
    {
        if ($tabel === 'siswa') {
            $siswa = DB::table('siswa')->where('id_siswa', $idSiswa)->first();
            if (! $siswa) {
                return null;
            }

            return property_exists($siswa, $kolom) ? $siswa->{$kolom} : null;
        }

        if ($tabel === 'alamat_siswa') {
            $alamat = DB::table('alamat_siswa')->where('id_siswa', $idSiswa)->orderBy('id_alamat')->first();
            if (! $alamat) {
                return null;
            }

            return property_exists($alamat, $kolom) ? $alamat->{$kolom} : null;
        }

        if ($tabel === 'orang_tua_wali') {
            $pos = strpos($kolom, '_');
            if ($pos === false) {
                return null;
            }
            $hubungan = substr($kolom, 0, $pos);
            $kolomAsli = substr($kolom, $pos + 1);
            $row = DB::table('orang_tua_wali')
                ->where('id_siswa', $idSiswa)
                ->where('hubungan', $hubungan)
                ->first();
            if (! $row) {
                return null;
            }

            return property_exists($row, $kolomAsli) ? $row->{$kolomAsli} : null;
        }

        return null;
    }

    /**
     * Simpan nilai mentah (tugas, keterampilan, ujian) untuk seluruh siswa
     * pada satu kelas dan satu mata pelajaran sekaligus.
     */
    private function raporSimpanBulk(Request $request)
    {
        $data = $request->validate([
            'id_kelas' => ['required', 'integer', 'exists:kelas,id_kelas'],
            'id_mapel' => ['required', 'integer', 'exists:mata_pelajaran,id_mata_pelajaran'],
            'id_siswa' => ['nullable', 'integer', 'exists:siswa,id_siswa'],
            'nilai' => ['nullable', 'array'],
            'nilai.*' => ['nullable', 'array'],
            'nilai.*.tugas' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'nilai.*.keterampilan' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'nilai.*.ujian' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'nilai_mentah' => ['nullable', 'array'],
            'nilai_mentah.*' => ['nullable', 'array'],
            'nilai_mentah.*.tugas' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'nilai_mentah.*.keterampilan' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'nilai_mentah.*.ujian' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'catatan_siswa' => ['nullable', 'array'],
            'catatan_siswa.*' => ['nullable', 'string', 'max:2000'],
            'status_siswa' => ['nullable', 'array'],
            'status_siswa.*' => ['nullable', 'in:draft'],
        ], [
            'id_kelas.required' => 'Pilih kelas terlebih dahulu.',
            'id_kelas.exists' => 'Kelas yang dipilih tidak ditemukan.',
            'id_mapel.required' => 'Pilih mata pelajaran terlebih dahulu.',
            'id_mapel.exists' => 'Mata pelajaran yang dipilih tidak ditemukan.',
            'nilai.*.tugas.numeric' => 'Nilai tugas harus berupa angka.',
            'nilai.*.tugas.min' => 'Nilai tugas minimal 0.',
            'nilai.*.tugas.max' => 'Nilai tugas maksimal 100.',
            'nilai.*.keterampilan.numeric' => 'Nilai keterampilan harus berupa angka.',
            'nilai.*.keterampilan.min' => 'Nilai keterampilan minimal 0.',
            'nilai.*.keterampilan.max' => 'Nilai keterampilan maksimal 100.',
            'nilai.*.ujian.numeric' => 'Nilai ujian harus berupa angka.',
            'nilai.*.ujian.min' => 'Nilai ujian minimal 0.',
            'nilai.*.ujian.max' => 'Nilai ujian maksimal 100.',
            'nilai_mentah.*.tugas.numeric' => 'Nilai tugas harus berupa angka.',
            'nilai_mentah.*.tugas.min' => 'Nilai tugas minimal 0.',
            'nilai_mentah.*.tugas.max' => 'Nilai tugas maksimal 100.',
            'nilai_mentah.*.keterampilan.numeric' => 'Nilai keterampilan harus berupa angka.',
            'nilai_mentah.*.keterampilan.min' => 'Nilai keterampilan minimal 0.',
            'nilai_mentah.*.keterampilan.max' => 'Nilai keterampilan maksimal 100.',
            'nilai_mentah.*.ujian.numeric' => 'Nilai ujian harus berupa angka.',
            'nilai_mentah.*.ujian.min' => 'Nilai ujian minimal 0.',
            'nilai_mentah.*.ujian.max' => 'Nilai ujian maksimal 100.',
            'catatan_siswa.*.max' => 'Catatan wali kelas maksimal 2000 karakter.',
            'status_siswa.*.in' => 'Status rapor tidak dikenali.',
        ]);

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

        $mapel = DB::table('mata_pelajaran')
            ->where('id_mata_pelajaran', $data['id_mapel'])
            ->first();

        if (! $mapel) {
            return $this->gagal('Mata pelajaran yang dipilih tidak ditemukan.');
        }

        $kodeMapel = property_exists($mapel, 'kode_mapel') ? $mapel->kode_mapel : null;

        if (MapelNonAkademik::adalah($mapel->jenis ?? $mapel->nama_mapel ?? null, $kodeMapel)) {
            return $this->gagal('Kebaktian dan Upacara adalah kegiatan non-akademik dan tidak dinilai dalam rapor.');
        }

        $komponen = $this->komponenRapor();

        if ($komponen['tugas'] === null || $komponen['keterampilan'] === null || $komponen['ujian'] === null) {
            return $this->gagal('Komponen penilaian Tugas, Keterampilan, dan Ujian belum lengkap di Konfigurasi Akademik.');
        }

        $bobotKomponen = $this->bobotKomponenRapor($komponen);

        if (array_sum($bobotKomponen) <= 0) {
            return $this->gagal('Bobot komponen penilaian belum diatur. Atur bobot di Konfigurasi Akademik.');
        }

        $anggota = DB::table('keanggotaan_kelas')
            ->where('id_kelas', $data['id_kelas'])
            ->where('id_semester', $semester->id_semester)
            ->where('status', 'aktif')
            ->get(['id_keanggotaan', 'id_siswa'])
            ->keyBy('id_siswa');

        if ($anggota->isEmpty()) {
            return $this->gagal('Belum ada siswa aktif di kelas ini pada semester aktif.');
        }

        $nilaiRows = $data['nilai'] ?? $data['nilai_mentah'] ?? [];
        $catatanRows = $data['catatan_siswa'] ?? [];
        $statusRows = $data['status_siswa'] ?? [];
        $raporService = app(RaporService::class);
        $diproses = 0;
        $dilewati = 0;

        DB::transaction(function () use (
            $data,
            $semester,
            $mapel,
            $komponen,
            $bobotKomponen,
            $anggota,
            $nilaiRows,
            $catatanRows,
            $statusRows,
            $raporService,
            &$diproses,
            &$dilewati
        ) {
            $komponenIds = array_values(array_filter($komponen, fn ($id) => $id !== null));

            foreach ($nilaiRows as $idSiswa => $baris) {
                $idSiswa = (int) $idSiswa;
                $anggotaRow = $anggota->get($idSiswa);

                if (! $anggotaRow) {
                    continue;
                }

                $tugas = $this->angkaNilai($baris['tugas'] ?? null);
                $keterampilan = $this->angkaNilai($baris['keterampilan'] ?? null);
                $ujian = $this->angkaNilai($baris['ujian'] ?? null);

                $adaCatatan = array_key_exists($idSiswa, $catatanRows);
                $catatan = $adaCatatan ? trim((string) ($catatanRows[$idSiswa] ?? '')) : null;
                $catatan = $catatan === '' ? null : $catatan;
                $status = $statusRows[$idSiswa] ?? null;
                $status = $status === 'draft' ? 'draft' : null;

                $rapor = DB::table('rapor')
                    ->where('id_anggota', $anggotaRow->id_keanggotaan)
                    ->where('id_semester', $semester->id_semester)
                    ->lockForUpdate()
                    ->first(['id_rapor', 'status_rapor']);

                if ($rapor?->status_rapor === 'final') {
                    $dilewati++;

                    continue;
                }

                if ($tugas === null && $keterampilan === null && $ujian === null) {
                    $raporService->hapusNilaiSiswa(
                        (int) $anggotaRow->id_keanggotaan,
                        (int) $mapel->id_mata_pelajaran,
                        (int) $semester->id_semester,
                        $komponenIds
                    );

                    if ($rapor) {
                        $ubah = ['id_penyusun' => session('id_pengguna')];

                        if ($adaCatatan) {
                            $ubah['catatan_wali'] = $catatan;
                        }

                        if ($status !== null) {
                            $ubah['status_rapor'] = $status;
                        }

                        $raporService->hapusDetailRapor(
                            (int) $rapor->id_rapor,
                            (int) $mapel->id_mata_pelajaran
                        );

                        $ubah['rata_rata'] = $raporService->rataRataRapor((int) $rapor->id_rapor);

                        DB::table('rapor')->where('id_rapor', $rapor->id_rapor)->update($ubah);
                    }

                    $diproses++;

                    continue;
                }

                foreach ([
                    'tugas' => $tugas,
                    'keterampilan' => $keterampilan,
                    'ujian' => $ujian,
                ] as $jenis => $nilai) {
                    if ($nilai === null) {
                        $raporService->hapusNilaiSiswa(
                            (int) $anggotaRow->id_keanggotaan,
                            (int) $mapel->id_mata_pelajaran,
                            (int) $semester->id_semester,
                            [(int) $komponen[$jenis]]
                        );

                        continue;
                    }

                    $raporService->simpanNilaiSiswa(
                        (int) $anggotaRow->id_keanggotaan,
                        (int) $mapel->id_mata_pelajaran,
                        (int) $semester->id_semester,
                        (int) $komponen[$jenis],
                        (int) session('id_pengguna'),
                        (float) $nilai
                    );
                }

                $nilaiAkhir = $this->nilaiAkhirKomponen([
                    'tugas' => $tugas,
                    'keterampilan' => $keterampilan,
                    'ujian' => $ujian,
                ], $bobotKomponen);

                if ($nilaiAkhir === null) {
                    if ($rapor) {
                        $ubah = ['id_penyusun' => session('id_pengguna')];

                        if ($adaCatatan) {
                            $ubah['catatan_wali'] = $catatan;
                        }

                        if ($status !== null) {
                            $ubah['status_rapor'] = $status;
                        }

                        $raporService->hapusDetailRapor(
                            (int) $rapor->id_rapor,
                            (int) $mapel->id_mata_pelajaran
                        );

                        $ubah['rata_rata'] = $raporService->rataRataRapor((int) $rapor->id_rapor);

                        DB::table('rapor')->where('id_rapor', $rapor->id_rapor)->update($ubah);
                    }

                    $diproses++;

                    continue;
                }

                $idPredikat = DB::table('skala_predikat')
                    ->where('nilai_min', '<=', $nilaiAkhir)
                    ->where('nilai_maks', '>=', $nilaiAkhir)
                    ->orderByDesc('nilai_min')
                    ->value('id_predikat');

                if ($rapor) {
                    $ubah = ['id_penyusun' => session('id_pengguna')];

                    if ($adaCatatan) {
                        $ubah['catatan_wali'] = $catatan;
                    }

                    if ($status !== null) {
                        $ubah['status_rapor'] = $status;
                    }

                    DB::table('rapor')->where('id_rapor', $rapor->id_rapor)->update($ubah);
                    $idRapor = $rapor->id_rapor;
                } else {
                    $rekap = $this->rekapKehadiran(
                        $idSiswa,
                        (int) $data['id_kelas'],
                        (int) $semester->id_semester
                    );

                    $idRapor = DB::table('rapor')->insertGetId([
                        'id_anggota' => $anggotaRow->id_keanggotaan,
                        'id_semester' => $semester->id_semester,
                        'id_penyusun' => session('id_pengguna'),
                        'rata_rata' => null,
                        'jumlah_sakit' => $rekap['sakit'],
                        'jumlah_izin' => $rekap['izin'],
                        'jumlah_alpa' => $rekap['alpha'],
                        'catatan_wali' => $catatan,
                        'status_rapor' => $status ?? 'draft',
                        'tgl_dibuat' => now(),
                    ], 'id_rapor');
                }

                $raporService->simpanDetailRapor(
                    (int) $idRapor,
                    (int) $mapel->id_mata_pelajaran,
                    $idPredikat !== null ? (int) $idPredikat : null,
                    (float) $nilaiAkhir
                );

                DB::table('rapor')->where('id_rapor', $idRapor)->update([
                    'rata_rata' => $raporService->rataRataRapor((int) $idRapor),
                ]);

                $diproses++;
            }
        });

        if ($diproses === 0) {
            return redirect()
                ->back()
                ->with('success', 'Tidak ada nilai baru yang perlu disimpan.');
        }

        $redirect = redirect()
            ->back()
            ->with('success', 'Nilai rapor berhasil disimpan untuk seluruh siswa.');

        if ($dilewati > 0) {
            $redirect->with('info', "{$dilewati} rapor terkunci dilewati dan tidak diubah.");
        }

        return $redirect;
    }

    private function statusKeanggotaanMutasi(string $jenis): string
    {
        return match ($jenis) {
            'pindah_keluar' => 'pindah',
            'mengundurkan_diri', 'dikeluarkan', 'putus_sekolah', 'meninggal_dunia' => 'keluar',
            default => throw new \LogicException('Jenis mutasi tidak memiliki pemetaan status keanggotaan.'),
        };
    }

    private function validasiDataMutasi(Request $request, PengaturanService $pengaturan): array
    {
        $jenis = (string) $request->input('jenis');
        $jenisValid = ['pindah_masuk', 'pindah_keluar', 'mengundurkan_diri', 'dikeluarkan', 'putus_sekolah', 'meninggal_dunia'];
        $maksMb = max(1, (int) ($pengaturan->nilai('ukuran_berkas_mb') ?: 2));
        $siswaDiperlukan = $jenis !== 'pindah_masuk';

        return $request->validate([
            'jenis' => ['required', Rule::in($jenisValid)],
            'id_siswa' => [$siswaDiperlukan ? 'required' : 'nullable', 'integer', 'exists:siswa,id_siswa'],
            'sekolah_tujuan' => ['nullable', 'string', 'max:255'],
            'id_sekolah_asal' => ['nullable', 'integer', 'exists:sekolah,id_sekolah'],
            'id_kelas_tujuan' => ['required_if:jenis,pindah_masuk', 'nullable', 'integer', 'exists:kelas,id_kelas'],
            'nisn_baru' => [$jenis === 'pindah_masuk' ? 'required' : 'nullable', 'digits:10', Rule::unique('siswa', 'nisn')],
            'nama_siswa_baru' => [$jenis === 'pindah_masuk' ? 'required' : 'nullable', 'string', 'max:150'],
            'jenis_kelamin_baru' => [$jenis === 'pindah_masuk' ? 'required' : 'nullable', Rule::in(['L', 'P'])],
            'tempat_lahir_baru' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir_baru' => ['nullable', 'date', 'before_or_equal:today'],
            'email_baru' => ['nullable', 'email', 'max:255'],
            'no_telepon_baru' => ['nullable', 'string', 'max:30'],
            'tanggal_efektif' => ['required', 'date'],
            'alasan' => ['required', 'string', 'max:2000'],
            'lampiran' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:'.($maksMb * 1024)],
        ], [
            'id_siswa.required' => 'Pilih siswa aktif yang akan dimutasi.',
            'id_siswa.exists' => 'Siswa yang dipilih tidak ditemukan.',
            'nisn_baru.required' => 'NISN wajib diisi untuk siswa pindahan.',
            'nisn_baru.digits' => 'NISN siswa pindahan harus 10 digit.',
            'nisn_baru.unique' => 'NISN tersebut sudah terdaftar.',
            'nama_siswa_baru.required' => 'Nama lengkap siswa pindahan wajib diisi.',
            'jenis_kelamin_baru.required' => 'Pilih jenis kelamin siswa pindahan.',
            'id_kelas_tujuan.required_if' => 'Pilih kelas tujuan untuk siswa pindahan.',
            'tanggal_efektif.required' => 'Tanggal efektif mutasi wajib diisi.',
            'alasan.required' => 'Alasan mutasi wajib diisi.',
            'lampiran.mimes' => 'Lampiran harus berupa PDF, JPG, atau PNG.',
            'lampiran.max' => 'Ukuran lampiran maksimal '.$maksMb.' MB.',
        ]);
    }

    private function simpanLampiranMutasi(Request $request): ?string
    {
        if (! $request->hasFile('lampiran')) {
            return null;
        }

        $path = $request->file('lampiran')->store('mutasi', 'private');
        if (! $path) {
            throw new \RuntimeException('Lampiran mutasi gagal disimpan.');
        }

        return $path;
    }

    private function siswaAktifUntukMutasi(int $idSiswa): object
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            // Serialisasi mutasi tanpa memberi role rekomendasi hak UPDATE siswa untuk FOR UPDATE.
            DB::select(
                'SELECT pg_advisory_xact_lock(hashtextextended(?, 0))',
                ['mutasi_siswa:'.$idSiswa]
            );
        }

        $siswa = DB::table('siswa as s')
            ->join('status_siswa as st', 'st.id_status_siswa', '=', 's.id_status_siswa')
            ->where('s.id_siswa', $idSiswa)
            ->where('st.kode_status', 'aktif')
            ->first(['s.id_siswa', 's.nama_lengkap', 's.nisn']);

        if (! $siswa) {
            throw ValidationException::withMessages(['id_siswa' => 'Hanya siswa aktif yang dapat diajukan untuk mutasi.']);
        }

        return $siswa;
    }

    private function daftarkanSiswaMutasiMasuk(array $data): int
    {
        $semester = $this->semesterAktif();
        if (! $semester) {
            throw ValidationException::withMessages(['id_kelas_tujuan' => 'Semester aktif belum tersedia. Atur semester terlebih dahulu.']);
        }

        $kelas = DB::table('kelas')
            ->where('id_kelas', $data['id_kelas_tujuan'])
            ->where('is_aktif', true)
            ->where('id_tahun_ajaran', $semester->id_tahun_ajaran)
            ->first(['id_kelas']);
        if (! $kelas) {
            throw ValidationException::withMessages(['id_kelas_tujuan' => 'Kelas tujuan harus aktif pada tahun ajaran berjalan.']);
        }

        $idRole = DB::table('role')->where('nama_role', 'siswa')->value('id_role');
        $idStatus = DB::table('status_siswa')->where('kode_status', 'aktif')->value('id_status_siswa');
        if (! $idRole || ! $idStatus) {
            throw ValidationException::withMessages(['nisn_baru' => 'Peran atau status siswa belum tersedia di data referensi.']);
        }

        $pengguna = DB::table('pengguna')->where('username', $data['nisn_baru'])->lockForUpdate()->first(['id_pengguna', 'id_role']);
        if ($pengguna && ((int) $pengguna->id_role !== (int) $idRole || DB::table('siswa')->where('id_pengguna', $pengguna->id_pengguna)->exists())) {
            throw ValidationException::withMessages(['nisn_baru' => 'NISN tersebut sudah digunakan oleh akun lain.']);
        }

        $idPengguna = $pengguna?->id_pengguna;
        if ($idPengguna) {
            DB::table('pengguna')->where('id_pengguna', $idPengguna)->update([
                'is_aktif' => true,
                'diubah_pada' => now(),
            ]);
        } else {
            $idPengguna = DB::table('pengguna')->insertGetId([
                'id_role' => $idRole,
                'username' => $data['nisn_baru'],
                'password_hash' => Hash::make($data['nisn_baru']),
                'is_aktif' => true,
                'dibuat_pada' => now(),
                'diubah_pada' => now(),
            ], 'id_pengguna');
        }

        $idSiswa = DB::table('siswa')->insertGetId([
            'id_pengguna' => $idPengguna,
            'id_status_siswa' => $idStatus,
            'id_sekolah_asal' => $data['id_sekolah_asal'] ?? null,
            'nisn' => $data['nisn_baru'],
            'nama_lengkap' => $data['nama_siswa_baru'],
            'jenis_kelamin' => $data['jenis_kelamin_baru'],
            'tempat_lahir' => $data['tempat_lahir_baru'] ?? null,
            'tanggal_lahir' => $data['tanggal_lahir_baru'] ?? null,
            'email' => $data['email_baru'] ?? null,
            'no_telepon' => $data['no_telepon_baru'] ?? null,
            'tanggal_masuk' => $data['tanggal_efektif'],
            'dibuat_pada' => now(),
            'diubah_pada' => now(),
        ], 'id_siswa');

        DB::table('keanggotaan_kelas')->insert([
            'id_siswa' => $idSiswa,
            'id_kelas' => $kelas->id_kelas,
            'id_semester' => $semester->id_semester,
            'tanggal_mulai' => $data['tanggal_efektif'],
            'tanggal_selesai' => null,
            'status' => 'aktif',
        ]);

        return (int) $idSiswa;
    }

    private function notifikasiPeran(string $namaPeran, string $judul, string $pesan): void
    {
        $idRole = DB::table('role')->where('nama_role', $namaPeran)->value('id_role');
        if (! $idRole) {
            return;
        }

        $query = DB::table('pengguna as p')->where('p.is_aktif', true);
        if (Schema::hasTable('pengguna_role')) {
            $query->join('pengguna_role as pr', 'pr.id_pengguna', '=', 'p.id_pengguna')
                ->where('pr.id_role', $idRole);
        } else {
            $query->where('p.id_role', $idRole);
        }
        $penerima = $query->distinct()->pluck('p.id_pengguna');

        foreach ($penerima as $idPengguna) {
            $this->notifikasiPengguna((int) $idPengguna, $judul, $pesan);
        }
    }

    private function notifikasiPengguna(int $idPengguna, string $judul, string $pesan): void
    {
        DB::table('notifikasi')->insert([
            'id_pengguna' => $idPengguna,
            'judul' => $judul,
            'pesan' => $pesan,
            'dibaca' => false,
            'dibuat_pada' => now(),
        ]);
    }

    private function labelJenisMutasi(string $jenis): string
    {
        return match ($jenis) {
            'pindah_masuk' => 'Pindah Masuk',
            'pindah_keluar' => 'Pindah Keluar',
            'mengundurkan_diri' => 'Mengundurkan Diri',
            'dikeluarkan' => 'Dikeluarkan',
            'putus_sekolah' => 'Putus Sekolah',
            'meninggal_dunia' => 'Meninggal Dunia',
            default => $jenis,
        };
    }

    /* ================= PEMBANTU ================= */

    /** Normalisasi kode kehadiran H/S/I/A (atau kode lama) ke kunci rekap. */
    private function kodeKehadiran($kode): string
    {
        $kode = strtolower(trim((string) $kode));

        return match ($kode) {
            'h', 'hadir' => 'hadir',
            'i', 'izin' => 'izin',
            's', 'sakit' => 'sakit',
            'a', 'alpa', 'alpha' => 'alpha',
            default => $kode,
        };
    }

    /** Pastikan status kehadiran dasar tersedia, lalu kembalikan peta kode => id. */
    private function statusKehadiranIds(): array
    {
        $daftar = ['H' => 'Hadir', 'I' => 'Izin', 'S' => 'Sakit', 'A' => 'Alpa'];
        $ids = [];

        foreach ($daftar as $kode => $nama) {
            $baris = DB::table('status_kehadiran')->where('kode', $kode)->first()
                ?? DB::table('status_kehadiran')->where('kode', strtolower($kode))->first();

            $ids[$kode] = $baris
                ? $baris->id_status_hadir
                : DB::table('status_kehadiran')->insertGetId([
                    'kode' => $kode,
                    'nama_status' => $nama,
                ], 'id_status_hadir');
        }

        return $ids;
    }

    /** Halaman mutasi sesuai peran yang sedang masuk. */
    private function ruteMutasi(): string
    {
        return session('role') === 'kepsek' ? 'kepsek.mutasi' : 'tu.mutasi';
    }

    /** Petakan komponen nilai form rapor ke komponen penilaian yang tersedia. */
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
            ['ujian', 'sumatif 1', 'sumatif 2', 'uas'],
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

    private function angkaNilai($nilai): ?float
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }

        return is_numeric($nilai) ? (float) $nilai : null;
    }

    /** Rekap kehadiran satu siswa pada kelas dan semester tertentu. */
    private function rekapKehadiran(int $idSiswa, int $idKelas, int $idSemester): array
    {
        $rows = DB::table('detail_absensi as da')
            ->join('sesi_absensi as sa', 'sa.id_sesi', '=', 'da.id_sesi')
            ->join('status_kehadiran as sh', 'sh.id_status_hadir', '=', 'da.id_status_hadir')
            ->where('da.id_siswa', $idSiswa)
            ->where('sa.id_kelas', $idKelas)
            ->where('sa.id_semester', $idSemester)
            ->select('sh.kode', DB::raw('COUNT(*) AS jumlah'))
            ->groupBy('sh.kode')
            ->pluck('jumlah', 'kode')
            ->all();

        $rekap = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0];

        foreach ($rows as $kode => $jumlah) {
            $kode = $this->kodeKehadiran($kode);

            if (isset($rekap[$kode])) {
                $rekap[$kode] += (int) $jumlah;
            }
        }

        return $rekap;
    }

    private function gagal(string $pesan, string $field = 'umum')
    {
        return back()->withInput()->withErrors([$field => $pesan]);
    }

    private function siswaSesi(): ?Siswa
    {
        if (! session('id_pengguna')) {
            return null;
        }

        return Siswa::where('id_pengguna', session('id_pengguna'))->first();
    }

    private function tahunAjaranAktif(): ?object
    {
        return DB::table('tahun_ajaran')
            ->where('is_aktif', true)
            ->orderByDesc('tanggal_mulai')
            ->first()
            ?? DB::table('tahun_ajaran')->orderByDesc('tanggal_mulai')->first();
    }

    private function semesterAktif(): ?object
    {
        $idSemesterAktif = TahunAjaranStatus::semesterAktifId();

        return $idSemesterAktif === null
            ? null
            : DB::table('semester')->where('id_semester', $idSemesterAktif)->first();
    }

    private function periodeAktif(): ?object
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

    /**
     * Samakan nama_field detail pengajuan dengan nama kolom pada ref_field_data.
     * sp_setujui_pengajuan bekerja berdasarkan nama kolom, sedangkan form web
     * lama menyimpan label tampilan (mis. "Nama lengkap").
     */
    private function samakanNamaFieldPengajuan(int $idPengajuan): void
    {
        $detail = DB::table('detail_pengajuan')
            ->where('id_pengajuan', $idPengajuan)
            ->get(['id_detail_pengajuan', 'nama_field']);

        if ($detail->isEmpty()) {
            throw ValidationException::withMessages([
                'id_pengajuan' => 'Pengajuan tidak memiliki detail perubahan.',
            ]);
        }

        foreach ($detail as $d) {
            $nama = trim((string) $d->nama_field);

            $ref = DB::table('ref_field_data')
                ->where('nama_kolom', $nama)
                ->first(['nama_kolom', 'boleh_diubah_siswa']);

            if (! $ref) {
                $ref = DB::table('ref_field_data')
                    ->whereRaw('lower(label_field) = ?', [mb_strtolower($nama)])
                    ->orderBy('id_field')
                    ->first(['nama_kolom', 'boleh_diubah_siswa']);
            }

            if (! $ref || ! $ref->boleh_diubah_siswa) {
                throw ValidationException::withMessages([
                    'id_pengajuan' => 'Field perubahan "'.$nama.'" tidak terdaftar atau tidak diizinkan pada aturan field data.',
                ]);
            }

            $kolom = $ref->nama_kolom;

            if ($kolom !== $nama) {
                DB::table('detail_pengajuan')
                    ->where('id_detail_pengajuan', $d->id_detail_pengajuan)
                    ->update(['nama_field' => $kolom]);
            }
        }
    }

    /** Buat akun pengguna + data siswa dari pendaftaran yang disahkan. */
    private function sahkanPendaftaran(object $pendaftaran): void
    {
        $nisn = $pendaftaran->nisn;

        $siswaLama = DB::table('siswa')->where('nisn', $nisn)->first();

        if ($siswaLama) {
            if ($siswaLama->id_pengguna) {
                DB::table('pengguna')
                    ->where('id_pengguna', $siswaLama->id_pengguna)
                    ->update(['is_aktif' => true, 'diubah_pada' => now()]);
            }

            $this->tempatkanSiswa((int) $siswaLama->id_siswa, $pendaftaran);

            return;
        }

        $idRole = DB::table('role')->where('nama_role', 'siswa')->value('id_role');

        if (! $idRole) {
            throw ValidationException::withMessages([
                'id_pendaftaran' => 'Peran siswa belum tersedia di tabel role.',
            ]);
        }

        $pengguna = DB::table('pengguna')
            ->where('username', $nisn)
            ->first(['id_pengguna', 'id_role', 'is_aktif']);

        if ($pengguna && (int) $pengguna->id_role !== (int) $idRole) {
            throw ValidationException::withMessages([
                'id_pendaftaran' => 'Akun siswa tidak dapat diaktifkan. Hubungi administrator.',
            ]);
        }

        $idPengguna = $pengguna->id_pengguna ?? null;

        if ($idPengguna && DB::table('siswa')->where('id_pengguna', $idPengguna)->exists()) {
            throw ValidationException::withMessages([
                'id_pendaftaran' => 'Akun siswa tidak dapat diaktifkan. Hubungi administrator.',
            ]);
        }

        if ($idPengguna) {
            DB::table('pengguna')
                ->where('id_pengguna', $idPengguna)
                ->update(['is_aktif' => true, 'diubah_pada' => now()]);
        } else {
            $idPengguna = DB::table('pengguna')->insertGetId([
                'id_role' => $idRole,
                'username' => $nisn,
                'password_hash' => Hash::make($nisn),
                'is_aktif' => true,
                'dibuat_pada' => now(),
                'diubah_pada' => now(),
            ], 'id_pengguna');
        }

        $idStatus = DB::table('status_siswa')->where('kode_status', 'aktif')->value('id_status_siswa')
            ?? DB::table('status_siswa')->orderBy('id_status_siswa')->value('id_status_siswa');

        if (! $idStatus) {
            throw ValidationException::withMessages([
                'id_pendaftaran' => 'Status siswa belum tersedia. Tambahkan data status siswa terlebih dahulu.',
            ]);
        }

        $idSiswa = DB::table('siswa')->insertGetId([
            'id_pengguna' => $idPengguna,
            'id_status_siswa' => $idStatus,
            'id_agama' => $pendaftaran->id_agama,
            'nis' => $this->nisBerikutnya($pendaftaran),
            'nisn' => $nisn,
            'nik' => $pendaftaran->nik,
            'nama_lengkap' => $pendaftaran->nama_calon_siswa,
            'jenis_kelamin' => $pendaftaran->jenis_kelamin,
            'tempat_lahir' => $pendaftaran->tempat_lahir,
            'tanggal_lahir' => $pendaftaran->tanggal_lahir,
            'email' => $pendaftaran->email,
            'no_telepon' => $pendaftaran->no_telepon,
            'tanggal_masuk' => now()->toDateString(),
            'dibuat_pada' => now(),
            'diubah_pada' => now(),
        ], 'id_siswa');

        $this->simpanAlamatSiswa($idSiswa, $pendaftaran->id_pendaftaran);
        $this->simpanOrangTuaSiswa($idSiswa, $pendaftaran->id_pendaftaran);

        DB::table('dokumen_siswa')
            ->where('id_pendaftaran', $pendaftaran->id_pendaftaran)
            ->update(['id_siswa' => $idSiswa]);

        $this->tempatkanSiswa($idSiswa, $pendaftaran);
    }

    private function simpanAlamatSiswa(int $idSiswa, int $idPendaftaran): void
    {
        $alamat = DB::table('ppdb_alamat')->where('id_pendaftaran', $idPendaftaran)->first();

        if (! $alamat) {
            return;
        }

        DB::table('alamat_siswa')->insert([
            'id_siswa' => $idSiswa,
            'alamat' => $alamat->jalan ?: '-',
            'rt' => $alamat->rt,
            'rw' => $alamat->rw,
            'kelurahan' => $alamat->kelurahan,
            'kecamatan' => $alamat->kecamatan,
            'kota' => $alamat->kota,
            'provinsi' => $alamat->provinsi,
            'kode_pos' => $alamat->kode_pos,
        ]);
    }

    private function simpanOrangTuaSiswa(int $idSiswa, int $idPendaftaran): void
    {
        $orangTua = DB::table('ppdb_orang_tua')
            ->where('id_pendaftaran', $idPendaftaran)
            ->whereIn('hubungan', ['ayah', 'ibu', 'wali'])
            ->get();

        foreach ($orangTua as $row) {
            if (! $row->nama_lengkap) {
                continue;
            }

            DB::table('orang_tua_wali')->insert([
                'id_siswa' => $idSiswa,
                'hubungan' => $row->hubungan,
                'nama_lengkap' => $row->nama_lengkap,
                'id_pekerjaan' => $row->id_pekerjaan,
                'no_telepon' => $row->no_telepon,
                'alamat' => $row->alamat,
            ]);
        }
    }

    private function tempatkanSiswa(int $idSiswa, object $pendaftaran): void
    {
        if (DB::table('keanggotaan_kelas')->where('id_siswa', $idSiswa)->exists()) {
            return;
        }

        $semester = $this->semesterAktif();

        if (! $semester) {
            throw ValidationException::withMessages([
                'id_pendaftaran' => 'Semester aktif belum tersedia. Atur semester terlebih dahulu.',
            ]);
        }

        $kelas = DB::table('kelas')
            ->where('is_aktif', true)
            ->where('id_tahun_ajaran', $semester->id_tahun_ajaran)
            ->when(
                $pendaftaran->id_kelas_diterima,
                fn ($query) => $query->where('id_kelas', $pendaftaran->id_kelas_diterima),
                fn ($query) => $query->where('nama_kelas', $pendaftaran->kelas_tujuan)
            )
            ->first(['id_kelas', 'nama_kelas']);

        if (! $kelas || ($pendaftaran->kelas_tujuan && $kelas->nama_kelas !== $pendaftaran->kelas_tujuan)) {
            throw ValidationException::withMessages([
                'id_pendaftaran' => 'Kelas tujuan pendaftaran tidak tersedia pada tahun ajaran aktif. Minta Tata Usaha menambahkan atau memeriksa kelas yang dipilih.',
            ]);
        }
        $idKelas = (int) $kelas->id_kelas;

        DB::table('pendaftaran_ppdb')
            ->where('id_pendaftaran', $pendaftaran->id_pendaftaran)
            ->update(['id_kelas_diterima' => $idKelas]);

        DB::table('keanggotaan_kelas')->updateOrInsert(
            [
                'id_siswa' => $idSiswa,
                'id_semester' => $semester->id_semester,
            ],
            [
                'id_kelas' => $idKelas,
                'tanggal_mulai' => now()->toDateString(),
                'tanggal_selesai' => null,
                'status' => 'aktif',
            ]
        );
    }

    private function nisBerikutnya(object $pendaftaran): ?string
    {
        if ($pendaftaran->nis) {
            return $pendaftaran->nis;
        }

        $tahun = substr((string) ($pendaftaran->tahun_pelajaran ?: now()->year), 0, 4);
        $panjang = strlen($tahun);
        $terakhir = DB::table('siswa')
            ->where('nis', 'like', $tahun.'%')
            ->pluck('nis')
            ->map(fn ($nis) => (int) substr((string) $nis, $panjang))
            ->max();

        return $tahun.str_pad((string) (((int) $terakhir) + 1), 3, '0', STR_PAD_LEFT);
    }
}
