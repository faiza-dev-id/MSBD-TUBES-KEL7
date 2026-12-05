<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            GRANT INSERT ON TABLE public.verifikasi_pendaftaran TO app_owner;
            GRANT SELECT, UPDATE ON TABLE public.pendaftaran_ppdb TO app_owner;
            GRANT UPDATE ON TABLE public.ref_alasan_pengembalian TO app_owner;
            SQL);
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            REVOKE INSERT ON TABLE public.verifikasi_pendaftaran FROM app_owner;
            REVOKE SELECT, UPDATE ON TABLE public.pendaftaran_ppdb FROM app_owner;
            REVOKE UPDATE ON TABLE public.ref_alasan_pengembalian FROM app_owner;
            SQL);
    }
};
