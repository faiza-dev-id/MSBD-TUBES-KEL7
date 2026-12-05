<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('GRANT SELECT, INSERT, DELETE ON TABLE public.pengguna_role TO app_owner');
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('REVOKE INSERT, DELETE ON TABLE public.pengguna_role FROM app_owner');
        }
    }
};
