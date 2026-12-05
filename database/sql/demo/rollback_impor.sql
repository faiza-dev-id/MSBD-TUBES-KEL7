\set ON_ERROR_STOP on

BEGIN;
SET LOCAL ROLE role_admin;
SELECT set_config('app.user_id', :'admin_pengguna_id', true);
SELECT set_config('app.username', 'p9-rollback-impor', true);
SELECT set_config('app.role', 'admin', true);
CALL public.sp_terapkan_impor(:id_batch);
SELECT status, diterapkan_pada
FROM public.impor_batch
WHERE id_impor_batch = :id_batch;
ROLLBACK;
