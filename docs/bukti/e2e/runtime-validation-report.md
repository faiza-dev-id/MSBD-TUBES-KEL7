# Runtime Validation Report — R1 Admin

**Generated**: 2026-12-08
**Target**: `MSBD-TUBES-KEL7`, role Admin
**Scope**: E2E R1 only; this is not a completion report for the full E2E plan.

## Summary

| Step | Status | Exit Code | Details |
|---|---|---:|---|
| Startup | PASS | N/A | PHP server started against the scratch database and cloned storage; `/masuk` returned 200 in about 8 seconds. |
| Integration tests | PASS | 0 | Six targeted suites: 32 passed, 0 failed, 0 skipped; 3,013 assertions. |
| Browser E2E | FAIL | 1 | Invalid login rejected; 17/17 demo logins and 11 Admin pages passed. Admin password-reset POST returned 404 and account-delete request returned 500. |

**Overall**: FAIL. R1 is blocked by the two observed Admin-flow failures and has additional untested checklist items.

## Environment

- Docker: unavailable; Docker CLI was not available.
- Node.js: `v25.6.1`.
- Playwright: `1.65.2`; installed headless Chromium successfully executed browser checks.
- Database tier: real local PostgreSQL 18.6, isolated to `msbd_scratch_e2e_rerun_20261208_1510`.
- Browser tier: Playwright against the running application.
- Application storage: isolated clone. The source storage was not modified.

## Test evidence

The six successful targeted suites are listed in [`admin.md`](./admin.md). Browser evidence:

- Invalid credentials were rejected; all 17 demo accounts reached their expected dashboards (exit 0).
- Eleven Admin pages returned HTTP 200 and contained expected key text (exit 0).
- Creating and reading back an `uji_` account succeeded. Deactivation succeeded and was read back as `is_aktif=false`.
- Reset-sandi request returned HTTP 404 at `/tu/reset-sandi/166`; the targeted browser probe exited 1.
- Account deletion returned HTTP 500. Application log recorded SQLSTATE `42501` when the application role tried to read `mutasi_siswa`; the targeted cleanup browser probe exited 1.
- The test account remains inactive in the scratch database. Attempts to remove it directly were rolled back after privilege errors; no permissions were changed.

The first Admin feature-suite run used the default storage path and returned HTTP 503 due to a maintenance marker. The suite was rerun with cloned storage and passed 9/9.

## Issues found

| # | Severity | Description | Escalated to |
|---|---|---|---|
| 1 | High | Admin reset form submits to the TU route and receives 404. | Application owner |
| 2 | High | Admin account deletion raises 500 because the application role cannot read `mutasi_siswa`. | Application/database owner |

## Legacy tests

Existing Laravel feature/integration tests were reused without changing their expectations. A Playwright script for Admin browser checks is recorded at `admin-browser-smoke.cjs`.

## Verdict

```yaml
environment:
  docker: UNAVAILABLE — Docker CLI unavailable
  node: AVAILABLE — v25.6.1
  playwright: AVAILABLE — 1.65.2; browser checks executed
  infra-tier: PRIMARY — local PostgreSQL scratch
  browser-tier: PRIMARY — Playwright
startup: PASS — PHP server; GET /masuk HTTP 200
integration: PASS — exit_code: 0, passed: 32, failed: 0, skipped: 0
e2e: FAIL — exit_code: 1 for reset and delete probes; other listed flows passed
overall: FAIL — two Admin failures remain and the R1 checklist is incomplete
```

## R2 — Kepala Sekolah

| Step | Status | Exit Code | Details |
|---|---|---:|---|
| Startup | PASS | N/A | Scratch clone app; `/masuk` returned 200. |
| Integration tests | PASS | 0 | `RaporLifecycleWorkflowTest`: 8 passed, 47 assertions, 0 failed, 0 skipped on SQLite `:memory:`. |
| Browser E2E | FAIL | 1 | Primary clone run exited 0; supplemental `msbd_scratch_e2e` run exited 1 when active-signature preview timed out while using storage prepared for the rerun clone. |

**Overall**: FAIL. The primary clone run passed, but a supplemental run against `msbd_scratch_e2e` exited 1 after the active-signature preview timed out. That attempt used storage prepared for the rerun clone, so it is recorded as a mispaired test environment, not as a confirmed application defect. Approval, savepoint failure isolation on the R2 clone, mutasi decisions, persisted signature upload/PDF appearance, and Legger filters remain unverified. Prior savepoint evidence exists in `docs/bukti/tcl_aplikasi.txt` for `msbd_scratch_e2e`, not the R2 clone.

R2 browser evidence and the exact command output are recorded in [`kepsek.md`](./kepsek.md); the runnable check is [`kepsek-browser-smoke.cjs`](./kepsek-browser-smoke.cjs).
