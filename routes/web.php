<?php

use App\Http\Controllers\AbsensiCorrectionController;
use App\Http\Controllers\Admin\LogController;
use App\Http\Controllers\Admin\PengaturanController;
use App\Http\Controllers\Admin\PenggunaController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\AssessmentImportController;
use App\Http\Controllers\Guru\AbsensiController as GuruAbsensiController;
use App\Http\Controllers\Guru\GradeImportController;
use App\Http\Controllers\Guru\PenilaianController as GuruPenilaianController;
use App\Http\Controllers\KartuPelajarController;
use App\Http\Controllers\Kepsek\PageController as KepsekPageController;
use App\Http\Controllers\Kesiswaan\AksiFormController as KesiswaanAksiFormController;
use App\Http\Controllers\Kesiswaan\PageController as KesiswaanPageController;
use App\Http\Controllers\Kesiswaan\PenilaianController as KesiswaanPenilaianController;
use App\Http\Controllers\Kurikulum\AksiFormController as KurikulumAksiFormController;
use App\Http\Controllers\Kurikulum\PageController as KurikulumPageController;
use App\Http\Controllers\LeggerController;
use App\Http\Controllers\LupaSandiController;
use App\Http\Controllers\PendaftaranPpdbController;
use App\Http\Controllers\PengumumanController;
use App\Http\Controllers\Publik\AksiFormController as PublikAksiFormController;
use App\Http\Controllers\Publik\PageController as PublikPageController;
use App\Http\Controllers\RaporLifecycleController;
use App\Http\Controllers\RoleDashboardController;
use App\Http\Controllers\SarprasController;
use App\Http\Controllers\Siswa\AksiFormController as SiswaAksiFormController;
use App\Http\Controllers\Siswa\PageController as SiswaPageController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\TahunAjaranWizardController;
use App\Http\Controllers\TandaTanganController;
use App\Http\Controllers\TargetPpdbController;
use App\Http\Controllers\Tu\AksiFormController as TuAksiFormController;
use App\Http\Controllers\Tu\IdentitasDokumenController;
use App\Http\Controllers\Tu\KelasController;
use App\Http\Controllers\Tu\KonfigurasiController;
use App\Http\Controllers\Tu\PageController as TuPageController;
use App\Http\Controllers\Tu\ReferensiController;
use App\Http\Controllers\Tu\ResetSandiController;
use App\Http\Controllers\Wali\AksiFormController as WaliAksiFormController;
use App\Http\Controllers\Wali\IzinHariPenuhController;
use App\Http\Controllers\Wali\PageController as WaliPageController;
use App\Http\Controllers\Wali\PenilaianController;
use App\Http\Controllers\WebAuthController;
use Illuminate\Support\Facades\Route;

// =====================================================
// HALAMAN AWAL
// =====================================================

Route::get('/', [PublikPageController::class, 'home'])->name('home');

// =====================================================
// AUTENTIKASI WEB
// =====================================================

Route::get('/masuk', [PublikPageController::class, 'masuk'])
    ->name('login');

Route::post('/masuk', [WebAuthController::class, 'login'])
    ->name('login.proses');

Route::post('/keluar', [WebAuthController::class, 'logout'])
    ->name('logout');

Route::middleware('role:admin,kepsek,pks_kurikulum,pks_kesiswaan,pks_sarpras,tu,wali_kelas,guru_mapel,siswa')->group(function () {
    Route::get('/dashboard', [WebAuthController::class, 'roleDashboard'])
        ->name('role.dashboard');

    Route::post('/ganti-role', [WebAuthController::class, 'switchRole'])
        ->name('role.switch');
});

Route::get('/admin', [RoleDashboardController::class, 'show'])
    ->middleware('role:admin')
    ->name('admin.dashboard');

Route::get('/kurikulum', [RoleDashboardController::class, 'show'])
    ->middleware('role:pks_kurikulum')
    ->name('kurikulum.dashboard');

Route::get('/kesiswaan', [RoleDashboardController::class, 'show'])
    ->middleware('role:pks_kesiswaan')
    ->name('kesiswaan.dashboard');

Route::get('/sarpras', [RoleDashboardController::class, 'show'])
    ->middleware('role:pks_sarpras')
    ->name('sarpras.dashboard');

Route::middleware(['role:pks_sarpras', 'permission:ruang.kelola'])->prefix('/sarpras')->name('sarpras.')->group(function () {
    Route::get('/kondisi-kelas', [SarprasController::class, 'kondisiKelas'])
        ->name('kondisi-kelas');
    Route::put('/kelas/{idKelas}/kondisi', [SarprasController::class, 'updateClassCondition'])
        ->name('kelas.kondisi.update');
});

Route::get('/wali', [RoleDashboardController::class, 'show'])
    ->middleware('role:wali_kelas')
    ->name('wali.dashboard');

Route::get('/guru', [RoleDashboardController::class, 'show'])
    ->middleware('role:guru_mapel')
    ->name('guru.dashboard');

// Lupa kata sandi mandiri untuk semua role (tanpa SMTP).
Route::middleware('guest')->group(function () {
    Route::get('/lupa-sandi', [LupaSandiController::class, 'showRequestForm'])
        ->name('password.request');

    Route::post('/lupa-sandi', [LupaSandiController::class, 'verify'])
        ->name('password.verify');

    Route::get('/reset-sandi/{token}', [LupaSandiController::class, 'showResetForm'])
        ->name('password.reset');

    Route::post('/reset-sandi/{token}', [LupaSandiController::class, 'reset'])
        ->name('password.update');
});

// =====================================================
// AUTENTIKASI API
// =====================================================

Route::post('/login', [AuthController::class, 'login']);

// =====================================================
// PPDB PUBLIK
// =====================================================

Route::get('/ppdb', [PublikPageController::class, 'ppdb'])
    ->name('ppdb');

Route::post('/ppdb', [PendaftaranPpdbController::class, 'store'])
    ->name('ppdb.store');

Route::post('/ppdb/draf', [PendaftaranPpdbController::class, 'draft'])
    ->name('ppdb.draf');

Route::get('/ppdb/status', [PublikPageController::class, 'status'])
    ->name('ppdb.status');

Route::post('/ppdb/status/berkas', [PublikAksiFormController::class, 'berkasUlang'])
    ->name('ppdb.status.berkas');

// =====================================================
// BERANDA
// =====================================================

Route::get('/beranda', [PublikPageController::class, 'beranda'])
    ->name('beranda');

Route::get('/verifikasi-rapor/{kode}', [RaporLifecycleController::class, 'verify'])
    ->name('rapor.verifikasi');

Route::get('/verifikasi/{kode}', [RaporLifecycleController::class, 'verify'])
    ->where('kode', '[a-f0-9]{32}')
    ->name('dokumen.verifikasi');

Route::prefix('pengumuman')
    ->name('pengumuman.')
    ->middleware([
        'role:admin,kepsek,pks_kurikulum,pks_kesiswaan,pks_sarpras,tu,wali_kelas,guru_mapel,siswa',
        'permission:pengumuman.lihat',
    ])
    ->group(function () {
        Route::get('/', [PengumumanController::class, 'index'])->name('index');
        Route::post('/', [PengumumanController::class, 'store'])
            ->middleware('permission:pengumuman.kelola')
            ->name('simpan');
        Route::get('/{id}/edit', [PengumumanController::class, 'edit'])
            ->whereNumber('id')
            ->middleware('permission:pengumuman.kelola')
            ->name('edit');
        Route::put('/{id}', [PengumumanController::class, 'update'])
            ->whereNumber('id')
            ->middleware('permission:pengumuman.kelola')
            ->name('update');
        Route::patch('/{id}/arsip', [PengumumanController::class, 'archive'])
            ->whereNumber('id')
            ->middleware('permission:pengumuman.kelola')
            ->name('arsip');
    });

Route::prefix('legger')
    ->name('legger.')
    ->middleware(['role:kepsek,pks_kurikulum,tu,wali_kelas', 'permission:legger.lihat'])
    ->group(function () {
        Route::get('/', [LeggerController::class, 'index'])->name('index');
        Route::get('/pdf', [LeggerController::class, 'pdf'])->name('pdf');
        Route::get('/xlsx', [LeggerController::class, 'xlsx'])->name('xlsx');
    });

// =====================================================
// NOTIFIKASI
// =====================================================

Route::middleware('role:admin,kepsek,pks_kurikulum,pks_kesiswaan,pks_sarpras,tu,wali_kelas,guru_mapel,siswa')->group(function () {
    Route::get('/notifikasi', [PublikPageController::class, 'notifikasi'])
        ->name('notifikasi');

    Route::post('/notifikasi/{id}/baca', [PublikAksiFormController::class, 'notifikasiBaca'])
        ->whereNumber('id')
        ->name('notifikasi.baca');

    Route::post('/notifikasi/baca-semua', [PublikAksiFormController::class, 'notifikasiBacaSemua'])
        ->name('notifikasi.baca-semua');
});

// =====================================================
// GANTI SANDI
// =====================================================

Route::middleware(
    'role:'.implode(',', config('sekolah.role_ganti_sandi_sendiri', []))
)->get('/akun/sandi', [PublikPageController::class, 'sandi'])
    ->name('akun.sandi');

Route::middleware(
    'role:'.implode(',', config('sekolah.role_ganti_sandi_sendiri', []))
)->post('/akun/sandi', [WebAuthController::class, 'changePassword'])
    ->name('akun.sandi.update');

// =====================================================
// SISWA
// =====================================================

Route::prefix('siswa')
    ->name('siswa.')
    ->middleware('role:siswa')
    ->group(function () {
        Route::get('/', [SiswaPageController::class, 'siswaDashboard'])
            ->name('dashboard');

        Route::get('/profil', [SiswaPageController::class, 'profil'])
            ->name('profil');

        Route::get('/dokumen/{idDokumen}/preview', [SiswaPageController::class, 'dokumenPreviewSiswa'])
            ->whereNumber('idDokumen')
            ->name('dokumen.preview');

        Route::get('/konfirmasi', [SiswaPageController::class, 'konfirmasi'])
            ->name('konfirmasi');

        Route::post('/konfirmasi', [SiswaAksiFormController::class, 'konfirmasiSiswa'])
            ->name('konfirmasi.simpan');

        Route::get('/pengajuan-perubahan', [SiswaPageController::class, 'pengajuan'])
            ->name('pengajuan');

        Route::post('/pengajuan-perubahan', [SiswaAksiFormController::class, 'pengajuanSiswa'])
            ->name('pengajuan.simpan');

        Route::get('/jadwal', [SiswaPageController::class, 'jadwalSiswa'])
            ->name('jadwal');

        Route::get('/kehadiran', [SiswaPageController::class, 'absensiSiswa'])
            ->name('absensi');

        Route::get('/rapor', [SiswaPageController::class, 'raporSiswa'])
            ->name('rapor');

        Route::get('/rapor/{id}/pdf', [RaporLifecycleController::class, 'pdf'])
            ->whereNumber('id')
            ->name('rapor.pdf');

        Route::get('/kartu', [KartuPelajarController::class, 'digitalSiswa'])
            ->middleware('permission:kartu.lihat_sendiri')
            ->name('kartu');
        Route::get('/kartu/pdf', [KartuPelajarController::class, 'pdfSiswa'])
            ->middleware('permission:kartu.lihat_sendiri')
            ->name('kartu.pdf');

    });

// =====================================================
// GURU / WALI KELAS
// =====================================================

Route::prefix('guru')
    ->name('guru.')
    ->middleware('role:wali_kelas')
    ->group(function () {
        Route::get('/kelas', [WaliPageController::class, 'guruKelas'])
            ->name('kelas');

        Route::get('/kelengkapan', [WaliPageController::class, 'guruKelengkapan'])
            ->name('kelengkapan');

        Route::get('/pengajuan-perubahan', [WaliPageController::class, 'guruPengajuan'])
            ->name('pengajuan');

        Route::get('/pengajuan-perubahan/{id}/bukti/{idDetail}', [WaliPageController::class, 'guruPengajuanBukti'])
            ->whereNumber('id')->whereNumber('idDetail')
            ->name('pengajuan.bukti');

        Route::post('/pengajuan-perubahan', [WaliAksiFormController::class, 'persetujuanSimpan'])
            ->name('pengajuan.simpan');

        Route::get('/catatan', [WaliPageController::class, 'catatan'])
            ->name('catatan');

        Route::post('/catatan', [WaliAksiFormController::class, 'catatanSimpan'])
            ->name('catatan.simpan');

        Route::get('/rapor', [WaliPageController::class, 'guruRapor'])
            ->name('rapor');

        Route::post('/rapor', [WaliAksiFormController::class, 'raporSimpan'])
            ->name('rapor.simpan');

        Route::post('/rapor/finalisasi', [WaliAksiFormController::class, 'raporFinalisasi'])
            ->name('rapor.finalisasi');

    });

Route::prefix('wali')
    ->name('wali.')
    ->middleware(['role:wali_kelas', 'permission:ttd.kelola_sendiri'])
    ->group(function () {
        Route::get('/rapor/alur', [RaporLifecycleController::class, 'index'])
            ->name('rapor.alur');
        Route::post('/rapor/generate', [RaporLifecycleController::class, 'generate'])
            ->name('rapor.generate');
        Route::post('/rapor/finalisasi-alur', [RaporLifecycleController::class, 'finalize'])
            ->name('rapor.finalisasi');
        Route::get('/rapor/{id}/pdf', [RaporLifecycleController::class, 'pdf'])
            ->whereNumber('id')
            ->name('rapor.pdf');

        Route::get('/tanda-tangan', [TandaTanganController::class, 'index'])
            ->name('tanda-tangan');
        Route::post('/tanda-tangan', [TandaTanganController::class, 'store'])
            ->name('tanda-tangan.simpan');
        Route::delete('/tanda-tangan', [TandaTanganController::class, 'destroy'])
            ->name('tanda-tangan.cabut');
        Route::get('/tanda-tangan/{id}/pratinjau', [TandaTanganController::class, 'preview'])
            ->whereNumber('id')
            ->name('tanda-tangan.preview');
    });

Route::prefix('guru')
    ->name('guru.')
    ->middleware(['role:guru_mapel', 'permission:absensi.isi_sesi'])
    ->group(function () {
        Route::get('/absensi', [GuruAbsensiController::class, 'index'])
            ->name('absensi');

        Route::post('/absensi', [GuruAbsensiController::class, 'store'])
            ->name('absensi.simpan');
    });

Route::prefix('guru')
    ->name('guru.')
    ->middleware(['role:guru_mapel', 'permission:nilai.input_sendiri'])
    ->group(function () {
        Route::get('/nilai', [GuruPenilaianController::class, 'index'])
            ->name('nilai');

        Route::post('/nilai', [GuruPenilaianController::class, 'store'])
            ->name('nilai.simpan');

        Route::post('/nilai/koreksi', [GuruPenilaianController::class, 'submitCorrection'])
            ->name('nilai.koreksi');

        Route::get('/nilai/impor/templat', [GradeImportController::class, 'template'])
            ->name('nilai.impor.templat');
        Route::post('/nilai/impor', [GradeImportController::class, 'preview'])
            ->name('nilai.impor.upload');
        Route::get('/nilai/impor/{batch}', [GradeImportController::class, 'show'])
            ->whereNumber('batch')
            ->name('nilai.impor.preview');
        Route::post('/nilai/impor/{batch}/terapkan', [GradeImportController::class, 'apply'])
            ->whereNumber('batch')
            ->name('nilai.impor.terapkan');
    });

Route::prefix('wali')
    ->name('wali.')
    ->middleware(['role:wali_kelas', 'permission:absensi.izin_hari_penuh'])
    ->group(function () {
        Route::get('/izin-hari-penuh', [IzinHariPenuhController::class, 'index'])
            ->name('izin-hari-penuh');

        Route::post('/izin-hari-penuh', [IzinHariPenuhController::class, 'store'])
            ->name('izin-hari-penuh.simpan');
    });

Route::prefix('wali')
    ->name('wali.')
    ->middleware('role:wali_kelas')
    ->group(function () {
        Route::get('/penilaian-kepribadian', [PenilaianController::class, 'index'])
            ->middleware('permission:kepribadian.input')
            ->name('penilaian-kepribadian');
        Route::post('/penilaian-kepribadian', [PenilaianController::class, 'store'])
            ->middleware('permission:kepribadian.input')
            ->name('penilaian-kepribadian.simpan');
        Route::post('/penilaian-kepribadian/salin', [PenilaianController::class, 'copy'])
            ->middleware('permission:kepribadian.input')
            ->name('penilaian-kepribadian.salin');

        Route::get('/penilaian-impor/kepribadian/templat', [AssessmentImportController::class, 'personalityTemplate'])
            ->middleware('permission:kepribadian.input')
            ->name('penilaian-impor.kepribadian.template');
        Route::post('/penilaian-impor/kepribadian', [AssessmentImportController::class, 'personalityPreview'])
            ->middleware('permission:kepribadian.input')
            ->name('penilaian-impor.kepribadian.upload');
        Route::get('/penilaian-impor/kepribadian/{batch}', [AssessmentImportController::class, 'show'])
            ->whereNumber('batch')
            ->middleware('permission:kepribadian.input')
            ->name('penilaian-impor.kepribadian.preview');
        Route::post('/penilaian-impor/kepribadian/{batch}/terapkan', [AssessmentImportController::class, 'apply'])
            ->whereNumber('batch')
            ->middleware('permission:kepribadian.input')
            ->name('penilaian-impor.kepribadian.apply');

        Route::get('/penilaian-impor/ekskul/templat', [AssessmentImportController::class, 'extracurricularTemplate'])
            ->middleware('permission:ekskul.impor_kelas')
            ->name('penilaian-impor.ekskul.template');
        Route::post('/penilaian-impor/ekskul', [AssessmentImportController::class, 'extracurricularPreview'])
            ->middleware('permission:ekskul.impor_kelas')
            ->name('penilaian-impor.ekskul.upload');
        Route::get('/penilaian-impor/ekskul/{batch}', [AssessmentImportController::class, 'show'])
            ->whereNumber('batch')
            ->middleware('permission:ekskul.impor_kelas')
            ->name('penilaian-impor.ekskul.preview');
        Route::post('/penilaian-impor/ekskul/{batch}/terapkan', [AssessmentImportController::class, 'apply'])
            ->whereNumber('batch')
            ->middleware('permission:ekskul.impor_kelas')
            ->name('penilaian-impor.ekskul.apply');
    });

Route::prefix('kesiswaan')
    ->name('kesiswaan.')
    ->middleware('role:pks_kesiswaan')
    ->group(function () {
        Route::get('/ekstrakurikuler', [KesiswaanPenilaianController::class, 'extracurriculars'])
            ->middleware('permission:ekskul.master.kelola')
            ->name('ekstrakurikuler');
        Route::post('/ekstrakurikuler', [KesiswaanPenilaianController::class, 'storeExtracurricular'])
            ->middleware('permission:ekskul.master.kelola')
            ->name('ekstrakurikuler.simpan');
        Route::put('/ekstrakurikuler/{id}', [KesiswaanPenilaianController::class, 'updateExtracurricular'])
            ->whereNumber('id')
            ->middleware('permission:ekskul.master.kelola')
            ->name('ekstrakurikuler.ubah');
        Route::patch('/ekstrakurikuler/{id}/status', [KesiswaanPenilaianController::class, 'toggleExtracurricular'])
            ->whereNumber('id')
            ->middleware('permission:ekskul.master.kelola')
            ->name('ekstrakurikuler.status');

        Route::get('/prestasi', [KesiswaanPenilaianController::class, 'achievements'])
            ->middleware('permission:prestasi.kelola')
            ->name('prestasi');
        Route::post('/prestasi', [KesiswaanPenilaianController::class, 'storeAchievement'])
            ->middleware('permission:prestasi.kelola')
            ->name('prestasi.simpan');
        Route::put('/prestasi/{id}', [KesiswaanPenilaianController::class, 'updateAchievement'])
            ->whereNumber('id')
            ->middleware('permission:prestasi.kelola')
            ->name('prestasi.ubah');
        Route::delete('/prestasi/{id}', [KesiswaanPenilaianController::class, 'deleteAchievement'])
            ->whereNumber('id')
            ->middleware('permission:prestasi.kelola')
            ->name('prestasi.hapus');

        Route::get('/ekstrakurikuler/impor/templat', [AssessmentImportController::class, 'extracurricularTemplate'])
            ->middleware('permission:ekskul.impor_sekolah')
            ->name('ekstrakurikuler-impor.template');
        Route::post('/ekstrakurikuler/impor', [AssessmentImportController::class, 'extracurricularPreview'])
            ->middleware('permission:ekskul.impor_sekolah')
            ->name('ekstrakurikuler-impor.upload');
        Route::get('/ekstrakurikuler/impor/{batch}', [AssessmentImportController::class, 'show'])
            ->whereNumber('batch')
            ->middleware('permission:ekskul.impor_sekolah')
            ->name('ekstrakurikuler-impor.preview');
        Route::post('/ekstrakurikuler/impor/{batch}/terapkan', [AssessmentImportController::class, 'apply'])
            ->whereNumber('batch')
            ->middleware('permission:ekskul.impor_sekolah')
            ->name('ekstrakurikuler-impor.apply');

        Route::get('/mutasi', [KesiswaanPageController::class, 'mutasiKesiswaan'])
            ->middleware('permission:mutasi.lihat')
            ->name('mutasi');
        Route::post('/mutasi/{id}/rekomendasi', [KesiswaanAksiFormController::class, 'mutasiRekomendasi'])
            ->whereNumber('id')
            ->middleware('permission:mutasi.rekomendasi')
            ->name('mutasi.rekomendasi');
        Route::get('/mutasi/{id}/lampiran', [KesiswaanAksiFormController::class, 'mutasiLampiran'])
            ->whereNumber('id')
            ->middleware('permission:mutasi.lihat')
            ->name('mutasi.lampiran');

        Route::get('/kartu', [KartuPelajarController::class, 'pksIndex'])
            ->middleware('permission:kartu.kelola')
            ->name('kartu');
        Route::post('/kartu/cetak-ulang/{idPermintaan}/keputusan', [KartuPelajarController::class, 'putuskanCetakUlang'])
            ->whereNumber('idPermintaan')
            ->middleware('permission:kartu.kelola')
            ->name('kartu.cetak-ulang.putuskan');
    });

Route::prefix('absensi')
    ->name('absensi.')
    ->middleware(['role:wali_kelas,pks_kesiswaan', 'permission:absensi.koreksi'])
    ->group(function () {
        Route::get('/koreksi', [AbsensiCorrectionController::class, 'index'])
            ->name('koreksi');

        Route::post('/koreksi', [AbsensiCorrectionController::class, 'store'])
            ->name('koreksi.simpan');
    });

// =====================================================
// TATA USAHA (TU)
// =====================================================

Route::prefix('tu')
    ->name('tu.')
    ->middleware('role:tu')
    ->group(function () {
        Route::get('/ppdb/target', [TargetPpdbController::class, 'index'])
            ->middleware('permission:ppdb.target.kelola')
            ->name('ppdb-target');
        Route::put('/ppdb/target', [TargetPpdbController::class, 'simpan'])
            ->middleware('permission:ppdb.target.kelola')
            ->name('ppdb-target.simpan');

        Route::get('/identitas-dokumen', [IdentitasDokumenController::class, 'index'])
            ->middleware('permission:pengaturan.kelola')
            ->name('identitas-dokumen');
        Route::put('/identitas-dokumen', [IdentitasDokumenController::class, 'simpan'])
            ->middleware('permission:pengaturan.kelola')
            ->name('identitas-dokumen.simpan');

        Route::get('/rapor/alur', [RaporLifecycleController::class, 'index'])
            ->name('rapor.alur');
        Route::post('/rapor/ajukan', [RaporLifecycleController::class, 'submit'])
            ->name('rapor.ajukan');
        Route::post('/rapor/rilis', [RaporLifecycleController::class, 'release'])
            ->name('rapor.rilis');
        Route::get('/rapor/{id}/pdf', [RaporLifecycleController::class, 'pdf'])
            ->whereNumber('id')
            ->name('rapor.pdf');

        Route::get('/', [TuPageController::class, 'tuDashboard'])
            ->name('dashboard');

        Route::post('/pengingat', [TuAksiFormController::class, 'pengingat'])
            ->name('pengingat');

        Route::get('/antrean', [TuPageController::class, 'antrean'])
            ->name('antrean');

        Route::get('/verifikasi/{id}', [TuPageController::class, 'verifikasi'])
            ->name('verifikasi');

        Route::get('/dokumen/{idDokumen}', [TuPageController::class, 'dokumenPreview'])
            ->whereNumber('idDokumen')->name('dokumen.preview');

        Route::post('/verifikasi', [KesiswaanAksiFormController::class, 'verifikasiSimpan'])
            ->name('verifikasi.simpan');

        // Data induk siswa. Nama "siswa" dan "siswa.detail" dipakai menu sidebar,
        // dashboard TU, dan view tu/siswa, jangan diganti tanpa mengubah view.

        Route::get('/siswa', [SiswaController::class, 'index'])
            ->name('siswa');

        Route::get('/siswa/{id}', [SiswaController::class, 'show'])
            ->name('siswa.detail');

        Route::get('/siswa/{id}/dokumen', [TuPageController::class, 'dokumenSiswa'])
            ->name('siswa.dokumen');

        Route::post('/siswa/{id}/dokumen', [TuAksiFormController::class, 'dokumenSimpan'])
            ->whereNumber('id')->name('siswa.dokumen.simpan');

        Route::patch('/siswa/{id}/dokumen/{idDokumen}', [TuAksiFormController::class, 'dokumenNonaktif'])
            ->whereNumber('id')->whereNumber('idDokumen')->name('siswa.dokumen.nonaktif');

        Route::post('/siswa', [SiswaController::class, 'store'])
            ->name('siswa.store');

        Route::put('/siswa/{id}', [SiswaController::class, 'update'])
            ->name('siswa.update');

        Route::delete('/siswa/{id}', [SiswaController::class, 'destroy'])
            ->name('siswa.destroy');

        Route::get('/periode', [TuPageController::class, 'periode'])
            ->name('periode');

        Route::post('/periode', [TuAksiFormController::class, 'periodeSimpan'])
            ->name('periode.simpan');

        Route::post('/periode/{id}/tutup', [TuAksiFormController::class, 'periodeTutup'])
            ->whereNumber('id')->name('periode.tutup');

        Route::get('/reset-sandi', [ResetSandiController::class, 'index'])
            ->middleware('permission:akun.reset_sandi_siswa')
            ->name('reset');

        Route::post('/reset-sandi/{id}', [ResetSandiController::class, 'reset'])
            ->middleware(['throttle:30,1', 'permission:akun.reset_sandi_siswa'])
            ->name('reset.proses');

        Route::get('/kartu', [KartuPelajarController::class, 'tuIndex'])
            ->middleware('permission:kartu.cetak')
            ->name('kartu');
        Route::post('/kartu/terbitkan', [KartuPelajarController::class, 'terbitkan'])
            ->middleware('permission:kartu.cetak')
            ->name('kartu.terbitkan');
        Route::post('/kartu/cetak', [KartuPelajarController::class, 'cetak'])
            ->middleware('permission:kartu.cetak')
            ->name('kartu.cetak');
        Route::post('/kartu/{idKartu}/cetak-ulang', [KartuPelajarController::class, 'ajukanCetakUlang'])
            ->whereNumber('idKartu')
            ->middleware('permission:kartu.cetak')
            ->name('kartu.cetak-ulang');

        Route::get('/mutasi', [TuPageController::class, 'mutasiTu'])
            ->name('mutasi');

        Route::post('/mutasi', [KesiswaanAksiFormController::class, 'mutasiSimpan'])
            ->name('mutasi.simpan');

        Route::put('/mutasi/{id}', [KesiswaanAksiFormController::class, 'mutasiRevisi'])
            ->whereNumber('id')
            ->name('mutasi.revisi');

        Route::delete('/mutasi/{id}', [KesiswaanAksiFormController::class, 'mutasiBatalkan'])
            ->whereNumber('id')
            ->name('mutasi.batalkan');

        Route::get('/mutasi/{id}/lampiran', [KesiswaanAksiFormController::class, 'mutasiLampiran'])
            ->whereNumber('id')
            ->name('mutasi.lampiran');
    });

// =====================================================
// ADMINISTRASI DATA REFERENSI
// =====================================================

Route::prefix('admin/master')
    ->name('admin.')
    ->middleware(['role:admin', 'permission:referensi.kelola'])
    ->group(function () {
        Route::get('/referensi/{tab?}', [ReferensiController::class, 'index'])
            ->name('referensi');
        Route::post('/referensi/{tab}', [ReferensiController::class, 'store'])
            ->name('referensi.simpan');
        Route::put('/referensi/{tab}/{id}', [ReferensiController::class, 'update'])
            ->whereNumber('id')->name('referensi.ubah');
        Route::delete('/referensi/{tab}/{id}', [ReferensiController::class, 'destroy'])
            ->whereNumber('id')->name('referensi.hapus');
    });

// =====================================================
// AKADEMIK
// =====================================================

Route::prefix('akademik')
    ->name('akademik.')
    ->middleware('role:pks_kurikulum')
    ->group(function () {
        Route::get('/tahun-ajaran/wizard', [TahunAjaranWizardController::class, 'create'])
            ->middleware('permission:akademik.master.kelola')
            ->name('tahun-ajaran.wizard');
        Route::post('/tahun-ajaran/wizard', [TahunAjaranWizardController::class, 'store'])
            ->middleware('permission:akademik.master.kelola')
            ->name('tahun-ajaran.wizard.simpan');
        Route::get('/ppdb-target', [TargetPpdbController::class, 'index'])
            ->middleware('permission:ppdb.target.kelola')
            ->name('ppdb-target');
        Route::put('/ppdb-target', [TargetPpdbController::class, 'simpan'])
            ->middleware('permission:ppdb.target.kelola')
            ->name('ppdb-target.simpan');

        Route::get('/kelas', [KelasController::class, 'index'])
            ->middleware('permission:akademik.master.kelola')
            ->name('kelas');
        Route::post('/kelas/wali', [KelasController::class, 'tetapkan'])
            ->middleware(['permission:akademik.master.kelola', 'permission:penugasan.kelola'])
            ->name('kelas.wali');
        Route::delete('/kelas/wali/{id}', [KelasController::class, 'cabut'])
            ->whereNumber('id')
            ->middleware(['permission:akademik.master.kelola', 'permission:penugasan.kelola'])
            ->name('kelas.wali.cabut');
        Route::get('/semester/salin', [KurikulumPageController::class, 'salinSemester'])
            ->middleware(['permission:akademik.master.kelola', 'permission:penugasan.kelola'])
            ->name('semester.salin');
        Route::post('/semester/salin', [KurikulumAksiFormController::class, 'salinSemester'])
            ->middleware(['permission:akademik.master.kelola', 'permission:penugasan.kelola'])
            ->name('semester.salin.proses');
        Route::post('/semester/{id}/aktifkan', [KurikulumAksiFormController::class, 'aktifkanSemester'])
            ->whereNumber('id')
            ->middleware(['permission:akademik.master.kelola', 'permission:penugasan.kelola'])
            ->name('semester.aktifkan');
        Route::get('/kelas/{id}', [KelasController::class, 'detail'])
            ->whereNumber('id')
            ->middleware('permission:akademik.master.kelola')
            ->name('kelas.detail');
        Route::get('/kelas/{id}/unduh', [KelasController::class, 'unduh'])
            ->whereNumber('id')
            ->middleware('permission:akademik.master.kelola')
            ->name('kelas.unduh');
        Route::get('/kenaikan', [TuPageController::class, 'kenaikan'])
            ->middleware('permission:kenaikan_kelas.proses')
            ->name('kenaikan');
        Route::post('/kenaikan', [TuAksiFormController::class, 'kenaikanSimpan'])
            ->middleware('permission:kenaikan_kelas.proses')
            ->name('kenaikan.simpan');

        Route::get('/rapor/alur', [RaporLifecycleController::class, 'index'])
            ->name('rapor.alur');
        Route::post('/rapor/buka-kembali', [RaporLifecycleController::class, 'reopen'])
            ->name('rapor.buka-kembali');

        Route::put('/konfigurasi/predikat/rentang', [KonfigurasiController::class, 'simpanRentangPredikat'])
            ->name('konfigurasi.predikat.simpan');
        Route::get('/konfigurasi/{tab?}', [KonfigurasiController::class, 'index'])
            ->name('konfigurasi');
        Route::post('/konfigurasi/{tab}', [KonfigurasiController::class, 'store'])
            ->name('konfigurasi.simpan');
        Route::put('/konfigurasi/{tab}/{id}', [KonfigurasiController::class, 'update'])
            ->whereNumber('id')->name('konfigurasi.ubah');
        Route::delete('/konfigurasi/{tab}/{id}', [KonfigurasiController::class, 'destroy'])
            ->whereNumber('id')->name('konfigurasi.hapus');

        Route::get('/jadwal', [KurikulumPageController::class, 'jadwal'])
            ->name('jadwal');
        Route::get('/jadwal/pdf', [KurikulumPageController::class, 'jadwalPdf'])
            ->name('jadwal.pdf');
        Route::post('/jadwal', [KurikulumAksiFormController::class, 'jadwalSimpan'])
            ->name('jadwal.simpan');

        Route::prefix('penilaian')
            ->name('penilaian.')
            ->group(function () {
                Route::get('/', [App\Http\Controllers\Kurikulum\PenilaianController::class, 'index'])
                    ->middleware('permission:periode_penilaian.kelola')
                    ->name('index');
                Route::post('/periode-standar', [App\Http\Controllers\Kurikulum\PenilaianController::class, 'createStandardPeriods'])
                    ->middleware('permission:periode_penilaian.kelola')
                    ->name('periode-standar');
                Route::post('/periode', [App\Http\Controllers\Kurikulum\PenilaianController::class, 'updatePeriod'])
                    ->middleware('permission:periode_penilaian.kelola')
                    ->name('periode-simpan');
                Route::post('/koreksi', [App\Http\Controllers\Kurikulum\PenilaianController::class, 'decideCorrection'])
                    ->middleware('permission:nilai.koreksi_putuskan')
                    ->name('koreksi-putuskan');
            });
    });

// =====================================================
// KEPALA SEKOLAH
// =====================================================

Route::prefix('kepsek')
    ->middleware('role:kepsek,admin')
    ->group(function () {
        Route::get('/rapor/alur', [RaporLifecycleController::class, 'index'])
            ->middleware('role:kepsek')
            ->name('kepsek.rapor.alur');
        Route::post('/rapor/sahkan', [RaporLifecycleController::class, 'approve'])
            ->middleware('role:kepsek')
            ->name('kepsek.rapor.sahkan');

        Route::prefix('tanda-tangan')
            ->name('kepsek.tanda-tangan.')
            ->middleware(['role:kepsek', 'permission:ttd.kelola_sendiri'])
            ->group(function () {
                Route::get('/', [TandaTanganController::class, 'index'])->name('index');
                Route::post('/', [TandaTanganController::class, 'store'])->name('simpan');
                Route::delete('/', [TandaTanganController::class, 'destroy'])->name('cabut');
                Route::get('/{id}/pratinjau', [TandaTanganController::class, 'preview'])
                    ->whereNumber('id')->name('preview');
            });

        Route::get('/', [KepsekPageController::class, 'kepsekDashboard'])
            ->middleware('role:kepsek')
            ->name('kepsek.dashboard');

        Route::prefix('pengguna')
            ->name('admin.')
            ->middleware('permission:akun.kelola')
            ->group(function () {
                Route::get('/', [KepsekPageController::class, 'pengguna'])
                    ->name('pengguna');

                Route::get('/tambah', [KepsekPageController::class, 'penggunaTambah'])
                    ->name('pengguna.tambah');

                Route::post('/simpan', [KepsekPageController::class, 'penggunaSimpan'])
                    ->name('pengguna.simpan');

                Route::get('/{id}/edit', [KepsekPageController::class, 'penggunaEdit'])
                    ->name('pengguna.edit');

                Route::put('/{id}', [PenggunaController::class, 'update'])
                    ->name('pengguna.update');

                Route::patch('/{id}/status', [PenggunaController::class, 'ubahStatus'])
                    ->name('pengguna.status');

                Route::delete('/{id}', [PenggunaController::class, 'destroy'])
                    ->name('pengguna.hapus');
            });

        Route::prefix('admin')
            ->name('admin.')
            ->middleware('role:admin')
            ->group(function () {
                Route::get('/impor-data-master', [AssessmentImportController::class, 'masterIndex'])
                    ->middleware('permission:impor.data_master')
                    ->name('impor-data-master');
                Route::get('/impor-data-master/templat/{kind}', [AssessmentImportController::class, 'masterTemplate'])
                    ->whereIn('kind', ['data_guru', 'data_siswa'])
                    ->middleware('permission:impor.data_master')
                    ->name('impor-data-master.template');
                Route::post('/impor-data-master/{kind}', [AssessmentImportController::class, 'masterPreview'])
                    ->whereIn('kind', ['data_guru', 'data_siswa'])
                    ->middleware('permission:impor.data_master')
                    ->name('impor-data-master.upload');
                Route::get('/impor-data-master/{batch}', [AssessmentImportController::class, 'show'])
                    ->whereNumber('batch')
                    ->middleware('permission:impor.data_master')
                    ->name('impor-data-master.preview');
                Route::post('/impor-data-master/{batch}/terapkan', [AssessmentImportController::class, 'apply'])
                    ->whereNumber('batch')
                    ->middleware('permission:impor.data_master')
                    ->name('impor-data-master.apply');
            });

        Route::get('/staf', [PenggunaController::class, 'staf'])
            ->middleware('permission:akun.kelola')
            ->name('admin.staf');

        Route::get('/reset-sandi', [ResetSandiController::class, 'index'])
            ->middleware(['role:admin', 'permission:akun.reset_sandi_staf', 'permission:akun.reset_sandi_siswa'])
            ->name('admin.reset-sandi');

        Route::post('/reset-sandi/{id}', [ResetSandiController::class, 'reset'])
            ->middleware(['role:admin', 'throttle:30,1', 'permission:akun.reset_sandi_staf', 'permission:akun.reset_sandi_siswa'])
            ->name('admin.reset-sandi.proses');

        Route::get('/pengaturan', [PengaturanController::class, 'index'])
            ->middleware('permission:pengaturan.teknis.kelola')
            ->name('admin.pengaturan');

        Route::put('/pengaturan', [PengaturanController::class, 'update'])
            ->middleware('permission:pengaturan.teknis.kelola')
            ->name('admin.pengaturan.simpan');

        Route::get('/log-login', [LogController::class, 'login'])
            ->middleware('permission:log_login.lihat')
            ->name('admin.log');

        Route::get('/audit', [LogController::class, 'audit'])
            ->middleware('permission:audit.lihat')
            ->name('admin.audit');

        Route::get('/mutasi', [KepsekPageController::class, 'mutasiKepsek'])
            ->middleware('role:kepsek')
            ->name('kepsek.mutasi');

        Route::post('/mutasi/{id}/keputusan', [KesiswaanAksiFormController::class, 'mutasiPutuskan'])
            ->whereNumber('id')
            ->middleware('role:kepsek')
            ->name('kepsek.mutasi.putuskan');

        Route::get('/mutasi/{id}/lampiran', [KesiswaanAksiFormController::class, 'mutasiLampiran'])
            ->whereNumber('id')
            ->middleware('role:kepsek')
            ->name('kepsek.mutasi.lampiran');
    });
