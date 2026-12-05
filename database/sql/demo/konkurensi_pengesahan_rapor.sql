\set ON_ERROR_STOP on

BEGIN;
SET LOCAL ROLE role_kepsek;
SELECT set_config('app.user_id', :'kepsek_pengguna_id', true);
SELECT set_config('app.username', 'p9-concurrency-kepsek', true);
SELECT set_config('app.role', 'kepsek', true);
SELECT set_config('app.rapor_hash_' || :'id_rapor', :'hash_rapor', true);
CALL public.sp_sahkan_rapor(:id_kelas, :id_periode, :kepsek_pengguna_id);
SELECT pg_sleep(5);
COMMIT;
