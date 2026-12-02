# Runtime Validation Report

**Generated**: 2026-12-02T09:20:41+07:00  
**Target**: `C:\Backup DATA (D)\Kuliah Semester 3\MSBD\MSBD-TUBES-KEL7`

## Summary

| Step | Status | Exit Code | Details |
|---|---|---:|---|
| Startup and browser readiness | PASS | n/a | Existing local app responded at `http://127.0.0.1:8000/`; homepage rendered successfully. Startup command/time were not captured. |
| Laravel test suite | PASS | 0 | `composer test`: 234 tests, 1,389 assertions. |
| Live PostgreSQL workflow | PASS | 0 | `PostgresRoleWorkflowTest`: 1 test, 273 assertions; fixtures rolled back. |
| PostgreSQL TU schedule permission check | PASS | 0 | Insert with `id_guru = NULL` succeeded as `role_tu`; transaction rolled back and row count stayed 40. |
| Production frontend build | PASS | 0 | `npm run build`; optional `fontaine` optimization warning only. |
| Browser checks | PASS | 0 | Public routes returned 200; `/beranda` redirected to login. Carousel interaction and footer layout passed with no page errors. |
| Migration status | PASS | 0 | No pending migrations reported. |

## Browser Flows

- Visited `/`, `/ppdb`, `/ppdb/status`, `/masuk`, `/lupa-sandi`, and `/beranda`.
- Confirmed `/beranda` redirects unauthenticated users to `/masuk`.
- Clicked the homepage carousel; no JavaScript page errors occurred.
- Confirmed the footer bottom matches the document bottom, with no trailing content after it.

## Database Safety

- `.env` was not changed.
- Workflow test data was created inside a transaction and rolled back.
- Confirmed the named test student `David Morgan Neuron` has no matching student or class-membership record.
- No migration was run during this validation pass.

## Known Gaps

- `PostgresReportWorkflowTest` was not run directly because its safety precondition requires an empty `komponen_penilaian` table; the live database has configured components. The report save/finalize/lock flow was exercised by `PostgresRoleWorkflowTest`.
- The broad Pint check reports existing formatting findings in `app/Services/ActiveSiakadDataPreparation.php`. The controller and changed test files pass Pint; the large service file was not broadly reformatted to avoid unrelated edits.
- The frontend build emits a non-blocking warning that optional `fontaine` is not installed.

## Overall

**PASS** — the canonical test suite, live PostgreSQL workflow, frontend build, and browser smoke checks passed. The gaps above are limited to the separately guarded report test and pre-existing formatting findings.
