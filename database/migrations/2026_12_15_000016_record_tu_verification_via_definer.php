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
            CREATE OR REPLACE FUNCTION public.fn_record_verifikasi_pendaftaran(
                p_id_pendaftaran bigint,
                p_id_alasan bigint,
                p_hasil character varying,
                p_catatan text,
                p_tgl_verifikasi timestamp with time zone
            )
            RETURNS void
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
            DECLARE
                v_id_petugas bigint := public.app_user_id();
            BEGIN
                IF v_id_petugas IS NULL THEN
                    RAISE EXCEPTION 'Konteks petugas tidak tersedia';
                END IF;

                INSERT INTO public.verifikasi_pendaftaran (
                    id_pendaftaran,
                    id_petugas,
                    id_alasan,
                    hasil,
                    catatan,
                    tgl_verifikasi
                )
                VALUES (
                    p_id_pendaftaran,
                    v_id_petugas,
                    p_id_alasan,
                    p_hasil,
                    p_catatan,
                    p_tgl_verifikasi
                );
            END
            $function$;

            ALTER FUNCTION public.fn_record_verifikasi_pendaftaran(
                bigint, bigint, character varying, text, timestamp with time zone
            ) OWNER TO app_owner;

            REVOKE ALL ON FUNCTION public.fn_record_verifikasi_pendaftaran(
                bigint, bigint, character varying, text, timestamp with time zone
            ) FROM PUBLIC, app_login, role_tu;

            GRANT EXECUTE ON FUNCTION public.fn_record_verifikasi_pendaftaran(
                bigint, bigint, character varying, text, timestamp with time zone
            ) TO role_tu;

            REVOKE REFERENCES (id_pendaftaran)
                ON TABLE public.pendaftaran_ppdb FROM role_tu;
            REVOKE REFERENCES
                ON TABLE public.pendaftaran_ppdb FROM role_tu;
            SQL);
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            DROP FUNCTION IF EXISTS public.fn_record_verifikasi_pendaftaran(
                bigint, bigint, character varying, text, timestamp with time zone
            );

            GRANT REFERENCES (id_pendaftaran)
                ON TABLE public.pendaftaran_ppdb TO role_tu;
            GRANT REFERENCES
                ON TABLE public.pendaftaran_ppdb TO role_tu;
            SQL);
    }
};
