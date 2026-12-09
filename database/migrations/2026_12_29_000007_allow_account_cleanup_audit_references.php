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

        $owner = DB::connection('pgsql_owner');
        $maintenance = DB::connection('pgsql_maintenance');
        $ownerIdentity = $owner->selectOne('SELECT current_database() AS database_name, current_user AS role_name');
        $maintenanceDatabase = $maintenance->selectOne('SELECT current_database() AS database_name')->database_name;

        if ($ownerIdentity->database_name !== $maintenanceDatabase || $ownerIdentity->role_name !== 'app_owner') {
            throw new RuntimeException(
                'Koneksi migrasi harus memakai app_owner dan pgsql_maintenance harus menunjuk ke database yang sama.'
            );
        }

        $exists = $owner->selectOne(
            "SELECT to_regprocedure('public.fn_blokir_ubah_log()') IS NOT NULL AS routine_exists"
        )->routine_exists;
        if (! $exists) {
            throw new RuntimeException('Fungsi penjaga append-only log tidak ditemukan.');
        }

        $maintenance->unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION public.fn_blokir_ubah_log() RETURNS trigger
    LANGUAGE plpgsql
    AS $function$
DECLARE
    v_lama jsonb;
    v_baru jsonb;
    v_kolom text;
BEGIN
    IF TG_OP = 'UPDATE' AND TG_TABLE_NAME IN ('log_audit', 'log_login') THEN
        v_lama := to_jsonb(OLD);
        v_baru := to_jsonb(NEW);
        v_kolom := CASE TG_TABLE_NAME
            WHEN 'log_audit' THEN 'id_pengguna_pengubah'
            ELSE 'id_pengguna'
        END;

        IF (v_lama ->> v_kolom) IS DISTINCT FROM (v_baru ->> v_kolom)
           AND (v_baru ->> v_kolom) IS NULL
           AND (v_lama - v_kolom) = (v_baru - v_kolom) THEN
            RETURN NEW;
        END IF;
    END IF;

    RAISE EXCEPTION 'Log audit dan log login bersifat append-only dan tidak dapat diubah';
END;
$function$;
SQL);
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        $owner = DB::connection('pgsql_owner');
        $maintenance = DB::connection('pgsql_maintenance');
        $ownerIdentity = $owner->selectOne('SELECT current_database() AS database_name, current_user AS role_name');
        $maintenanceDatabase = $maintenance->selectOne('SELECT current_database() AS database_name')->database_name;

        if ($ownerIdentity->database_name !== $maintenanceDatabase || $ownerIdentity->role_name !== 'app_owner') {
            throw new RuntimeException(
                'Koneksi migrasi harus memakai app_owner dan pgsql_maintenance harus menunjuk ke database yang sama.'
            );
        }

        $maintenance->unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION public.fn_blokir_ubah_log() RETURNS trigger
    LANGUAGE plpgsql
    AS $function$
BEGIN
    RAISE EXCEPTION 'Log audit dan log login bersifat append-only dan tidak dapat diubah';
END;
$function$;
SQL);
    }
};
