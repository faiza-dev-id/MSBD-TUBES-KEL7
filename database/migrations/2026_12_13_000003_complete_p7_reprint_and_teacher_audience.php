<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Penyempurnaan P7 hanya dapat dipasang pada PostgreSQL.');
        }

        DB::unprepared(<<<'SQL'
            ALTER TABLE public.kartu_cetak_ulang
                ADD COLUMN IF NOT EXISTS kondisi varchar(20) NOT NULL DEFAULT 'rusak'
                    CHECK (kondisi IN ('hilang', 'rusak', 'perubahan_data'));

            CREATE OR REPLACE FUNCTION public.fn_pengumuman_terlihat(p_id_pengumuman bigint)
            RETURNS boolean
            LANGUAGE sql
            STABLE
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $function$
                SELECT EXISTS (
                    SELECT 1
                    FROM public.pengumuman AS p
                    WHERE p.id_pengumuman = p_id_pengumuman
                      AND p.status = 'tayang'
                      AND p.mulai_tayang <= CURRENT_TIMESTAMP
                      AND (p.akhir_tayang IS NULL OR p.akhir_tayang > CURRENT_TIMESTAMP)
                      AND (
                          p.target_semua
                          OR EXISTS (
                              SELECT 1
                              FROM public.pengumuman_sasaran_role AS sr
                              JOIN public.role AS r ON r.id_role = sr.id_role
                              WHERE sr.id_pengumuman = p.id_pengumuman
                                AND r.nama_role = public.app_role_aktif()
                          )
                          OR EXISTS (
                              SELECT 1
                              FROM public.pengumuman_sasaran_kelas AS sk
                              JOIN public.keanggotaan_kelas AS kk
                                ON kk.id_kelas = sk.id_kelas AND kk.status = 'aktif'
                              JOIN public.semester AS sm
                                ON sm.id_semester = kk.id_semester AND sm.is_aktif
                              JOIN public.siswa AS s
                                ON s.id_siswa = kk.id_siswa
                               AND s.id_pengguna = public.app_user_id()
                              WHERE sk.id_pengumuman = p.id_pengumuman
                          )
                          OR EXISTS (
                              SELECT 1
                              FROM public.pengumuman_sasaran_kelas AS sk
                              JOIN public.penugasan_wali_kelas AS pw
                                ON pw.id_kelas = sk.id_kelas
                              JOIN public.guru AS g
                                ON g.id_guru = pw.id_guru
                               AND g.id_pengguna = public.app_user_id()
                               AND g.is_aktif
                              JOIN public.semester AS sm
                                ON sm.id_semester = pw.id_semester
                               AND sm.is_aktif
                              WHERE sk.id_pengumuman = p.id_pengumuman
                          )
                          OR EXISTS (
                              SELECT 1
                              FROM public.pengumuman_sasaran_kelas AS sk
                              JOIN public.penugasan_mengajar AS pm
                                ON pm.id_kelas = sk.id_kelas
                              JOIN public.guru AS g
                                ON g.id_guru = pm.id_guru
                               AND g.id_pengguna = public.app_user_id()
                               AND g.is_aktif
                              JOIN public.semester AS sm
                                ON sm.id_semester = pm.id_semester
                               AND sm.is_aktif
                              WHERE sk.id_pengumuman = p.id_pengumuman
                          )
                      )
                )
            $function$;
            SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE public.kartu_cetak_ulang DROP COLUMN IF EXISTS kondisi');
        }
    }
};
