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

        $this->ensureActiveUniqueIndex('semester', 'uq_b3_semester_aktif');
        $this->ensureActiveUniqueIndex('tahun_ajaran', 'uq_b3_tahun_ajaran_aktif');

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.fn_semester_aktif() RETURNS bigint
                LANGUAGE sql STABLE
                AS $function$
                SELECT id_semester
                FROM public.semester
                WHERE is_aktif
                  AND CURRENT_DATE BETWEEN tanggal_mulai AND tanggal_selesai
                ORDER BY tanggal_mulai DESC NULLS LAST, id_semester DESC
                LIMIT 1;
            $function$;
            SQL);

        DB::statement(<<<'SQL'
            GRANT SELECT (id_semester, is_aktif, tanggal_mulai, tanggal_selesai) ON TABLE public.semester TO
                role_admin, role_kepsek, role_pks_kurikulum, role_pks_kesiswaan,
                role_pks_sarpras, role_tu, role_wali_kelas, role_guru_mapel, role_siswa
            SQL);
        DB::statement(<<<'SQL'
            GRANT SELECT, INSERT, UPDATE, DELETE ON TABLE public.tahun_ajaran, public.semester
                TO role_pks_kurikulum
            SQL);
        DB::statement(<<<'SQL'
            GRANT USAGE, SELECT ON SEQUENCE
                public.tahun_ajaran_id_tahun_ajaran_seq, public.semester_id_semester_seq
                TO role_pks_kurikulum
            SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP INDEX IF EXISTS public.uq_b3_semester_aktif');
        DB::statement('DROP INDEX IF EXISTS public.uq_b3_tahun_ajaran_aktif');

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.fn_semester_aktif() RETURNS bigint
                LANGUAGE sql STABLE
                AS $function$
                SELECT id_semester
                FROM public.semester
                WHERE is_aktif
                ORDER BY tanggal_mulai DESC NULLS LAST, id_semester DESC
                LIMIT 1;
            $function$;
            SQL);
    }

    private function ensureActiveUniqueIndex(string $table, string $index): void
    {
        $exists = DB::selectOne(
            <<<'SQL'
                SELECT EXISTS (
                    SELECT 1
                    FROM pg_indexes
                    WHERE schemaname = 'public'
                      AND tablename = ?
                      AND indexdef ILIKE '%(is_aktif) WHERE (is_aktif = true)'
                      AND indexdef ILIKE '%CREATE UNIQUE INDEX%'
                ) AS exists
                SQL,
            [$table],
        );

        if (! (bool) $exists->exists) {
            DB::statement("CREATE UNIQUE INDEX {$index} ON public.{$table} USING btree (is_aktif) WHERE (is_aktif = true)");
        }
    }
};
