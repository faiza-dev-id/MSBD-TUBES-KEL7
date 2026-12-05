<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Rekomendasi mutasi hanya dapat dipasang pada PostgreSQL.');
        }

        DB::unprepared(<<<'SQL'
            ALTER TABLE public.mutasi_siswa
                ADD COLUMN id_perekomendasi bigint REFERENCES public.pengguna (id_pengguna) ON DELETE RESTRICT,
                ADD COLUMN status_rekomendasi varchar(20) NOT NULL DEFAULT 'menunggu'
                    CHECK (status_rekomendasi IN ('menunggu', 'direkomendasikan', 'ditolak')),
                ADD COLUMN catatan_rekomendasi text,
                ADD COLUMN direkomendasikan_pada timestamptz;

            CREATE INDEX mutasi_siswa_rekomendasi_status_idx
                ON public.mutasi_siswa (status_rekomendasi, tgl_pengajuan DESC)
                WHERE jenis IN ('pindah_keluar', 'mengundurkan_diri', 'dikeluarkan', 'putus_sekolah', 'meninggal_dunia');

            GRANT SELECT ON public.mutasi_siswa TO role_pks_kesiswaan;
            GRANT UPDATE (id_perekomendasi, status_rekomendasi, catatan_rekomendasi, direkomendasikan_pada, status, tgl_keputusan)
                ON public.mutasi_siswa TO role_pks_kesiswaan;
            SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            DROP INDEX IF EXISTS public.mutasi_siswa_rekomendasi_status_idx;
            REVOKE UPDATE (id_perekomendasi, status_rekomendasi, catatan_rekomendasi, direkomendasikan_pada, status, tgl_keputusan)
                ON public.mutasi_siswa FROM role_pks_kesiswaan;
            REVOKE SELECT ON public.mutasi_siswa FROM role_pks_kesiswaan;
            ALTER TABLE public.mutasi_siswa
                DROP COLUMN IF EXISTS id_perekomendasi,
                DROP COLUMN IF EXISTS status_rekomendasi,
                DROP COLUMN IF EXISTS catatan_rekomendasi,
                DROP COLUMN IF EXISTS direkomendasikan_pada;
            SQL);
    }
};
