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
                GRANT SELECT (id_siswa, jenis_dokumen, is_aktif, diunggah_pada, path_file)
                    ON TABLE public.dokumen_siswa TO app_owner;

                CREATE OR REPLACE FUNCTION public.fn_path_foto_kartu_siswa(p_id_siswa bigint)
                RETURNS text
                LANGUAGE plpgsql
                STABLE
                SECURITY DEFINER
                SET search_path = pg_catalog, public, pg_temp
                AS $function$
                DECLARE
                    v_id_pengguna bigint := public.app_user_id();
                    v_role text := public.app_role_aktif();
                BEGIN
                    IF p_id_siswa IS NULL OR v_id_pengguna IS NULL THEN
                        RETURN NULL;
                    END IF;

                    IF v_role = 'siswa' THEN
                        IF NOT EXISTS (
                            SELECT 1
                            FROM public.siswa AS s
                            WHERE s.id_siswa = p_id_siswa
                              AND s.id_pengguna = v_id_pengguna
                        ) THEN
                            RETURN NULL;
                        END IF;
                    ELSIF v_role IS DISTINCT FROM 'tu' THEN
                        RETURN NULL;
                    END IF;

                    RETURN (
                        SELECT ds.path_file
                        FROM public.dokumen_siswa AS ds
                        WHERE ds.id_siswa = p_id_siswa
                          AND ds.jenis_dokumen = 'Pas Foto 3x4'
                          AND ds.is_aktif
                        ORDER BY ds.diunggah_pada DESC
                        LIMIT 1
                    );
                END
                $function$;
                ALTER FUNCTION public.fn_path_foto_kartu_siswa(bigint) OWNER TO app_owner;
                REVOKE ALL ON FUNCTION public.fn_path_foto_kartu_siswa(bigint)
                    FROM PUBLIC, role_admin, role_pks_kurikulum, role_pks_kesiswaan,
                         role_pks_sarpras, role_guru_mapel, role_kepsek, role_wali_kelas;
                GRANT EXECUTE ON FUNCTION public.fn_path_foto_kartu_siswa(bigint)
                    TO role_siswa, role_tu;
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
                REVOKE ALL ON FUNCTION public.fn_path_foto_kartu_siswa(bigint)
                    FROM PUBLIC, role_siswa, role_tu;
                DROP FUNCTION public.fn_path_foto_kartu_siswa(bigint);
                REVOKE SELECT (id_siswa, jenis_dokumen, is_aktif, diunggah_pada, path_file)
                    ON TABLE public.dokumen_siswa FROM app_owner;
                SQL);
        });
    }
};
