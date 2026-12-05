<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement(
                'GRANT EXECUTE ON FUNCTION public.fn_persen_konfirmasi_periode(bigint) TO role_tu'
            );
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement(
                'REVOKE EXECUTE ON FUNCTION public.fn_persen_konfirmasi_periode(bigint) FROM role_tu'
            );
        }
    }
};
