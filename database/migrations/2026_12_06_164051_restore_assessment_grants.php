<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $connection = DB::connection('pgsql_maintenance');
        if ($connection->getDatabaseName() !== DB::connection()->getDatabaseName()) {
            throw new RuntimeException(
                'Koneksi pgsql_maintenance harus menunjuk ke database yang sama dengan koneksi migrasi.'
            );
        }

        $connection->transaction(function () use ($connection): void {
            // Referensi periode penilaian yang dibutuhkan dashboard/halaman nilai.
            $connection->statement(<<<'SQL'
                GRANT SELECT ON public.skala_deskripsi_capaian
                    TO role_pks_kurikulum, role_guru_mapel, role_wali_kelas, role_kepsek
                SQL);
            $connection->statement(<<<'SQL'
                GRANT INSERT, UPDATE, DELETE ON public.skala_deskripsi_capaian
                    TO role_pks_kurikulum
                SQL);
            $connection->statement(<<<'SQL'
                GRANT USAGE, SELECT ON SEQUENCE public.skala_deskripsi_capaian_id_skala_seq
                    TO role_pks_kurikulum
                SQL);

            $connection->statement(<<<'SQL'
                GRANT SELECT ON public.periode_penilaian
                    TO role_pks_kurikulum, role_guru_mapel, role_wali_kelas, role_kepsek, role_tu, role_siswa, role_pks_kesiswaan
                SQL);
            $connection->statement(<<<'SQL'
                GRANT INSERT, UPDATE, DELETE ON public.periode_penilaian
                    TO role_pks_kurikulum
                SQL);
            $connection->statement(<<<'SQL'
                GRANT USAGE, SELECT ON SEQUENCE public.periode_penilaian_id_periode_penilaian_seq
                    TO role_pks_kurikulum
                SQL);
            $connection->statement(<<<'SQL'
                GRANT EXECUTE ON PROCEDURE public.sp_buat_periode_standar(bigint)
                    TO role_pks_kurikulum
                SQL);

            // Nilai mapel.
            $connection->statement(<<<'SQL'
                GRANT SELECT ON public.penilaian_mapel
                    TO role_guru_mapel, role_wali_kelas, role_pks_kurikulum, role_kepsek
                SQL);
            $connection->statement(<<<'SQL'
                GRANT INSERT (id_keanggotaan, id_penugasan_mengajar, id_periode_penilaian, nilai_pengetahuan, nilai_tugas, nilai_praktikum, id_penginput)
                    ON public.penilaian_mapel TO role_guru_mapel
                SQL);
            $connection->statement(<<<'SQL'
                GRANT UPDATE (nilai_pengetahuan, nilai_tugas, nilai_praktikum, id_penginput, diperbarui_pada)
                    ON public.penilaian_mapel TO role_guru_mapel
                SQL);
            $connection->statement(<<<'SQL'
                GRANT USAGE, SELECT ON SEQUENCE public.penilaian_mapel_id_penilaian_seq
                    TO role_guru_mapel
                SQL);

            // Koreksi nilai.
            $connection->statement(<<<'SQL'
                GRANT SELECT ON public.koreksi_nilai
                    TO role_guru_mapel, role_pks_kurikulum
                SQL);
            $connection->statement(<<<'SQL'
                GRANT INSERT (id_penilaian, nilai_lama, nilai_baru, alasan, id_pengaju)
                    ON public.koreksi_nilai TO role_guru_mapel
                SQL);
            $connection->statement(<<<'SQL'
                GRANT UPDATE (status, id_pemutus, catatan_pemutus, diputuskan_pada)
                    ON public.koreksi_nilai TO role_pks_kurikulum
                SQL);
            $connection->statement(<<<'SQL'
                GRANT USAGE, SELECT ON SEQUENCE public.koreksi_nilai_id_koreksi_seq
                    TO role_guru_mapel
                SQL);
            $connection->statement(<<<'SQL'
                GRANT EXECUTE ON FUNCTION public.sp_terapkan_koreksi_nilai(bigint,bigint)
                    TO role_pks_kurikulum
                SQL);

            // Penilaian kepribadian wali kelas.
            $connection->statement(<<<'SQL'
                GRANT SELECT ON public.penilaian_kepribadian
                    TO role_wali_kelas, role_pks_kurikulum, role_kepsek
                SQL);
            $connection->statement(<<<'SQL'
                GRANT INSERT (id_keanggotaan, id_periode_penilaian, perilaku, kerajinan, kerapian, kebersihan, id_penginput)
                    ON public.penilaian_kepribadian TO role_wali_kelas
                SQL);
            $connection->statement(<<<'SQL'
                GRANT UPDATE (perilaku, kerajinan, kerapian, kebersihan, id_penginput)
                    ON public.penilaian_kepribadian TO role_wali_kelas
                SQL);
            $connection->statement(<<<'SQL'
                GRANT USAGE, SELECT ON SEQUENCE public.penilaian_kepribadian_id_penilaian_kepribadian_seq
                    TO role_wali_kelas
                SQL);
            $connection->statement(<<<'SQL'
                GRANT EXECUTE ON PROCEDURE public.sp_salin_kepribadian(bigint,bigint,bigint)
                    TO role_wali_kelas
                SQL);

            // Ekskul/prestasi.
            $connection->statement(<<<'SQL'
                GRANT SELECT ON public.ekstrakurikuler
                    TO role_pks_kesiswaan, role_kepsek, role_pks_kurikulum, role_wali_kelas
                SQL);
            $connection->statement(<<<'SQL'
                GRANT INSERT, UPDATE, DELETE ON public.ekstrakurikuler
                    TO role_pks_kesiswaan
                SQL);
            $connection->statement(<<<'SQL'
                GRANT USAGE, SELECT ON SEQUENCE public.ekstrakurikuler_id_ekskul_seq
                    TO role_pks_kesiswaan
                SQL);

            $connection->statement(<<<'SQL'
                GRANT SELECT ON public.nilai_ekskul
                    TO role_pks_kesiswaan, role_wali_kelas, role_kepsek, role_pks_kurikulum
                SQL);
            $connection->statement(<<<'SQL'
                GRANT INSERT, UPDATE ON public.nilai_ekskul
                    TO role_pks_kesiswaan, role_wali_kelas
                SQL);
            $connection->statement(<<<'SQL'
                GRANT USAGE, SELECT ON SEQUENCE public.nilai_ekskul_id_nilai_ekskul_seq
                    TO role_pks_kesiswaan, role_wali_kelas
                SQL);

            $connection->statement(<<<'SQL'
                GRANT SELECT ON public.prestasi_siswa
                    TO role_pks_kesiswaan, role_wali_kelas, role_kepsek, role_pks_kurikulum
                SQL);
            $connection->statement(<<<'SQL'
                GRANT INSERT, UPDATE, DELETE ON public.prestasi_siswa
                    TO role_pks_kesiswaan
                SQL);
            $connection->statement(<<<'SQL'
                GRANT USAGE, SELECT ON SEQUENCE public.prestasi_siswa_id_prestasi_seq
                    TO role_pks_kesiswaan
                SQL);

            // Impor nilai.
            $connection->statement(<<<'SQL'
                GRANT SELECT, INSERT, UPDATE ON public.impor_batch
                    TO role_guru_mapel, role_wali_kelas, role_pks_kesiswaan, role_admin
                SQL);
            $connection->statement(<<<'SQL'
                GRANT USAGE, SELECT ON SEQUENCE public.impor_batch_id_impor_batch_seq
                    TO role_guru_mapel, role_wali_kelas, role_pks_kesiswaan, role_admin
                SQL);
            $connection->statement(<<<'SQL'
                GRANT SELECT, INSERT, UPDATE, DELETE ON public.impor_baris
                    TO role_guru_mapel, role_wali_kelas, role_pks_kesiswaan, role_admin
                SQL);
            $connection->statement(<<<'SQL'
                GRANT USAGE, SELECT ON SEQUENCE public.impor_baris_id_impor_baris_seq
                    TO role_guru_mapel, role_wali_kelas, role_pks_kesiswaan, role_admin
                SQL);

            // View/prosedur pendukung.
            $connection->statement(<<<'SQL'
                GRANT SELECT ON public.vw_progres_nilai
                    TO role_guru_mapel, role_wali_kelas, role_pks_kurikulum, role_kepsek
                SQL);
            $connection->statement(<<<'SQL'
                GRANT EXECUTE ON FUNCTION public.fn_deskripsi_capaian(numeric,numeric)
                    TO role_pks_kurikulum, role_wali_kelas, role_guru_mapel, role_kepsek
                SQL);
            $connection->statement(<<<'SQL'
                GRANT EXECUTE ON PROCEDURE public.sp_terapkan_impor(bigint, boolean)
                    TO role_guru_mapel, role_wali_kelas, role_pks_kesiswaan
                SQL);
        });
    }

    public function down(): void
    {
        // Forward-only safety repair migration.
    }
};
