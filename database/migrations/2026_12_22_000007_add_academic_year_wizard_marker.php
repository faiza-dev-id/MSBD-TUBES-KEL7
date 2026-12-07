<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tahun_ajaran', function (Blueprint $table): void {
            $table->boolean('dibuat_via_wizard')->default(false);
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement(
                'GRANT SELECT (dibuat_via_wizard), UPDATE (dibuat_via_wizard), INSERT (dibuat_via_wizard)'
                .' ON TABLE public.tahun_ajaran TO role_pks_kurikulum'
            );
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement(
                'REVOKE SELECT (dibuat_via_wizard), UPDATE (dibuat_via_wizard), INSERT (dibuat_via_wizard)'
                .' ON TABLE public.tahun_ajaran FROM role_pks_kurikulum'
            );
        }

        Schema::table('tahun_ajaran', function (Blueprint $table): void {
            $table->dropColumn('dibuat_via_wizard');
        });
    }
};
