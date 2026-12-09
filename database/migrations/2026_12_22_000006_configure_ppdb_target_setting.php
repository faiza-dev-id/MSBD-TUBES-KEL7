<?php

use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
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

        $connection = DB::connection('pgsql_maintenance');
        if ($connection->getDatabaseName() !== DB::connection()->getDatabaseName()) {
            throw new RuntimeException('Koneksi maintenance harus menunjuk ke database migrasi yang sama.');
        }

        $permission = PermissionSeeder::matrix()['ppdb.target.kelola'];
        $rolesNeeded = $permission['roles'];
        $roleDefinitions = RoleSeeder::definitions();

        $connection->transaction(function () use ($connection, $permission, $rolesNeeded, $roleDefinitions): void {
            foreach ($rolesNeeded as $roleName) {
                $connection->table('role')->insertOrIgnore([
                    'nama_role' => $roleName,
                    'deskripsi' => $roleDefinitions[$roleName],
                ]);
            }

            $roles = $connection->table('role')->whereIn('nama_role', $rolesNeeded)->pluck('id_role', 'nama_role');
            $connection->table('hak_akses')->updateOrInsert(
                ['kode' => 'ppdb.target.kelola'],
                ['nama' => $permission['nama'], 'modul' => 'ppdb']
            );
            $permissionId = $connection->table('hak_akses')
                ->where('kode', 'ppdb.target.kelola')
                ->value('id_hak_akses');

            foreach ($rolesNeeded as $roleName) {
                $connection->table('role_hak_akses')->insertOrIgnore([
                    'id_role' => $roles[$roleName],
                    'id_hak_akses' => $permissionId,
                ]);
            }
        });

        $connection->unprepared(<<<'SQL'
            DROP POLICY IF EXISTS pengaturan_app_login_ppdb_target ON public.pengaturan_sistem;
            CREATE POLICY pengaturan_app_login_ppdb_target
                ON public.pengaturan_sistem FOR SELECT TO app_login
                USING (kunci = 'ppdb.tahun_ajaran_target');

            DROP POLICY IF EXISTS pengaturan_target_ppdb ON public.pengaturan_sistem;
            CREATE POLICY pengaturan_target_ppdb
                ON public.pengaturan_sistem FOR ALL TO role_tu, role_pks_kurikulum
                USING (kunci = 'ppdb.tahun_ajaran_target')
                WITH CHECK (kunci = 'ppdb.tahun_ajaran_target');

            GRANT SELECT (id_pengaturan, kunci, nilai, deskripsi, id_pengguna_pengubah, tgl_diubah)
                ON TABLE public.pengaturan_sistem TO role_pks_kurikulum;
            GRANT INSERT (kunci, nilai, deskripsi, id_pengguna_pengubah, tgl_diubah)
                ON TABLE public.pengaturan_sistem TO role_pks_kurikulum;
            GRANT UPDATE (nilai, deskripsi, id_pengguna_pengubah, tgl_diubah)
                ON TABLE public.pengaturan_sistem TO role_pks_kurikulum;
            GRANT USAGE, SELECT ON SEQUENCE public.pengaturan_sistem_id_pengaturan_seq
                TO role_pks_kurikulum;
            SQL);

        foreach ($connection->table('role')->pluck('id_role') as $roleId) {
            Cache::forget('pengguna.role_permissions.'.$roleId);
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        $connection = DB::connection('pgsql_maintenance');
        $connection->unprepared(<<<'SQL'
            DROP POLICY IF EXISTS pengaturan_target_ppdb ON public.pengaturan_sistem;
            DROP POLICY IF EXISTS pengaturan_app_login_ppdb_target ON public.pengaturan_sistem;
            REVOKE SELECT (id_pengaturan, kunci, nilai, deskripsi, id_pengguna_pengubah, tgl_diubah)
                ON TABLE public.pengaturan_sistem FROM role_pks_kurikulum;
            REVOKE INSERT (kunci, nilai, deskripsi, id_pengguna_pengubah, tgl_diubah)
                ON TABLE public.pengaturan_sistem FROM role_pks_kurikulum;
            REVOKE UPDATE (nilai, deskripsi, id_pengguna_pengubah, tgl_diubah)
                ON TABLE public.pengaturan_sistem FROM role_pks_kurikulum;
            REVOKE USAGE, SELECT ON SEQUENCE public.pengaturan_sistem_id_pengaturan_seq
                FROM role_pks_kurikulum;
            SQL);

        $permissionId = $connection->table('hak_akses')
            ->where('kode', 'ppdb.target.kelola')
            ->value('id_hak_akses');
        if ($permissionId !== null) {
            $connection->table('role_hak_akses')->where('id_hak_akses', $permissionId)->delete();
            $connection->table('hak_akses')->where('id_hak_akses', $permissionId)->delete();
        }
    }
};
