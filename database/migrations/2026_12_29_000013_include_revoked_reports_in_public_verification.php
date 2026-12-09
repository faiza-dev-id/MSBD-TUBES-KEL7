<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $owner = DB::connection('pgsql_owner');
        $identity = $owner->selectOne('SELECT current_database() AS database_name, current_user AS role_name');
        $defaultDatabase = DB::connection()->selectOne('SELECT current_database() AS database_name')->database_name;
        if ($identity->database_name !== $defaultDatabase || $identity->role_name !== 'app_owner') {
            throw new RuntimeException('Koneksi migrasi harus memakai app_owner pada database yang sama.');
        }

        $owner->unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION public.fn_verifikasi_dokumen(p_kode varchar)
RETURNS TABLE(jenis_dokumen varchar, status varchar)
LANGUAGE sql
STABLE
SECURITY DEFINER
SET search_path = pg_catalog, public
AS $function$
    SELECT 'rapor'::varchar, public.fn_verifikasi_rapor(p_kode)
    WHERE EXISTS (
        SELECT 1
        FROM public.rapor
        WHERE kode_verifikasi = p_kode
    )
    OR EXISTS (
        SELECT 1
        FROM public.tanda_tangan_dokumen
        WHERE jenis_dokumen = 'rapor'
          AND kode_verifikasi_snapshot = p_kode
          AND status = 'dibatalkan'
    )
    UNION ALL
    SELECT 'kartu_pelajar'::varchar, public.fn_verifikasi_kartu(p_kode)
    WHERE EXISTS (
        SELECT 1
        FROM public.kartu_pelajar
        WHERE kode_verifikasi = p_kode
    )
    LIMIT 1
$function$;
SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $owner = DB::connection('pgsql_owner');
        $identity = $owner->selectOne('SELECT current_database() AS database_name, current_user AS role_name');
        $defaultDatabase = DB::connection()->selectOne('SELECT current_database() AS database_name')->database_name;
        if ($identity->database_name !== $defaultDatabase || $identity->role_name !== 'app_owner') {
            throw new RuntimeException('Koneksi migrasi harus memakai app_owner pada database yang sama.');
        }

        $owner->unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION public.fn_verifikasi_dokumen(p_kode varchar)
RETURNS TABLE(jenis_dokumen varchar, status varchar)
LANGUAGE sql
STABLE
SECURITY DEFINER
SET search_path = pg_catalog, public
AS $function$
    SELECT 'rapor'::varchar, public.fn_verifikasi_rapor(p_kode)
    WHERE EXISTS (SELECT 1 FROM public.rapor WHERE kode_verifikasi = p_kode)
    UNION ALL
    SELECT 'kartu_pelajar'::varchar, public.fn_verifikasi_kartu(p_kode)
    WHERE EXISTS (SELECT 1 FROM public.kartu_pelajar WHERE kode_verifikasi = p_kode)
    LIMIT 1
$function$;
SQL);
    }
};
