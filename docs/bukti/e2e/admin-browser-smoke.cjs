const assert = require('node:assert/strict');
const crypto = require('node:crypto');
const path = require('node:path');
const { chromium } = require(path.join(process.env.PLAYWRIGHT_NODE_MODULES, 'playwright'));

const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8081';
const password = process.env.DEMO_ROLE_PASSWORD;

if (!password) {
  throw new Error('DEMO_ROLE_PASSWORD is unavailable; no login was attempted.');
}

const adminPages = [
  ['/admin', 'Dashboard'],
  ['/kepsek/pengguna', 'Manajemen Pengguna'],
  ['/kepsek/pengguna/tambah', 'Tambah Pengguna'],
  ['/kepsek/staf', 'Staf'],
  ['/kepsek/admin/impor-data-master', 'Impor Data Master'],
  ['/kepsek/reset-sandi', 'Reset Sandi Akun'],
  ['/kepsek/pengaturan', 'Pengaturan'],
  ['/kepsek/log-login', 'Log'],
  ['/kepsek/audit', 'Audit'],
  ['/admin/master/referensi', 'Referensi'],
  ['/pengumuman', 'Pengumuman'],
];

async function removeTestUser(page, username) {
  await page.goto(`${baseUrl}/kepsek/pengguna?cari=${encodeURIComponent(username)}`);
  const userRow = page.locator('tbody tr').filter({ hasText: username });
  if (await userRow.count() === 0) {
    return false;
  }

  await userRow.getByRole('button', { name: 'Hapus', exact: true }).click();
  const dialog = page.locator('dialog[open]');
  const [deleteResponse] = await Promise.all([
    page.waitForResponse((response) =>
      response.request().method() === 'POST'
      && /\/kepsek\/pengguna\/\d+$/.test(new URL(response.url()).pathname)),
    dialog.getByRole('button', { name: 'Hapus permanen' }).click(),
  ]);
  assert.ok([302, 303].includes(deleteResponse.status()), `Delete returned HTTP ${deleteResponse.status()}.`);
  await page.goto(`${baseUrl}/kepsek/pengguna?cari=${encodeURIComponent(username)}`);
  assert.equal(await page.locator('tbody tr').filter({ hasText: username }).count(), 0, 'Deleted test account remained in the user list.');
  return true;
}

async function deactivateTestUser(page, username) {
  await page.goto(`${baseUrl}/kepsek/pengguna?cari=${encodeURIComponent(username)}`);
  const userRow = page.locator('tbody tr').filter({ hasText: username });
  if (await userRow.count() === 0) {
    return false;
  }

  const [statusResponse] = await Promise.all([
    page.waitForResponse((response) =>
      response.request().method() === 'POST'
      && /\/kepsek\/pengguna\/\d+\/status$/.test(new URL(response.url()).pathname)),
    userRow.getByRole('button', { name: 'Nonaktifkan', exact: true }).click(),
  ]);
  assert.ok([302, 303].includes(statusResponse.status()), `Deactivate returned HTTP ${statusResponse.status()}.`);
  await page.goto(`${baseUrl}/kepsek/pengguna?cari=${encodeURIComponent(username)}`);
  const refreshedRow = page.locator('tbody tr').filter({ hasText: username });
  await refreshedRow.waitFor({ state: 'visible', timeout: 10000 });
  assert.ok((await refreshedRow.innerText()).includes('Nonaktif'), 'The test account was not marked inactive.');
  return true;
}

(async () => {
  const browser = await chromium.launch({ headless: true });
  const context = await browser.newContext();
  const page = await context.newPage();
  const username = process.env.E2E_ADMIN_TEST_USERNAME || `uji_r1_${Date.now()}`;
  const cleanupOnly = process.env.E2E_ADMIN_CLEANUP_ONLY === '1';
  const resetOnly = process.env.E2E_ADMIN_RESET_ONLY === '1';
  const deactivateOnly = process.env.E2E_ADMIN_DEACTIVATE_ONLY === '1';
  const pagesOnly = process.env.E2E_ADMIN_PAGES_ONLY === '1';
  let cleanupNeeded = false;
  let generatedPassword;

  page.on('dialog', (dialog) => dialog.accept());

  try {
    await page.goto(`${baseUrl}/masuk`);
    await page.locator('input[name="username"]').fill('demo_admin');
    await page.locator('input[name="password"]').fill(password);
    await page.getByRole('button', { name: 'Masuk' }).click();
    await page.waitForURL((url) => url.pathname === '/admin', { timeout: 15000 });
    console.log('admin-login=PASS route=/admin');

    if (resetOnly) {
      await page.goto(`${baseUrl}/kepsek/reset-sandi?cari=${encodeURIComponent(username)}`);
      const resetRow = page.locator('tbody tr').filter({ hasText: username });
      await resetRow.waitFor({ state: 'visible', timeout: 10000 });
      const [resetResponse] = await Promise.all([
        page.waitForResponse((response) =>
          response.request().method() === 'POST'
          && /\/(kepsek|tu)\/reset-sandi\/\d+$/.test(new URL(response.url()).pathname)),
        resetRow.getByRole('button', { name: 'Reset sandi' }).click(),
      ]);
      const resetPath = new URL(resetResponse.url()).pathname;
      console.log(`admin-reset-response route=${resetPath} status=${resetResponse.status()}`);
      assert.equal(resetResponse.status(), 200, `Admin reset returned HTTP ${resetResponse.status()} at ${resetPath}.`);
      return;
    }

    if (deactivateOnly) {
      assert.ok(await deactivateTestUser(page, username), `Test user ${username} was not found to deactivate.`);
      console.log('admin-test-data-deactivation=PASS');
      return;
    }

    if (cleanupOnly) {
      assert.ok(await removeTestUser(page, username), `Test user ${username} was not found for cleanup.`);
      console.log('admin-test-data-cleanup=PASS');
      return;
    }

    for (const [route, marker] of adminPages) {
      const response = await page.goto(`${baseUrl}${route}`, { waitUntil: 'domcontentloaded' });
      const body = await page.locator('body').innerText();
      assert.equal(response.status(), 200, `${route} returned HTTP ${response.status()}`);
      assert.ok(body.trim().length > 0, `${route} rendered an empty page`);
      assert.ok(!body.includes('Terjadi Kesalahan'), `${route} rendered an application error`);
      assert.ok(body.includes(marker), `${route} did not render expected text: ${marker}`);
      console.log(`admin-page=PASS route=${route} status=${response.status()} marker=${marker}`);
    }

    if (pagesOnly) {
      console.log(`admin-pages-tested=${adminPages.length}`);
      return;
    }

    await page.goto(`${baseUrl}/kepsek/pengguna/tambah`);
    await page.locator('input[name="nama"]').fill('Guru Uji R1');
    await page.locator('input[name="username"]').fill(username);
    await page.locator('select[name="id_role"]').selectOption({ label: 'Wali Kelas' });
    await page.locator('input[name="nip"]').fill(`UJI-${Date.now()}`);
    const rumpun = page.locator('select[name="id_rumpun"]');
    assert.ok((await rumpun.locator('option').count()) > 1, 'No subject-group option is available for the test teacher.');
    await rumpun.selectOption({ index: 1 });
    const initialPassword = `${crypto.randomBytes(18).toString('hex')}Aa1!`;
    await page.locator('input[name="password"]').fill(initialPassword);
    cleanupNeeded = true;
    await Promise.all([
      page.waitForURL((url) => url.pathname === '/kepsek/pengguna', { timeout: 15000 }),
      page.getByRole('button', { name: 'Simpan' }).click(),
    ]);

    await page.goto(`${baseUrl}/kepsek/pengguna?cari=${encodeURIComponent(username)}`);
    let userRow = page.locator('tbody tr').filter({ hasText: username });
    await userRow.waitFor({ state: 'visible', timeout: 10000 });
    console.log('admin-user-create-readback=PASS');

    await page.goto(`${baseUrl}/kepsek/reset-sandi?cari=${encodeURIComponent(username)}`);
    const resetRow = page.locator('tbody tr').filter({ hasText: username });
    await resetRow.waitFor({ state: 'visible', timeout: 10000 });
    const [resetResponse] = await Promise.all([
      page.waitForResponse((response) =>
        response.request().method() === 'POST'
        && /\/(kepsek|tu)\/reset-sandi\/\d+$/.test(new URL(response.url()).pathname)),
      resetRow.getByRole('button', { name: 'Reset sandi' }).click(),
    ]);
    assert.equal(
      resetResponse.status(),
      200,
      `Admin password reset returned HTTP ${resetResponse.status()} at ${new URL(resetResponse.url()).pathname}.`,
    );
    generatedPassword = await page.locator('span.font-mono').innerText();
    assert.match(generatedPassword, /^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]{10}$/, 'Generated reset password did not match the documented format.');
    console.log('admin-password-reset=PASS generated-password-not-logged');

    const userContext = await browser.newContext();
    try {
      const userPage = await userContext.newPage();
      await userPage.goto(`${baseUrl}/masuk`);
      await userPage.locator('input[name="username"]').fill(username);
      await userPage.locator('input[name="password"]').fill(generatedPassword);
      await userPage.getByRole('button', { name: 'Masuk' }).click();
      await userPage.waitForURL((url) => url.pathname === '/wali', { timeout: 15000 });
      console.log('admin-reset-password-login=PASS route=/wali');
    } finally {
      await userContext.close();
    }

    assert.ok(await removeTestUser(page, username), `Test user ${username} was not found for deletion.`);
    cleanupNeeded = false;
    console.log('admin-user-delete-readback=PASS');
  } catch (error) {
    console.error(`admin-browser=FAIL reason=${error.message}`);
    process.exitCode = 1;
  } finally {
    if (cleanupNeeded) {
      assert.ok(await removeTestUser(page, username), `Cleanup did not find test user ${username}.`);
      console.log('admin-test-data-cleanup=PASS');
    }
    await context.close();
    await browser.close();
  }
})().catch((error) => {
  console.error(`admin-browser=FAIL reason=${error.message}`);
  process.exitCode = 1;
});
