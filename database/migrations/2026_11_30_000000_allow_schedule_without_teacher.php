<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kebaktian dan Upacara adalah kegiatan non-akademik yang tidak memiliki
     * guru pengajar, sehingga jadwal_pelajaran.id_guru harus boleh NULL.
     */
    public function up(): void
    {
        if (! Schema::hasTable('jadwal_pelajaran')) {
            return;
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE public.jadwal_pelajaran ALTER COLUMN id_guru DROP NOT NULL');

            return;
        }

        Schema::table('jadwal_pelajaran', function (Blueprint $table) {
            $table->unsignedBigInteger('id_guru')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('jadwal_pelajaran')) {
            return;
        }

        if (DB::getDriverName() !== 'pgsql') {
            Schema::table('jadwal_pelajaran', function (Blueprint $table) {
                $table->unsignedBigInteger('id_guru')->nullable(false)->change();
            });

            return;
        }

        $guruId = DB::scalar('SELECT id_guru FROM public.guru WHERE is_aktif = true ORDER BY id_guru LIMIT 1');

        if ($guruId === null) {
            return;
        }

        DB::statement('UPDATE public.jadwal_pelajaran SET id_guru = ? WHERE id_guru IS NULL', [$guruId]);
        DB::statement('ALTER TABLE public.jadwal_pelajaran ALTER COLUMN id_guru SET NOT NULL');
    }
};
