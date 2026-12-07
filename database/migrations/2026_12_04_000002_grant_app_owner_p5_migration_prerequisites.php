<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Prasyarat migration P5 hanya berlaku pada PostgreSQL.');
        }

        DB::unprepared(<<<'SQL'
            GRANT REFERENCES ON TABLE public.keanggotaan_kelas TO app_owner;
            GRANT REFERENCES ON TABLE public.siswa TO app_owner;
            GRANT SELECT ON TABLE public.rapor TO app_owner;
            GRANT EXECUTE ON FUNCTION public.fn_audit_trail() TO app_owner;
            SQL);
    }

    public function down(): void
    {
        throw new RuntimeException('Hak prasyarat migration P5 dipertahankan.');
    }
};
