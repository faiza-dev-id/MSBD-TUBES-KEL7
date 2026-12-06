<?php

use Database\Seeders\PermissionSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TU_WRITE_TABLES = [
        'agama',
        'pekerjaan',
        'sekolah',
        'status_siswa',
        'jenis_dokumen',
        'kelas',
        'jadwal_pelajaran',
        'komponen_penilaian',
        'mata_pelajaran',
        'penugasan_wali_kelas',
        'semester',
        'skala_predikat',
        'tahun_ajaran',
        'guru',
    ];

    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        $connection = DB::connection('pgsql_maintenance');
        if ($connection->getDatabaseName() !== DB::connection()->getDatabaseName()) {
            throw new RuntimeException(
                'Koneksi pgsql_maintenance harus menunjuk ke database yang sama dengan koneksi migrasi.'
            );
        }

        $connection->transaction(function () use ($connection): void {
            foreach (self::TU_WRITE_TABLES as $table) {
                $connection->statement(
                    "REVOKE INSERT, UPDATE, DELETE ON TABLE public.{$table} FROM role_tu"
                );

                $columns = $connection->select(
                    'SELECT attname AS column_name FROM pg_attribute '
                    .'WHERE attrelid = ?::regclass AND attnum > 0 AND NOT attisdropped ORDER BY attnum',
                    ['public.'.$table]
                );
                $columnList = collect($columns)
                    ->map(fn (object $column): string => '"'.str_replace('"', '""', $column->column_name).'"')
                    ->implode(', ');

                if ($columnList !== '') {
                    $connection->statement(
                        "REVOKE INSERT ({$columnList}), UPDATE ({$columnList}) ON TABLE public.{$table} FROM role_tu"
                    );
                }
            }

            $connection->statement(<<<'SQL'
                GRANT SELECT, INSERT, UPDATE, DELETE ON TABLE
                    public.agama, public.pekerjaan, public.sekolah,
                    public.status_siswa, public.jenis_dokumen
                    TO role_admin
                SQL);
            $connection->statement(
                'GRANT SELECT ON TABLE public.provinsi, public.kota TO role_admin'
            );
            $connection->statement(<<<'SQL'
                GRANT USAGE, SELECT ON SEQUENCE
                    public.agama_id_agama_seq, public.pekerjaan_id_pekerjaan_seq,
                    public.sekolah_id_sekolah_seq, public.status_siswa_id_status_siswa_seq,
                    public.jenis_dokumen_id_jenis_dokumen_seq
                    TO role_admin
                SQL);
            $connection->statement(<<<'SQL'
                GRANT SELECT (id_agama, id_status_siswa, id_sekolah_asal)
                    ON public.siswa TO role_admin
                SQL);
            $connection->statement(
                'GRANT SELECT (id_pekerjaan) ON public.orang_tua_wali TO role_admin'
            );
            $connection->statement(
                'GRANT SELECT (id_sekolah_asal, id_sekolah_tujuan) ON public.mutasi_siswa TO role_admin'
            );
            $connection->statement(
                'GRANT SELECT (id_jenis_dokumen_bukti) ON public.ref_field_data TO role_admin'
            );

            $connection->statement(<<<'SQL'
                REVOKE USAGE, SELECT ON SEQUENCE
                    public.penugasan_wali_kelas_id_penugasan_wali_kelas_seq
                    FROM role_tu
                SQL);

            $connection->statement(<<<'SQL'
                GRANT SELECT, INSERT, UPDATE, DELETE ON TABLE
                    public.komponen_penilaian, public.skala_predikat
                    TO role_pks_kurikulum
                SQL);
            $connection->statement(<<<'SQL'
                GRANT USAGE, SELECT ON SEQUENCE
                    public.komponen_penilaian_id_komponen_seq,
                    public.skala_predikat_id_predikat_seq
                    TO role_pks_kurikulum
                SQL);
            $connection->statement(<<<'SQL'
                GRANT SELECT, INSERT, UPDATE, DELETE ON TABLE
                    public.tahun_ajaran, public.semester, public.kelas,
                    public.penugasan_wali_kelas
                    TO role_pks_kurikulum
                SQL);
            $connection->statement(<<<'SQL'
                GRANT SELECT ON TABLE public.tingkat, public.jurusan
                    TO role_pks_kurikulum
                SQL);
            $connection->statement(<<<'SQL'
                GRANT SELECT (id_pengguna, id_role) ON public.pengguna_role
                    TO role_pks_kurikulum
                SQL);
            $connection->statement(<<<'SQL'
                GRANT SELECT (id_role, nama_role) ON public.role
                    TO role_pks_kurikulum
                SQL);
            $connection->statement(<<<'SQL'
                GRANT USAGE, SELECT ON SEQUENCE
                    public.tahun_ajaran_id_tahun_ajaran_seq,
                    public.semester_id_semester_seq,
                    public.kelas_id_kelas_seq,
                    public.penugasan_wali_kelas_id_penugasan_wali_kelas_seq,
                    public.keanggotaan_kelas_id_keanggotaan_seq
                    TO role_pks_kurikulum
                SQL);
            $connection->statement(<<<'SQL'
                GRANT SELECT (id_pengguna, id_role, is_aktif) ON public.pengguna
                    TO role_pks_kurikulum
                SQL);
            $connection->statement(<<<'SQL'
                GRANT SELECT (id_guru, id_pengguna, nama_guru, is_aktif) ON public.guru
                    TO role_pks_kurikulum
                SQL);
            $connection->statement(<<<'SQL'
                GRANT SELECT (id_keanggotaan, id_kelas, id_semester, id_siswa, status, tanggal_mulai, tanggal_selesai),
                    INSERT (id_siswa, id_kelas, id_semester, tanggal_mulai, tanggal_selesai, status),
                    UPDATE (id_kelas, tanggal_mulai, tanggal_selesai, status)
                    ON public.keanggotaan_kelas TO role_pks_kurikulum
                SQL);
            $connection->statement(
                'GRANT SELECT (id_siswa, nama_lengkap, nis, nisn) ON public.siswa TO role_pks_kurikulum'
            );
            $connection->statement(
                'GRANT SELECT (id_mata_pelajaran, nama_mapel) ON public.mata_pelajaran TO role_pks_kesiswaan'
            );
            $connection->statement(<<<'SQL'
                GRANT SELECT (id_keanggotaan, id_siswa, id_kelas, id_semester, status)
                    ON public.keanggotaan_kelas TO role_pks_kesiswaan
                SQL);
            $connection->statement(
                'GRANT SELECT (nis) ON public.siswa TO role_pks_kesiswaan'
            );

            $permission = PermissionSeeder::matrix()['referensi.kelola'];
            $connection->table('hak_akses')->updateOrInsert(
                ['kode' => 'referensi.kelola'],
                ['nama' => $permission['nama'], 'modul' => 'referensi']
            );
            $adminRoleId = $connection->table('role')->where('nama_role', 'admin')->value('id_role');
            $permissionId = $connection->table('hak_akses')->where('kode', 'referensi.kelola')->value('id_hak_akses');

            if ($adminRoleId === null || $permissionId === null) {
                throw new RuntimeException('Role admin atau hak akses referensi.kelola tidak tersedia.');
            }

            $connection->table('role_hak_akses')->insertOrIgnore([
                'id_role' => $adminRoleId,
                'id_hak_akses' => $permissionId,
            ]);
        });

        $roleIds = $connection->table('role')->pluck('id_role');
        foreach ($roleIds as $roleId) {
            Cache::forget('pengguna.role_permissions.'.$roleId);
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Migrasi pemindahan hak akses tidak dapat dibalik otomatis karena assignment dan ACL dapat berubah.'
        );
    }
};
