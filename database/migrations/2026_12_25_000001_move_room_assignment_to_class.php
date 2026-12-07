<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        if (! Schema::hasColumn('jadwal_pelajaran', 'id_ruang')) {
            throw new RuntimeException('Kolom jadwal_pelajaran.id_ruang tidak ditemukan.');
        }

        $multipleRooms = DB::selectOne(<<<'SQL'
            SELECT id_kelas
            FROM public.jadwal_pelajaran
            WHERE id_ruang IS NOT NULL
            GROUP BY id_kelas
            HAVING COUNT(DISTINCT id_ruang) > 1
            LIMIT 1
            SQL);

        if ($multipleRooms !== null) {
            throw new RuntimeException(
                'Satu kelas memakai lebih dari satu ruang pada jadwal lama. Samakan ruang per kelas sebelum migrasi.'
            );
        }

        $roomReuse = DB::selectOne(<<<'SQL'
            SELECT k.id_tahun_ajaran
            FROM public.jadwal_pelajaran j
            JOIN public.kelas k ON k.id_kelas = j.id_kelas
            WHERE j.id_ruang IS NOT NULL
              AND k.is_aktif
              AND k.id_tahun_ajaran IS NOT NULL
            GROUP BY k.id_tahun_ajaran, j.id_ruang
            HAVING COUNT(DISTINCT k.id_kelas) > 1
            LIMIT 1
            SQL);

        if ($roomReuse !== null) {
            throw new RuntimeException(
                'Satu ruang dipakai beberapa kelas aktif pada tahun ajaran yang sama. Tetapkan ruang kelas tanpa konflik sebelum migrasi.'
            );
        }

        $unknownYearRoomReuse = DB::selectOne(<<<'SQL'
            SELECT j.id_ruang
            FROM public.jadwal_pelajaran j
            JOIN public.kelas k ON k.id_kelas = j.id_kelas
            WHERE j.id_ruang IS NOT NULL
              AND k.is_aktif
              AND k.id_tahun_ajaran IS NULL
            GROUP BY j.id_ruang
            HAVING COUNT(DISTINCT k.id_kelas) > 1
            LIMIT 1
            SQL);

        if ($unknownYearRoomReuse !== null) {
            throw new RuntimeException(
                'Satu ruang dipakai beberapa kelas aktif yang tahun ajarannya belum ditetapkan. Selesaikan penempatan tersebut sebelum migrasi.'
            );
        }

        if (! Schema::hasColumn('kelas', 'id_ruang')) {
            Schema::table('kelas', function (Blueprint $table): void {
                $table->unsignedBigInteger('id_ruang')->nullable();
            });
        }

        DB::statement(<<<'SQL'
            ALTER TABLE public.kelas
                ADD CONSTRAINT kelas_id_ruang_fk
                FOREIGN KEY (id_ruang) REFERENCES public.ruang (id_ruang)
                ON DELETE SET NULL
            SQL);

        DB::statement(<<<'SQL'
            UPDATE public.kelas AS k
            SET id_ruang = ruang_kelas.id_ruang
            FROM (
                SELECT id_kelas, MIN(id_ruang) AS id_ruang
                FROM public.jadwal_pelajaran
                WHERE id_ruang IS NOT NULL
                GROUP BY id_kelas
            ) AS ruang_kelas
            WHERE k.id_kelas = ruang_kelas.id_kelas
              AND k.id_ruang IS NULL
            SQL);

        DB::statement('CREATE INDEX kelas_id_ruang_idx ON public.kelas (id_ruang)');
        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX kelas_ruang_tahun_aktif_uq
            ON public.kelas (id_tahun_ajaran, id_ruang)
            WHERE is_aktif AND id_tahun_ajaran IS NOT NULL AND id_ruang IS NOT NULL
            SQL);
        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX kelas_ruang_tanpa_tahun_aktif_uq
            ON public.kelas (id_ruang)
            WHERE is_aktif AND id_tahun_ajaran IS NULL AND id_ruang IS NOT NULL
            SQL);

        Schema::table('ruang', function (Blueprint $table): void {
            if (! Schema::hasColumn('ruang', 'keterangan_kondisi')) {
                $table->text('keterangan_kondisi')->nullable();
            }
        });

        DB::statement('ALTER TABLE public.ruang DROP CONSTRAINT IF EXISTS ruang_kondisi_ck');
        DB::statement(<<<'SQL'
            UPDATE public.ruang
            SET kondisi = CASE kondisi
                WHEN 'rusak_ringan' THEN 'perlu_perhatian'
                WHEN 'rusak_berat' THEN 'perbaikan'
                ELSE kondisi
            END
            SQL);
        DB::statement(<<<'SQL'
            ALTER TABLE public.ruang
                ADD CONSTRAINT ruang_kondisi_ck
                CHECK (kondisi IN ('baik', 'perlu_perhatian', 'perbaikan'))
            SQL);

        DB::statement(<<<'SQL'
            DO $$
            DECLARE batasan RECORD;
            BEGIN
                FOR batasan IN
                    SELECT DISTINCT c.conname
                    FROM pg_constraint c
                    JOIN pg_attribute a
                      ON a.attrelid = c.conrelid
                     AND a.attnum = ANY (c.conkey)
                    WHERE c.conrelid = 'public.jadwal_pelajaran'::regclass
                      AND a.attname = 'id_ruang'
                LOOP
                    EXECUTE format(
                        'ALTER TABLE public.jadwal_pelajaran DROP CONSTRAINT %I',
                        batasan.conname
                    );
                END LOOP;
            END
            $$
            SQL);

        DB::statement(<<<'SQL'
            DO $$
            DECLARE indeks RECORD;
            BEGIN
                FOR indeks IN
                    SELECT DISTINCT i.indexrelid::regclass AS nama
                    FROM pg_index i
                    JOIN pg_attribute a
                      ON a.attrelid = i.indrelid
                     AND a.attnum = ANY (i.indkey)
                    WHERE i.indrelid = 'public.jadwal_pelajaran'::regclass
                      AND a.attname = 'id_ruang'
                LOOP
                    EXECUTE format('DROP INDEX %s', indeks.nama);
                END LOOP;
            END
            $$
            SQL);

        DB::statement('ALTER TABLE public.jadwal_pelajaran DROP COLUMN id_ruang');

        DB::statement(<<<'SQL'
            GRANT SELECT (id_ruang) ON public.kelas TO
                role_kepsek, role_pks_kurikulum, role_pks_kesiswaan, role_pks_sarpras,
                role_tu, role_wali_kelas, role_guru_mapel, role_siswa
            SQL);
        DB::statement('GRANT UPDATE (id_ruang) ON public.kelas TO role_pks_sarpras');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('REVOKE UPDATE (id_ruang) ON public.kelas FROM role_pks_sarpras');
        DB::statement(<<<'SQL'
            REVOKE SELECT (id_ruang) ON public.kelas FROM
                role_kepsek, role_pks_kurikulum, role_pks_kesiswaan, role_pks_sarpras,
                role_tu, role_wali_kelas, role_guru_mapel, role_siswa
            SQL);

        if (! Schema::hasColumn('jadwal_pelajaran', 'id_ruang')) {
            Schema::table('jadwal_pelajaran', function (Blueprint $table): void {
                $table->unsignedBigInteger('id_ruang')->nullable();
            });
        }

        DB::statement(<<<'SQL'
            UPDATE public.jadwal_pelajaran AS j
            SET id_ruang = k.id_ruang
            FROM public.kelas AS k
            WHERE k.id_kelas = j.id_kelas
              AND k.id_ruang IS NOT NULL
            SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE public.jadwal_pelajaran
                ADD CONSTRAINT jadwal_id_ruang_fk
                FOREIGN KEY (id_ruang) REFERENCES public.ruang (id_ruang)
                ON DELETE RESTRICT
            SQL);
        DB::statement('CREATE INDEX jadwal_id_ruang_p3_idx ON public.jadwal_pelajaran (id_ruang)');
        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX jadwal_ruang_slot_p3_uq
            ON public.jadwal_pelajaran (id_semester, id_ruang, hari, jam_ke)
            WHERE id_ruang IS NOT NULL
            SQL);

        DB::statement('DROP INDEX IF EXISTS public.kelas_ruang_tahun_aktif_uq');
        DB::statement('DROP INDEX IF EXISTS public.kelas_ruang_tanpa_tahun_aktif_uq');
        DB::statement('DROP INDEX IF EXISTS public.kelas_id_ruang_idx');
        DB::statement('ALTER TABLE public.kelas DROP CONSTRAINT IF EXISTS kelas_id_ruang_fk');
        DB::statement('ALTER TABLE public.kelas DROP COLUMN IF EXISTS id_ruang');

        DB::statement('ALTER TABLE public.ruang DROP CONSTRAINT IF EXISTS ruang_kondisi_ck');
        DB::statement(<<<'SQL'
            UPDATE public.ruang
            SET kondisi = CASE kondisi
                WHEN 'perlu_perhatian' THEN 'rusak_ringan'
                WHEN 'perbaikan' THEN 'rusak_berat'
                ELSE kondisi
            END
            SQL);
        DB::statement(<<<'SQL'
            ALTER TABLE public.ruang
                ADD CONSTRAINT ruang_kondisi_ck
                CHECK (kondisi IN ('baik', 'rusak_ringan', 'rusak_berat'))
            SQL);
        Schema::table('ruang', function (Blueprint $table): void {
            if (Schema::hasColumn('ruang', 'keterangan_kondisi')) {
                $table->dropColumn('keterangan_kondisi');
            }
        });
    }
};
