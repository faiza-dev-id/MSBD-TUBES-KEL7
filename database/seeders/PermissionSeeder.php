<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PermissionSeeder extends Seeder
{
    private const MATRIX = [
        'akun.kelola' => ['nama' => 'Mengelola akun staf dan role', 'roles' => ['admin']],
        'akun.reset_sandi_staf' => ['nama' => 'Mereset sandi staf', 'roles' => ['admin']],
        'akun.reset_sandi_siswa' => ['nama' => 'Mereset sandi siswa', 'roles' => ['admin', 'tu']],
        'hak_akses.kelola' => ['nama' => 'Mengelola hak akses', 'roles' => ['admin']],
        'pengaturan.kelola' => ['nama' => 'Mengelola cap, logo, dan identitas dokumen sekolah', 'roles' => ['tu']],
        'pengaturan.teknis.kelola' => ['nama' => 'Mengelola pengaturan teknis aplikasi', 'roles' => ['admin']],
        'impor.data_master' => ['nama' => 'Mengimpor data guru dan siswa', 'roles' => ['admin']],
        'referensi.kelola' => ['nama' => 'Mengelola data referensi', 'roles' => ['admin']],
        'audit.lihat' => ['nama' => 'Melihat jejak audit', 'roles' => ['admin', 'kepsek']],
        'log_login.lihat' => ['nama' => 'Melihat log login', 'roles' => ['admin', 'kepsek']],
        'ppdb.verifikasi' => ['nama' => 'Memverifikasi pendaftaran PPDB', 'roles' => ['tu']],
        'ppdb.target.kelola' => ['nama' => 'Mengatur tahun ajaran target PPDB', 'roles' => ['pks_kurikulum', 'tu']],
        'ppdb.statistik' => ['nama' => 'Melihat statistik PPDB', 'roles' => ['kepsek', 'pks_kesiswaan', 'tu']],
        'siswa.data_induk.kelola' => ['nama' => 'Mengelola data induk siswa', 'roles' => ['tu']],
        'dokumen_siswa.kelola' => ['nama' => 'Mengelola dokumen siswa', 'roles' => ['tu']],
        'siswa.lihat_semua' => ['nama' => 'Melihat semua data siswa', 'roles' => ['kepsek', 'pks_kurikulum', 'pks_kesiswaan', 'tu']],
        'siswa.lihat_perwalian' => ['nama' => 'Melihat siswa kelas perwalian', 'roles' => ['wali_kelas']],
        'siswa.lihat_kelas_ajar' => ['nama' => 'Melihat identitas siswa kelas ajar', 'roles' => ['guru_mapel']],
        'pembaruan_data.periode.kelola' => ['nama' => 'Mengelola periode pembaruan data', 'roles' => ['tu']],
        'pengajuan_perubahan.validasi_wali' => ['nama' => 'Memvalidasi pengajuan perubahan oleh wali', 'roles' => ['wali_kelas']],
        'pengajuan_perubahan.setujui' => ['nama' => 'Menyetujui pengajuan perubahan data', 'roles' => ['tu']],
        'mutasi.ajukan' => ['nama' => 'Mengajukan mutasi siswa', 'roles' => ['tu']],
        'mutasi.rekomendasi' => ['nama' => 'Merekomendasikan mutasi siswa', 'roles' => ['pks_kesiswaan']],
        'mutasi.putuskan' => ['nama' => 'Memutuskan mutasi siswa', 'roles' => ['kepsek']],
        'mutasi.lihat' => ['nama' => 'Melihat mutasi siswa', 'roles' => ['kepsek', 'pks_kurikulum', 'pks_kesiswaan', 'tu']],
        'akademik.master.kelola' => ['nama' => 'Mengelola master akademik', 'roles' => ['pks_kurikulum']],
        'penugasan.kelola' => ['nama' => 'Mengelola penugasan mengajar dan wali kelas', 'roles' => ['pks_kurikulum']],
        'kelas.penempatan_siswa' => ['nama' => 'Menempatkan siswa ke kelas', 'roles' => ['pks_kurikulum', 'tu']],
        'kelas.nama_cetak.kelola' => ['nama' => 'Mengelola nama cetak kelas', 'roles' => ['tu']],
        'kenaikan_kelas.proses' => ['nama' => 'Memproses kenaikan kelas', 'roles' => ['pks_kurikulum']],
        'jadwal.kelola' => ['nama' => 'Mengelola jadwal pelajaran', 'roles' => ['pks_kurikulum']],
        'jadwal.lihat_semua' => ['nama' => 'Melihat seluruh jadwal', 'roles' => ['kepsek', 'pks_kurikulum', 'pks_kesiswaan', 'pks_sarpras', 'tu']],
        'jadwal.lihat_sendiri' => ['nama' => 'Melihat jadwal sendiri', 'roles' => ['wali_kelas', 'guru_mapel', 'siswa']],
        'jadwal.sahkan' => ['nama' => 'Mengesahkan jadwal pelajaran', 'roles' => ['kepsek']],
        'ruang.kelola' => ['nama' => 'Mengelola ruang', 'roles' => ['pks_sarpras']],
        'pengumuman.kelola' => ['nama' => 'Mengelola pengumuman', 'roles' => ['kepsek', 'pks_sarpras']],
        'pengumuman.lihat' => ['nama' => 'Melihat pengumuman', 'roles' => ['admin', 'kepsek', 'pks_kurikulum', 'pks_kesiswaan', 'pks_sarpras', 'tu', 'wali_kelas', 'guru_mapel', 'siswa']],
        'absensi.isi_sesi' => ['nama' => 'Mengisi sesi absensi jadwal sendiri', 'roles' => ['guru_mapel']],
        'absensi.koreksi' => ['nama' => 'Mengoreksi absensi', 'roles' => ['pks_kesiswaan', 'wali_kelas']],
        'absensi.izin_hari_penuh' => ['nama' => 'Mencatat izin satu hari penuh', 'roles' => ['wali_kelas']],
        'absensi.lihat_kelas' => ['nama' => 'Melihat absensi kelas perwalian', 'roles' => ['wali_kelas']],
        'absensi.lihat_semua' => ['nama' => 'Melihat seluruh absensi', 'roles' => ['kepsek', 'pks_kurikulum']],
        'absensi.lihat_sendiri' => ['nama' => 'Melihat absensi sendiri', 'roles' => ['siswa']],
        'periode_penilaian.kelola' => ['nama' => 'Mengelola periode penilaian', 'roles' => ['pks_kurikulum']],
        'nilai.input_sendiri' => ['nama' => 'Menginput nilai mata pelajaran sendiri', 'roles' => ['guru_mapel']],
        'impor.nilai_mapel' => ['nama' => 'Mengimpor nilai mata pelajaran', 'roles' => ['guru_mapel']],
        'nilai.koreksi_ajukan' => ['nama' => 'Mengajukan koreksi nilai', 'roles' => ['guru_mapel']],
        'nilai.koreksi_putuskan' => ['nama' => 'Memutuskan koreksi nilai', 'roles' => ['pks_kurikulum']],
        'nilai.lihat_kelas' => ['nama' => 'Melihat nilai seluruh mapel kelas perwalian', 'roles' => ['wali_kelas']],
        'nilai.lihat_semua' => ['nama' => 'Melihat seluruh nilai', 'roles' => ['kepsek', 'pks_kurikulum']],
        'kepribadian.input' => ['nama' => 'Menginput penilaian kepribadian', 'roles' => ['wali_kelas']],
        'ekskul.master.kelola' => ['nama' => 'Mengelola master ekstrakurikuler', 'roles' => ['pks_kesiswaan']],
        'prestasi.kelola' => ['nama' => 'Mengelola prestasi siswa', 'roles' => ['pks_kesiswaan']],
        'ekskul.impor_sekolah' => ['nama' => 'Mengimpor ekstrakurikuler sekolah', 'roles' => ['pks_kesiswaan']],
        'ekskul.impor_kelas' => ['nama' => 'Mengimpor ekstrakurikuler kelas', 'roles' => ['wali_kelas']],
        'rapor.finalisasi' => ['nama' => 'Memfinalisasi rapor', 'roles' => ['wali_kelas']],
        'rapor.pratinjau' => ['nama' => 'Melihat pratinjau rapor', 'roles' => ['kepsek', 'pks_kurikulum', 'tu', 'wali_kelas']],
        'rapor.ajukan' => ['nama' => 'Mengajukan rapor', 'roles' => ['tu']],
        'rapor.cetak' => ['nama' => 'Mencetak rapor resmi', 'roles' => ['tu']],
        'rapor.rilis' => ['nama' => 'Merilis rapor', 'roles' => ['tu']],
        'rapor.sahkan' => ['nama' => 'Mengesahkan rapor', 'roles' => ['kepsek']],
        'rapor.buka_kembali' => ['nama' => 'Membuka kembali rapor', 'roles' => ['pks_kurikulum']],
        'rapor.lihat_sendiri' => ['nama' => 'Melihat rapor sendiri yang dirilis', 'roles' => ['siswa']],
        'legger.lihat' => ['nama' => 'Melihat legger', 'roles' => ['kepsek', 'pks_kurikulum', 'tu', 'wali_kelas']],
        'ttd.kelola_sendiri' => ['nama' => 'Mengelola tanda tangan sendiri', 'roles' => ['kepsek', 'wali_kelas']],
        'kartu.cetak' => ['nama' => 'Mencetak kartu pelajar', 'roles' => ['tu']],
        'kartu.kelola' => ['nama' => 'Menyetujui cetak ulang kartu', 'roles' => ['pks_kesiswaan']],
        'kartu.lihat_sendiri' => ['nama' => 'Melihat kartu sendiri', 'roles' => ['siswa']],
    ];

    public static function matrix(): array
    {
        return self::MATRIX;
    }

    public function run(): void
    {
        $defaultConnection = DB::connection();
        $connection = $defaultConnection;
        $isPostgreSql = $defaultConnection->getDriverName() === 'pgsql';

        if ($isPostgreSql) {
            $connection = DB::connection('pgsql_login');
            if ($connection->getDatabaseName() !== $defaultConnection->getDatabaseName()) {
                throw new RuntimeException('Koneksi pgsql_login harus menunjuk ke database yang sama dengan koneksi seeder.');
            }
        }

        $roles = $connection->table('role')->pluck('id_role', 'nama_role');

        foreach (self::MATRIX as $permission) {
            foreach ($permission['roles'] as $role) {
                if (! $roles->has($role)) {
                    throw new RuntimeException("Role {$role} harus di-seed sebelum matriks hak akses.");
                }
            }
        }

        $connection->transaction(function () use ($connection, $roles, $isPostgreSql): void {
            if ($isPostgreSql) {
                $connection->statement('SET LOCAL ROLE role_admin');
            }

            $codes = array_keys(self::MATRIX);
            $connection->table('role_hak_akses')->delete();

            $connection->table('hak_akses')->whereNotIn('kode', $codes)->delete();

            foreach (self::MATRIX as $code => $permission) {
                $module = explode('.', $code, 2)[0];
                $connection->table('hak_akses')->updateOrInsert(
                    ['kode' => $code],
                    ['nama' => $permission['nama'], 'modul' => $module]
                );

                $permissionId = $connection->table('hak_akses')->where('kode', $code)->value('id_hak_akses');

                foreach ($permission['roles'] as $role) {
                    $connection->table('role_hak_akses')->insert([
                        'id_role' => $roles[$role],
                        'id_hak_akses' => $permissionId,
                    ]);
                }
            }
        });

        foreach ($roles as $roleId) {
            Cache::forget('pengguna.role_permissions.'.$roleId);
        }
    }
}
