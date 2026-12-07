<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement(
                'GRANT REFERENCES (id_pendaftaran) ON TABLE public.pendaftaran_ppdb TO role_tu'
            );
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement(
                'REVOKE REFERENCES (id_pendaftaran) ON TABLE public.pendaftaran_ppdb FROM role_tu'
            );
        }
    }
};
