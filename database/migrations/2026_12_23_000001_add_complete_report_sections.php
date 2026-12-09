<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penilaian_kepribadian', function (Blueprint $table): void {
            $table->char('predikat_sikap_spiritual', 1)->nullable();
            $table->text('deskripsi_sikap_spiritual')->nullable();
            $table->char('predikat_sikap_sosial', 1)->nullable();
            $table->text('deskripsi_sikap_sosial')->nullable();
        });

        Schema::table('rapor', function (Blueprint $table): void {
            $table->char('predikat_sikap_spiritual_snapshot', 1)->nullable();
            $table->text('deskripsi_sikap_spiritual_snapshot')->nullable();
            $table->char('predikat_sikap_sosial_snapshot', 1)->nullable();
            $table->text('deskripsi_sikap_sosial_snapshot')->nullable();
        });

        DB::table('periode_penilaian')
            ->whereIn('jenis', ['uts', 'uas'])
            ->update(['templat' => 'lengkap']);

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            ALTER TABLE public.penilaian_kepribadian
                ADD CONSTRAINT penilaian_kepribadian_sikap_spiritual_ck
                    CHECK (predikat_sikap_spiritual IS NULL OR predikat_sikap_spiritual IN ('A', 'B', 'C', 'D')),
                ADD CONSTRAINT penilaian_kepribadian_sikap_sosial_ck
                    CHECK (predikat_sikap_sosial IS NULL OR predikat_sikap_sosial IN ('A', 'B', 'C', 'D')),
                ADD CONSTRAINT penilaian_kepribadian_sikap_deskripsi_ck
                    CHECK (
                        (deskripsi_sikap_spiritual IS NULL OR length(btrim(deskripsi_sikap_spiritual)) > 0)
                        AND (deskripsi_sikap_sosial IS NULL OR length(btrim(deskripsi_sikap_sosial)) > 0)
                    );

            ALTER TABLE public.rapor
                ADD CONSTRAINT rapor_sikap_spiritual_snapshot_ck
                    CHECK (
                        predikat_sikap_spiritual_snapshot IS NULL
                        OR predikat_sikap_spiritual_snapshot IN ('A', 'B', 'C', 'D')
                    ),
                ADD CONSTRAINT rapor_sikap_sosial_snapshot_ck
                    CHECK (
                        predikat_sikap_sosial_snapshot IS NULL
                        OR predikat_sikap_sosial_snapshot IN ('A', 'B', 'C', 'D')
                    );

            GRANT INSERT (
                predikat_sikap_spiritual,
                deskripsi_sikap_spiritual,
                predikat_sikap_sosial,
                deskripsi_sikap_sosial
            ) ON TABLE public.penilaian_kepribadian TO role_wali_kelas;
            GRANT UPDATE (
                predikat_sikap_spiritual,
                deskripsi_sikap_spiritual,
                predikat_sikap_sosial,
                deskripsi_sikap_sosial
            ) ON TABLE public.penilaian_kepribadian TO role_wali_kelas;
            GRANT SELECT (
                predikat_sikap_spiritual_snapshot,
                deskripsi_sikap_spiritual_snapshot,
                predikat_sikap_sosial_snapshot,
                deskripsi_sikap_sosial_snapshot
            ) ON TABLE public.rapor
                TO role_wali_kelas, role_tu, role_kepsek, role_pks_kurikulum, role_siswa;
            SQL);

        $this->replaceRoutineText(
            'public.sp_buat_periode_standar(bigint)',
            "/\(p_id_semester, 3, 'uts', 1, 'UTS', 'Penilaian Tengah Semester', 'ringkas'\)/",
            "(p_id_semester, 3, 'uts', 1, 'UTS', 'Penilaian Tengah Semester', 'lengkap')",
        );
        $this->replaceRoutineText(
            'public.sp_salin_kepribadian(bigint,bigint,bigint)',
            "/\(id_keanggotaan, id_periode_penilaian, perilaku, kerajinan, kerapian, kebersihan, id_penginput\)\s+SELECT kk\.id_keanggotaan, p_ke, pk\.perilaku, pk\.kerajinan, pk\.kerapian, pk\.kebersihan, v_user/",
            "(id_keanggotaan, id_periode_penilaian, perilaku, kerajinan, kerapian, kebersihan,\n"
                ."                     predikat_sikap_spiritual, deskripsi_sikap_spiritual,\n"
                ."                     predikat_sikap_sosial, deskripsi_sikap_sosial, id_penginput)\n"
                ."                 SELECT kk.id_keanggotaan, p_ke, pk.perilaku, pk.kerajinan, pk.kerapian, pk.kebersihan,\n"
                ."                        pk.predikat_sikap_spiritual, pk.deskripsi_sikap_spiritual,\n"
                .'                        pk.predikat_sikap_sosial, pk.deskripsi_sikap_sosial, v_user',
        );
        $this->replaceRoutineText(
            'public.fn_cek_kelengkapan_rapor(bigint,bigint)',
            "/OR pk\.kebersihan IS NULL/",
            "OR pk.kebersihan IS NULL\n"
                ."                    OR (EXISTS (\n"
                ."                        SELECT 1 FROM public.periode_penilaian AS pp\n"
                ."                        WHERE pp.id_periode_penilaian = p_id_periode\n"
                ."                          AND pp.templat = 'lengkap'\n"
                ."                    ) AND (\n"
                ."                        pk.predikat_sikap_spiritual IS NULL\n"
                ."                        OR pk.deskripsi_sikap_spiritual IS NULL\n"
                ."                        OR pk.predikat_sikap_sosial IS NULL\n"
                ."                        OR pk.deskripsi_sikap_sosial IS NULL\n"
                .'                    ))',
        );
        $this->replaceRoutineText(
            'public.fn_konten_kanonik_rapor(bigint)',
            "/'catatan_wali', r\.catatan_wali\s+\)/",
            "'catatan_wali', r.catatan_wali\n"
                ."                ) || CASE\n"
                ."                    WHEN r.predikat_sikap_spiritual_snapshot IS NULL\n"
                ."                     AND r.deskripsi_sikap_spiritual_snapshot IS NULL\n"
                ."                     AND r.predikat_sikap_sosial_snapshot IS NULL\n"
                ."                     AND r.deskripsi_sikap_sosial_snapshot IS NULL\n"
                ."                    THEN '{}'::jsonb\n"
                ."                    ELSE jsonb_build_object(\n"
                ."                        'sikap', jsonb_build_object(\n"
                ."                            'spiritual', jsonb_build_object(\n"
                ."                                'predikat', r.predikat_sikap_spiritual_snapshot,\n"
                ."                                'deskripsi', r.deskripsi_sikap_spiritual_snapshot\n"
                ."                            ),\n"
                ."                            'sosial', jsonb_build_object(\n"
                ."                                'predikat', r.predikat_sikap_sosial_snapshot,\n"
                ."                                'deskripsi', r.deskripsi_sikap_sosial_snapshot\n"
                ."                            )\n"
                ."                        )\n"
                ."                    )\n"
                .'                END',
        );

        $definition = DB::selectOne(
            'SELECT pg_get_functiondef(?::regprocedure) AS definition',
            ['public.sp_finalisasi_rapor(bigint,bigint,bigint)'],
        )?->definition;
        if (! is_string($definition)) {
            throw new RuntimeException('Prosedur finalisasi rapor tidak ditemukan.');
        }

        $count = 0;
        $updated = preg_replace(
            '/^([ \t]*)kebersihan_snapshot[ \t]*=[ \t]*pk\.kebersihan,[ \t]*\r?\n[ \t]*ekstrakurikuler_snapshot[ \t]*=[ \t]*eks\.snapshot,/m',
            '$1kebersihan_snapshot = pk.kebersihan,'
                ."\n".'$1predikat_sikap_spiritual_snapshot = pk.predikat_sikap_spiritual,'
                ."\n".'$1deskripsi_sikap_spiritual_snapshot = pk.deskripsi_sikap_spiritual,'
                ."\n".'$1predikat_sikap_sosial_snapshot = pk.predikat_sikap_sosial,'
                ."\n".'$1deskripsi_sikap_sosial_snapshot = pk.deskripsi_sikap_sosial,'
                ."\n".'$1ekstrakurikuler_snapshot = eks.snapshot,',
            $definition,
            -1,
            $count,
        );
        if (! is_string($updated) || $count !== 1) {
            throw new RuntimeException('Definisi prosedur finalisasi rapor tidak sesuai untuk snapshot sikap.');
        }
        DB::unprepared($updated);
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Data sikap dan snapshot rapor tidak dihapus otomatis; pemulihan memerlukan prosedur terencana.'
        );
    }

    private function replaceRoutineText(string $signature, string $pattern, string $replacement): void
    {
        $definition = DB::selectOne(
            'SELECT pg_get_functiondef(?::regprocedure) AS definition',
            [$signature],
        )?->definition;
        if (! is_string($definition)) {
            throw new RuntimeException("Routine {$signature} tidak ditemukan.");
        }

        $updated = preg_replace($pattern, $replacement, $definition, -1, $count);
        if (! is_string($updated) || $count !== 1) {
            throw new RuntimeException("Definisi {$signature} tidak sesuai dengan yang diharapkan.");
        }

        DB::unprepared($updated);
    }
};
