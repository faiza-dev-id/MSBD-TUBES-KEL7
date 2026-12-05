\set ON_ERROR_STOP on

BEGIN;
SET LOCAL ROLE role_tu;
SELECT set_config('app.user_id', :'tu_pengguna_id', true);
SELECT set_config('app.username', 'p9-concurrency-tu', true);
SELECT set_config('app.role', 'tu', true);
CALL public.sp_terbitkan_kartu(:id_siswa, :tu_pengguna_id);
SELECT pg_sleep(5);
COMMIT;
