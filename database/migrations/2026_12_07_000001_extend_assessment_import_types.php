<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Prosedur impor penilaian hanya dapat dibuat pada PostgreSQL.');
        }

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE PROCEDURE public.sp_terapkan_impor(
                p_id_impor_batch bigint,
                p_batalkan_bila_gagal boolean DEFAULT false
            )
            LANGUAGE plpgsql
            SECURITY DEFINER
            SET search_path = pg_catalog, public
            AS $procedure$
            DECLARE
                v_batch public.impor_batch%ROWTYPE;
                v_row record;
                v_user bigint := public.app_user_id();
                v_role text := public.app_role_aktif();
                v_jumlah_valid integer := 0;
                v_id_siswa bigint;
            BEGIN
                IF v_user IS NULL OR v_role IS NULL OR v_role NOT IN (
                    'admin', 'guru_mapel', 'wali_kelas', 'pks_kesiswaan'
                ) THEN
                    RAISE EXCEPTION 'Role aktif tidak diizinkan menerapkan impor';
                END IF;

                SELECT * INTO v_batch
                FROM public.impor_batch
                WHERE id_impor_batch = p_id_impor_batch
                FOR UPDATE;

                IF NOT FOUND
                   OR v_batch.id_pengunggah <> v_user
                   OR v_batch.role_saat_unggah <> v_role
                   OR v_batch.status <> 'pratinjau' THEN
                    RAISE EXCEPTION 'Batch impor tidak ditemukan, bukan milik pengguna, atau sudah diproses';
                END IF;

                IF (v_role = 'guru_mapel' AND v_batch.jenis <> 'nilai_mapel')
                   OR (v_role = 'wali_kelas' AND v_batch.jenis NOT IN (
                       'nilai_ekskul', 'kepribadian'
                   ))
                   OR (v_role = 'pks_kesiswaan' AND v_batch.jenis <> 'nilai_ekskul')
                   OR (v_role = 'admin' AND v_batch.jenis NOT IN ('data_guru', 'data_siswa')) THEN
                    RAISE EXCEPTION 'Jenis impor tidak diizinkan untuk role aktif';
                END IF;

                IF p_batalkan_bila_gagal AND v_batch.baris_gagal > 0 THEN
                    RAISE EXCEPTION 'Batch memiliki baris gagal dan opsi batalkan semua dipilih';
                END IF;

                SELECT COUNT(*)::integer INTO v_jumlah_valid
                FROM public.impor_baris
                WHERE id_impor_batch = p_id_impor_batch
                  AND status = 'valid';

                IF v_jumlah_valid = 0 THEN
                    RAISE EXCEPTION 'Batch tidak memiliki baris valid untuk diterapkan';
                END IF;

                FOR v_row IN
                    SELECT data
                    FROM public.impor_baris
                    WHERE id_impor_batch = p_id_impor_batch
                      AND status = 'valid'
                    ORDER BY nomor_baris
                LOOP
                    IF v_batch.jenis = 'nilai_mapel' THEN
                        INSERT INTO public.penilaian_mapel (
                            id_keanggotaan, id_penugasan_mengajar, id_periode_penilaian,
                            nilai_pengetahuan, nilai_tugas, nilai_praktikum, id_penginput
                        )
                        VALUES (
                            (v_row.data->>'id_keanggotaan')::bigint,
                            (v_batch.konteks->>'id_penugasan_mengajar')::bigint,
                            (v_batch.konteks->>'id_periode_penilaian')::bigint,
                            NULLIF(v_row.data->>'nilai_pengetahuan', '')::numeric,
                            NULLIF(v_row.data->>'nilai_tugas', '')::numeric,
                            NULLIF(v_row.data->>'nilai_praktikum', '')::numeric,
                            v_user
                        )
                        ON CONFLICT (id_keanggotaan, id_penugasan_mengajar, id_periode_penilaian)
                        DO UPDATE SET
                            nilai_pengetahuan = EXCLUDED.nilai_pengetahuan,
                            nilai_tugas = EXCLUDED.nilai_tugas,
                            nilai_praktikum = EXCLUDED.nilai_praktikum,
                            id_penginput = EXCLUDED.id_penginput,
                            diperbarui_pada = CURRENT_TIMESTAMP;
                    ELSIF v_batch.jenis = 'nilai_ekskul' THEN
                        INSERT INTO public.nilai_ekskul (
                            id_siswa, id_ekskul, id_semester, nilai, keterangan, id_penginput, id_impor_batch
                        )
                        VALUES (
                            (v_row.data->>'id_siswa')::bigint,
                            (v_row.data->>'id_ekskul')::bigint,
                            (v_batch.konteks->>'id_semester')::bigint,
                            v_row.data->>'nilai',
                            NULLIF(v_row.data->>'keterangan', ''),
                            v_user,
                            p_id_impor_batch
                        )
                        ON CONFLICT (id_siswa, id_ekskul, id_semester)
                        DO UPDATE SET
                            nilai = EXCLUDED.nilai,
                            keterangan = EXCLUDED.keterangan,
                            id_penginput = EXCLUDED.id_penginput,
                            id_impor_batch = EXCLUDED.id_impor_batch;
                    ELSIF v_batch.jenis = 'kepribadian' THEN
                        INSERT INTO public.penilaian_kepribadian (
                            id_keanggotaan, id_periode_penilaian, perilaku, kerajinan,
                            kerapian, kebersihan, id_penginput
                        )
                        VALUES (
                            (v_row.data->>'id_keanggotaan')::bigint,
                            (v_batch.konteks->>'id_periode_penilaian')::bigint,
                            v_row.data->>'perilaku',
                            v_row.data->>'kerajinan',
                            v_row.data->>'kerapian',
                            v_row.data->>'kebersihan',
                            v_user
                        )
                        ON CONFLICT (id_keanggotaan, id_periode_penilaian)
                        DO UPDATE SET
                            perilaku = EXCLUDED.perilaku,
                            kerajinan = EXCLUDED.kerajinan,
                            kerapian = EXCLUDED.kerapian,
                            kebersihan = EXCLUDED.kebersihan,
                            id_penginput = EXCLUDED.id_penginput;
                    ELSIF v_batch.jenis = 'data_guru' THEN
                        INSERT INTO public.guru AS guru_current (
                            nip, nama_guru, email, no_telepon, id_rumpun
                        )
                        VALUES (
                            v_row.data->>'nip',
                            v_row.data->>'nama_guru',
                            NULLIF(v_row.data->>'email', ''),
                            NULLIF(v_row.data->>'no_telepon', ''),
                            (v_row.data->>'id_rumpun')::bigint
                        )
                        ON CONFLICT (nip)
                        DO UPDATE SET
                            nama_guru = EXCLUDED.nama_guru,
                            email = COALESCE(EXCLUDED.email, guru_current.email),
                            no_telepon = COALESCE(EXCLUDED.no_telepon, guru_current.no_telepon),
                            id_rumpun = EXCLUDED.id_rumpun;
                    ELSIF v_batch.jenis = 'data_siswa' THEN
                        v_id_siswa := NULLIF(v_row.data->>'id_siswa', '')::bigint;

                        IF v_id_siswa IS NULL THEN
                            INSERT INTO public.siswa (
                                nis, nisn, nik, nama_lengkap, jenis_kelamin, tempat_lahir,
                                tanggal_lahir, email, no_telepon, tanggal_masuk,
                                id_agama, id_status_siswa, dibuat_pada, diubah_pada
                            )
                            VALUES (
                                NULLIF(v_row.data->>'nis', ''),
                                NULLIF(v_row.data->>'nisn', ''),
                                NULLIF(v_row.data->>'nik', ''),
                                v_row.data->>'nama_lengkap',
                                NULLIF(v_row.data->>'jenis_kelamin', ''),
                                NULLIF(v_row.data->>'tempat_lahir', ''),
                                NULLIF(v_row.data->>'tanggal_lahir', '')::date,
                                NULLIF(v_row.data->>'email', ''),
                                NULLIF(v_row.data->>'no_telepon', ''),
                                NULLIF(v_row.data->>'tanggal_masuk', '')::date,
                                NULLIF(v_row.data->>'id_agama', '')::bigint,
                                NULLIF(v_row.data->>'id_status_siswa', '')::bigint,
                                CURRENT_TIMESTAMP,
                                CURRENT_TIMESTAMP
                            );
                        ELSE
                            UPDATE public.siswa
                            SET nis = COALESCE(NULLIF(v_row.data->>'nis', ''), nis),
                                nisn = COALESCE(NULLIF(v_row.data->>'nisn', ''), nisn),
                                nik = COALESCE(NULLIF(v_row.data->>'nik', ''), nik),
                                nama_lengkap = v_row.data->>'nama_lengkap',
                                jenis_kelamin = COALESCE(NULLIF(v_row.data->>'jenis_kelamin', ''), jenis_kelamin),
                                tempat_lahir = COALESCE(NULLIF(v_row.data->>'tempat_lahir', ''), tempat_lahir),
                                tanggal_lahir = COALESCE(NULLIF(v_row.data->>'tanggal_lahir', '')::date, tanggal_lahir),
                                email = COALESCE(NULLIF(v_row.data->>'email', ''), email),
                                no_telepon = COALESCE(NULLIF(v_row.data->>'no_telepon', ''), no_telepon),
                                tanggal_masuk = COALESCE(NULLIF(v_row.data->>'tanggal_masuk', '')::date, tanggal_masuk),
                                id_agama = COALESCE(NULLIF(v_row.data->>'id_agama', '')::bigint, id_agama),
                                id_status_siswa = COALESCE(NULLIF(v_row.data->>'id_status_siswa', '')::bigint, id_status_siswa),
                                diubah_pada = CURRENT_TIMESTAMP
                            WHERE id_siswa = v_id_siswa;

                            IF NOT FOUND THEN
                                RAISE EXCEPTION 'Data siswa yang di-preview sudah tidak tersedia';
                            END IF;
                        END IF;
                    END IF;
                END LOOP;

                UPDATE public.impor_batch
                SET status = 'diterapkan',
                    diterapkan_pada = CURRENT_TIMESTAMP
                WHERE id_impor_batch = p_id_impor_batch;
            END
            $procedure$;

            REVOKE ALL ON PROCEDURE public.sp_terapkan_impor(bigint, boolean) FROM PUBLIC;
            GRANT EXECUTE ON PROCEDURE public.sp_terapkan_impor(bigint, boolean)
                TO role_admin, role_guru_mapel, role_wali_kelas, role_pks_kesiswaan;
            ALTER PROCEDURE public.sp_terapkan_impor(bigint, boolean) OWNER TO app_owner;
            SQL);
    }

    public function down(): void
    {
        throw new RuntimeException('Migration perluasan impor bersifat forward-only untuk menjaga data penilaian.');
    }
};
