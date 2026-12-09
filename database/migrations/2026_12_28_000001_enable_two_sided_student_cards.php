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

        $migration = DB::connection();
        $maintenance = DB::connection('pgsql_maintenance');

        if ($maintenance->getDatabaseName() !== $migration->getDatabaseName()) {
            throw new RuntimeException(
                'Koneksi pgsql_maintenance harus menunjuk ke database yang sama dengan koneksi migrasi.'
            );
        }

        $maintenance->transaction(function () use ($maintenance): void {
            $maintenance->unprepared(<<<'SQL'
                GRANT SELECT ON TABLE public.siswa, public.alamat_siswa TO role_siswa, role_tu;
                GRANT SELECT (id_siswa, id_pendaftaran, jenis_dokumen, nama_file_asli,
                    status_verifikasi, catatan, diunggah_pada, is_aktif)
                    ON TABLE public.dokumen_siswa TO role_siswa;
                GRANT SELECT ON TABLE public.dokumen_siswa TO role_tu;
                GRANT SELECT (id_pengguna, is_aktif) ON TABLE public.pengguna TO app_owner;
                GRANT SELECT (id_pengguna, id_role) ON TABLE public.pengguna_role TO app_owner;
                GRANT SELECT (id_role, nama_role) ON TABLE public.role TO app_owner;
                GRANT SELECT (id_pengguna, is_aktif, nama_staf) ON TABLE public.staf TO app_owner;
                GRANT SELECT (id_pengguna, is_aktif, path_berkas, dibuat_pada)
                    ON TABLE public.tanda_tangan_pengguna TO app_owner;
                GRANT SELECT (id_kartu, id_siswa, kode_verifikasi, status, berlaku_sampai)
                    ON TABLE public.kartu_pelajar TO app_owner;
                GRANT SELECT (id_siswa, nama_lengkap) ON TABLE public.siswa TO app_owner;
                GRANT SELECT (id_siswa, id_kelas, id_semester, status, id_keanggotaan)
                    ON TABLE public.keanggotaan_kelas TO app_owner;
                GRANT SELECT (id_kelas, nama_kelas) ON TABLE public.kelas TO app_owner;
                GRANT SELECT (id_semester, is_aktif) ON TABLE public.semester TO app_owner;

                CREATE OR REPLACE FUNCTION public.fn_data_pengesahan_kartu()
                RETURNS TABLE(nama_kepsek text, path_ttd text, path_stempel text)
                LANGUAGE sql
                STABLE
                SECURITY DEFINER
                SET search_path = public, pg_temp
                AS $function$
                    WITH kepala_sekolah AS (
                        SELECT p.id_pengguna, st.nama_staf
                        FROM public.pengguna AS p
                        JOIN public.pengguna_role AS pr ON pr.id_pengguna = p.id_pengguna
                        JOIN public.role AS r ON r.id_role = pr.id_role
                        JOIN public.staf AS st ON st.id_pengguna = p.id_pengguna
                        WHERE r.nama_role = 'kepsek'
                          AND p.is_aktif
                          AND st.is_aktif
                    ),
                    kepala_tunggal AS (
                        SELECT count(*) AS jumlah,
                               min(id_pengguna) AS id_pengguna,
                               min(nama_staf)::text AS nama_staf
                        FROM kepala_sekolah
                    )
                    SELECT
                        CASE WHEN kt.jumlah = 1 THEN kt.nama_staf END,
                        CASE WHEN kt.jumlah = 1 THEN (
                            SELECT tt.path_berkas::text
                            FROM public.tanda_tangan_pengguna AS tt
                            WHERE tt.id_pengguna = kt.id_pengguna
                              AND tt.is_aktif
                            ORDER BY tt.dibuat_pada DESC
                            LIMIT 1
                        ) END,
                        public.fn_path_dokumen('stempel_path'::varchar)
                    FROM kepala_tunggal AS kt
                $function$;
                ALTER FUNCTION public.fn_data_pengesahan_kartu() OWNER TO app_owner;
                REVOKE ALL ON FUNCTION public.fn_data_pengesahan_kartu()
                    FROM PUBLIC, role_admin, role_pks_kurikulum, role_pks_kesiswaan,
                         role_pks_sarpras, role_guru_mapel, role_kepsek, role_wali_kelas;
                GRANT EXECUTE ON FUNCTION public.fn_data_pengesahan_kartu()
                    TO role_siswa, role_tu, app_login;

                CREATE OR REPLACE FUNCTION public.fn_ringkasan_kartu_verifikasi(p_kode varchar)
                RETURNS TABLE(inisial text, nama_kelas text, berlaku_sampai date)
                LANGUAGE sql
                STABLE
                SECURITY DEFINER
                SET search_path = public, pg_temp
                AS $function$
                    SELECT
                        (
                            SELECT string_agg(upper(left(bagian.kata, 1)), '.' ORDER BY bagian.urutan) || '.'
                            FROM regexp_split_to_table(s.nama_lengkap, '\s+')
                                WITH ORDINALITY AS bagian(kata, urutan)
                            WHERE bagian.kata <> ''
                        ),
                        COALESCE(k.nama_kelas, '-')::text,
                        kp.berlaku_sampai
                    FROM public.kartu_pelajar AS kp
                    JOIN public.siswa AS s ON s.id_siswa = kp.id_siswa
                    LEFT JOIN LATERAL (
                        SELECT k.nama_kelas
                        FROM public.keanggotaan_kelas AS kk
                        JOIN public.kelas AS k ON k.id_kelas = kk.id_kelas
                        JOIN public.semester AS sm ON sm.id_semester = kk.id_semester
                        WHERE kk.id_siswa = s.id_siswa
                          AND kk.status = 'aktif'
                          AND sm.is_aktif
                        ORDER BY kk.id_keanggotaan DESC
                        LIMIT 1
                    ) AS k ON true
                    WHERE kp.kode_verifikasi = p_kode
                      AND kp.status = 'aktif'
                      AND (kp.berlaku_sampai IS NULL OR kp.berlaku_sampai >= CURRENT_DATE)
                    LIMIT 1
                $function$;
                ALTER FUNCTION public.fn_ringkasan_kartu_verifikasi(varchar) OWNER TO app_owner;
                REVOKE ALL ON FUNCTION public.fn_ringkasan_kartu_verifikasi(varchar)
                    FROM PUBLIC, role_admin, role_pks_kurikulum, role_pks_kesiswaan,
                         role_pks_sarpras, role_guru_mapel, role_kepsek, role_wali_kelas,
                         role_tu, role_siswa;
                GRANT EXECUTE ON FUNCTION public.fn_ringkasan_kartu_verifikasi(varchar)
                    TO app_login;
                SQL);
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $migration = DB::connection();
        $maintenance = DB::connection('pgsql_maintenance');

        if ($maintenance->getDatabaseName() !== $migration->getDatabaseName()) {
            throw new RuntimeException(
                'Koneksi pgsql_maintenance harus menunjuk ke database yang sama dengan koneksi migrasi.'
            );
        }

        $maintenance->transaction(function () use ($maintenance): void {
            $maintenance->unprepared(<<<'SQL'
                REVOKE ALL ON FUNCTION public.fn_data_pengesahan_kartu()
                    FROM role_siswa, role_tu, app_login;
                DROP FUNCTION public.fn_data_pengesahan_kartu();
                REVOKE ALL ON FUNCTION public.fn_ringkasan_kartu_verifikasi(varchar)
                    FROM app_login;
                DROP FUNCTION public.fn_ringkasan_kartu_verifikasi(varchar);
                REVOKE SELECT (id_siswa, id_pendaftaran, jenis_dokumen, nama_file_asli,
                    status_verifikasi, catatan, diunggah_pada, is_aktif)
                    ON TABLE public.dokumen_siswa FROM role_siswa;
                SQL);
        });
    }
};
