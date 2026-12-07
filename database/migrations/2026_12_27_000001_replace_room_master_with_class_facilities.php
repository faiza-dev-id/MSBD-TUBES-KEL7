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

        if (! Schema::hasTable('kelas')) {
            throw new RuntimeException('Tabel kelas tidak ditemukan.');
        }

        if (Schema::hasColumn('kelas', 'id_ruang')
            && DB::table('kelas')->whereNotNull('id_ruang')->exists()) {
            throw new RuntimeException(
                'Penghapusan master ruang dibatalkan karena masih ada kelas yang memiliki id_ruang.'
            );
        }

        if (Schema::hasTable('ruang') && DB::table('ruang')->exists()) {
            throw new RuntimeException(
                'Penghapusan master ruang dibatalkan karena tabel ruang masih berisi data.'
            );
        }

        if (Schema::hasTable('ruang')) {
            $referensiLain = DB::selectOne(<<<'SQL'
                SELECT c.conname
                FROM pg_constraint AS c
                WHERE c.contype = 'f'
                  AND c.confrelid = 'public.ruang'::regclass
                  AND c.conrelid <> 'public.kelas'::regclass
                LIMIT 1
                SQL);

            if ($referensiLain !== null) {
                throw new RuntimeException(
                    "Penghapusan master ruang dibatalkan karena masih direferensikan oleh constraint {$referensiLain->conname}."
                );
            }
        }

        if (Schema::hasColumn('kelas', 'id_ruang')) {
            DB::statement('ALTER TABLE public.kelas DROP COLUMN id_ruang');
        }

        if (Schema::hasTable('ruang')) {
            DB::statement('DROP TABLE public.ruang');
        }

        if (! Schema::hasColumn('kelas', 'kapasitas')) {
            Schema::table('kelas', function (Blueprint $table): void {
                $table->integer('kapasitas')->nullable();
            });
        }

        $kapasitasDiLuarBatas = DB::table('kelas')
            ->whereNotNull('kapasitas')
            ->where(function ($query): void {
                $query->where('kapasitas', '<', 1)->orWhere('kapasitas', '>', 100);
            })
            ->exists();

        if ($kapasitasDiLuarBatas) {
            throw new RuntimeException(
                'Terdapat kapasitas kelas di luar rentang 1–100; koreksi datanya sebelum migrasi.'
            );
        }

        DB::statement('ALTER TABLE public.kelas ALTER COLUMN kapasitas SET DEFAULT 36');
        DB::statement('ALTER TABLE public.kelas DROP CONSTRAINT IF EXISTS kelas_kapasitas_rentang_ck');
        DB::statement(<<<'SQL'
            ALTER TABLE public.kelas
                ADD CONSTRAINT kelas_kapasitas_rentang_ck
                CHECK (kapasitas IS NULL OR kapasitas BETWEEN 1 AND 100)
            SQL);

        if (! Schema::hasColumn('kelas', 'kondisi_ruang')) {
            Schema::table('kelas', function (Blueprint $table): void {
                $table->string('kondisi_ruang', 30)->default('baik');
            });
        }

        if (! Schema::hasColumn('kelas', 'keterangan_kondisi')) {
            Schema::table('kelas', function (Blueprint $table): void {
                $table->text('keterangan_kondisi')->nullable();
            });
        }

        DB::statement('ALTER TABLE public.kelas ALTER COLUMN kondisi_ruang SET DEFAULT \'baik\'');
        DB::statement('ALTER TABLE public.kelas DROP CONSTRAINT IF EXISTS kelas_kondisi_ruang_ck');
        DB::statement(<<<'SQL'
            ALTER TABLE public.kelas
                ADD CONSTRAINT kelas_kondisi_ruang_ck
                CHECK (kondisi_ruang IN (
                    'baik',
                    'kerusakan',
                    'penambahan_fasilitas',
                    'perbaikan',
                    'kebersihan'
                ))
            SQL);

        DB::statement(<<<'SQL'
            GRANT SELECT, UPDATE (kapasitas, kondisi_ruang, keterangan_kondisi)
            ON TABLE public.kelas TO role_pks_sarpras
            SQL);
        DB::statement(<<<'SQL'
            GRANT SELECT (id_tahun_ajaran, nama_tahun_ajaran, is_aktif, tanggal_mulai, tanggal_selesai)
            ON TABLE public.tahun_ajaran TO role_pks_sarpras
            SQL);
        DB::table('hak_akses')
            ->where('kode', 'ruang.kelola')
            ->update(['nama' => 'Mengelola fasilitas ruang per kelas']);
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Migrasi penghapusan master ruang tidak dapat dibalik otomatis; pulihkan database dari backup sebelum migrasi.'
        );
    }
};
