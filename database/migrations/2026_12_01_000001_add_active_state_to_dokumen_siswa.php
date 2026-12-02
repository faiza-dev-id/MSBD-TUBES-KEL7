<?php

use Illuminate\Database\Connection;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $connectionName = DB::connection()->getDriverName() === 'pgsql'
            ? 'pgsql_owner'
            : DB::getDefaultConnection();
        $connection = DB::connection($connectionName);
        $schema = Schema::connection($connectionName);

        if ($connection->getDriverName() === 'pgsql') {
            $this->assertTableOwnerConnection($connection);
        }

        if (! $schema->hasTable('dokumen_siswa')) {
            throw new RuntimeException('Tabel dokumen_siswa tidak ditemukan.');
        }

        if (! $schema->hasColumn('dokumen_siswa', 'is_aktif')) {
            $schema->table('dokumen_siswa', function (Blueprint $table) {
                $table->boolean('is_aktif')->default(true);
            });
        }

        $connection->table('dokumen_siswa')
            ->where('status_verifikasi', 'ditolak')
            ->update(['is_aktif' => false]);

        if ($connection->getDriverName() === 'pgsql') {
            $connection->unprepared(<<<'SQL'
GRANT INSERT (id_siswa, jenis_dokumen, nama_file_asli, path_file, status_verifikasi, catatan, is_aktif, diunggah_pada)
    ON TABLE public.dokumen_siswa TO role_tu;
GRANT UPDATE (is_aktif)
    ON TABLE public.dokumen_siswa TO role_tu;
GRANT USAGE ON SEQUENCE public.dokumen_siswa_id_dokumen_seq TO role_tu;
SQL);
        }
    }

    public function down(): void
    {
        $connectionName = DB::connection()->getDriverName() === 'pgsql'
            ? 'pgsql_owner'
            : DB::getDefaultConnection();
        $connection = DB::connection($connectionName);
        $schema = Schema::connection($connectionName);

        if ($connection->getDriverName() === 'pgsql') {
            $this->assertTableOwnerConnection($connection);
            $connection->unprepared(<<<'SQL'
REVOKE INSERT (id_siswa, jenis_dokumen, nama_file_asli, path_file, status_verifikasi, catatan, is_aktif, diunggah_pada)
    ON TABLE public.dokumen_siswa FROM role_tu;
REVOKE UPDATE (is_aktif)
    ON TABLE public.dokumen_siswa FROM role_tu;
REVOKE USAGE ON SEQUENCE public.dokumen_siswa_id_dokumen_seq FROM role_tu;
SQL);
        }

        if ($schema->hasColumn('dokumen_siswa', 'is_aktif')) {
            $schema->table('dokumen_siswa', function (Blueprint $table) {
                $table->dropColumn('is_aktif');
            });
        }
    }

    private function assertTableOwnerConnection(Connection $connection): void
    {
        $owner = $connection->selectOne(<<<'SQL'
SELECT current_user AS current_user,
       pg_get_userbyid(relation.relowner) AS table_owner,
       role.rolsuper AS is_superuser
FROM pg_class AS relation
JOIN pg_namespace AS namespace ON namespace.oid = relation.relnamespace
JOIN pg_roles AS role ON role.rolname = current_user
WHERE namespace.nspname = 'public'
  AND relation.relname = 'dokumen_siswa'
  AND relation.relkind = 'r'
SQL);

        if (! $owner) {
            throw new RuntimeException('Tabel public.dokumen_siswa tidak ditemukan.');
        }

        if (! $owner->is_superuser && $owner->current_user !== $owner->table_owner) {
            throw new RuntimeException(sprintf(
                'Koneksi pgsql_owner harus memakai pemilik tabel public.dokumen_siswa (%s); koneksi saat ini memakai %s. Atur DB_USERNAME_OWNER/DB_PASSWORD_OWNER ke kredensial pemilik tabel.',
                $owner->table_owner,
                $owner->current_user,
            ));
        }
    }
};
