# Runtime Validation Report — Current E2E Rollup

**Generated**: 2026-12-09
**Target**: `MSBD-TUBES-KEL7`
**Scope**: Latest canonical scratch test run and accumulated browser evidence; full E2E is not complete.

## Latest summary

| Step | Status | Exit Code | Details |
|---|---|---:|---|
| Startup / readiness | PASS | 0 | Fresh scratch E2E server at `127.0.0.1:8081`; `/up`, `/masuk`, logo, and school background returned HTTP 200. Server stopped and port verified closed. |
| SQLite tests | PASS | 0 | Latest fresh canonical harness: 358/358 tests, 4,097 assertions, 0 skipped. |
| PostgreSQL integration | PASS | 0 | Latest fresh-scratch harness with DCL: 32/32 tests, 1,762 assertions, 0 skipped on `msbd_scratch_e2e_final_20261209_1500`. |
| Production asset build | PASS | 0 | `npm run build`; 324 modules transformed. Vite emitted only the optional `fontaine` warning. |
| Browser sidebar smoke | PASS | 0 | 79/79 sidebar destinations across nine demo roles returned HTTP 200; no failures. |
| Static web route-role GET smoke | PASS with gaps | 0 | On the fresh canonical scratch: 81 GET routes × (guest + nine accounts) = 810 checks, 0 failures, 15 `UNVERIFIED_RESOURCE`; dynamic routes, APIs, and writes remain excluded. |
| PostgreSQL role workflow | PASS | 0 | 1/1 test, 397 assertions; cross-role menus, student update/approval, attendance, TU, academic and principal workflows rolled back after the test. |
| PostgreSQL focused role checks | PASS | 0 | Draft PDF 1/1 (12 assertions), import 1/1 (20), legacy report route 1/1 (6), and cross-student privacy 1/1 (13). |
| PostgreSQL P8 rerun | PASS | 0 | 10/10 tests, 501 assertions on a fresh migrated scratch; includes Guru Mapel grade submission and role data access. |
| Demo grade completion | PASS | 0 | 1/1 test, 9 assertions on a fresh scratch; repeated completion is idempotent and released-period values remain unchanged. |
| PKS Sarpras workflow | PASS (focused) | 0 | 19 PASS checkpoints: capacity plus all five condition choices, validation/write/read-back, dashboard synchronization and restore; announcement target validation, student visibility, unauthorized teacher archive 403, UI archive and hidden-after-archive. All 13 connections and runtime DB pinned to scratch; cloned storage verified. Two archived fictional announcements remain in scratch after cascade cleanup was denied. |
| PKS Sarpras responsive visual | PASS (focused) | 0 | Playwright 2/2 at desktop 1440×900 and mobile 390×844; document width matched viewport, mobile table overflow stayed inside its horizontal scroller, and both screenshots were reviewed. |
| Student report/card smoke | PARTIAL; focused card flow now PASS | 0 | Earlier report pages returned HTTP 200 without an issued card. A later isolated card-flow scratch run verified TU issuance/printing, student two-sided display/download, and a 404 for a second student without a card; full R9 remains incomplete. |
| Student report responsive visual check | PASS (focused) | 0 | Playwright 2/2 at desktop 1440 px and mobile 390 px; document width matched each viewport, and the 780 px grade table used a 316 px mobile scroller with `overflow-x: auto`. Screenshot review covers this page only. |
| Student profile responsive visual check | PASS (focused) | 0 | Playwright 2/2 at desktop 1440 px and mobile 390 px; all tested profile sections remained visible, the document stayed within the viewport, and cards stacked on mobile. |
| Nine-role topbar visual review | PASS (focused) | 0 | Playwright 27/27 across nine role types; 18 desktop/mobile topbar screenshots visually reviewed. Full dashboards were not reviewed. |
| PPDB wizard to review step | PASS (focused) | 0 | Playwright 12/12; fictitious in-memory form/files passed four client-validated steps. Final submission and persistence were deliberately not attempted. |
| PPDB submit retry (historical harness failure) | FAIL (superseded) | 1 | Diagnostic session errors identified missing required radio `jenis_kelamin` in the runner's FormData; this is a harness defect, corrected before the successful rerun below. |
| PPDB submit/persistence rerun | PASS (focused) | 0 | Playwright **17/17**; `POST /ppdb` redirected to `/ppdb/status`, the fictitious pending record was visible and persisted on scratch, then the dedicated database/storage clone was removed. TU processing and student post-acceptance login were not included. |
| Student-role route checks | PASS (focused) | 0 | Playwright 108/108 across six student GET routes and 18 contexts (guest + 17 demo accounts); guest/15 non-students received 404 and both students received 200. This is not the global matrix. |
| Demo login rerun | PASS (focused) | 0 | Invalid credentials rejected; all 17 demo accounts reached their expected dashboards on the fresh canonical scratch `msbd_scratch_e2e_finish_20261209_0621`. |
| PostgreSQL connections and role checks | PASS | 0 | 13/13 application connections targeted the same scratch; 12/12 PostgreSQL role checks passed with no superuser or BYPASSRLS roles. |
| Migration status | PASS | 0 | `migrate` returned `Nothing to migrate`; latest migration rows, including `2026_12_29_000012`, show `Ran`. |
| Admin account workflow | PASS (focused rerun) | 0 | New migration `2026_12_29_000012_grant_admin_staff_phone_privileges`; Playwright create/read-back, populated edit form, phone update/read-back, and delete/read-back passed 3/3. PostgreSQL privilege regression passed 1/1 test (399 assertions). |
| Admin search and staff filters | PASS (focused) | 0 | Playwright 12/12 checks on canonical fresh scratch; username/role/name/job/NIP filters, reset, quoted input, and zero page errors. Evidence: `admin-search-staff-browser-smoke-20261209-rerun.txt`. |
| Admin reset-password workflow | PASS (focused) | 0 | Playwright 6/6 checks on canonical fresh scratch; create synthetic TU account, reset, login to `/tu` using one-time password, UI delete/read-back. `no-store` verified; secret not recorded; account count returned to zero. Evidence: `admin-reset-password-browser-smoke-20261209.txt`. |
| PKS Kesiswaan achievement CRUD | PASS (focused rerun) | 0 | On an isolated fresh scratch, Playwright created an achievement, read it back, updated/read it back, and deleted it. The fixture count returned to zero; toast payload and visible toast were asserted. |
| PPDB valid browser submission + TU/student flow | PASS (focused flow) | N/A | Scratch-only target configured for this test; fictitious form submitted with four synthetic PDFs. TU verified and accepted it; read-back showed `diterima`, active student account, 4/4 documents linked, and active class membership. TU reset the temporary password; student login reached `/siswa`. Password was not recorded; test data remains in the scratch clone. |
| Full browser E2E | PARTIAL | N/A | Forms, APIs, negative permissions, uploads/downloads, and all cross-role workflows have not been exhausted. |

**Overall**: PARTIAL — automated suites pass on a clean scratch database, but full browser E2E remains incomplete.

## Fresh canonical rerun — 2026-12-09 06:21

The official `scripts/run-all-tests.ps1` harness was run against a previously unused `msbd_scratch_*` database and an isolated matching storage clone. It applied the schema checkpoint, migrations, seeds, and DCL before testing. Exit code **0**: SQLite **356/356, 4,080 assertions, 0 skipped**; PostgreSQL integration **32/32, 1,698 assertions, 0 skipped**. Follow-up checks also exited 0: all **13/13** connections were pinned to this scratch, `db:cek-role` passed **12/12**, and migration status showed no pending migration. Exact outputs: [`postgres-scratch-full-suite-official-20261209_0621.txt`](./postgres-scratch-full-suite-official-20261209_0621.txt) and [`postgres-scratch-role-migration-check-20261209_0621.txt`](./postgres-scratch-role-migration-check-20261209_0621.txt).

Playwright then confirmed `/masuk` HTTP 200, invalid-login rejection, and the expected dashboard for **17/17** demo accounts (0 failures, exit 0). The first attempt failed before testing because the temporary Playwright module path was wrong; the next attempt reached all dashboards but read the invalid-login page before navigation completed. The smoke harness now waits for the navigation event; the final run passed all 18 checks. These setup/timing attempts remain in [`login-smoke-fresh-scratch-20261209_0621.txt`](./login-smoke-fresh-scratch-20261209_0621.txt) and [`login-smoke-fresh-scratch-rerun-20261209_0621.txt`](./login-smoke-fresh-scratch-rerun-20261209_0621.txt); final output: [`login-smoke-fresh-scratch-final-20261209_0621.txt`](./login-smoke-fresh-scratch-final-20261209_0621.txt). No production source, `.env`, primary database, or primary storage was changed. The scratch database and cloned storage are retained.

Earlier noncanonical PostgreSQL attempts are not omitted: the reused fixture run had **30/32 passed, 2 failed**; the direct fresh run without DCL had **19 passed, 6 failed of 32**. Their setup/fixture limitations and outputs are documented in [`postgres-integration-scratch-verify-20261209_0607.txt`](./postgres-integration-scratch-verify-20261209_0607.txt) and [`postgres-integration-fresh-scratch-20261209_0612.txt`](./postgres-integration-fresh-scratch-20261209_0612.txt). The successful official harness is the canonical result; the full route-role matrix and remaining R0–R9 journeys are still **PARTIAL/FAIL**.

The static route-role smoke also ran on this same fresh scratch: **810 checks, 0 failures, 15 `UNVERIFIED_RESOURCE`, exit 0** across 81 static web GET routes and guest + nine primary role accounts. Two earlier attempts are retained as failed harness evidence; the final rerun waits for full page load and registers the dashboard URL waiter before submit. It does not cover dynamic routes, APIs, writes, or the remaining role combinations. Evidence: [`route-role-read-smoke-final-scratch-20261209_0621.txt`](./route-role-read-smoke-final-scratch-20261209_0621.txt) and [`route-role-read-smoke-final-scratch-rerun2-20261209_0621.txt`](./route-role-read-smoke-final-scratch-rerun2-20261209_0621.txt).

## Follow-up validation — 2026-12-09

| Step | Status | Exit Code | Details |
|---|---|---:|---|
| Canonical SQLite suite | PASS | 0 | 356/356 tests, 4,080 assertions, 0 skipped. |
| Canonical PostgreSQL integration | PASS | 0 | Latest fresh `msbd_scratch_admin_grant_suite_20261209_db0d32dc`: 32/32 tests, 1,698 assertions, 0 skipped. |
| Admin account browser workflow | PASS (focused) | 0 | Create/read-back, edit-form prefill, phone update/read-back, and delete/read-back passed 3/3 on paired route-matrix scratch; test account removed. Shared `x-field` now honors the caller's `value` prop after `old()` input. |
| Admin privilege regression | PASS | 0 | 1/1 PostgreSQL role workflow test, 399 assertions; both column INSERT and UPDATE grants verified. |
| Route-role GET smoke | PASS with gaps | 0 | Fresh canonical scratch rerun: 810 static GET checks across guest + nine accounts, 0 failures, 15 unverified resource responses; dynamic routes, APIs, and writes excluded. |
| API GET role smoke | PASS (focused) | 0 | Seven static Sanctum API GETs: 63 unique role-route checks plus 14 guest checks duplicated across two batches; 77 requests, 0 failures/unverified, 9 tokens issued/revoked, 0 remaining. |
| Public parameterized API | PASS (focused) | 0 | `/api/kabupaten/1` returned HTTP 200 with one result on scratch. Other dynamic routes remain out of scope. |
| Production asset build | PASS | 0 | `npm run build`; 324 modules transformed, optional `fontaine` warning. |
| PHP formatting and syntax | PASS | 0 | PHP lint, Pint `--test` for changed PHP files, and `git diff --check`. |
| TU/student card browser flow | PASS (focused) | 0 | 6/6 Playwright checks: synthetic stamp upload, issuance, TU PDF, digital sides/assets, own PDF download, and 404 for a second student without a card. |
| Card PDF / QR follow-up | PASS (focused) | 0 | One-page PDF with front/back text and six embedded images; verification function `VALID`, public route HTTP 200; student PDF downloads recorded in `cetak_dokumen`. |
| Card-flow scratch cleanup | PASS | 0 | Server stopped; named `msbd_scratch_*` database, paired storage clone, and temporary synthetic files removed. |
| Parameterized assessment templates | PASS (focused) | 0 | 14/14 authorized template contexts returned CSV 200 with correct headers and one roster row; period opened/restored in scratch. Total 16 checks including setup/restore. |
| Student report read-only and PDF access | PASS (focused) | 0 | Playwright 9/9: student view 200, unreleased period disabled and direct access 404, own/other report PDF denied 404, authorized TU PDF 200 `%PDF`; scratch audit read-back. |
| Student profile and photo upload availability | PARTIAL (gap identified) | 0 | Playwright 4 checks: guest and TU denied 404, student profile 200; no photo upload control exists on the page (1 documented gap, no upload attempted). |
| Student profile route-role matrix | PASS (focused) | 0 | Guest plus all 17 demo accounts: 18/18 expected statuses (15 non-student accounts 404, both student accounts 200); one route only. |
| Student private-document preview | PASS (focused) | 0 | Playwright 6/6: owner preview/download 200, other student 403, guest/TU 404; synthetic DB row and cloned private file cleaned and verified. |
| Notification mark-one and topbar | PASS (focused retries; timing instability noted) | 0 | Two complete retries passed 9/9 for Kepsek: unread badge 1→0, POST redirect, persisted read status, and logout navigation. Two initial launches timed out during login; diagnostics reached `/kepsek`. Cropped before/after screenshots were reviewed. |
| Kepsek topbar responsive review | PASS (focused) | 0 | 8/8 Playwright checks at desktop 1440×900 and mobile 390×844; full-page screenshots reviewed, no horizontal overflow/overlap, mobile sidebar opened. Other roles remain unreviewed. Evidence: [`kepsek-topbar-responsive-smoke-20261209.txt`](./kepsek-topbar-responsive-smoke-20261209.txt). |

The route-role smoke used regenerated metadata from `php artisan route:list --json` (245 routes total; 81 static web GET routes selected). The 15 unverified responses are parameter/context-dependent import templates and the student-card PDF for a fixture without an issued card. They are not reported as passing access checks. The browser test server used for this smoke was stopped before the follow-up full suite.

The later card run used a separate fresh scratch database and its matched storage clone. Its raw browser output and additional PDF/QR/audit checks are recorded in [`student-card-pdf-browser-smoke-20261209.txt`](./student-card-pdf-browser-smoke-20261209.txt) and [`student-card-pdf-inspection-20261209.txt`](./student-card-pdf-inspection-20261209.txt). PDF text extraction does not include the QR image itself; its verification route was tested using the issued scratch card's code. No screenshot-based alignment/responsive review was performed.

The card inspection had two corrected harness/probe attempts: one PHP probe exited 255 because `LARAVEL_STORAGE_PATH` was not set, and an initial PDF text assertion exited 1 because it expected a QR image to appear as extracted text. Both were rerun with the cloned storage / image-aware checks and passed; neither is an application test failure.

The 14 previously unverified assessment-template contexts were checked separately with query parameters matching each demo user's teaching assignment or wali-class assignment. The period was read back in its original closed state. Evidence: [`assessment-template-role-matrix-20261209.txt`](./assessment-template-role-matrix-20261209.txt). This reduces those resource gaps but does not complete the route-role matrix.

The student report follow-up used the same paired scratch database/storage clone and added a runnable Playwright script. It confirmed non-official read-only content, release gating, cross-student PDF denial, and a valid official PDF for TU. Exact output and scope limits: [`student-report-browser-smoke-20261209.txt`](./student-report-browser-smoke-20261209.txt). The port-8087 server was stopped and verified; the scratch database/storage clone was retained for remaining E2E work. This only completes the tested report flow; R9 and full E2E remain incomplete.

The student profile follow-up likewise used the scratch database/storage clone. The profile page and guest denial were exercised, but no photo-upload control exists there; the main SPEC does not define a self-service photo-upload flow, so this is a documented gap rather than a passing upload test. The first test assertion expected a login redirect, while the app intentionally returned 404; the corrected run exited 0 with one gap. Evidence: [`student-profile-browser-smoke-20261209.txt`](./student-profile-browser-smoke-20261209.txt). The server is stopped after the run; scratch database/storage are retained.

The direct route-role probe expanded this to guest plus all 17 demo accounts. All expected responses matched, but it covers only `/siswa/profil`, not the overall route-role matrix. Evidence: [`student-profile-route-role-smoke-20261209.txt`](./student-profile-route-role-smoke-20261209.txt).

The student private-document flow used a synthetic PDF and metadata row created only in the scratch database/storage clone. The owner could preview and download; another student, a guest, and TU were denied. The row and exact file were removed and verified after the test. Evidence: [`student-document-preview-browser-smoke-20261209.txt`](./student-document-preview-browser-smoke-20261209.txt). The server was stopped; the paired scratch database/storage remain available.

The latest focused Admin browser reruns used `msbd_scratch_e2e_final_20261209_1500` and the existing cloned storage directory, with all 13 PostgreSQL connections pinned to scratch. Search/staff filtering passed 12/12 and reset-password passed 6/6; the temporary password was not recorded, and the synthetic account was deleted through the UI and verified absent. Exact outputs: [`admin-search-staff-browser-smoke-20261209-rerun.txt`](./admin-search-staff-browser-smoke-20261209-rerun.txt) and [`admin-reset-password-browser-smoke-20261209.txt`](./admin-reset-password-browser-smoke-20261209.txt). A prior attempt against a stale scratch without migration `2026_12_29_000012` returned HTTP 500/SQLSTATE `42501` on `staf`; no account persisted. Another attempt used a nonexistent storage clone and failed before login. Neither is counted as a product-flow pass. The full route-role matrix and R0–R9 checklist remain **PARTIAL/FAIL**.

The latest route-role run used `msbd_scratch_e2e_route_matrix_20261208_2310` and its paired cloned storage; all 13 application connections were verified before startup and port 8081 was confirmed closed afterward. One earlier attempt exited 1 on a `page.waitForURL` timeout; separate login verification passed 17/17 accounts and the full rerun then exited 0. The attempt and successful rerun are retained in [`route-role-read-smoke-rerun-20261209.txt`](./route-role-read-smoke-rerun-20261209.txt) and [`route-role-read-smoke-rerun-2-20261209.txt`](./route-role-read-smoke-rerun-2-20261209.txt). The latest static web output is [`route-role-read-smoke-final-20261209.txt`](./route-role-read-smoke-final-20261209.txt).

API requests used Sanctum bearer tokens from `/api/login` because web login stores identity in a custom session and does not authenticate API routes. The first web-session attempt therefore received 401 on protected API endpoints; it was a harness mismatch, not evidence of an application defect. A token-mode attempt was rate-limited after five logins and an initial request omitted required `id_semester` (422); after splitting the run and providing scratch semester 1, all API role checks passed. Tokens were revoked with `/api/logout`, and the database query confirmed none remained. Login audit rows and `terakhir_login` updates were test side effects confined to scratch. Public dynamic `/api/kabupaten/1` returned 200; output: [`api-kabupaten-dynamic-smoke-20261209.txt`](./api-kabupaten-dynamic-smoke-20261209.txt).

**Overall remains PARTIAL/FAIL**: the refreshed backend suites pass, but the full 245-route × 9-role matrix and remaining R0–R9 browser/API/form/security journeys are not complete. Latest suite output: `qr-card-verification-followup-20261209.txt`; latest static GET smoke output: [`route-role-read-smoke-rerun-2-20261209.txt`](./route-role-read-smoke-rerun-2-20261209.txt).

## Environment

- Docker: unavailable; Docker CLI was not available.
- Node.js: `v25.6.1`.
- Playwright: `1.65.2`; installed headless Chromium successfully executed browser checks.
- Database tier: real local PostgreSQL 18.6; latest canonical run used `msbd_scratch_e2e_final2_20261208_2258` and dropped it afterward. The browser PPDB flow used its separate scratch clone.
- Browser tier: Playwright against the running application.
- Application storage: cloned per canonical run. The primary storage was not modified.

The first canonical harness attempt exited 1 after the SQLite suite passed because three opt-in PostgreSQL tests require `LARAVEL_STORAGE_PATH` to name a cloned storage directory. The rerun supplied a temporary clone and passed both suites; full output and the initial setup failure are recorded in [`canonical-scratch-suite-final-20261208_2258.txt`](./canonical-scratch-suite-final-20261208_2258.txt).

Docker was unavailable, but the project used its configured local PostgreSQL 18.6 instance rather than downgrading the database tier. Browser testing remained enabled independently of Docker.

## Latest transaction evidence

`docs/bukti/tcl_aplikasi.txt` records a three-class mixed batch with `BEGIN`, `REPEATABLE READ`, savepoints, `ROLLBACK TO SAVEPOINT`, and `COMMIT`; two classes succeeded while the injected class remained `diajukan`, with no orphan signature. A fatal deferred-constraint error at COMMIT left the report `diajukan`, left no signature copy, and ended the PDO transaction. PostgreSQL aborts a failed deferred COMMIT itself, so there is no separate Laravel full-rollback event for that path. The retry case induced `40001` and `40P01`, then recorded two full `ROLLBACK`s and a successful third `COMMIT`.

The runnable test is `tests/Integration/PostgresZzzRaporBatchTclTest.php`; its final canonical run is recorded in [`canonical-scratch-suite-20261208_203726.txt`](./canonical-scratch-suite-20261208_203726.txt).

## Remaining E2E gaps

- The 79-route check covers sidebar-linked GETs only; it is not the complete 245-route permission matrix.
- The PKS Sarpras browser workflow is focused coverage, not complete coverage of all facilities, announcements, or visual controls.
- Full UI form/control coverage, APIs, upload/download validation, negative cross-role requests, visual/responsive pages beyond the documented focused reviews (student report/profile, Kepsek, and nine-role topbars), and all cross-role workflows remain unverified.
- The earlier Admin create-account failure (E2E-025) is resolved on scratch by migration `2026_12_29_000012_grant_admin_staff_phone_privileges`; the focused browser workflow now passes. Historical failure and successful rerun are recorded in [`admin-account-browser-smoke-20261209.txt`](./admin-account-browser-smoke-20261209.txt) and [`admin-account-browser-smoke-postgrant-20261209.txt`](./admin-account-browser-smoke-postgrant-20261209.txt).
- The related edit-form prefill defect (E2E-026) was fixed in `x-field` by honoring the supplied value when there is no old input. The browser rerun verifies prefilled name/username and phone update/read-back; the canonical suites and frontend build were rerun after this change.
- The student profile also received a focused responsive visual check (2/2, exit 0); screenshots and exact output are recorded in [`student-profile-responsive-smoke-20261209.txt`](./student-profile-responsive-smoke-20261209.txt), [`student-profile-desktop-20261209.png`](./student-profile-desktop-20261209.png), and [`student-profile-mobile-20261209.png`](./student-profile-mobile-20261209.png). This does not cover other pages or close the full visual checklist.
- Six student GET routes were checked against guest and every demo account: **108/108, exit 0**. Exact output: [`student-role-route-matrix-smoke-20261209.txt`](./student-role-route-matrix-smoke-20261209.txt). Only the student route group is covered; the 245-route × 9-role matrix remains incomplete.
- Overall browser E2E is **PARTIAL**, not PASS.
- The focused PPDB run recorded 404s for `/images/logo.png` and `/images/sekolah.jpeg`; the branding/visual state is not verified. Exact evidence and cleanup limitation: [`ppdb-valid-submit-followup-20261208.txt`](./ppdb-valid-submit-followup-20261208.txt).

The latest focused PKS Sarpras workflow exited 0 after verifying all 13 application connections and runtime `current_database()` against `msbd_scratch_e2e_rerun_20261208_2050` and using cloned storage. It verified a capacity update and all five condition choices, dashboard changes for each, and a final SQL read-back of the original class values. Exact output: [`pks-sarpras-browser-dashboard-sync-rerun3-20261209.txt`](./pks-sarpras-browser-dashboard-sync-rerun3-20261209.txt). An earlier browser run failed on a harness-only validation redirect assertion because it did not send `Referer`; the fixture was restored in `finally`, and the rerun passed after the runner supplied the form URL. One intermediate preflight did not run because `LARAVEL_STORAGE_PATH` was omitted; the corrected run supplied the cloned path and passed.

## Follow-up — PKS Sarpras dashboard synchronization (2026-12-09)

The rerun added the R5 assertion that changing one active class from `baik` to `kerusakan` increments the dashboard's “Ruang perlu perhatian” count and displays the note, then restoring the original condition returns the count and dashboard section to baseline. The same browser flow checked missing-note validation; announcement target validation, student-only visibility, teacher archive denial (403), and UI archive behavior. Ten explicit PASS checkpoints, zero failures, exit 0.

environment:
  docker: UNAVAILABLE — prior Windows capability check did not find the Docker CLI.
  node: AVAILABLE — `node --check` and the Playwright runner executed successfully; recorded runtime is `v25.6.1`.
  playwright: AVAILABLE — headless Playwright 1.65.2 / Chromium executed the workflow.
  infra-tier: PRIMARY(local PostgreSQL scratch) — all 13 app connections and the runtime maintenance connection resolved to the named scratch; cloned storage was verified.
  browser-tier: PRIMARY(Playwright).
startup: PASS — isolated server `/up` returned HTTP 200; server was stopped and port 8081 verified closed.
integration: UNVERIFIED — exit_code: N/A; no separate integration suite was run for this focused browser follow-up.
e2e: PASS — exit_code: 0; 19 explicit checkpoints passed, 0 failed, 0 skipped; R5 capacity, all five condition choices, dashboard synchronization/restore, and announcement flows described above.
overall: PARTIAL/FAIL — this is focused R5 evidence only; announcement updates, class-targeted announcements, all-class coverage, visual review, R0–R9 completion, and the full route-role matrix remain open.

The first runtime preflight refused to start because `pgsql_maintenance` resolved to `msbd_tubes_kel7`; it issued only a read-only `SELECT current_database()`. A subsequent preflight omitted `LARAVEL_STORAGE_PATH` and stopped before the app/browser checks. The final rerun set all `DB_DATABASE_*` values and the cloned storage path in the process environment, then proved **13/13** connections plus runtime `current_database()` targeted `msbd_scratch_e2e_rerun_20261208_2050`. A first browser attempt exited 1 because synthetic validation POSTs omitted `Referer`; the fixture restoration in `finally` passed. The runner was corrected to send the form URL as the `Referer`, without changing application code or validation expectations. Two archived fictional announcements remain in scratch. An exact cleanup attempt failed atomically on PostgreSQL permission denied for cascade to `pengumuman_sasaran_role`; no primary database, `.env`, or primary storage changes occurred.

## Follow-up — PKS Sarpras responsive layout (2026-12-09)

environment:
  docker: UNAVAILABLE — prior Windows capability check did not find the Docker CLI.
  node: AVAILABLE — Playwright runner executed successfully; recorded runtime is `v25.6.1`.
  playwright: AVAILABLE — headless Playwright 1.65.2 / Chromium.
  infra-tier: PRIMARY(local PostgreSQL scratch) — 13/13 connections and runtime target were verified on `msbd_scratch_e2e_rerun_20261208_2050`; cloned storage was used.
  browser-tier: PRIMARY(Playwright).
startup: PASS — `/up` returned HTTP 200; server was stopped and port 8081 verified closed.
integration: UNVERIFIED — exit_code: N/A; this was a visual browser check, not an integration-suite run.
e2e: PASS — exit_code: 0; 2/2 viewport checks passed, 0 failed, 0 skipped. Desktop document width 1440/1440; mobile document width 390/390; mobile table width 1050 within a 316 px horizontally scrolling container. Page errors: 0.
overall: PARTIAL/FAIL — visual review covers one Sarpras page only; announcement edits, remaining roles/pages, and the full route-role matrix remain incomplete.

Screenshots were captured and reviewed: [`pks-sarpras-condition-desktop-20261209.png`](./pks-sarpras-condition-desktop-20261209.png) and [`pks-sarpras-condition-mobile-20261209.png`](./pks-sarpras-condition-mobile-20261209.png). Exact Playwright output: [`pks-sarpras-responsive-smoke-20261209.txt`](./pks-sarpras-responsive-smoke-20261209.txt). The shared logo image assets returned HTTP 404 in server logs, consistent with the previously documented branding gap; no application or primary-data changes were made.

The role-specific sections below retain historical run details; the latest aggregate result is the summary above.

## Historical R1 Admin run — initial findings

The six successful targeted suites are listed in [`admin.md`](./admin.md). Browser evidence:

- Invalid credentials were rejected; all 17 demo accounts reached their expected dashboards (exit 0).
- Eleven Admin pages returned HTTP 200 and contained expected key text (exit 0).
- Creating and reading back an `uji_` account succeeded. Deactivation succeeded and was read back as `is_aktif=false`.
- Reset-sandi request returned HTTP 404 at `/tu/reset-sandi/166`; the targeted browser probe exited 1.
- Account deletion returned HTTP 500. Application log recorded SQLSTATE `42501` when the application role tried to read `mutasi_siswa`; the targeted cleanup browser probe exited 1.
- The test account remains inactive in the scratch database. Attempts to remove it directly were rolled back after privilege errors; no permissions were changed.

The first Admin feature-suite run used the default storage path and returned HTTP 503 due to a maintenance marker. The suite was rerun with cloned storage and passed 9/9.

## Historical R1 issues found (initial run)

| # | Severity | Description | Escalated to |
|---|---|---|---|
| 1 | High | Admin reset form submits to the TU route and receives 404. | Application owner |
| 2 | High | Admin account deletion raises 500 because the application role cannot read `mutasi_siswa`. | Application/database owner |

## Legacy test assets

Existing Laravel feature/integration tests were reused without changing their expectations. A Playwright script for Admin browser checks is recorded at `admin-browser-smoke.cjs`.

## Historical R1 verdict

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

## Focused PostgreSQL reruns — 2026-12-08

| Suite | Status | Exit Code | Details |
|---|---|---:|---|
| `PostgresP6ReportLifecycleTest.php` | PASS | 0 | 2/2 tests, 267 assertions, 0 skipped; matching database/storage scratch clone. |
| `PostgresP7FeatureTest.php` | PASS | 0 | 1/1 test, 57 assertions, 0 skipped; card issuance, announcement, privacy/RLS, and Legger flow. |
| `PostgresP8DashboardTest.php` | PASS | 0 | 10/10 tests, 497 assertions, 0 skipped; fresh scratch fixture with paired storage clone. |
| `PostgresP8DashboardTest.php` — fresh role clone rerun | PASS | 0 | 10/10 tests, 501 assertions, 0 skipped. |
| `PostgresDemoCompleteGradesTest.php` — contaminated clone | FAIL (fixture) | 1 | Historical run hit a locked semester report on a previously mutated clone; fresh-clone rerun passed 1/1, 9 assertions, exit 0. |
| `PostgresZDemoReportLifecycleTest.php` — standard period | PASS | 0 | 1/1 test, 20 assertions, 0 skipped; finalization through student report display on a fresh, migrated, paired scratch fixture. |
| Legacy `harian` report fixture | FAIL (fixture mismatch) | 1 | Historical run reached report release, then HTTP 404 because `harian`/`Harian 2` is not a student-visible standard report period. Superseded for standard-period coverage by the passing run above. |

A P6 run with storage from a different clone failed on a missing signature file; it passed after the matching cloned storage was selected. A P8 rerun on an already-used scratch failed because the test's required unused assessment period had been consumed; the run on the fresh paired clone passed. The new standard-cycle fixture was restored from a validated backup, migrated only on the scratch clone, and paired with its own cloned storage. Exact outputs and fixture diagnosis: [`reportflow-followup-20261208.txt`](./reportflow-followup-20261208.txt).

**Overall remains PARTIAL/FAIL.** These focused PostgreSQL results do not complete the 245-route × role matrix, R0–R9 workflows, full browser form/API coverage, negative authorization checks, or remaining visual checklist.

## Follow-up - session logout regression (2026-12-09)

| Step | Status | Exit Code | Details |
|---|---|---:|---|
| Focused role/logout feature tests | PASS | 0 | `RoleAuthorizationTest.php`: 12 tests, 2,075 assertions. |
| Full Laravel Pest suite | PASS | 0 | 357 tests, 4,093 assertions. |
| Browser role-switch/logout flow | PASS | 0 | 10 checks on the canonical scratch DB: login, role switching/read-back, assigned-role auto-selection, logout redirect/no-store, and protected-route denial. Evidence: `role-switch-logout-smoke-fresh-scratch-final-20261209_0621.txt`. |

Earlier browser attempts remain recorded as harness failures (outdated role expectation and raw dotenv credential parsing); they are superseded by the successful rerun. Pint and `git diff --check` passed. PPDB and screenshot-based browser checks for the notification topbar remain open, so R0 and overall E2E remain **PARTIAL/FAIL**.

## Follow-up - notification page (2026-12-09)

| Step | Status | Exit Code | Details |
|---|---|---:|---|
| Browser notification page | PASS | 0 | 5 checks: authenticated Kepsek GET `/notifikasi`, unread count/badge agreement (1), and mark-all action visibility. |
| Browser mark-all action and read-back | PASS | 0 | 7 checks, then a 5-check GET read-back; one unread notification for demo Kepsek was marked read on scratch. |

Evidence: `notification-page-smoke-fresh-scratch-20261209_0621.txt` and `notification-mark-all-browser-smoke-fresh-scratch-20261209_0621.txt`. A separate read-only console count without a web-session role context returned SQLSTATE 42501; the authenticated browser path passed and no grant was changed. Server-rendered topbar count and mark-single persistence now pass PostgreSQL integration checks; browser visual verification for these and the complete R0 flow remain open.

## Follow-up - public report QR verification (2026-12-09)

| Step | Status | Exit Code | Details |
|---|---|---:|---|
| Public report QR route with PostgreSQL | PASS (focused integration) | 0 | Three real workflow states were asserted through the public route: released `VALID`, reopened/revoked `DIBATALKAN`, and well-formed unknown code `TIDAK DITEMUKAN`. |
| Focused public verification feature tests | PASS | 0 | `VerifikasiPublikTest`: 5/5 tests, 19 assertions. |
| Fresh canonical SQLite suite | PASS | 0 | 357/357 tests, 4,093 assertions, 0 skipped. |
| Fresh canonical PostgreSQL integration suite | PASS | 0 | 32/32 tests, 1,707 assertions, 0 skipped; included migration 000013 and the three QR route assertions. |
| Existing scratch migration rollback/upgrade | PASS | 0 | Migration 000013 rolled back and reapplied only on `msbd_scratch_e2e_finish_20261209_0621`; read-back confirmed false then true, final migrate reported `Nothing to migrate`. |

The first canonical attempt exited 1 with 31/32 PostgreSQL tests because the new test fixture omitted `r.kode_verifikasi`; adding that selected column fixed the harness. Exact counts and scratch-only scope are recorded in [`qr-report-verification-followup-20261209.txt`](./qr-report-verification-followup-20261209.txt). No primary database, `.env`, or primary storage was changed. QR report statuses are covered; QR card revoked/missing flows, mark-single-read, topbar notifications, and the overall R0-R9 / route-role coverage remained open at this checkpoint and are updated in follow-up sections below.

## Follow-up - public student-card QR verification (2026-12-09)

| Step | Status | Exit Code | Details |
|---|---|---:|---|
| PostgreSQL public card verification | PASS (focused integration) | 0 | Active `VALID`; revoked/lost (`dicabut`/`hilang`) `DIBATALKAN`; unknown well-formed code `TIDAK DITEMUKAN`; response contains no full student name. |
| Focused PostgreSQL P7 test | PASS | 0 | 1/1 test, 70 assertions; repeated after migration rollback/reapply. |
| Fresh canonical SQLite suite | PASS | 0 | 357/357 tests, 4,093 assertions, 0 skipped. |
| Fresh canonical PostgreSQL integration suite | PASS | 0 | 32/32 tests, 1,762 assertions, 0 skipped; included migration 000014. |
| Migration fresh / rollback / reapply | PASS | 0 | Migration 000014 ran in fresh schema and on scratch upgrade; targeted rollback and reapply both succeeded. |

The route test found that revoked cards returned `TIDAK BERLAKU`, contrary to SPEC Bagian 6.3. Migration `2026_12_29_000014_map_revoked_cards_to_cancelled_verification` now maps `dicabut` and `hilang` to `DIBATALKAN`; the page retains an explanatory card-specific message. The first canonical harness run lacked `LARAVEL_STORAGE_PATH` and produced three P6/P8 setup guard errors; rerun with cloned storage passed both suites. Evidence: [`qr-card-verification-followup-20261209.txt`](./qr-card-verification-followup-20261209.txt). No primary database, `.env`, or primary storage was changed. QR card statuses are now covered through PostgreSQL integration, not Playwright; E2E visual review and broader R0-R9/route-role coverage remain incomplete.

## Follow-up - notification topbar and mark-one integration (2026-12-09)

The PostgreSQL role workflow now checks the rendered topbar notification count against each user's unread rows for nine role fixtures, posts the mark-one action, verifies persisted read state and the decremented count, then marks all and confirms zero unread. The full canonical run passed: SQLite **357/357 tests, 4,093 assertions**; PostgreSQL **32/32 tests, 1,749 assertions**; 0 skipped; exit **0**. Test fixtures are rolled back. A separate browser flow on the paired scratch database passed **9/9 checks, 0 failures, exit 0** on two full retries for Kepsek, confirming the topbar count falls from 1 to 0 and the target notification persists as read. Two initial launches timed out waiting for login navigation; diagnostics reached `/kepsek`, so stability remains noted. Before/after cropped screenshots confirm the red badge appears then disappears; the full header/responsiveness was not reviewed during that run. A later full-header review on Kepsek at desktop/mobile is recorded in [`kepsek-topbar-responsive-smoke-20261209.txt`](./kepsek-topbar-responsive-smoke-20261209.txt); other roles remain unreviewed. The exact synthetic row was removed and read-back confirmed zero remaining; server port 8095 was stopped and verified closed. Evidence: [`notification-topbar-single-read-integration-20261209.txt`](./notification-topbar-single-read-integration-20261209.txt) and [`notification-mark-one-topbar-browser-smoke-20261209.txt`](./notification-mark-one-topbar-browser-smoke-20261209.txt). E2E remains **PARTIAL/FAIL**.

## Follow-up - Kepsek responsive topbar visual review (2026-12-09)

The fresh scratch browser run passed **8/8 checks, 0 failures, exit 0** on desktop (1440×900) and mobile (390×844). It checked login/logout, role selector/notification/user controls, header geometry and horizontal overflow, and opening the mobile sidebar. The complete header screenshots were reviewed; the mobile header truncates the school brand and hides the role selector/full user label at the breakpoint, while retaining menu, notification, and avatar controls. First attempt was 7/8 because the test sampled the sidebar during its 200 ms transition; after adding an explicit wait, rerun passed without changing application code. Evidence and limits: [`kepsek-topbar-responsive-smoke-20261209.txt`](./kepsek-topbar-responsive-smoke-20261209.txt). This covers Kepsek only, not all role headers or the remaining R0–R9 checklist.

## Follow-up - PPDB document dropzones (2026-12-09)

| Step | Status | Exit Code | Details |
|---|---|---:|---|
| Startup | PASS | 0 | Isolated PHP server; `/up` and `/ppdb` returned HTTP 200. |
| Integration | UNVERIFIED | N/A | No integration suite was run for this focused widget check. |
| Browser E2E | PASS (focused) | 0 | Playwright: 8 checks, 0 failures; four document inputs, chooser selection for PDF/JPG/PNG, browser drag/drop, and no form submission. |

**Overall**: PARTIAL/FAIL for the complete E2E task. Database `msbd_scratch_qrcardfresh_20261209_0745` and its cloned storage were verified; 13/13 app connections resolved to scratch. Docker CLI was unavailable; Node.js v25.6.1 and Playwright 1.65.2/Chromium headless were available. The target year had no class option, so only the upload step was exposed in the browser DOM; no backend upload was made in this run. Evidence: [`ppdb-dropzone-browser-smoke-20261209.txt`](./ppdb-dropzone-browser-smoke-20261209.txt). Full wizard/submit, remaining R0–R9 journeys, and the route-role matrix remain incomplete.

## Follow-up - responsive headers across role types (2026-12-09)

| Step | Status | Exit Code | Details |
|---|---|---:|---|
| Startup | PASS | 0 | Isolated PHP server; `/up` returned HTTP 200 and all nine representative role logins reached expected dashboards. |
| Integration | UNVERIFIED | N/A | No integration suite was run for this focused responsive-header check. |
| Browser E2E | PASS (focused) | 0 | Playwright: 45 checks, 0 failures across nine role types at desktop 1440x900 and mobile 390x844; control visibility and header geometry. |

**Overall**: PARTIAL/FAIL for the complete E2E task. All 13 PostgreSQL connections and paired cloned storage were verified before startup. Docker CLI was unavailable; Node.js v25.6.1 and Playwright 1.65.2/Chromium headless were available. This run collected DOM/geometry checks, not screenshots; visual review of roles other than Kepsek remains open. Two failed attempts were harness-only logout selector/viewport issues and are documented in [`role-topbar-responsive-smoke-20261209.txt`](./role-topbar-responsive-smoke-20261209.txt). Full R0–R9 workflows and route-role coverage remain incomplete.

## Follow-up - PPDB wizard to review step (2026-12-09)

environment:
  docker: UNAVAILABLE — Docker CLI was unavailable in the recorded environment check; this browser-only flow used local PostgreSQL scratch.
  node: AVAILABLE — `v25.6.1`.
  playwright: AVAILABLE — `1.65.2`; Chromium headless ran successfully.
  infra-tier: PRIMARY(local PostgreSQL scratch) — all 13 app connections resolved to `msbd_scratch_qrcardfresh_20261209_0745`.
  browser-tier: PRIMARY(Playwright).
startup: PASS — `php artisan serve --host=127.0.0.1 --port=8096`; `/up` and `/ppdb` returned HTTP 200. The server was stopped by its verified PID and port 8096 was closed; the server shell reported `-1` on this intentional termination.
integration: UNVERIFIED — exit_code: N/A; no integration suite was run for this focused browser check.
e2e: PASS — exit_code: 0; passed: 12, failed: 0, skipped: 0; the authenticated operator set a temporary scratch-only PPDB target, then a public browser flow passed client-side validation through all four steps to review with fictitious in-memory files. The final PPDB submit was not clicked; no files or application form data were persisted.
overall: PARTIAL/FAIL — this focused flow is not the full PPDB submission/TU workflow and does not complete R0–R9 or the route-role matrix.

The test initially stopped in three harness-only iterations (dependent city dropdown handling, password-confirmation fixture, and empty boolean `data-hp` attribute); each restored the scratch target to `NULL`. The corrected run produced 12/12 checks, 0 failures, exit 0. Evidence: [`ppdb-wizard-browser-smoke-20261209.txt`](./ppdb-wizard-browser-smoke-20261209.txt), [`ppdb-wizard-browser-smoke.cjs`](./ppdb-wizard-browser-smoke.cjs), and [`ppdb-wizard-review-20261209.png`](./ppdb-wizard-review-20261209.png).

## Follow-up - visual topbar review for nine role types (2026-12-09)

environment:
  docker: UNAVAILABLE — Docker CLI was unavailable in the recorded environment check; the browser run used local PostgreSQL scratch.
  node: AVAILABLE — `v25.6.1`.
  playwright: AVAILABLE — `1.65.2`; Chromium headless ran successfully.
  infra-tier: PRIMARY(local PostgreSQL scratch) — all 13 app connections resolved to `msbd_scratch_qrcardfresh_20261209_0745`; cloned storage was verified.
  browser-tier: PRIMARY(Playwright).
startup: PASS — `php artisan serve --host=127.0.0.1 --port=8096`; `/up` returned HTTP 200. The server was stopped by its verified PID and port 8096 was closed; shell exit `-1` reflects intentional process termination.
integration: UNVERIFIED — exit_code: N/A; no integration suite was run for this visual browser check.
e2e: PASS — exit_code: 0; passed: 27, failed: 0, skipped: 0; nine representative role dashboards, desktop/mobile topbar geometry and visibility, and no page errors. Eighteen topbar screenshots were visually reviewed.
overall: PARTIAL/FAIL — this verifies topbar appearance only; dashboard/menu workflows, R0–R9, and the route-role matrix remain incomplete.

Mobile screenshots show the school brand and full role/name labels truncated or hidden at the responsive breakpoint; the menu, notification bell, and avatar remain visible. Desktop screenshots showed no overlapping controls. Exact output: [`role-topbar-visual-review-20261209.txt`](./role-topbar-visual-review-20261209.txt); runner: [`role-topbar-visual-review.cjs`](./role-topbar-visual-review.cjs); screenshots: [`role-topbar-visual-20261209/`](./role-topbar-visual-20261209/).

## Follow-up - PPDB submit retry (2026-12-09)

environment:
  docker: UNAVAILABLE — `Get-Command docker` did not find the CLI.
  node: AVAILABLE — `node --version` returned `v25.6.1`.
  playwright: AVAILABLE — `1.65.2`; the pinned runtime and headless Chromium were available.
  infra-tier: PRIMARY(local PostgreSQL scratch).
  browser-tier: PRIMARY(Playwright).
startup: PASS — exit_code: 0; isolated PHP server `/up` returned HTTP 200 and was stopped by its verified PID.
integration: UNVERIFIED — exit_code: N/A; no integration suite was run for this focused retry.
e2e: FAIL — exit_code: 1; four-step browser form reached review, but `POST /ppdb` returned 302 back to `/ppdb`; no registration was persisted.
overall: PARTIAL/FAIL — server-side redirect cause remains unresolved; R0–R9 and the complete route-role matrix remain open.

Preflight pinned all 13 PostgreSQL connections and storage to a newly created scratch clone. Read-back after the final attempt found 0 registration rows, 0 applicant users, 0 related documents, and 0 storage paths added relative to the cloned baseline. The named database, exact cloned-storage directory, and temporary server logs were removed; port 8096 was confirmed closed. Earlier retries first exposed a dependent-city harness race and overlong RT/RW fixtures; those were corrected, but the final submission still redirected back. This is not evidence of a source defect because the server validation reason was not identified. Full details and raw output references: [`ppdb-submit-retry-evidence-20261209.md`](./ppdb-submit-retry-evidence-20261209.md) and [`ppdb-valid-submit-browser-smoke-final-20261209.txt`](./ppdb-valid-submit-browser-smoke-final-20261209.txt). The separate prior valid-submit/TU/student flow remains recorded in [`ppdb-valid-submit-followup-20261208.txt`](./ppdb-valid-submit-followup-20261208.txt), without a recorded runner exit code.

## Follow-up - PPDB submit with corrected test data (2026-12-09)

environment:
  docker: UNAVAILABLE — the recorded Windows check did not find the Docker CLI.
  node: AVAILABLE — `v25.6.1`.
  playwright: AVAILABLE — `1.65.2`; Chromium headless ran successfully.
  infra-tier: PRIMARY(local PostgreSQL scratch); the isolated runner preflight completed for 13/13 connections.
  browser-tier: PRIMARY(Playwright).
startup: PASS — exit_code: 0; `/up` and `/ppdb` returned HTTP 200 on the isolated server.
integration: UNVERIFIED — exit_code: N/A; no integration suite was run for this focused browser flow.
e2e: PASS — exit_code: 0; **17 passed, 0 failed, 0 skipped**; four-step fictional PPDB submission reached `/ppdb/status`, showed “Menunggu verifikasi,” and a scratch read-back confirmed one new pending registration.
overall: PARTIAL/FAIL — this verifies only PPDB submit/persistence; TU review, student login after acceptance, remaining R0–R9 workflows, visual gaps, and the complete route-role matrix remain open.

The preceding failures were traced to the test harness: the required `jenis_kelamin` radio had no `data-wajib` attribute and was omitted from `FormData`. The runner now selects a fictitious radio value and asserts the field is submitted. The final run made no production-code changes. The screenshot records a missing public logo; branding remains a separate visual gap. Evidence: [`ppdb-submit-validation-diagnostic-20261209-0846.txt`](./ppdb-submit-validation-diagnostic-20261209-0846.txt) and [`ppdb-submit-status-20261209-0846.png`](./ppdb-submit-status-20261209-0846.png). Read-back showed two registrations total (one baseline plus one new pending test record); the dedicated scratch database and 13,611-file storage clone were removed, and ports 8097/8098 were confirmed closed. No `.env`, primary database, or primary storage changes occurred.

## Focused R1 Admin negative authorization — 2026-12-09

The scratch-only Playwright check logged in as `demo_admin` and verified six sensitive GET routes plus five empty-body POST/PUT attempts for grade entry, report workflow/PDF, document identity/seal settings, and signature management/preview. All 11 requests returned HTTP 404; no valid mutation payload or DELETE was sent. The initial runner invocation failed before browser startup because its Playwright module path pointed to a missing workspace package; the rerun used the existing Playwright 1.65.2 runtime and passed. Exact output: [`admin-sensitive-routes-smoke-20261209.txt`](./admin-sensitive-routes-smoke-20261209.txt).

environment:
  docker: UNAVAILABLE — prior Windows capability check did not find the Docker CLI.
  node: AVAILABLE — v25.6.1.
  playwright: AVAILABLE — Playwright 1.65.2 / headless Chromium; runner executed.
  infra-tier: PRIMARY(local PostgreSQL scratch) — 13/13 application connections and runtime `current_database()` confirmed `msbd_scratch_e2e_rerun_20261208_2050`; cloned storage was used.
  browser-tier: PRIMARY(Playwright).
startup: PASS — exit_code: 0; `/up` and `/masuk` returned HTTP 200.
integration: UNVERIFIED — exit_code: N/A; no integration suite was run for this focused authorization check.
e2e: PASS — exit_code: 0; 11 checks, 11 passed, 0 failed, 0 skipped; 6 GET and 5 empty-body POST/PUT requests all returned 404.
overall: PARTIAL/FAIL — this verifies only a focused Admin subset; R1 workflows, other role-route combinations, all R0–R9, and the 245-route × 9-role matrix remain incomplete.

The server was stopped, port 8081 was confirmed closed, and a post-test runtime probe again resolved to the scratch database and cloned storage. No production source, `.env`, primary database, or primary storage was changed. The login/audit side effects, if any, are confined to the scratch database.

## Focused R1 Admin master CSV import — 2026-12-09

Evidence: [`admin-master-import-browser-smoke-20261209-rerun.txt`](./admin-master-import-browser-smoke-20261209-rerun.txt).

| Step | Status | Exit Code | Details |
|------|--------|-----------|---------|
| Startup | PASS | 0 | Scratch server; `/up`, `/masuk`, logo, and school background all returned 200. |
| Feature Tests | PASS | 0 | 18 tests, 95 assertions, 0 failures. |
| PostgreSQL Integration | PASS | 0 | 1 live scratch test, 20 assertions, 0 failures/skips. |
| E2E Tests | PASS | 0 | 8 checks: 8 passed, 0 failed, 0 skipped. |

The final run used PostgreSQL scratch `msbd_scratch_e2e_rerun_20261208_2050` and its cloned storage; preflight/postflight confirmed 13/13 PostgreSQL connections remained on scratch. It verified invalid-header feedback, mixed preview and cancel-all rollback, and valid one-row preview/apply. Read-back confirmed the mixed batch stayed `pratinjau` with one valid and one failed row and no rollback teacher; the valid batch was `diterapkan` with object context and a synthetic teacher row. The focused run passes; this does not complete the global E2E.

```yaml
environment:
  docker: NOT USED — local PostgreSQL scratch was available.
  node: AVAILABLE — v25.6.1.
  playwright: AVAILABLE — 1.65.2 / headless Chromium.
  infra-tier: PRIMARY(local PostgreSQL scratch) — 13/13 connections confirmed.
  browser-tier: PRIMARY(Playwright).
startup: PASS — exit_code: 0; `/up`, `/masuk`, and static images returned HTTP 200.
integration: PASS — exit_code: 0; passed: 1, failed: 0, skipped: 0; PostgreSQL assessment-import procedure.
e2e: PASS — exit_code: 0; passed: 8, failed: 0, skipped: 0; Admin login, template, invalid header, mixed preview/rollback, valid preview/apply.
overall: NEEDS_SIGNOFF — focused R1 import is verified; R1 and the full route-role/R0-R9 E2E remain incomplete.
```

The full `php artisan test` suite and `npm run build` were not rerun for this focused change. Scratch cleanup was attempted but PostgreSQL rejected deletes from `impor_baris` with SQLSTATE `42501`; 9 synthetic batches and 3 synthetic guru rows remain confined to scratch. No privilege, migration, `.env`, primary database, or primary storage changes were made. The server was stopped and port 8081 confirmed closed.

## Focused R1 Admin login-log, audit, and announcement smoke — 2026-12-09

Evidence: [`admin-log-announcement-browser-smoke-20261209.txt`](./admin-log-announcement-browser-smoke-20261209.txt).

| Step | Status | Exit Code | Details |
|------|--------|-----------|---------|
| Startup | PASS | 0 | Scratch server; `/up`, `/masuk`, logo, and school background returned 200. |
| Integration Tests | UNVERIFIED | N/A | No integration suite was run for this read-only browser check. |
| E2E Tests | PASS (focused rerun) | 0 | Latest rerun: 14 checks, 14 passed, 0 failed, 0 skipped; includes synthetic reference create/update/delete with read-back. |

`route:list` confirmed the protected pages are `/kepsek/log-login` and `/kepsek/audit`; an initial runner used the wrong `/admin/...` paths. The final runner signs in by filling both fields and submitting the form in the browser. Two intermediate attempts timed out because the wait event did not match the established browser-navigation pattern; the corrected sequence was rerun successfully. The first CRUD-expanded run also exited 1 because its selector chose the implicit-action search form; it was corrected to target the POST form inside the add panel. The latest Playwright run passed all 14 checks: visual login/session, dashboard/KPI/backup/accounts/services/announcement/quick links; login-log page and username/result filter (10 matches); quoted search; audit; technical settings; default/province reference tabs; synthetic agama create/read-back, update/read-back, and delete/read-back; read-only announcement page; and zero browser page errors. All 13 PostgreSQL connections remained on scratch `msbd_scratch_e2e_final_20261209_1500`; a read-only query confirmed zero remaining synthetic `Uji E2E` agama rows, cloned storage was used, and port 8081 was closed. Production source, `.env`, primary database, and primary storage were unchanged.

```yaml
environment:
  docker: UNAVAILABLE — Docker CLI unavailable in this environment.
  node: AVAILABLE — v25.6.1.
  playwright: AVAILABLE — 1.65.2 / headless Chromium.
  infra-tier: PRIMARY(local PostgreSQL scratch) — 13/13 connections confirmed.
  browser-tier: PRIMARY(Playwright).
startup: PASS — exit_code: 0; `/up`, `/masuk`, and static images returned HTTP 200.
integration: UNVERIFIED — exit_code: N/A; no integration suite run.
e2e: PASS — exit_code: 0; 14 passed, 0 failed, 0 skipped; browser-form login, Admin dashboard/KPI, login log/filter, quoted search, audit, settings, reference tabs, synthetic reference CRUD with read-back/cleanup, read-only announcement, and browser error check.
overall: NEEDS_SIGNOFF — focused checks pass; other Admin write controls and the wider R1, R0–R9, and route-role matrix remain incomplete.
```

## Fresh canonical rerun V2 — 2026-12-09

| Step | Status | Exit Code | Details |
|---|---|---:|---|
| Startup | PASS | 0 | Scratch V2 created, `/up` and `/masuk` tested, server stopped and port 8081 closed. |
| SQLite tests | PASS | 0 | 358/358, 4097 assertions, 0 skipped. |
| PostgreSQL integration | PASS | 0 | 32/32, 1762 assertions, 0 skipped on a fresh scratch with DCL and cloned storage. |
| Production asset build | PASS | 0 | `npm run build`, 324 modules transformed. |
| Demo login browser smoke | PASS | 0 | Invalid credentials rejected; 17/17 demo accounts reached expected dashboards. |
| Static route-role smoke | PASS with gaps | 0 | 810 checks, 0 failures, 15 UNVERIFIED_RESOURCE. Dynamic routes, writes, API writes, and the full matrix remain excluded. |
| Scratch cleanup | PASS | 0 | Both fresh scratch databases created during reruns were dropped; no primary database mutation was attempted. |

**Overall**: NEEDS_SIGNOFF — canonical tests and focused browser smoke pass, but R0–R9, full route-role permissions, write workflows, concurrency, and full visual validation remain incomplete.

## Final expanded matrix — 2026-12-09

| Step | Status | Exit Code | Details |
|---|---|---:|---|
| Fresh canonical suite | PASS | 0 | SQLite 358/358, 4097 assertions; PostgreSQL 32/32, 1762 assertions, 0 skipped. |
| Expanded web GET matrix | PASS with 52 resource gaps | 0 | 1089 checks, 52 UNVERIFIED_RESOURCE, 0 failures. |
| API GET matrix | PASS | 0 | 96 role checks across cooldown-safe batches, 0 failures, 0 unverified. |
| SQL-injection search smoke | PASS | 0 | 3/3 inputs, 0 failures. |
| Card R6/R9 flow | PASS | 0 | 5/5 browser checks: two-sided view, assets, own PDF, and cross-student denial. |
| Scratch cleanup | PASS | 0 | Final matrix and suite scratch databases dropped; test ports closed. |

**Overall**: NEEDS_SIGNOFF — no canonical/test failure remains in the executed scope, but the PROMPT requirement for every POST/PUT/PATCH/DELETE workflow, every route cell, every concurrency case, and full visual sign-off is not represented as executed evidence.
