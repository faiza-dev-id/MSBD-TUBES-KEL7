<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Alur rekomendasi mutasi milik PKS Kesiswaan membaca nama siswa, status,
     * sekolah, kelas, dan pengguna saat menyusun halaman serta notifikasi.
     * Halaman notifikasi bersama juga dipakai seluruh peran PKS dan admin.
     */
    private const PENERIMA_NOTIFIKASI = 'role_pks_kesiswaan, role_pks_kurikulum, role_pks_sarpras, role_admin';

    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('GRANT SELECT (id_siswa, id_status_siswa, nama_lengkap, nisn) ON TABLE public.siswa TO role_pks_kesiswaan');
        DB::statement('GRANT SELECT (id_status_siswa, kode_status, nama_status) ON TABLE public.status_siswa TO role_pks_kesiswaan');
        DB::statement('GRANT SELECT (id_sekolah, nama_sekolah) ON TABLE public.sekolah TO role_pks_kesiswaan');
        DB::statement('GRANT SELECT (id_pengguna, username, is_aktif) ON TABLE public.pengguna TO role_pks_kesiswaan');
        DB::statement('GRANT SELECT (id_kelas, nama_kelas, is_aktif, id_tahun_ajaran) ON TABLE public.kelas TO role_pks_kesiswaan');

        DB::statement('GRANT SELECT ON TABLE public.mutasi_siswa TO role_pks_kesiswaan');
        DB::statement(
            'GRANT UPDATE (id_perekomendasi, status_rekomendasi, catatan_rekomendasi, direkomendasikan_pada, '
            .'status, tgl_keputusan) ON TABLE public.mutasi_siswa TO role_pks_kesiswaan'
        );
        DB::statement(
            'GRANT UPDATE (status, id_penyetuju, tgl_keputusan, catatan_keputusan) '
            .'ON TABLE public.mutasi_siswa TO role_kepsek'
        );
        DB::statement('GRANT SELECT ON TABLE public.pengaturan_sistem TO role_admin');
        DB::statement(
            'GRANT INSERT (kunci, nilai, deskripsi, id_pengguna_pengubah, tgl_diubah) '
            .'ON TABLE public.pengaturan_sistem TO role_admin'
        );
        DB::statement(
            'GRANT UPDATE (nilai, deskripsi, id_pengguna_pengubah, tgl_diubah) '
            .'ON TABLE public.pengaturan_sistem TO role_admin'
        );
        DB::statement(
            'GRANT USAGE, SELECT ON SEQUENCE public.pengaturan_sistem_id_pengaturan_seq TO role_admin'
        );
        DB::statement('GRANT SELECT ON TABLE public.tahun_ajaran TO role_admin');
        DB::statement('GRANT UPDATE (is_aktif) ON TABLE public.tahun_ajaran TO role_admin');
        DB::statement('GRANT SELECT ON TABLE public.semester TO role_admin');
        DB::statement('GRANT UPDATE (is_aktif) ON TABLE public.semester TO role_admin');
        DB::statement('GRANT UPDATE (username) ON TABLE public.pengguna TO role_admin');
        DB::statement(
            'GRANT SELECT (id_sekolah_asal, id_sekolah_tujuan, id_perekomendasi, status_rekomendasi, '
            .'catatan_rekomendasi, direkomendasikan_pada) ON TABLE public.mutasi_siswa TO role_kepsek'
        );

        // Akun Wali Kelas terhubung ke guru dan wajib punya satu rumpun mapel (P3).
        DB::statement('GRANT SELECT ON TABLE public.rumpun_mapel TO role_admin, role_kepsek');
        DB::statement('GRANT SELECT (id_rumpun) ON TABLE public.guru TO role_kepsek');
        DB::statement('GRANT INSERT (id_rumpun) ON TABLE public.guru TO role_admin, role_kepsek');
        DB::statement('GRANT UPDATE (id_rumpun) ON TABLE public.guru TO role_admin, role_kepsek');

        DB::statement(
            'GRANT SELECT (id_notifikasi, id_pengguna, judul, pesan, dibaca, dibuat_pada) '
            .'ON TABLE public.notifikasi TO '.self::PENERIMA_NOTIFIKASI
        );
        DB::statement(
            'GRANT UPDATE (dibaca) ON TABLE public.notifikasi TO '.self::PENERIMA_NOTIFIKASI
        );
        DB::statement(
            'GRANT INSERT (id_pengguna, judul, pesan, dibaca, dibuat_pada) '
            .'ON TABLE public.notifikasi TO role_pks_kesiswaan'
        );
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(
            'REVOKE SELECT (id_sekolah_asal, id_sekolah_tujuan, id_perekomendasi, status_rekomendasi, '
            .'catatan_rekomendasi, direkomendasikan_pada) ON TABLE public.mutasi_siswa FROM role_kepsek'
        );
        DB::statement('REVOKE UPDATE (id_rumpun) ON TABLE public.guru FROM role_admin, role_kepsek');
        DB::statement('REVOKE INSERT (id_rumpun) ON TABLE public.guru FROM role_admin, role_kepsek');
        DB::statement('REVOKE SELECT (id_rumpun) ON TABLE public.guru FROM role_kepsek');
        DB::statement('REVOKE SELECT ON TABLE public.rumpun_mapel FROM role_admin, role_kepsek');
        DB::statement(
            'REVOKE UPDATE (status, id_penyetuju, tgl_keputusan, catatan_keputusan) '
            .'ON TABLE public.mutasi_siswa FROM role_kepsek'
        );
        DB::statement(
            'REVOKE USAGE, SELECT ON SEQUENCE public.pengaturan_sistem_id_pengaturan_seq FROM role_admin'
        );
        DB::statement('REVOKE UPDATE (is_aktif) ON TABLE public.semester FROM role_admin');
        DB::statement('REVOKE UPDATE (username) ON TABLE public.pengguna FROM role_admin');
        DB::statement('REVOKE SELECT ON TABLE public.semester FROM role_admin');
        DB::statement('REVOKE UPDATE (is_aktif) ON TABLE public.tahun_ajaran FROM role_admin');
        DB::statement('REVOKE SELECT ON TABLE public.tahun_ajaran FROM role_admin');
        DB::statement(
            'REVOKE UPDATE (nilai, deskripsi, id_pengguna_pengubah, tgl_diubah) '
            .'ON TABLE public.pengaturan_sistem FROM role_admin'
        );
        DB::statement(
            'REVOKE INSERT (kunci, nilai, deskripsi, id_pengguna_pengubah, tgl_diubah) '
            .'ON TABLE public.pengaturan_sistem FROM role_admin'
        );
        DB::statement('REVOKE SELECT ON TABLE public.pengaturan_sistem FROM role_admin');
        DB::statement(
            'REVOKE UPDATE (id_perekomendasi, status_rekomendasi, catatan_rekomendasi, direkomendasikan_pada, '
            .'status, tgl_keputusan) ON TABLE public.mutasi_siswa FROM role_pks_kesiswaan'
        );
        DB::statement('REVOKE SELECT ON TABLE public.mutasi_siswa FROM role_pks_kesiswaan');
        DB::statement('REVOKE INSERT (id_pengguna, judul, pesan, dibaca, dibuat_pada) ON TABLE public.notifikasi FROM role_pks_kesiswaan');
        DB::statement('REVOKE UPDATE (dibaca) ON TABLE public.notifikasi FROM '.self::PENERIMA_NOTIFIKASI);
        DB::statement(
            'REVOKE SELECT (id_notifikasi, id_pengguna, judul, pesan, dibaca, dibuat_pada) '
            .'ON TABLE public.notifikasi FROM '.self::PENERIMA_NOTIFIKASI
        );
        DB::statement('REVOKE SELECT (id_kelas, nama_kelas, is_aktif, id_tahun_ajaran) ON TABLE public.kelas FROM role_pks_kesiswaan');
        DB::statement('REVOKE SELECT (id_pengguna, username, is_aktif) ON TABLE public.pengguna FROM role_pks_kesiswaan');
        DB::statement('REVOKE SELECT (id_sekolah, nama_sekolah) ON TABLE public.sekolah FROM role_pks_kesiswaan');
        DB::statement('REVOKE SELECT (id_status_siswa, kode_status, nama_status) ON TABLE public.status_siswa FROM role_pks_kesiswaan');
        DB::statement('REVOKE SELECT (id_siswa, id_status_siswa, nama_lengkap, nisn) ON TABLE public.siswa FROM role_pks_kesiswaan');
    }
};
