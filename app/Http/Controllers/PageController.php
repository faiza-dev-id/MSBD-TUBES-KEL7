<?php

namespace App\Http\Controllers;

class PageController extends Controller
{
    private const ACTIONS = [
        'beranda' => Publik\PageController::class,
        'notifikasi' => Publik\PageController::class,
        'home' => Publik\PageController::class,
        'masuk' => Publik\PageController::class,
        'ppdb' => Publik\PageController::class,
        'status' => Publik\PageController::class,
        'sandi' => Publik\PageController::class,
        'siswaDashboard' => Siswa\PageController::class,
        'profil' => Siswa\PageController::class,
        'dokumenPreviewSiswa' => Siswa\PageController::class,
        'pengajuan' => Siswa\PageController::class,
        'konfirmasi' => Siswa\PageController::class,
        'jadwalSiswa' => Siswa\PageController::class,
        'absensiSiswa' => Siswa\PageController::class,
        'raporSiswa' => Siswa\PageController::class,
        'jadwalGuru' => Wali\PageController::class,
        'guruKelas' => Wali\PageController::class,
        'guruPengajuan' => Wali\PageController::class,
        'guruPengajuanBukti' => Wali\PageController::class,
        'guruKelengkapan' => Wali\PageController::class,
        'catatan' => Wali\PageController::class,
        'guruAbsensi' => Wali\PageController::class,
        'guruRapor' => Wali\PageController::class,
        'tuDashboard' => Tu\PageController::class,
        'verifikasi' => Tu\PageController::class,
        'antrean' => Tu\PageController::class,
        'kelulusan' => Tu\PageController::class,
        'dokumenSiswa' => Tu\PageController::class,
        'dokumenPreview' => Tu\PageController::class,
        'resetSandi' => Tu\PageController::class,
        'dataSiswa' => Tu\PageController::class,
        'detailSiswa' => Tu\PageController::class,
        'periode' => Tu\PageController::class,
        'kelas' => Tu\PageController::class,
        'kelasDetail' => Tu\PageController::class,
        'kenaikan' => Tu\PageController::class,
        'referensi' => Tu\PageController::class,
        'checklistRef' => Tu\PageController::class,
        'aturan' => Tu\PageController::class,
        'konfigurasi' => Tu\PageController::class,
        'mutasiTu' => Tu\PageController::class,
        'jadwal' => Kurikulum\PageController::class,
        'mutasiKepsek' => Kepsek\PageController::class,
        'kepsekDashboard' => Kepsek\PageController::class,
        'pengguna' => Kepsek\PageController::class,
        'penggunaSimpan' => Kepsek\PageController::class,
        'penggunaTambah' => Kepsek\PageController::class,
        'penggunaEdit' => Kepsek\PageController::class,
        'penggunaUpdate' => Kepsek\PageController::class,
        'penggunaUbahStatus' => Kepsek\PageController::class,
        'staf' => Kepsek\PageController::class,
        'pengaturan' => Kepsek\PageController::class,
        'logLogin' => Kepsek\PageController::class,
        'audit' => Kepsek\PageController::class,
    ];

    public function __call(string $name, array $arguments): mixed
    {
        $controller = self::ACTIONS[$name] ?? null;

        if ($controller === null) {
            throw new \BadMethodCallException(sprintf('Method %s::%s does not exist.', self::class, $name));
        }

        return app($controller)->$name(...$arguments);
    }

    public static function daftarSlotJadwal(): array
    {
        return Kurikulum\PageController::daftarSlotJadwal();
    }

    public static function daftarHariJadwal(): array
    {
        return Kurikulum\PageController::daftarHariJadwal();
    }

    public static function daftarNomorHariJadwal(): array
    {
        return Kurikulum\PageController::daftarNomorHariJadwal();
    }
}
