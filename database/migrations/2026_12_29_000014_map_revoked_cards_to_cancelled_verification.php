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
CREATE OR REPLACE FUNCTION public.fn_verifikasi_kartu(p_kode varchar)
RETURNS varchar
LANGUAGE sql
STABLE
SECURITY DEFINER
SET search_path = pg_catalog, public
AS $function$
    SELECT CASE
        WHEN k.status = 'aktif'
             AND (k.berlaku_sampai IS NULL OR k.berlaku_sampai >= CURRENT_DATE)
            THEN 'VALID'
        WHEN k.status = 'aktif' THEN 'KEDALUWARSA'
        WHEN k.status IN ('hilang', 'dicabut') THEN 'DIBATALKAN'
        WHEN k.status IN ('antrean', 'tercetak') THEN 'BELUM AKTIF'
        ELSE 'TIDAK DITEMUKAN'
    END
    FROM public.kartu_pelajar AS k
    WHERE k.kode_verifikasi = p_kode
    UNION ALL
    SELECT 'TIDAK DITEMUKAN'
    WHERE NOT EXISTS (
        SELECT 1 FROM public.kartu_pelajar AS k WHERE k.kode_verifikasi = p_kode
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
CREATE OR REPLACE FUNCTION public.fn_verifikasi_kartu(p_kode varchar)
RETURNS varchar
LANGUAGE sql
STABLE
SECURITY DEFINER
SET search_path = pg_catalog, public
AS $function$
    SELECT CASE
        WHEN k.status = 'aktif'
             AND (k.berlaku_sampai IS NULL OR k.berlaku_sampai >= CURRENT_DATE)
            THEN 'VALID'
        WHEN k.status = 'aktif' THEN 'KEDALUWARSA'
        WHEN k.status IN ('hilang', 'dicabut') THEN 'TIDAK BERLAKU'
        WHEN k.status IN ('antrean', 'tercetak') THEN 'BELUM AKTIF'
        ELSE 'TIDAK DITEMUKAN'
    END
    FROM public.kartu_pelajar AS k
    WHERE k.kode_verifikasi = p_kode
    UNION ALL
    SELECT 'TIDAK DITEMUKAN'
    WHERE NOT EXISTS (
        SELECT 1 FROM public.kartu_pelajar AS k WHERE k.kode_verifikasi = p_kode
    )
    LIMIT 1
$function$;
SQL);
    }
};
