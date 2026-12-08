<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const SNAPSHOT_TABLE = 'app_owner.routine_execute_acl_snapshot_20261228';

    private const DEFAULT_PRIVILEGES_SNAPSHOT_TABLE = 'app_owner.routine_default_execute_acl_snapshot_20261228';

    public function up(): void
    {
        $migrationConnection = DB::connection();
        if ($migrationConnection->getDriverName() !== 'pgsql') {
            return;
        }

        $maintenance = $migrationConnection->pretending()
            ? $migrationConnection
            : DB::connection('pgsql_maintenance');
        $this->assertSameDatabase($migrationConnection, $maintenance);

        $maintenance->transaction(function () use ($maintenance): void {
            $maintenance->unprepared(<<<'SQL'
                CREATE TABLE IF NOT EXISTS app_owner.routine_execute_acl_snapshot_20261228 (
                    routine_identity text NOT NULL,
                    routine_kind character(1) NOT NULL,
                    grantee name NOT NULL,
                    is_grantable boolean NOT NULL,
                    PRIMARY KEY (routine_identity, routine_kind, grantee)
                );
                ALTER TABLE app_owner.routine_execute_acl_snapshot_20261228 OWNER TO app_owner;
                DELETE FROM app_owner.routine_execute_acl_snapshot_20261228;

                CREATE TABLE IF NOT EXISTS app_owner.routine_default_execute_acl_snapshot_20261228 (
                    id boolean PRIMARY KEY DEFAULT true CHECK (id),
                    public_execute boolean NOT NULL
                );
                ALTER TABLE app_owner.routine_default_execute_acl_snapshot_20261228 OWNER TO app_owner;
                DELETE FROM app_owner.routine_default_execute_acl_snapshot_20261228;
                INSERT INTO app_owner.routine_default_execute_acl_snapshot_20261228 (public_execute)
                SELECT EXISTS (
                    SELECT 1
                    FROM aclexplode(COALESCE(
                        (
                            SELECT defaults.defaclacl
                            FROM pg_default_acl AS defaults
                            WHERE defaults.defaclrole = 'app_owner'::regrole
                              AND defaults.defaclnamespace = 0
                              AND defaults.defaclobjtype = 'f'
                        ),
                        acldefault('f', 'app_owner'::regrole)
                    )) AS acl
                    WHERE acl.grantee = 0
                      AND acl.privilege_type = 'EXECUTE'
                );

                INSERT INTO app_owner.routine_execute_acl_snapshot_20261228 (
                    routine_identity, routine_kind, grantee, is_grantable
                )
                SELECT format('%I.%I(%s)', n.nspname, p.proname, argument_types.types),
                       p.prokind,
                       CASE WHEN acl.grantee = 0 THEN 'PUBLIC'::name ELSE grantee.rolname END,
                       acl.is_grantable
                FROM pg_proc AS p
                JOIN pg_namespace AS n ON n.oid = p.pronamespace
                CROSS JOIN LATERAL (
                    SELECT COALESCE(
                        string_agg(format_type(argument_type.oid, NULL), ', ' ORDER BY argument_type.ordinality),
                        ''
                    ) AS types
                    FROM unnest(p.proargtypes) WITH ORDINALITY
                        AS argument_type(oid, ordinality)
                ) AS argument_types
                CROSS JOIN LATERAL aclexplode(
                    COALESCE(p.proacl, acldefault('f', p.proowner))
                ) AS acl
                LEFT JOIN pg_roles AS grantee ON grantee.oid = acl.grantee
                WHERE n.nspname = 'public'
                  AND acl.privilege_type = 'EXECUTE'
                  AND acl.grantee <> p.proowner;

                REVOKE EXECUTE ON ALL FUNCTIONS IN SCHEMA public FROM PUBLIC;
                REVOKE EXECUTE ON ALL PROCEDURES IN SCHEMA public FROM PUBLIC;
                REVOKE EXECUTE ON FUNCTION public.sp_sinkron_role_pengguna(bigint),
                    public.sp_sinkron_role_penugasan()
                    FROM PUBLIC, app_login, role_admin, role_pks_kurikulum, role_pks_kesiswaan,
                         role_pks_sarpras, role_guru_mapel, role_siswa, role_tu, role_kepsek,
                         role_wali_kelas;
                REVOKE EXECUTE ON FUNCTION public.fn_path_dokumen(character varying)
                    FROM role_siswa;
                REVOKE EXECUTE ON FUNCTION public.fn_deskripsi_capaian(numeric, numeric)
                    FROM role_siswa;
                REVOKE EXECUTE ON FUNCTION public.fn_predikat_nilai(numeric)
                    FROM PUBLIC, app_login, role_admin, role_pks_kurikulum, role_pks_kesiswaan,
                         role_pks_sarpras, role_guru_mapel, role_siswa, role_tu, role_kepsek,
                         role_wali_kelas;
                DROP FUNCTION IF EXISTS public.fn_predikat_nilai(numeric);
                DROP PROCEDURE IF EXISTS public.sp_validasi_dan_sahkan_batch_rapor(bigint[], bigint, bigint);

                GRANT EXECUTE ON FUNCTION public.app_user_id(),
                    public.app_role_aktif(),
                    public.fn_id_guru_pengguna(bigint),
                    public.fn_id_siswa_pengguna(bigint),
                    public.fn_kelas_perwalian_pengguna(bigint),
                    public.fn_guru_memiliki_sesi(bigint, bigint),
                    public.fn_wali_memiliki_sesi(bigint, bigint),
                    public.fn_siswa_memiliki_sesi(bigint, bigint),
                    public.fn_wali_memiliki_rapor(bigint, bigint, bigint),
                    public.fn_siswa_memiliki_rapor(bigint, bigint),
                    public.fn_guru_memiliki_jadwal(bigint, bigint),
                    public.fn_wali_memiliki_izin(bigint, bigint, date),
                    public.fn_verifikasi_dokumen(character varying),
                    public.fn_verifikasi_kartu(character varying),
                    public.fn_verifikasi_rapor(character varying)
                    TO PUBLIC;

                GRANT EXECUTE ON FUNCTION public.fn_hari_efektif(date) TO app_owner;
                GRANT EXECUTE ON FUNCTION public.fn_rekap_kehadiran(bigint, date, date) TO app_owner;

                ALTER DEFAULT PRIVILEGES FOR ROLE app_owner
                    REVOKE EXECUTE ON FUNCTIONS FROM PUBLIC;
                SQL);
        });
    }

    public function down(): void
    {
        $migrationConnection = DB::connection();
        if ($migrationConnection->getDriverName() !== 'pgsql') {
            return;
        }

        $maintenance = $migrationConnection->pretending()
            ? $migrationConnection
            : DB::connection('pgsql_maintenance');
        $this->assertSameDatabase($migrationConnection, $maintenance);

        $maintenance->transaction(function () use ($maintenance): void {
            $maintenance->unprepared(<<<'SQL'
                CREATE OR REPLACE FUNCTION public.fn_predikat_nilai(p_nilai numeric)
                RETURNS character varying
                LANGUAGE sql
                STABLE
                AS $function$
                    SELECT sp.huruf
                    FROM public.skala_predikat AS sp
                    WHERE p_nilai BETWEEN sp.nilai_min AND sp.nilai_maks
                    ORDER BY sp.nilai_min
                    LIMIT 1
                $function$;
                ALTER FUNCTION public.fn_predikat_nilai(numeric) OWNER TO app_owner;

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
                ALTER PROCEDURE public.sp_validasi_dan_sahkan_batch_rapor(bigint[], bigint, bigint)
                    OWNER TO app_owner;

                REVOKE EXECUTE ON ALL FUNCTIONS IN SCHEMA public FROM PUBLIC, app_login,
                    role_admin, role_pks_kurikulum, role_pks_kesiswaan, role_pks_sarpras,
                    role_guru_mapel, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_owner;
                REVOKE EXECUTE ON ALL PROCEDURES IN SCHEMA public FROM PUBLIC, app_login,
                    role_admin, role_pks_kurikulum, role_pks_kesiswaan, role_pks_sarpras,
                    role_guru_mapel, role_siswa, role_tu, role_kepsek, role_wali_kelas, app_owner;
                SQL);

            $grants = $maintenance->table('app_owner.routine_execute_acl_snapshot_20261228')
                ->orderBy('routine_identity')
                ->get();

            foreach ($grants as $grant) {
                $kind = $grant->routine_kind === 'p' ? 'PROCEDURE' : 'FUNCTION';
                $grantee = $grant->grantee === 'PUBLIC'
                    ? 'PUBLIC'
                    : '"'.str_replace('"', '""', $grant->grantee).'"';
                $grantOption = $grant->is_grantable ? ' WITH GRANT OPTION' : '';

                $maintenance->statement(
                    "GRANT EXECUTE ON {$kind} {$grant->routine_identity} TO {$grantee}{$grantOption}"
                );
            }

            $maintenance->unprepared(<<<'SQL'
                ALTER DEFAULT PRIVILEGES FOR ROLE app_owner
                    GRANT EXECUTE ON FUNCTIONS TO PUBLIC;
                DROP TABLE app_owner.routine_execute_acl_snapshot_20261228;
                SQL);

            $defaultPrivilege = $maintenance->table('app_owner.routine_default_execute_acl_snapshot_20261228')
                ->value('public_execute');
            if (! $defaultPrivilege) {
                $maintenance->unprepared(<<<'SQL'
                    ALTER DEFAULT PRIVILEGES FOR ROLE app_owner
                        REVOKE EXECUTE ON FUNCTIONS FROM PUBLIC;
                    SQL);
            }

            $maintenance->unprepared(
                'DROP TABLE app_owner.routine_default_execute_acl_snapshot_20261228'
            );
        });
    }

    private function assertSameDatabase(
        \Illuminate\Database\Connection $migrationConnection,
        \Illuminate\Database\Connection $maintenance
    ): void {
        $databaseName = $migrationConnection->getDatabaseName();
        if ($maintenance->getDatabaseName() !== $databaseName) {
            throw new RuntimeException('Koneksi maintenance harus menunjuk ke database migrasi yang sama.');
        }

        if ($migrationConnection->pretending() || $maintenance->pretending()) {
            return;
        }

        $actualMigrationDatabase = $migrationConnection
            ->selectOne('SELECT current_database() AS name')
            ->name;
        $actualMaintenanceDatabase = $maintenance
            ->selectOne('SELECT current_database() AS name')
            ->name;
        if ($actualMaintenanceDatabase !== $actualMigrationDatabase) {
            throw new RuntimeException('Koneksi maintenance harus menunjuk ke database migrasi yang sama.');
        }
    }
};
