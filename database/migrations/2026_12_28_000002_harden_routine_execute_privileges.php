<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const SNAPSHOT_TABLE = 'app_owner.routine_execute_acl_snapshot_20261228';

    private const DEFAULT_PRIVILEGES_SNAPSHOT_TABLE = 'app_owner.routine_default_execute_acl_snapshot_20261228';

    private const ROUTINE_DEFINITION_SNAPSHOT_TABLE = 'app_owner.routine_definition_snapshot_20261228';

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
                    grantor name NOT NULL,
                    is_grantable boolean NOT NULL,
                    PRIMARY KEY (routine_identity, routine_kind, grantee, grantor)
                );
                ALTER TABLE app_owner.routine_execute_acl_snapshot_20261228 OWNER TO app_owner;
                DELETE FROM app_owner.routine_execute_acl_snapshot_20261228;

                CREATE TABLE IF NOT EXISTS app_owner.routine_default_execute_acl_snapshot_20261228 (
                    id boolean PRIMARY KEY DEFAULT true CHECK (id),
                    public_execute boolean NOT NULL
                );
                ALTER TABLE app_owner.routine_default_execute_acl_snapshot_20261228 OWNER TO app_owner;
                DELETE FROM app_owner.routine_default_execute_acl_snapshot_20261228;
                CREATE TABLE IF NOT EXISTS app_owner.routine_definition_snapshot_20261228 (
                    routine_identity text PRIMARY KEY,
                    routine_kind character(1) NOT NULL,
                    routine_definition text NOT NULL,
                    routine_owner name NOT NULL
                );
                ALTER TABLE app_owner.routine_definition_snapshot_20261228 OWNER TO app_owner;
                DELETE FROM app_owner.routine_definition_snapshot_20261228;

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

                INSERT INTO app_owner.routine_definition_snapshot_20261228 (
                    routine_identity, routine_kind, routine_definition, routine_owner
                )
                SELECT format('%I.%I(%s)', n.nspname, p.proname, argument_types.types),
                       p.prokind,
                       pg_get_functiondef(p.oid),
                       pg_get_userbyid(p.proowner)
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
                WHERE p.oid IN (
                    to_regprocedure('public.fn_predikat_nilai(numeric)'),
                    to_regprocedure('public.sp_validasi_dan_sahkan_batch_rapor(bigint[], bigint, bigint)')
                );

                INSERT INTO app_owner.routine_execute_acl_snapshot_20261228 (
                    routine_identity, routine_kind, grantee, grantor, is_grantable
                )
                SELECT format('%I.%I(%s)', n.nspname, p.proname, argument_types.types),
                       p.prokind,
                       CASE WHEN acl.grantee = 0 THEN 'PUBLIC'::name ELSE grantee.rolname END,
                       grantor.rolname,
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
                JOIN pg_roles AS grantor ON grantor.oid = acl.grantor
                WHERE n.nspname = 'public'
                  AND acl.privilege_type = 'EXECUTE';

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
            $definitions = $maintenance->table(self::ROUTINE_DEFINITION_SNAPSHOT_TABLE)
                ->orderBy('routine_identity')
                ->get();

            foreach ($definitions as $routine) {
                $kind = $routine->routine_kind === 'p' ? 'PROCEDURE' : 'FUNCTION';
                $maintenance->unprepared($routine->routine_definition);
                $quotedOwner = $maintenance->getQueryGrammar()->wrap($routine->routine_owner);
                $maintenance->statement(
                    "ALTER {$kind} {$routine->routine_identity} OWNER TO {$quotedOwner}"
                );
            }

            $currentAcl = $maintenance->select(<<<'SQL'
                SELECT format('%I.%I(%s)', n.nspname, p.proname, argument_types.types)
                           AS routine_identity,
                       p.prokind AS routine_kind,
                       CASE WHEN acl.grantee = 0 THEN 'PUBLIC'::name ELSE grantee.rolname END AS grantee,
                       grantor.rolname AS grantor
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
                JOIN pg_roles AS grantor ON grantor.oid = acl.grantor
                WHERE n.nspname = 'public'
                  AND acl.privilege_type = 'EXECUTE'
                ORDER BY routine_identity, routine_kind, grantee, grantor
                SQL);

            foreach ($currentAcl as $grant) {
                $kind = $grant->routine_kind === 'p' ? 'PROCEDURE' : 'FUNCTION';
                $grantee = $grant->grantee === 'PUBLIC'
                    ? 'PUBLIC'
                    : '"'.str_replace('"', '""', $grant->grantee).'"';
                $grantor = $maintenance->getQueryGrammar()->wrap($grant->grantor);

                $maintenance->statement("SET ROLE {$grantor}");
                try {
                    $maintenance->statement(
                        "REVOKE EXECUTE ON {$kind} {$grant->routine_identity} FROM {$grantee}"
                    );
                } finally {
                    $maintenance->statement('RESET ROLE');
                }
            }

            $grants = $maintenance->table('app_owner.routine_execute_acl_snapshot_20261228')
                ->orderBy('routine_identity')
                ->get();

            foreach ($grants as $grant) {
                $kind = $grant->routine_kind === 'p' ? 'PROCEDURE' : 'FUNCTION';
                $grantee = $grant->grantee === 'PUBLIC'
                    ? 'PUBLIC'
                    : '"'.str_replace('"', '""', $grant->grantee).'"';
                $grantor = $maintenance->getQueryGrammar()->wrap($grant->grantor);
                $grantOption = $grant->is_grantable ? ' WITH GRANT OPTION' : '';

                $maintenance->statement("SET ROLE {$grantor}");
                try {
                    $maintenance->statement(
                        "GRANT EXECUTE ON {$kind} {$grant->routine_identity} TO {$grantee}{$grantOption}"
                    );
                } finally {
                    $maintenance->statement('RESET ROLE');
                }
            }

            $maintenance->unprepared(<<<'SQL'
                ALTER DEFAULT PRIVILEGES FOR ROLE app_owner
                    GRANT EXECUTE ON FUNCTIONS TO PUBLIC;
                DROP TABLE app_owner.routine_execute_acl_snapshot_20261228;
                DROP TABLE app_owner.routine_definition_snapshot_20261228;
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
