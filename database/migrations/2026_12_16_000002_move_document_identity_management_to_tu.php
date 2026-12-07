<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        $database = DB::connection()->selectOne('SELECT current_database() AS nama')->nama;
        $maintenance = DB::connection('pgsql_maintenance');
        if ($maintenance->selectOne('SELECT current_database() AS nama')->nama !== $database) {
            throw new RuntimeException('Koneksi maintenance harus menunjuk ke database migrasi yang sama.');
        }

        $connection = DB::connection();
        $maintenance->statement(
            <<<'SQL'
                INSERT INTO public.pengaturan_sistem
                    (kunci, nilai, deskripsi, id_pengguna_pengubah, tgl_diubah)
                SELECT 'sekolah_nama',
                       COALESCE((SELECT nilai FROM public.pengaturan_sistem WHERE kunci = 'nama_sekolah'), ?),
                       'Nama sekolah pada dokumen resmi.', NULL, CURRENT_TIMESTAMP
                ON CONFLICT (kunci) DO NOTHING
                SQL,
            [config('sekolah.nama_dokumen', config('sekolah.nama', ''))]
        );
        $maintenance->statement(
            <<<'SQL'
                INSERT INTO public.pengaturan_sistem
                    (kunci, nilai, deskripsi, id_pengguna_pengubah, tgl_diubah)
                SELECT 'sekolah_alamat',
                       COALESCE((SELECT nilai FROM public.pengaturan_sistem WHERE kunci = 'alamat_sekolah'), ?),
                       'Alamat sekolah pada dokumen resmi.', NULL, CURRENT_TIMESTAMP
                ON CONFLICT (kunci) DO NOTHING
                SQL,
            [config('sekolah.alamat_dokumen', '')]
        );
        $maintenance->statement(
            <<<'SQL'
                INSERT INTO public.pengaturan_sistem
                    (kunci, nilai, deskripsi, id_pengguna_pengubah, tgl_diubah)
                VALUES ('sekolah_kota_ttd', ?, 'Kota pada blok tanda tangan dokumen resmi.', NULL, CURRENT_TIMESTAMP)
                ON CONFLICT (kunci) DO NOTHING
                SQL,
            [config('sekolah.kota', '')]
        );

        $maintenance->unprepared(<<<'SQL'
            ALTER TABLE public.pengaturan_sistem ENABLE ROW LEVEL SECURITY;
            DROP POLICY IF EXISTS pengaturan_app_login_select ON public.pengaturan_sistem;
            DROP POLICY IF EXISTS pengaturan_app_owner_paths ON public.pengaturan_sistem;
            DROP POLICY IF EXISTS pengaturan_admin_teknis ON public.pengaturan_sistem;
            DROP POLICY IF EXISTS pengaturan_tu_identitas ON public.pengaturan_sistem;

            CREATE POLICY pengaturan_app_login_select ON public.pengaturan_sistem
                FOR SELECT TO app_login
                USING (kunci IN (
                    'nama_sekolah', 'alamat_sekolah', 'max_login_gagal', 'durasi_kunci',
                    'ukuran_berkas_mb', 'format_berkas', 'tahun_ajaran_aktif',
                    'fitur.nilai', 'fitur.jadwal', 'fitur.absensi',
                    'sekolah_nama', 'sekolah_alamat', 'sekolah_kota_ttd'
                ));

            CREATE POLICY pengaturan_app_owner_paths ON public.pengaturan_sistem
                FOR SELECT TO app_owner
                USING (kunci IN ('logo_path', 'stempel_path'));

            CREATE POLICY pengaturan_admin_teknis ON public.pengaturan_sistem
                FOR ALL TO role_admin
                USING (kunci IN (
                    'max_login_gagal', 'durasi_kunci', 'ukuran_berkas_mb',
                    'format_berkas', 'fitur.nilai', 'fitur.jadwal', 'fitur.absensi'
                ))
                WITH CHECK (kunci IN (
                    'max_login_gagal', 'durasi_kunci', 'ukuran_berkas_mb',
                    'format_berkas', 'fitur.nilai', 'fitur.jadwal', 'fitur.absensi'
                ));

            CREATE POLICY pengaturan_tu_identitas ON public.pengaturan_sistem
                FOR ALL TO role_tu
                USING (kunci IN (
                    'sekolah_nama', 'sekolah_alamat', 'sekolah_kota_ttd',
                    'logo_path', 'stempel_path'
                ))
                WITH CHECK (kunci IN (
                    'sekolah_nama', 'sekolah_alamat', 'sekolah_kota_ttd',
                    'logo_path', 'stempel_path'
                ));
            SQL);

        $maintenance->unprepared(<<<'SQL'
            REVOKE ALL ON TABLE public.pengaturan_sistem
                FROM PUBLIC, role_admin, role_tu, role_kepsek, app_login;
            REVOKE ALL (id_pengaturan, kunci, nilai, deskripsi, id_pengguna_pengubah, tgl_diubah)
                ON TABLE public.pengaturan_sistem
                FROM PUBLIC, role_admin, role_tu, role_kepsek, app_login;

            GRANT SELECT (kunci, nilai) ON TABLE public.pengaturan_sistem TO app_login;

            GRANT SELECT (id_pengaturan, kunci, nilai, deskripsi, id_pengguna_pengubah, tgl_diubah)
                ON TABLE public.pengaturan_sistem TO role_admin, role_tu;
            GRANT INSERT (kunci, nilai, deskripsi, id_pengguna_pengubah, tgl_diubah)
                ON TABLE public.pengaturan_sistem TO role_admin, role_tu;
            GRANT UPDATE (nilai, deskripsi, id_pengguna_pengubah, tgl_diubah)
                ON TABLE public.pengaturan_sistem TO role_admin, role_tu;
            GRANT USAGE, SELECT ON SEQUENCE public.pengaturan_sistem_id_pengaturan_seq
                TO role_admin, role_tu;

            REVOKE SELECT ON TABLE public.tahun_ajaran, public.semester FROM role_admin;
            REVOKE UPDATE (is_aktif) ON TABLE public.tahun_ajaran, public.semester FROM role_admin;
            REVOKE USAGE, SELECT ON SEQUENCE public.pengaturan_sistem_id_pengaturan_seq FROM role_kepsek;

            REVOKE ALL ON FUNCTION public.fn_path_dokumen(varchar) FROM PUBLIC, role_admin;
            GRANT EXECUTE ON FUNCTION public.fn_path_dokumen(varchar)
                TO role_tu, role_siswa, role_wali_kelas, role_kepsek, role_pks_kurikulum, app_owner;

            INSERT INTO public.hak_akses (kode, nama, modul)
            VALUES
                ('pengaturan.kelola', 'Mengelola cap, logo, dan identitas dokumen sekolah', 'pengaturan'),
                ('pengaturan.teknis.kelola', 'Mengelola pengaturan teknis aplikasi', 'pengaturan')
            ON CONFLICT (kode) DO UPDATE
                SET nama = EXCLUDED.nama, modul = EXCLUDED.modul;

            DELETE FROM public.role_hak_akses
            WHERE id_hak_akses = (SELECT id_hak_akses FROM public.hak_akses WHERE kode = 'pengaturan.kelola')
              AND id_role <> (SELECT id_role FROM public.role WHERE nama_role = 'tu');
            INSERT INTO public.role_hak_akses (id_role, id_hak_akses)
            SELECT r.id_role, h.id_hak_akses
            FROM public.role AS r
            CROSS JOIN public.hak_akses AS h
            WHERE r.nama_role = 'tu' AND h.kode = 'pengaturan.kelola'
            ON CONFLICT (id_role, id_hak_akses) DO NOTHING;

            DELETE FROM public.role_hak_akses
            WHERE id_hak_akses = (SELECT id_hak_akses FROM public.hak_akses WHERE kode = 'pengaturan.teknis.kelola')
              AND id_role <> (SELECT id_role FROM public.role WHERE nama_role = 'admin');
            INSERT INTO public.role_hak_akses (id_role, id_hak_akses)
            SELECT r.id_role, h.id_hak_akses
            FROM public.role AS r
            CROSS JOIN public.hak_akses AS h
            WHERE r.nama_role = 'admin' AND h.kode = 'pengaturan.teknis.kelola'
            ON CONFLICT (id_role, id_hak_akses) DO NOTHING;
            SQL);

        $maintenance->unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.fn_path_dokumen(p_kunci varchar)
            RETURNS text
            LANGUAGE sql
            STABLE
            SECURITY DEFINER
            SET search_path = pg_catalog, public, pg_temp
            AS $function$
                SELECT ps.nilai
                FROM public.pengaturan_sistem AS ps
                WHERE ps.kunci = p_kunci
                  AND (
                    (p_kunci = 'logo_path' AND public.app_role_aktif() IS DISTINCT FROM 'admin')
                    OR (p_kunci = 'stempel_path' AND public.app_role_aktif() IN ('tu', 'siswa'))
                  )
                LIMIT 1
            $function$;
            ALTER FUNCTION public.fn_path_dokumen(varchar) OWNER TO app_owner;
            SQL);

        $maintenance->unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.fn_audit_pengaturan_sistem()
            RETURNS trigger
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public, pg_temp
            AS $function$
            DECLARE
                v_lama jsonb;
                v_baru jsonb;
                v_pengguna_id bigint;
                v_username text;
            BEGIN
                v_pengguna_id := NULLIF(current_setting('app.user_id', true), '')::bigint;
                v_username := NULLIF(current_setting('app.username', true), '');

                IF TG_OP IN ('UPDATE', 'DELETE') THEN
                    v_lama := to_jsonb(OLD);
                END IF;
                IF TG_OP IN ('INSERT', 'UPDATE') THEN
                    v_baru := to_jsonb(NEW);
                END IF;

                INSERT INTO public.log_audit (
                    nama_tabel, operasi, id_data, nilai_lama, nilai_baru,
                    id_pengguna_pengubah, username_pengubah, waktu
                )
                VALUES (
                    TG_TABLE_NAME,
                    TG_OP,
                    COALESCE(v_baru, v_lama)->>'id_pengaturan',
                    v_lama,
                    v_baru,
                    v_pengguna_id,
                    v_username,
                    CURRENT_TIMESTAMP
                );

                IF TG_OP = 'DELETE' THEN
                    RETURN OLD;
                END IF;

                RETURN NEW;
            END
            $function$;
            ALTER FUNCTION public.fn_audit_pengaturan_sistem() OWNER TO app_owner;
            REVOKE ALL ON FUNCTION public.fn_audit_pengaturan_sistem() FROM PUBLIC;
            DROP TRIGGER IF EXISTS trg_audit_pengaturan_sistem ON public.pengaturan_sistem;
            CREATE TRIGGER trg_audit_pengaturan_sistem
                AFTER INSERT OR UPDATE OR DELETE ON public.pengaturan_sistem
                FOR EACH ROW EXECUTE FUNCTION public.fn_audit_pengaturan_sistem();
            SQL);

        $roleIds = $connection->table('role')
            ->whereIn('nama_role', ['admin', 'tu'])
            ->pluck('id_role');
        foreach ($roleIds as $roleId) {
            Cache::forget('pengguna.role_permissions.'.$roleId);
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        $maintenance = DB::connection('pgsql_maintenance');
        $maintenance->unprepared(<<<'SQL'
            DROP POLICY IF EXISTS pengaturan_tu_identitas ON public.pengaturan_sistem;
            DROP POLICY IF EXISTS pengaturan_admin_teknis ON public.pengaturan_sistem;
            DROP POLICY IF EXISTS pengaturan_app_owner_paths ON public.pengaturan_sistem;
            DROP POLICY IF EXISTS pengaturan_app_login_select ON public.pengaturan_sistem;
            ALTER TABLE public.pengaturan_sistem DISABLE ROW LEVEL SECURITY;
            DROP TRIGGER IF EXISTS trg_audit_pengaturan_sistem ON public.pengaturan_sistem;
            DROP FUNCTION IF EXISTS public.fn_audit_pengaturan_sistem();

            REVOKE ALL ON TABLE public.pengaturan_sistem FROM role_admin, role_tu, app_login;
            REVOKE ALL (id_pengaturan, kunci, nilai, deskripsi, id_pengguna_pengubah, tgl_diubah)
                ON TABLE public.pengaturan_sistem FROM role_admin, role_tu, app_login;
            REVOKE USAGE, SELECT ON SEQUENCE public.pengaturan_sistem_id_pengaturan_seq FROM role_tu;
            GRANT SELECT ON TABLE public.pengaturan_sistem TO app_login, role_admin, role_kepsek;
            GRANT INSERT (kunci, nilai, deskripsi, id_pengguna_pengubah, tgl_diubah)
                ON TABLE public.pengaturan_sistem TO role_admin, role_kepsek;
            GRANT UPDATE (nilai, deskripsi, id_pengguna_pengubah, tgl_diubah)
                ON TABLE public.pengaturan_sistem TO role_admin, role_kepsek;
            GRANT USAGE, SELECT ON SEQUENCE public.pengaturan_sistem_id_pengaturan_seq
                TO role_admin, role_kepsek;

            GRANT SELECT ON TABLE public.tahun_ajaran, public.semester TO role_admin;
            GRANT UPDATE (is_aktif) ON TABLE public.tahun_ajaran, public.semester TO role_admin;

            CREATE OR REPLACE FUNCTION public.fn_path_dokumen(p_kunci varchar)
            RETURNS text
            LANGUAGE sql
            STABLE
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
                SELECT nilai
                FROM public.pengaturan_sistem
                WHERE kunci = p_kunci
                  AND p_kunci IN ('logo_path', 'stempel_path')
                LIMIT 1
            $function$;
            ALTER FUNCTION public.fn_path_dokumen(varchar) OWNER TO app_owner;
            GRANT EXECUTE ON FUNCTION public.fn_path_dokumen(varchar) TO PUBLIC;

            DELETE FROM public.role_hak_akses
            WHERE id_hak_akses = (SELECT id_hak_akses FROM public.hak_akses WHERE kode = 'pengaturan.teknis.kelola');
            DELETE FROM public.hak_akses WHERE kode = 'pengaturan.teknis.kelola';
            DELETE FROM public.role_hak_akses
            WHERE id_hak_akses = (SELECT id_hak_akses FROM public.hak_akses WHERE kode = 'pengaturan.kelola');
            INSERT INTO public.role_hak_akses (id_role, id_hak_akses)
            SELECT r.id_role, h.id_hak_akses
            FROM public.role AS r
            CROSS JOIN public.hak_akses AS h
            WHERE r.nama_role = 'admin' AND h.kode = 'pengaturan.kelola'
            ON CONFLICT (id_role, id_hak_akses) DO NOTHING;
            UPDATE public.hak_akses
            SET nama = 'Mengelola identitas sekolah dan pengaturan'
            WHERE kode = 'pengaturan.kelola';
            SQL);
    }
};
