\set ON_ERROR_STOP on

\if :session_a
BEGIN;
SELECT pg_advisory_xact_lock(2147483000);
SELECT pg_sleep(2);
SELECT pg_advisory_xact_lock(2147483001);
COMMIT;
\else
BEGIN;
SELECT pg_advisory_xact_lock(2147483001);
SELECT pg_sleep(2);
SELECT pg_advisory_xact_lock(2147483000);
COMMIT;
\endif
