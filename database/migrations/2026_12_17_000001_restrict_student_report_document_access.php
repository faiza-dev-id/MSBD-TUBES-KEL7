<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $migrationConnection = DB::connection();
        if ($migrationConnection->getDriverName() !== 'pgsql') {
            return;
        }

        $connection = DB::connection('pgsql_maintenance');
        if ($connection->getDatabaseName() !== $migrationConnection->getDatabaseName()) {
            throw new RuntimeException(
                'Koneksi pgsql_maintenance harus menunjuk ke database yang sama dengan koneksi migrasi.'
            );
        }

        $connection->transaction(function () use ($connection): void {
            $connection->unprepared(<<<'SQL'
                DROP POLICY IF EXISTS tanda_tangan_dokumen_siswa_select_p6
                    ON public.tanda_tangan_dokumen;
                REVOKE SELECT ON public.tanda_tangan_dokumen FROM PUBLIC, role_siswa;

                DROP POLICY IF EXISTS cetak_dokumen_siswa_insert_p6
                    ON public.cetak_dokumen;
                CREATE POLICY cetak_dokumen_siswa_card_insert_v3
                    ON public.cetak_dokumen FOR INSERT
                    TO role_siswa
                    WITH CHECK (
                        id_pencetak = public.app_user_id()
                        AND role_saat_cetak = 'siswa'
                        AND public.app_role_aktif() = 'siswa'
                        AND jenis_dokumen = 'kartu_pelajar'
                        AND EXISTS (
                            SELECT 1
                            FROM public.kartu_pelajar AS kp
                            JOIN public.siswa AS s ON s.id_siswa = kp.id_siswa
                            WHERE kp.id_kartu = cetak_dokumen.id_dokumen
                              AND kp.status = 'aktif'
                              AND s.id_pengguna = public.app_user_id()
                        )
                    );

                REVOKE EXECUTE ON FUNCTION public.fn_path_dokumen(varchar) FROM PUBLIC, role_siswa;
                REVOKE EXECUTE ON FUNCTION public.fn_predikat_nilai(numeric) FROM PUBLIC, role_siswa;
                REVOKE ALL ON public.vw_nilai_rata_siswa FROM PUBLIC, role_siswa;
                SQL);
        });
    }

    public function down(): void
    {
        $migrationConnection = DB::connection();
        if ($migrationConnection->getDriverName() !== 'pgsql') {
            return;
        }

        $connection = DB::connection('pgsql_maintenance');
        if ($connection->getDatabaseName() !== $migrationConnection->getDatabaseName()) {
            throw new RuntimeException(
                'Koneksi pgsql_maintenance harus menunjuk ke database yang sama dengan koneksi migrasi.'
            );
        }

        $connection->transaction(function () use ($connection): void {
            $connection->unprepared(<<<'SQL'
                DROP POLICY IF EXISTS cetak_dokumen_siswa_card_insert_v3
                    ON public.cetak_dokumen;
                CREATE POLICY tanda_tangan_dokumen_siswa_select_p6
                    ON public.tanda_tangan_dokumen FOR SELECT
                    TO role_siswa
                    USING (
                        jenis_dokumen = 'rapor'
                        AND EXISTS (
                            SELECT 1
                            FROM public.rapor AS r
                            JOIN public.keanggotaan_kelas AS kk
                              ON kk.id_keanggotaan = r.id_keanggotaan
                            WHERE r.id_rapor = tanda_tangan_dokumen.id_dokumen
                              AND r.status = 'dirilis'
                              AND kk.id_siswa = public.fn_id_siswa_pengguna(public.app_user_id())
                        )
                    );
                CREATE POLICY cetak_dokumen_siswa_insert_p6
                    ON public.cetak_dokumen FOR INSERT
                    TO role_siswa
                    WITH CHECK (
                        id_pencetak = public.app_user_id()
                        AND role_saat_cetak = 'siswa'
                        AND public.app_role_aktif() = 'siswa'
                        AND jenis_dokumen = 'rapor'
                        AND EXISTS (
                            SELECT 1
                            FROM public.rapor AS r
                            JOIN public.keanggotaan_kelas AS kk
                              ON kk.id_keanggotaan = r.id_keanggotaan
                            WHERE r.id_rapor = cetak_dokumen.id_dokumen
                              AND r.status = 'dirilis'
                              AND kk.id_siswa = public.fn_id_siswa_pengguna(public.app_user_id())
                        )
                    );
                GRANT SELECT ON public.tanda_tangan_dokumen TO role_siswa;
                GRANT EXECUTE ON FUNCTION public.fn_path_dokumen(varchar) TO role_siswa;
                GRANT EXECUTE ON FUNCTION public.fn_predikat_nilai(numeric) TO role_siswa;
                GRANT SELECT ON public.vw_nilai_rata_siswa TO role_siswa;
                SQL);
        });
    }
};
