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

        $migrationDatabase = DB::connection()->selectOne('SELECT current_database() AS database_name')->database_name;
        $maintenance = DB::connection('pgsql_maintenance');
        $maintenanceDatabase = $maintenance->selectOne('SELECT current_database() AS database_name')->database_name;

        if ($maintenanceDatabase !== $migrationDatabase) {
            throw new RuntimeException('Koneksi maintenance harus menunjuk ke database migrasi yang sama.');
        }

        $maintenance->unprepared(<<<'SQL'
            CREATE OR REPLACE PROCEDURE public.sp_validasi_dan_sahkan_batch_rapor(
                p_id_kelas bigint[],
                p_id_periode bigint,
                p_id_pengguna bigint
            )
            LANGUAGE plpgsql
            AS $procedure$
            DECLARE
                v_id_kelas bigint;
                v_pesan_gagal text;
            BEGIN
                IF current_user <> 'role_kepsek'
                    OR current_setting('app.role', true) IS DISTINCT FROM 'kepsek'
                    OR current_setting('app.user_id', true) IS DISTINCT FROM p_id_pengguna::text
                THEN
                    RAISE EXCEPTION 'Pengesahan batch hanya dapat dijalankan oleh Kepala Sekolah aktif.';
                END IF;

                IF p_id_kelas IS NULL
                    OR cardinality(p_id_kelas) = 0
                    OR p_id_periode IS NULL
                    OR p_id_pengguna IS NULL
                    OR EXISTS (
                        SELECT 1
                        FROM unnest(p_id_kelas) AS kelas(id_kelas)
                        WHERE kelas.id_kelas IS NULL OR kelas.id_kelas <= 0
                    )
                THEN
                    RAISE EXCEPTION 'Kelas, periode, dan pengguna pengesah harus diisi dengan nilai yang valid.';
                END IF;

                FOREACH v_id_kelas IN ARRAY p_id_kelas
                LOOP
                    v_pesan_gagal := NULL;

                    BEGIN
                        CALL public.sp_sahkan_rapor(v_id_kelas, p_id_periode, p_id_pengguna);
                    EXCEPTION WHEN OTHERS THEN
                        v_pesan_gagal := SQLERRM;
                    END;

                    IF v_pesan_gagal IS NULL THEN
                        COMMIT;
                        RAISE NOTICE 'Kelas % berhasil disahkan.', v_id_kelas;
                    ELSE
                        ROLLBACK;
                        RAISE NOTICE 'Kelas % gagal disahkan: %', v_id_kelas, v_pesan_gagal;
                    END IF;
                END LOOP;
            END;
            $procedure$;
            SQL);

        $maintenance->statement(
            'ALTER PROCEDURE public.sp_validasi_dan_sahkan_batch_rapor(bigint[], bigint, bigint) OWNER TO app_owner'
        );
        $maintenance->unprepared('REVOKE EXECUTE ON ALL FUNCTIONS IN SCHEMA public FROM PUBLIC');
        $maintenance->unprepared('REVOKE EXECUTE ON ALL PROCEDURES IN SCHEMA public FROM PUBLIC');

        $maintenance->unprepared(<<<'SQL'
            GRANT SELECT, UPDATE (id_komponen) ON TABLE public.komponen_penilaian TO app_owner;
            GRANT EXECUTE ON FUNCTION public.fn_verifikasi_dokumen(character varying),
                public.fn_verifikasi_kartu(character varying),
                public.fn_verifikasi_rapor(character varying)
                TO app_login, app_owner, role_admin, role_guru_mapel, role_wali_kelas,
                   role_tu, role_kepsek, role_pks_kurikulum, role_pks_kesiswaan,
                   role_pks_sarpras, role_siswa;
            GRANT EXECUTE ON FUNCTION public.fn_id_guru_pengguna(bigint)
                TO role_pks_kurikulum, role_pks_kesiswaan;
            GRANT EXECUTE ON FUNCTION public.fn_hari_efektif(date)
                TO role_guru_mapel, role_wali_kelas, role_pks_kesiswaan, role_pks_kurikulum, role_kepsek;
            GRANT EXECUTE ON PROCEDURE public.sp_validasi_dan_sahkan_batch_rapor(bigint[], bigint, bigint)
                TO role_kepsek;
            SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $migrationDatabase = DB::connection()->selectOne('SELECT current_database() AS database_name')->database_name;
        $maintenance = DB::connection('pgsql_maintenance');
        $maintenanceDatabase = $maintenance->selectOne('SELECT current_database() AS database_name')->database_name;

        if ($maintenanceDatabase !== $migrationDatabase) {
            throw new RuntimeException('Koneksi maintenance harus menunjuk ke database migrasi yang sama.');
        }

        $maintenance->statement(
            'DROP PROCEDURE IF EXISTS public.sp_validasi_dan_sahkan_batch_rapor(bigint[], bigint, bigint)'
        );
    }
};
