<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const NEW_ROLES = [
        'admin' => 'Administrator sistem',
        'pks_kurikulum' => 'Pembantu Kepala Sekolah bidang kurikulum',
        'pks_kesiswaan' => 'Pembantu Kepala Sekolah bidang kesiswaan',
        'pks_sarpras' => 'Pembantu Kepala Sekolah bidang sarana dan prasarana',
        'guru_mapel' => 'Guru mata pelajaran',
    ];

    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared(<<<'SQL'
                GRANT REFERENCES ON TABLE public.pengguna, public.role TO app_owner;
                GRANT SELECT ON TABLE public.pengguna TO app_owner;
                GRANT UPDATE (id_pengguna) ON TABLE public.pengguna TO app_owner;
                GRANT SELECT (id_status_siswa), UPDATE (id_status_siswa) ON TABLE public.status_siswa TO app_owner;
                GRANT SELECT, INSERT, UPDATE ON TABLE public.role TO app_owner;
                SQL);
        }

        Schema::create('pengguna_role', function (Blueprint $table): void {
            $table->unsignedBigInteger('id_pengguna');
            $table->unsignedBigInteger('id_role');
            $table->enum('sumber', ['manual', 'penugasan']);
            $table->timestampTz('dibuat_pada')->useCurrent();
            $table->primary(['id_pengguna', 'id_role']);
            $table->foreign('id_pengguna')->references('id_pengguna')->on('pengguna')->cascadeOnDelete();
            $table->foreign('id_role')->references('id_role')->on('role')->restrictOnDelete();
            $table->index('id_role');
        });

        Schema::create('hak_akses', function (Blueprint $table): void {
            $table->bigIncrements('id_hak_akses');
            $table->string('kode', 120)->unique();
            $table->string('nama', 180);
            $table->string('modul', 80);
        });

        Schema::create('role_hak_akses', function (Blueprint $table): void {
            $table->unsignedBigInteger('id_role');
            $table->unsignedBigInteger('id_hak_akses');
            $table->primary(['id_role', 'id_hak_akses']);
            $table->foreign('id_role')->references('id_role')->on('role')->cascadeOnDelete();
            $table->foreign('id_hak_akses')->references('id_hak_akses')->on('hak_akses')->cascadeOnDelete();
            $table->index('id_hak_akses');
        });

        foreach (self::NEW_ROLES as $name => $description) {
            DB::table('role')->updateOrInsert(
                ['nama_role' => $name],
                ['deskripsi' => $description]
            );
        }

        DB::table('pengguna')
            ->whereNotNull('id_role')
            ->orderBy('id_pengguna')
            ->chunk(500, function ($users): void {
                $assignments = $users->map(fn (object $user): array => [
                    'id_pengguna' => $user->id_pengguna,
                    'id_role' => $user->id_role,
                    'sumber' => 'manual',
                    'dibuat_pada' => now(),
                ])->all();

                DB::table('pengguna_role')->insertOrIgnore($assignments);
            });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $this->createPostgreSqlRoles();
        $this->createHelperFunctionsAndRoleSync();
        $this->createRowLevelSecurityPolicies();
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Migrasi otorisasi P2 tidak dapat dibalik otomatis karena menyimpan assignment role dan hak akses.'
        );
    }

    private function createPostgreSqlRoles(): void
    {
        $maintenance = DB::connection('pgsql_maintenance');
        $applicationDatabase = DB::connection()->getDatabaseName();
        $maintenanceDatabase = $maintenance->getDatabaseName();

        if ($applicationDatabase !== $maintenanceDatabase) {
            throw new RuntimeException(
                'Koneksi pemeliharaan harus menunjuk ke database yang sama dengan koneksi migrasi.'
            );
        }

        if (! $maintenance->selectOne("SELECT 1 FROM pg_roles WHERE rolname = 'app_login'")) {
            throw new RuntimeException('Role PostgreSQL app_login harus tersedia sebelum migrasi P2.');
        }

        foreach (self::NEW_ROLES as $name => $_description) {
            $databaseRole = 'role_'.$name;
            $existing = $maintenance->selectOne(
                'SELECT rolcanlogin, rolsuper, rolcreatedb, rolcreaterole, rolinherit, rolreplication, rolbypassrls
                 FROM pg_roles WHERE rolname = ?',
                [$databaseRole]
            );

            if ($existing === null) {
                $maintenance->statement(
                    "CREATE ROLE {$databaseRole} NOLOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOINHERIT NOREPLICATION NOBYPASSRLS"
                );
            } elseif (
                $existing->rolcanlogin
                || $existing->rolsuper
                || $existing->rolcreatedb
                || $existing->rolcreaterole
                || $existing->rolinherit
                || $existing->rolreplication
                || $existing->rolbypassrls
            ) {
                throw new RuntimeException(
                    "Role PostgreSQL {$databaseRole} sudah ada dengan atribut yang tidak sesuai; tidak ada atribut role yang diubah."
                );
            }

            $maintenance->statement("GRANT {$databaseRole} TO app_login");
        }
    }

    private function createHelperFunctionsAndRoleSync(): void
    {
        DB::unprepared(<<<'SQL'
            GRANT SELECT (id_guru, id_pengguna, is_aktif) ON TABLE public.guru TO app_owner;
            GRANT SELECT (id_siswa, id_pengguna) ON TABLE public.siswa TO app_owner;
            GRANT SELECT (id_kelas, id_semester, id_guru) ON TABLE public.penugasan_wali_kelas TO app_owner;
            GRANT SELECT (id_semester, is_aktif) ON TABLE public.semester TO app_owner;
            GRANT SELECT (id_sesi, id_jadwal, id_kelas, id_semester) ON TABLE public.sesi_absensi TO app_owner;
            GRANT SELECT (id_jadwal, id_guru) ON TABLE public.jadwal_pelajaran TO app_owner;
            GRANT SELECT (id_sesi, id_siswa) ON TABLE public.detail_absensi TO app_owner;
            GRANT SELECT (id_keanggotaan, id_semester, id_kelas, id_siswa) ON TABLE public.keanggotaan_kelas TO app_owner;
            GRANT TRIGGER ON TABLE public.guru, public.penugasan_wali_kelas, public.semester TO app_owner;
            SQL);

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.app_user_id()
            RETURNS bigint
            LANGUAGE sql
            STABLE
            AS $function$
                SELECT NULLIF(current_setting('app.user_id', true), '')::bigint
            $function$;

            CREATE OR REPLACE FUNCTION public.app_role_aktif()
            RETURNS text
            LANGUAGE sql
            STABLE
            AS $function$
                SELECT NULLIF(current_setting('app.role', true), '')
            $function$;

            CREATE OR REPLACE FUNCTION public.fn_id_guru_pengguna(p_id_pengguna bigint)
            RETURNS bigint
            LANGUAGE sql
            STABLE
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
                SELECT g.id_guru
                FROM public.guru AS g
                WHERE g.id_pengguna = p_id_pengguna
                  AND g.is_aktif
                ORDER BY g.id_guru
                LIMIT 1
            $function$;

            CREATE OR REPLACE FUNCTION public.fn_id_siswa_pengguna(p_id_pengguna bigint)
            RETURNS bigint
            LANGUAGE sql
            STABLE
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
                SELECT s.id_siswa
                FROM public.siswa AS s
                WHERE s.id_pengguna = p_id_pengguna
                ORDER BY s.id_siswa
                LIMIT 1
            $function$;

            CREATE OR REPLACE FUNCTION public.fn_kelas_perwalian_pengguna(p_id_pengguna bigint)
            RETURNS SETOF bigint
            LANGUAGE sql
            STABLE
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
                SELECT DISTINCT pw.id_kelas
                FROM public.penugasan_wali_kelas AS pw
                JOIN public.guru AS g ON g.id_guru = pw.id_guru
                JOIN public.semester AS sem ON sem.id_semester = pw.id_semester
                WHERE g.id_pengguna = p_id_pengguna
                  AND g.is_aktif
                  AND sem.is_aktif
            $function$;

            CREATE OR REPLACE FUNCTION public.fn_guru_memiliki_sesi(p_id_sesi bigint, p_id_pengguna bigint)
            RETURNS boolean
            LANGUAGE sql
            STABLE
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
                SELECT EXISTS (
                    SELECT 1
                    FROM public.sesi_absensi AS sa
                    JOIN public.jadwal_pelajaran AS jp ON jp.id_jadwal = sa.id_jadwal
                    JOIN public.guru AS g ON g.id_guru = jp.id_guru
                    WHERE sa.id_sesi = p_id_sesi
                      AND g.id_pengguna = p_id_pengguna
                      AND g.is_aktif
                )
            $function$;

            CREATE OR REPLACE FUNCTION public.fn_wali_memiliki_sesi(p_id_sesi bigint, p_id_pengguna bigint)
            RETURNS boolean
            LANGUAGE sql
            STABLE
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
                SELECT EXISTS (
                    SELECT 1
                    FROM public.sesi_absensi AS sa
                    JOIN public.penugasan_wali_kelas AS pw
                      ON pw.id_kelas = sa.id_kelas
                     AND pw.id_semester = sa.id_semester
                    JOIN public.guru AS g ON g.id_guru = pw.id_guru
                    WHERE sa.id_sesi = p_id_sesi
                      AND g.id_pengguna = p_id_pengguna
                      AND g.is_aktif
                )
            $function$;

            CREATE OR REPLACE FUNCTION public.fn_siswa_memiliki_sesi(p_id_sesi bigint, p_id_pengguna bigint)
            RETURNS boolean
            LANGUAGE sql
            STABLE
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
                SELECT EXISTS (
                    SELECT 1
                    FROM public.detail_absensi AS da
                    JOIN public.siswa AS s ON s.id_siswa = da.id_siswa
                    WHERE da.id_sesi = p_id_sesi
                      AND s.id_pengguna = p_id_pengguna
                )
            $function$;

            CREATE OR REPLACE FUNCTION public.fn_wali_memiliki_rapor(
                p_id_anggota bigint,
                p_id_semester bigint,
                p_id_pengguna bigint
            )
            RETURNS boolean
            LANGUAGE sql
            STABLE
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
                SELECT EXISTS (
                    SELECT 1
                    FROM public.keanggotaan_kelas AS kk
                    JOIN public.penugasan_wali_kelas AS pw
                      ON pw.id_kelas = kk.id_kelas
                     AND pw.id_semester = p_id_semester
                    JOIN public.guru AS g ON g.id_guru = pw.id_guru
                    WHERE kk.id_keanggotaan = p_id_anggota
                      AND kk.id_semester = p_id_semester
                      AND g.id_pengguna = p_id_pengguna
                      AND g.is_aktif
                )
            $function$;

            CREATE OR REPLACE FUNCTION public.fn_siswa_memiliki_rapor(p_id_anggota bigint, p_id_pengguna bigint)
            RETURNS boolean
            LANGUAGE sql
            STABLE
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
                SELECT EXISTS (
                    SELECT 1
                    FROM public.keanggotaan_kelas AS kk
                    JOIN public.siswa AS s ON s.id_siswa = kk.id_siswa
                    WHERE kk.id_keanggotaan = p_id_anggota
                      AND s.id_pengguna = p_id_pengguna
                )
            $function$;

            CREATE OR REPLACE FUNCTION public.sp_sinkron_role_pengguna(p_id_pengguna bigint)
            RETURNS void
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
            DECLARE
                v_guru_role bigint;
                v_wali_role bigint;
            BEGIN
                IF p_id_pengguna IS NULL OR NOT EXISTS (
                    SELECT 1 FROM public.pengguna WHERE id_pengguna = p_id_pengguna
                ) THEN
                    RETURN;
                END IF;

                SELECT id_role INTO v_guru_role FROM public.role WHERE nama_role = 'guru_mapel';
                SELECT id_role INTO v_wali_role FROM public.role WHERE nama_role = 'wali_kelas';

                IF v_guru_role IS NOT NULL AND EXISTS (
                    SELECT 1 FROM public.guru
                    WHERE id_pengguna = p_id_pengguna AND is_aktif
                ) THEN
                    INSERT INTO public.pengguna_role (id_pengguna, id_role, sumber)
                    VALUES (p_id_pengguna, v_guru_role, 'penugasan')
                    ON CONFLICT (id_pengguna, id_role) DO NOTHING;
                ELSIF v_guru_role IS NOT NULL THEN
                    DELETE FROM public.pengguna_role
                    WHERE id_pengguna = p_id_pengguna
                      AND id_role = v_guru_role
                      AND sumber = 'penugasan';
                END IF;

                IF v_wali_role IS NOT NULL AND EXISTS (
                    SELECT 1
                    FROM public.penugasan_wali_kelas AS pw
                    JOIN public.guru AS g ON g.id_guru = pw.id_guru
                    JOIN public.semester AS sem ON sem.id_semester = pw.id_semester
                    WHERE g.id_pengguna = p_id_pengguna
                      AND g.is_aktif
                      AND sem.is_aktif
                ) THEN
                    INSERT INTO public.pengguna_role (id_pengguna, id_role, sumber)
                    VALUES (p_id_pengguna, v_wali_role, 'penugasan')
                    ON CONFLICT (id_pengguna, id_role) DO NOTHING;
                ELSIF v_wali_role IS NOT NULL THEN
                    DELETE FROM public.pengguna_role
                    WHERE id_pengguna = p_id_pengguna
                      AND id_role = v_wali_role
                      AND sumber = 'penugasan';
                END IF;
            END
            $function$;

            CREATE OR REPLACE FUNCTION public.sp_sinkron_role_penugasan()
            RETURNS trigger
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
            DECLARE
                v_user_id bigint;
            BEGIN
                IF TG_TABLE_NAME = 'semester' THEN
                    FOR v_user_id IN
                        SELECT DISTINCT id_pengguna
                        FROM public.guru
                        WHERE id_pengguna IS NOT NULL
                        UNION
                        SELECT DISTINCT g.id_pengguna
                        FROM public.penugasan_wali_kelas AS pw
                        JOIN public.guru AS g ON g.id_guru = pw.id_guru
                        WHERE g.id_pengguna IS NOT NULL
                    LOOP
                        PERFORM public.sp_sinkron_role_pengguna(v_user_id);
                    END LOOP;
                ELSIF TG_TABLE_NAME = 'guru' THEN
                    IF TG_OP <> 'INSERT' THEN
                        PERFORM public.sp_sinkron_role_pengguna(OLD.id_pengguna);
                    END IF;
                    IF TG_OP <> 'DELETE' THEN
                        PERFORM public.sp_sinkron_role_pengguna(NEW.id_pengguna);
                    END IF;
                ELSE
                    IF TG_OP <> 'INSERT' THEN
                        SELECT id_pengguna INTO v_user_id
                        FROM public.guru WHERE id_guru = OLD.id_guru;
                        PERFORM public.sp_sinkron_role_pengguna(v_user_id);
                    END IF;
                    IF TG_OP <> 'DELETE' THEN
                        SELECT id_pengguna INTO v_user_id
                        FROM public.guru WHERE id_guru = NEW.id_guru;
                        PERFORM public.sp_sinkron_role_pengguna(v_user_id);
                    END IF;
                END IF;

                IF TG_OP = 'DELETE' THEN
                    RETURN OLD;
                END IF;

                RETURN NEW;
            END
            $function$;

            DROP TRIGGER IF EXISTS trg_sinkron_role_guru ON public.guru;
            CREATE TRIGGER trg_sinkron_role_guru
                AFTER INSERT OR UPDATE OR DELETE ON public.guru
                FOR EACH ROW EXECUTE FUNCTION public.sp_sinkron_role_penugasan();

            DROP TRIGGER IF EXISTS trg_sinkron_role_wali ON public.penugasan_wali_kelas;
            CREATE TRIGGER trg_sinkron_role_wali
                AFTER INSERT OR UPDATE OR DELETE ON public.penugasan_wali_kelas
                FOR EACH ROW EXECUTE FUNCTION public.sp_sinkron_role_penugasan();

            DROP TRIGGER IF EXISTS trg_sinkron_role_semester ON public.semester;
            CREATE TRIGGER trg_sinkron_role_semester
                AFTER INSERT OR UPDATE OR DELETE ON public.semester
                FOR EACH ROW EXECUTE FUNCTION public.sp_sinkron_role_penugasan();

            DO $block$
            DECLARE
                v_user record;
            BEGIN
                FOR v_user IN SELECT id_pengguna FROM public.pengguna LOOP
                    PERFORM public.sp_sinkron_role_pengguna(v_user.id_pengguna);
                END LOOP;
            END
            $block$;
            SQL);
    }

    private function createRowLevelSecurityPolicies(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE public.sesi_absensi ENABLE ROW LEVEL SECURITY;
            ALTER TABLE public.detail_absensi ENABLE ROW LEVEL SECURITY;
            ALTER TABLE public.rapor ENABLE ROW LEVEL SECURITY;
            ALTER TABLE public.detail_rapor ENABLE ROW LEVEL SECURITY;

            DROP POLICY IF EXISTS sesi_absensi_guru_mapel_all ON public.sesi_absensi;
            CREATE POLICY sesi_absensi_guru_mapel_all ON public.sesi_absensi
                FOR ALL TO role_guru_mapel
                USING (public.app_user_id() IS NOT NULL AND public.fn_guru_memiliki_sesi(id_sesi, public.app_user_id()))
                WITH CHECK (public.app_user_id() IS NOT NULL AND public.fn_guru_memiliki_sesi(id_sesi, public.app_user_id()));
            DROP POLICY IF EXISTS sesi_absensi_wali_select ON public.sesi_absensi;
            CREATE POLICY sesi_absensi_wali_select ON public.sesi_absensi
                FOR SELECT TO role_wali_kelas
                USING (public.app_user_id() IS NOT NULL AND public.fn_wali_memiliki_sesi(id_sesi, public.app_user_id()));
            DROP POLICY IF EXISTS sesi_absensi_wali_update ON public.sesi_absensi;
            CREATE POLICY sesi_absensi_wali_update ON public.sesi_absensi
                FOR UPDATE TO role_wali_kelas
                USING (public.app_user_id() IS NOT NULL AND public.fn_wali_memiliki_sesi(id_sesi, public.app_user_id()))
                WITH CHECK (public.app_user_id() IS NOT NULL AND public.fn_wali_memiliki_sesi(id_sesi, public.app_user_id()));
            DROP POLICY IF EXISTS sesi_absensi_pks_ks_select ON public.sesi_absensi;
            CREATE POLICY sesi_absensi_pks_ks_select ON public.sesi_absensi
                FOR SELECT TO role_pks_kurikulum, role_pks_kesiswaan, role_kepsek
                USING (public.app_user_id() IS NOT NULL);
            DROP POLICY IF EXISTS sesi_absensi_siswa_select ON public.sesi_absensi;
            CREATE POLICY sesi_absensi_siswa_select ON public.sesi_absensi
                FOR SELECT TO role_siswa
                USING (public.app_user_id() IS NOT NULL AND public.fn_siswa_memiliki_sesi(id_sesi, public.app_user_id()));

            DROP POLICY IF EXISTS detail_absensi_guru_mapel_all ON public.detail_absensi;
            CREATE POLICY detail_absensi_guru_mapel_all ON public.detail_absensi
                FOR ALL TO role_guru_mapel
                USING (public.app_user_id() IS NOT NULL AND public.fn_guru_memiliki_sesi(id_sesi, public.app_user_id()))
                WITH CHECK (public.app_user_id() IS NOT NULL AND public.fn_guru_memiliki_sesi(id_sesi, public.app_user_id()));
            DROP POLICY IF EXISTS detail_absensi_wali_select ON public.detail_absensi;
            CREATE POLICY detail_absensi_wali_select ON public.detail_absensi
                FOR SELECT TO role_wali_kelas
                USING (public.app_user_id() IS NOT NULL AND public.fn_wali_memiliki_sesi(id_sesi, public.app_user_id()));
            DROP POLICY IF EXISTS detail_absensi_wali_update ON public.detail_absensi;
            CREATE POLICY detail_absensi_wali_update ON public.detail_absensi
                FOR UPDATE TO role_wali_kelas
                USING (public.app_user_id() IS NOT NULL AND public.fn_wali_memiliki_sesi(id_sesi, public.app_user_id()))
                WITH CHECK (public.app_user_id() IS NOT NULL AND public.fn_wali_memiliki_sesi(id_sesi, public.app_user_id()));
            DROP POLICY IF EXISTS detail_absensi_pks_ks_select ON public.detail_absensi;
            CREATE POLICY detail_absensi_pks_ks_select ON public.detail_absensi
                FOR SELECT TO role_pks_kurikulum, role_pks_kesiswaan, role_kepsek
                USING (public.app_user_id() IS NOT NULL);
            DROP POLICY IF EXISTS detail_absensi_siswa_select ON public.detail_absensi;
            CREATE POLICY detail_absensi_siswa_select ON public.detail_absensi
                FOR SELECT TO role_siswa
                USING (
                    public.app_user_id() IS NOT NULL
                    AND id_siswa = public.fn_id_siswa_pengguna(public.app_user_id())
                );

            DROP POLICY IF EXISTS rapor_wali_select ON public.rapor;
            CREATE POLICY rapor_wali_select ON public.rapor
                FOR SELECT TO role_wali_kelas
                USING (
                    public.app_user_id() IS NOT NULL
                    AND public.fn_wali_memiliki_rapor(id_anggota, id_semester, public.app_user_id())
                );
            DROP POLICY IF EXISTS rapor_tu_select ON public.rapor;
            CREATE POLICY rapor_tu_select ON public.rapor
                FOR SELECT TO role_tu
                USING (
                    public.app_user_id() IS NOT NULL
                    AND status_rapor IN ('final', 'diajukan', 'disahkan', 'dirilis')
                );
            DROP POLICY IF EXISTS rapor_kepsek_select ON public.rapor;
            CREATE POLICY rapor_kepsek_select ON public.rapor
                FOR SELECT TO role_kepsek
                USING (
                    public.app_user_id() IS NOT NULL
                    AND status_rapor IN ('diajukan', 'disahkan', 'dirilis')
                );
            DROP POLICY IF EXISTS rapor_pks_kurikulum_select ON public.rapor;
            CREATE POLICY rapor_pks_kurikulum_select ON public.rapor
                FOR SELECT TO role_pks_kurikulum
                USING (public.app_user_id() IS NOT NULL);
            DROP POLICY IF EXISTS rapor_siswa_select ON public.rapor;
            CREATE POLICY rapor_siswa_select ON public.rapor
                FOR SELECT TO role_siswa
                USING (
                    public.app_user_id() IS NOT NULL
                    AND
                    status_rapor = 'dirilis'
                    AND public.fn_siswa_memiliki_rapor(id_anggota, public.app_user_id())
                );

            DROP POLICY IF EXISTS detail_rapor_wali_select ON public.detail_rapor;
            CREATE POLICY detail_rapor_wali_select ON public.detail_rapor
                FOR SELECT TO role_wali_kelas
                USING (public.app_user_id() IS NOT NULL AND EXISTS (
                    SELECT 1 FROM public.rapor AS r
                    WHERE r.id_rapor = detail_rapor.id_rapor
                      AND public.fn_wali_memiliki_rapor(r.id_anggota, r.id_semester, public.app_user_id())
                ));
            DROP POLICY IF EXISTS detail_rapor_tu_select ON public.detail_rapor;
            CREATE POLICY detail_rapor_tu_select ON public.detail_rapor
                FOR SELECT TO role_tu
                USING (public.app_user_id() IS NOT NULL AND EXISTS (
                    SELECT 1 FROM public.rapor AS r
                    WHERE r.id_rapor = detail_rapor.id_rapor
                      AND r.status_rapor IN ('final', 'diajukan', 'disahkan', 'dirilis')
                ));
            DROP POLICY IF EXISTS detail_rapor_kepsek_select ON public.detail_rapor;
            CREATE POLICY detail_rapor_kepsek_select ON public.detail_rapor
                FOR SELECT TO role_kepsek
                USING (public.app_user_id() IS NOT NULL AND EXISTS (
                    SELECT 1 FROM public.rapor AS r
                    WHERE r.id_rapor = detail_rapor.id_rapor
                      AND r.status_rapor IN ('diajukan', 'disahkan', 'dirilis')
                ));
            DROP POLICY IF EXISTS detail_rapor_pks_kurikulum_select ON public.detail_rapor;
            CREATE POLICY detail_rapor_pks_kurikulum_select ON public.detail_rapor
                FOR SELECT TO role_pks_kurikulum
                USING (public.app_user_id() IS NOT NULL);
            DROP POLICY IF EXISTS detail_rapor_siswa_select ON public.detail_rapor;
            CREATE POLICY detail_rapor_siswa_select ON public.detail_rapor
                FOR SELECT TO role_siswa
                USING (public.app_user_id() IS NOT NULL AND EXISTS (
                    SELECT 1 FROM public.rapor AS r
                    WHERE r.id_rapor = detail_rapor.id_rapor
                      AND r.status_rapor = 'dirilis'
                      AND public.fn_siswa_memiliki_rapor(r.id_anggota, public.app_user_id())
                ));

            GRANT USAGE ON SCHEMA public TO app_login, role_admin, role_pks_kurikulum, role_pks_kesiswaan, role_pks_sarpras, role_guru_mapel, role_siswa, role_tu, role_kepsek, role_wali_kelas;
            GRANT SELECT ON public.role, public.pengguna_role, public.hak_akses, public.role_hak_akses
                TO app_login, role_admin, role_pks_kurikulum, role_pks_kesiswaan, role_pks_sarpras, role_guru_mapel, role_siswa, role_tu, role_kepsek, role_wali_kelas;
            GRANT INSERT, UPDATE, DELETE ON public.pengguna_role, public.role_hak_akses TO role_admin;
            GRANT INSERT, UPDATE, DELETE ON public.hak_akses TO role_admin;
            GRANT INSERT, UPDATE ON public.role TO role_admin;
            GRANT DELETE, INSERT, SELECT, UPDATE ON public.sesi_absensi, public.detail_absensi TO role_guru_mapel;
            GRANT SELECT, UPDATE ON public.sesi_absensi, public.detail_absensi TO role_wali_kelas;
            GRANT SELECT ON public.sesi_absensi, public.detail_absensi TO role_pks_kurikulum, role_pks_kesiswaan, role_kepsek;
            GRANT SELECT ON public.sesi_absensi TO role_siswa;
            GRANT SELECT ON public.detail_absensi TO role_siswa;
            GRANT SELECT ON public.rapor, public.detail_rapor TO role_tu, role_kepsek, role_pks_kurikulum, role_siswa, role_wali_kelas;
            GRANT SELECT ON public.jadwal_pelajaran TO role_pks_kurikulum, role_pks_sarpras;
            GRANT SELECT ON public.semester TO role_pks_kurikulum;
            GRANT USAGE ON SEQUENCE public.sesi_absensi_id_sesi_seq, public.detail_absensi_id_detail_absensi_seq TO role_guru_mapel;
            GRANT SELECT ON public.log_audit, public.log_login TO role_admin;
            GRANT SELECT (id_pengguna, id_role, username, is_aktif, terakhir_login, dibuat_pada, diubah_pada)
                ON public.pengguna TO role_admin;
            GRANT SELECT (id_pengguna, nama_lengkap) ON public.siswa TO role_admin;
            GRANT INSERT (id_role, username, password_hash, is_aktif, dibuat_pada, diubah_pada)
                ON public.pengguna TO role_admin;
            GRANT UPDATE (id_role, password_hash, is_aktif, diubah_pada)
                ON public.pengguna TO role_admin;
            GRANT SELECT ON public.staf, public.guru TO role_admin;
            GRANT INSERT (id_pengguna, nama_staf, jabatan, is_aktif) ON public.staf TO role_admin;
            GRANT UPDATE (nama_staf, jabatan, is_aktif) ON public.staf TO role_admin;
            GRANT INSERT (id_pengguna, nama_guru, nip, no_telepon, is_aktif) ON public.guru TO role_admin;
            GRANT UPDATE (nama_guru, nip, no_telepon, is_aktif) ON public.guru TO role_admin;
            GRANT USAGE ON SEQUENCE public.pengguna_id_pengguna_seq, public.staf_id_staf_seq, public.guru_id_guru_seq TO role_admin;
            GRANT EXECUTE ON FUNCTION public.app_user_id() TO role_admin, role_pks_kurikulum, role_pks_kesiswaan, role_pks_sarpras, role_guru_mapel, role_siswa, role_tu, role_kepsek, role_wali_kelas;
            GRANT EXECUTE ON FUNCTION public.app_role_aktif() TO role_admin, role_pks_kurikulum, role_pks_kesiswaan, role_pks_sarpras, role_guru_mapel, role_siswa, role_tu, role_kepsek, role_wali_kelas;
            GRANT EXECUTE ON FUNCTION public.fn_id_guru_pengguna(bigint) TO role_guru_mapel, role_wali_kelas;
            GRANT EXECUTE ON FUNCTION public.fn_id_siswa_pengguna(bigint) TO role_siswa;
            GRANT EXECUTE ON FUNCTION public.fn_kelas_perwalian_pengguna(bigint) TO role_wali_kelas;
            GRANT EXECUTE ON FUNCTION public.fn_guru_memiliki_sesi(bigint,bigint) TO role_guru_mapel;
            GRANT EXECUTE ON FUNCTION public.fn_wali_memiliki_sesi(bigint,bigint) TO role_wali_kelas;
            GRANT EXECUTE ON FUNCTION public.fn_siswa_memiliki_sesi(bigint,bigint) TO role_siswa;
            GRANT EXECUTE ON FUNCTION public.fn_wali_memiliki_rapor(bigint,bigint,bigint) TO role_wali_kelas;
            GRANT EXECUTE ON FUNCTION public.fn_siswa_memiliki_rapor(bigint,bigint) TO role_siswa;
            SQL);
    }
};
