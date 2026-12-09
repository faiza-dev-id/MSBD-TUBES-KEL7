\set ON_ERROR_STOP on

-- Jalankan sebagai administrator hanya pada database scratch msbd_scratch_*.
-- Semua akun dan data yang dirujuk adalah fixture demo fiktif.
DO $guard$
BEGIN
    IF current_database() NOT LIKE 'msbd_scratch\_%' ESCAPE '\' THEN
        RAISE EXCEPTION 'Demo DML hanya boleh dijalankan pada database msbd_scratch_*';
    END IF;
END;
$guard$;

SELECT id_pengguna AS guru_pengguna_id FROM public.pengguna WHERE username = 'demo_guru_mapel' \gset
SELECT id_pengguna AS wali_pengguna_id FROM public.pengguna WHERE username = 'demo_wali_kelas' \gset
SELECT id_pengguna AS tu_pengguna_id FROM public.pengguna WHERE username = 'demo_tu' \gset
SELECT id_pengguna AS siswa_pengguna_id FROM public.pengguna WHERE username = 'demo_siswa_rapor' \gset
SELECT count(id_rapor) AS total_rapor FROM public.rapor \gset

BEGIN;

-- Tata usaha membuat notifikasi uji untuk guru dan siswa.
SET LOCAL ROLE role_tu;
SELECT set_config('app.user_id', :'tu_pengguna_id', true);
SELECT set_config('app.username', 'demo-dml-tu-fiktif', true);
SELECT set_config('app.role', 'tu', true);
INSERT INTO public.notifikasi (id_pengguna, judul, pesan, dibaca, dibuat_pada)
VALUES (:'guru_pengguna_id', 'Uji DML guru scratch', 'Data fiktif untuk demonstrasi hak akses.', false, CURRENT_TIMESTAMP)
RETURNING id_notifikasi \gset guru_
INSERT INTO public.notifikasi (id_pengguna, judul, pesan, dibaca, dibuat_pada)
VALUES (:'siswa_pengguna_id', 'Uji DML siswa scratch', 'Data fiktif untuk demonstrasi hak akses.', false, CURRENT_TIMESTAMP)
RETURNING id_notifikasi \gset siswa_
RESET ROLE;

-- Guru mapel: SELECT dan UPDATE kolom dibaca milik sendiri; INSERT/DELETE ditolak.
SET LOCAL ROLE role_guru_mapel;
SELECT set_config('app.user_id', :'guru_pengguna_id', true);
SELECT set_config('app.username', 'demo-dml-guru-fiktif', true);
SELECT set_config('app.role', 'guru_mapel', true);
SELECT id_notifikasi, judul, dibaca
FROM public.notifikasi
WHERE id_notifikasi = :'guru_id_notifikasi';
UPDATE public.notifikasi
SET dibaca = true
WHERE id_notifikasi = :'guru_id_notifikasi';
DO $denied$
DECLARE
    v_denied boolean := false;
BEGIN
    BEGIN
        INSERT INTO public.notifikasi (id_pengguna, judul, pesan, dibaca, dibuat_pada)
        VALUES (current_setting('app.user_id')::bigint, 'Uji ditolak', 'Fiktif.', false, CURRENT_TIMESTAMP);
    EXCEPTION WHEN insufficient_privilege THEN
        v_denied := true;
    END;
    IF NOT v_denied THEN RAISE EXCEPTION 'INSERT guru seharusnya ditolak'; END IF;
    RAISE NOTICE 'DITOLAK: INSERT role_guru_mapel';
    v_denied := false;
    BEGIN
        DELETE FROM public.notifikasi WHERE false;
    EXCEPTION WHEN insufficient_privilege THEN
        v_denied := true;
    END;
    IF NOT v_denied THEN RAISE EXCEPTION 'DELETE guru seharusnya ditolak'; END IF;
    RAISE NOTICE 'DITOLAK: DELETE role_guru_mapel';
END;
$denied$;
RESET ROLE;

-- Wali kelas: INSERT/SELECT/UPDATE notifikasi; DELETE ditolak.
SET LOCAL ROLE role_wali_kelas;
SELECT set_config('app.user_id', :'wali_pengguna_id', true);
SELECT set_config('app.username', 'demo-dml-wali-fiktif', true);
SELECT set_config('app.role', 'wali_kelas', true);
INSERT INTO public.notifikasi (id_pengguna, judul, pesan, dibaca, dibuat_pada)
VALUES (:'wali_pengguna_id', 'Uji DML wali scratch', 'Data fiktif untuk demonstrasi hak akses.', false, CURRENT_TIMESTAMP)
RETURNING id_notifikasi \gset wali_
SELECT id_notifikasi, judul, dibaca
FROM public.notifikasi
WHERE id_notifikasi = :'wali_id_notifikasi';
UPDATE public.notifikasi SET dibaca = true WHERE id_notifikasi = :'wali_id_notifikasi';
DO $denied$
DECLARE v_denied boolean := false;
BEGIN
    BEGIN
        DELETE FROM public.notifikasi WHERE false;
    EXCEPTION WHEN insufficient_privilege THEN v_denied := true;
    END;
    IF NOT v_denied THEN RAISE EXCEPTION 'DELETE wali seharusnya ditolak'; END IF;
    RAISE NOTICE 'DITOLAK: DELETE role_wali_kelas';
END;
$denied$;
RESET ROLE;

-- Tata usaha: INSERT/SELECT/UPDATE notifikasi; DELETE ditolak.
SET LOCAL ROLE role_tu;
SELECT set_config('app.user_id', :'tu_pengguna_id', true);
SELECT set_config('app.username', 'demo-dml-tu-fiktif', true);
SELECT set_config('app.role', 'tu', true);
INSERT INTO public.notifikasi (id_pengguna, judul, pesan, dibaca, dibuat_pada)
VALUES (:'tu_pengguna_id', 'Uji DML TU scratch', 'Data fiktif untuk demonstrasi hak akses.', false, CURRENT_TIMESTAMP)
RETURNING id_notifikasi \gset tu_
SELECT id_notifikasi, judul, dibaca
FROM public.notifikasi
WHERE id_notifikasi = :'tu_id_notifikasi';
UPDATE public.notifikasi SET dibaca = true WHERE id_notifikasi = :'tu_id_notifikasi';
DO $denied$
DECLARE v_denied boolean := false;
BEGIN
    BEGIN
        DELETE FROM public.notifikasi WHERE false;
    EXCEPTION WHEN insufficient_privilege THEN v_denied := true;
    END;
    IF NOT v_denied THEN RAISE EXCEPTION 'DELETE TU seharusnya ditolak'; END IF;
    RAISE NOTICE 'DITOLAK: DELETE role_tu';
END;
$denied$;
RESET ROLE;

-- Siswa: UPDATE notifikasi miliknya, lalu bukti RLS rapor hanya memperlihatkan
-- baris yang tersedia pada konteks akun siswa ini; INSERT/DELETE ditolak.
SET LOCAL ROLE role_siswa;
SELECT set_config('app.user_id', :'siswa_pengguna_id', true);
SELECT set_config('app.username', 'demo-dml-siswa-fiktif', true);
SELECT set_config('app.role', 'siswa', true);
UPDATE public.notifikasi SET dibaca = true WHERE id_notifikasi = :'siswa_id_notifikasi';
SELECT id_notifikasi, judul, dibaca
FROM public.notifikasi
WHERE id_notifikasi = :'siswa_id_notifikasi';
SELECT count(id_rapor) AS rapor_terlihat FROM public.rapor \gset
SELECT :'total_rapor'::bigint AS total_rapor,
       :'rapor_terlihat'::bigint AS rapor_terlihat,
       (:'rapor_terlihat'::bigint <= :'total_rapor'::bigint) AS rls_tidak_memperluas_baris;
DO $denied$
DECLARE v_denied boolean := false;
BEGIN
    BEGIN
        INSERT INTO public.notifikasi (id_pengguna, judul, pesan, dibaca, dibuat_pada)
        VALUES (current_setting('app.user_id')::bigint, 'Uji ditolak', 'Fiktif.', false, CURRENT_TIMESTAMP);
    EXCEPTION WHEN insufficient_privilege THEN v_denied := true;
    END;
    IF NOT v_denied THEN RAISE EXCEPTION 'INSERT siswa seharusnya ditolak'; END IF;
    RAISE NOTICE 'DITOLAK: INSERT role_siswa';
    v_denied := false;
    BEGIN
        DELETE FROM public.notifikasi WHERE false;
    EXCEPTION WHEN insufficient_privilege THEN v_denied := true;
    END;
    IF NOT v_denied THEN RAISE EXCEPTION 'DELETE siswa seharusnya ditolak'; END IF;
    RAISE NOTICE 'DITOLAK: DELETE role_siswa';
END;
$denied$;
RESET ROLE;

ROLLBACK;
