const path = require('node:path');
const { chromium } = require(path.join(process.env.PLAYWRIGHT_NODE_MODULES, 'playwright'));

const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8081';
const database = process.env.E2E_EXPECTED_DATABASE;
const password = process.env.DEMO_ROLE_PASSWORD;
const results = [];

if (!process.env.PLAYWRIGHT_NODE_MODULES || !database?.startsWith('msbd_scratch_') || !password) {
  throw new Error('Playwright, scratch database, and demo password required; login not attempted.');
}

const base = new URL(baseUrl);
if (base.protocol !== 'http:' || !['127.0.0.1', 'localhost'].includes(base.hostname)
  || base.port !== '8081') {
  throw new Error('A local E2E server on port 8081 is required.');
}

function record(step, passed, details = {}) {
  results.push({ step, result: passed ? 'PASS' : 'FAIL', ...details });
  console.log(JSON.stringify(results[results.length - 1]));
}

async function submitReferenceDelete(page, referencePath, name) {
  await page.goto(`${baseUrl}${referencePath}?cari=${encodeURIComponent(name)}`, {
    waitUntil: 'domcontentloaded',
  });
  const rows = page.locator('tbody tr').filter({ hasText: name });
  const rowCount = await rows.count();
  if (rowCount === 0) return 0;
  if (rowCount !== 1) throw new Error(`Expected one synthetic reference row, found ${rowCount}.`);

  page.once('dialog', (dialog) => dialog.accept());
  const [response] = await Promise.all([
    page.waitForResponse((candidate) =>
      candidate.request().method() === 'POST'
      && new URL(candidate.url()).pathname.match(/^\/admin\/master\/referensi\/agama\/\d+$/),
    { timeout: 15000 }),
    rows.first().getByRole('button', { name: 'Hapus' }).click(),
  ]);
  if (![302, 303].includes(response.status())) {
    throw new Error(`Synthetic reference delete returned HTTP ${response.status()}.`);
  }
  return rowCount;
}

async function login(page) {
  await page.goto(`${baseUrl}/masuk`);
  await page.locator('input[name="username"]').fill('demo_admin');
  await page.locator('input[name="password"]').fill(password);
  await page.getByRole('button', { name: 'Masuk' }).click();
  await page.waitForURL((url) => url.pathname === '/admin', { timeout: 15000 });
  const dashboard = await page.goto(`${baseUrl}/admin`, { waitUntil: 'domcontentloaded' });
  if (!dashboard || dashboard.status() !== 200 || new URL(page.url()).pathname !== '/admin') {
    throw new Error(
      `Admin dashboard returned HTTP ${dashboard ? dashboard.status() : 'N/A'} at ${new URL(page.url()).pathname}.`,
    );
  }
  return dashboard.status();
}

async function main() {
  const browser = await chromium.launch({ headless: true });
  const context = await browser.newContext();
  const page = await context.newPage();
  const pageErrors = [];
  const syntheticReferenceNames = [];
  page.on('pageerror', (error) => pageErrors.push(error.message));

  try {
    const loginStatus = await login(page);
    record('admin-login', loginStatus === 200, { status: loginStatus });

    const dashboardText = await page.locator('body').innerText();
    const dashboardHasRequiredSections = [
      'Dashboard Admin',
      'Cadangan terakhir',
      'Akun per role',
      'Ketersediaan layanan',
      'Pengumuman aktif',
      'Kelola pengguna',
      'Log login',
      'Jejak audit',
    ].every((text) => dashboardText.includes(text));
    record('admin-dashboard-kpi-sections-and-quick-links',
      dashboardHasRequiredSections,
      { requiredContentVisible: dashboardHasRequiredSections });

    const loginLog = await page.goto(`${baseUrl}/kepsek/log-login`, { waitUntil: 'domcontentloaded' });
    const loginLogVisible = loginLog.status() === 200
      && await page.getByRole('heading', { name: 'Log Login' }).count() === 1;
    record('login-log-page-loads', loginLogVisible, { status: loginLog.status() });

    const filteredLog = await page.goto(
      `${baseUrl}/kepsek/log-login?cari=demo_admin&hasil=berhasil`,
      { waitUntil: 'domcontentloaded' },
    );
    const matchingLogin = page.locator('tbody tr').filter({ hasText: 'demo_admin' });
    record('login-log-filters-by-user-and-result',
      filteredLog.status() === 200 && await matchingLogin.count() > 0,
      { status: filteredLog.status(), matches: await matchingLogin.count() });

    const quotedLog = await page.goto(
      `${baseUrl}/kepsek/log-login?cari=${encodeURIComponent("' OR '1'='1")}`,
      { waitUntil: 'domcontentloaded' },
    );
    const quotedRows = page.locator('tbody tr');
    const quotedSearchSafe = quotedLog.status() === 200
      && await quotedRows.count() === 1
      && (await quotedRows.first().innerText()).includes('Belum ada catatan login');
    record('login-log-quoted-search-does-not-expand-results', quotedSearchSafe, {
      status: quotedLog.status(),
      rows: await quotedRows.count(),
      emptyState: quotedSearchSafe,
    });

    const auditPage = await page.goto(`${baseUrl}/kepsek/audit`, { waitUntil: 'domcontentloaded' });
    record('audit-log-page-loads', auditPage.status() === 200
      && await page.getByRole('heading', { name: 'Jejak Audit' }).count() === 1,
    { status: auditPage.status() });

    const settingsPage = await page.goto(`${baseUrl}/kepsek/pengaturan`, {
      waitUntil: 'domcontentloaded',
    });
    const settingsVisible = settingsPage.status() === 200
      && await page.getByRole('heading', { name: 'Pengaturan Sistem' }).count() === 1
      && await page.locator('input[name="max_login_gagal"]').count() === 1;
    record('technical-settings-page-loads-read-only', settingsVisible, {
      status: settingsPage.status(),
      settingsFieldVisible: await page.locator('input[name="max_login_gagal"]').count() === 1,
    });

    const references = await page.goto(`${baseUrl}/admin/master/referensi`, {
      waitUntil: 'domcontentloaded',
    });
    record('reference-data-default-tab-loads-read-only',
      references.status() === 200
        && await page.getByRole('heading', { name: 'Data Referensi' }).count() === 1,
      { status: references.status() });

    const provinces = await page.goto(`${baseUrl}/admin/master/referensi/provinsi`, {
      waitUntil: 'domcontentloaded',
    });
    record('reference-data-province-tab-loads-read-only',
      provinces.status() === 200
        && await page.getByRole('heading', { name: 'Data Referensi' }).count() === 1,
      { status: provinces.status() });

    const referencePath = '/admin/master/referensi/agama';
    const referenceName = `Uji E2E ${Date.now()}`;
    const updatedReferenceName = `${referenceName} Diperbarui`;
    syntheticReferenceNames.push(referenceName, updatedReferenceName);
    await page.goto(`${baseUrl}${referencePath}`, { waitUntil: 'domcontentloaded' });
    await page.locator('summary').filter({ hasText: 'Tambah Agama' }).click();
    const createForm = page.locator('details form[method="POST"]');
    await createForm.locator('input[name="nama_agama"]').fill(referenceName);
    const [createResponse] = await Promise.all([
      page.waitForResponse((candidate) =>
        candidate.request().method() === 'POST'
        && new URL(candidate.url()).pathname === referencePath,
      { timeout: 15000 }),
      page.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 15000 }),
      createForm.getByRole('button', { name: 'Simpan' }).click(),
    ]);
    const createRedirect = new URL(createResponse.headers().location || '/', baseUrl).pathname;
    const createdRow = page.locator('tbody tr').filter({ hasText: referenceName });
    const referenceCreated = [302, 303].includes(createResponse.status())
      && createRedirect === referencePath
      && await createdRow.count() === 1;
    record('reference-add-synthetic-row', referenceCreated, {
      status: createResponse.status(),
      redirectPath: createRedirect,
      matchingRows: await createdRow.count(),
    });

    if (referenceCreated) {
      await createdRow.getByRole('button', { name: 'Ubah' }).click();
      const editRow = createdRow.locator('xpath=following-sibling::tr[1]');
      await editRow.locator('input[name="nama_agama"]').fill(updatedReferenceName);
      const [updateResponse] = await Promise.all([
        page.waitForResponse((candidate) =>
          candidate.request().method() === 'POST'
          && new URL(candidate.url()).pathname.match(/^\/admin\/master\/referensi\/agama\/\d+$/),
        { timeout: 15000 }),
        page.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 15000 }),
        editRow.getByRole('button', { name: 'Simpan' }).click(),
      ]);
      const updatedRow = page.locator('tbody tr').filter({ hasText: updatedReferenceName });
      record('reference-update-synthetic-row', [302, 303].includes(updateResponse.status())
        && await updatedRow.count() === 1, {
        status: updateResponse.status(),
        matchingRows: await updatedRow.count(),
      });

      const deletedCount = await submitReferenceDelete(page, referencePath, updatedReferenceName);
      await page.goto(
        `${baseUrl}${referencePath}?cari=${encodeURIComponent(updatedReferenceName)}`,
        { waitUntil: 'domcontentloaded' },
      );
      const remainingRows = await page.locator('tbody tr').filter({ hasText: updatedReferenceName }).count();
      record('reference-delete-synthetic-row', deletedCount === 1 && remainingRows === 0
        && (await page.locator('tbody tr').first().innerText()).includes('Belum ada data.'), {
        deletedRows: deletedCount,
        remainingRows,
      });
      if (remainingRows === 0) syntheticReferenceNames.length = 0;
    }

    const announcements = await page.goto(`${baseUrl}/pengumuman`, { waitUntil: 'domcontentloaded' });
    const announcementHeading = await page.getByRole('heading', { name: 'Pengumuman' }).count() === 1;
    const managementControls = await page.locator(
      'form[data-announcement-target-form], form[action*="/arsip"]',
    ).count();
    record('announcement-page-loads-read-only-for-admin',
      announcements.status() === 200 && announcementHeading && managementControls === 0,
      {
        status: announcements.status(),
        headingVisible: announcementHeading,
        managementForms: managementControls,
      });

    record('browser-page-errors', pageErrors.length === 0, { count: pageErrors.length });
  } catch (error) {
    record('runner-exception', false, { message: error.message });
  } finally {
    if (syntheticReferenceNames.length > 0) {
      try {
        for (const name of syntheticReferenceNames) {
          await submitReferenceDelete(page, '/admin/master/referensi/agama', name);
        }
        await page.goto(
          `${baseUrl}/admin/master/referensi/agama?cari=${encodeURIComponent('Uji E2E')}`,
          { waitUntil: 'domcontentloaded' },
        );
        const remaining = await page.locator('tbody tr').filter({ hasText: 'Uji E2E' }).count();
        record('reference-test-data-cleanup', remaining === 0
          && (await page.locator('tbody tr').first().innerText()).includes('Belum ada data.'), {
          remainingRows: remaining,
        });
      } catch (error) {
        record('reference-test-data-cleanup', false, { message: error.message });
      }
    }
    await context.close();
    await browser.close();
  }

  const failures = results.filter((item) => item.result !== 'PASS').length;
  console.log(JSON.stringify({
    summary: true,
    database,
    tests: results.length,
    passed: results.length - failures,
    failures,
    exit_code: failures === 0 ? 0 : 1,
  }));
  if (failures > 0) process.exitCode = 1;
}

main().catch((error) => {
  console.error(`admin-log-announcement-browser-smoke=ERROR ${error.message}`);
  process.exitCode = 1;
});
