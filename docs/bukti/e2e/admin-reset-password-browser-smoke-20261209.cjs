const crypto = require('node:crypto');
const path = require('node:path');
const { chromium } = require(path.join(process.env.PLAYWRIGHT_NODE_MODULES, 'playwright'));

const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8081';
const database = process.env.E2E_EXPECTED_DATABASE;
const demoPassword = process.env.DEMO_ROLE_PASSWORD;
const results = [];

if (!process.env.PLAYWRIGHT_NODE_MODULES || !database?.startsWith('msbd_scratch_')
  || !demoPassword) {
  throw new Error('Playwright, scratch database, and demo password required; login not attempted.');
}

const base = new URL(baseUrl);
if (base.protocol !== 'http:' || !['127.0.0.1', 'localhost'].includes(base.hostname)
  || base.port !== '8081') {
  throw new Error('A local E2E server on port 8081 is required.');
}

const suffix = `${Date.now()}_${crypto.randomBytes(3).toString('hex')}`;
const username = `uji_e2e_reset_${suffix}`;
const name = `Akun Uji Reset ${suffix}`;
const initialPassword = `Uji-${crypto.randomBytes(12).toString('hex')}`;
let accountCreated = false;
let accountDeleted = false;

function record(step, passed, details = {}) {
  results.push({ step, result: passed ? 'PASS' : 'FAIL', ...details });
  console.log(JSON.stringify(results[results.length - 1]));
}

async function login(page, account, password, expectedPath) {
  const response = await page.goto(`${baseUrl}/masuk`, { waitUntil: 'domcontentloaded' });
  await page.locator('input[name="username"]').fill(account);
  await page.locator('input[name="password"]').fill(password);
  const [loginResponse] = await Promise.all([
    page.waitForResponse((candidate) =>
      candidate.request().method() === 'POST'
      && new URL(candidate.url()).pathname === '/masuk',
    { timeout: 15000 }),
    page.getByRole('button', { name: 'Masuk' }).click(),
  ]);
  const location = loginResponse.headers().location || '';
  const redirectPath = new URL(location, baseUrl).pathname;
  if ([302, 303].includes(loginResponse.status()) && redirectPath !== expectedPath) {
    throw new Error(`Login for ${account} redirected to ${redirectPath}.`);
  }
  await page.waitForURL((url) => url.pathname === expectedPath, {
    waitUntil: 'domcontentloaded',
    timeout: 15000,
  });
  return response.status();
}

async function deleteTestAccount(page) {
  await page.goto(`${baseUrl}/kepsek/pengguna?cari=${encodeURIComponent(username)}`, {
    waitUntil: 'domcontentloaded',
  });
  const row = page.locator('tbody tr').filter({ hasText: username });
  if (await row.count() !== 1) return false;
  await row.getByRole('button', { name: 'Hapus' }).click();
  const dialog = row.locator('dialog');
  await dialog.waitFor({ state: 'visible', timeout: 5000 });
  if (!(await dialog.innerText()).includes(username)) {
    throw new Error('Delete confirmation does not identify the synthetic account.');
  }
  await Promise.all([
    page.getByText('Akun pengguna berhasil dihapus secara permanen.').waitFor({ timeout: 15000 }),
    dialog.getByRole('button', { name: 'Hapus permanen' }).click(),
  ]);
  return true;
}

async function run() {
  const browser = await chromium.launch({ headless: true });
  const adminContext = await browser.newContext();
  const adminPage = await adminContext.newPage();
  let loginContext;

  try {
    const adminLoginStatus = await login(adminPage, 'demo_admin', demoPassword, '/admin');
    record('admin-login', adminLoginStatus === 200, { status: adminLoginStatus });

    await adminPage.goto(`${baseUrl}/kepsek/pengguna/tambah`, { waitUntil: 'domcontentloaded' });
    await adminPage.locator('input[name="nama"]').fill(name);
    await adminPage.locator('input[name="username"]').fill(username);
    await adminPage.locator('select[name="id_role"]').selectOption({ label: 'Tata Usaha' });
    await adminPage.locator('input[name="password"]').fill(initialPassword);
    const [createResponse] = await Promise.all([
      adminPage.waitForResponse((response) =>
        response.request().method() === 'POST'
        && new URL(response.url()).pathname === '/kepsek/pengguna/simpan'),
      adminPage.waitForNavigation({ waitUntil: 'domcontentloaded' }),
      adminPage.getByRole('button', { name: 'Simpan' }).click(),
    ]);
    const createLocation = new URL(createResponse.headers().location || adminPage.url(), baseUrl);
    const created = [302, 303].includes(createResponse.status())
      && createLocation.pathname === '/kepsek/pengguna';
    const createdRow = adminPage.locator('tbody tr').filter({ hasText: username });
    accountCreated = created && await createdRow.count() === 1;
    record('admin-creates-synthetic-tu-account', accountCreated, {
      status: createResponse.status(),
      redirectPath: createLocation.pathname,
      matchingRows: await createdRow.count(),
    });
    if (!accountCreated) throw new Error('Synthetic account creation did not persist.');

    const resetList = await adminPage.goto(
      `${baseUrl}/kepsek/reset-sandi?cari=${encodeURIComponent(username)}`,
      { waitUntil: 'domcontentloaded' }
    );
    const resetRow = adminPage.locator('tbody tr').filter({ hasText: username });
    const resetTargetVisible = resetList.status() === 200 && await resetRow.count() === 1;
    record('admin-finds-reset-target', resetTargetVisible, {
      status: resetList.status(),
      matches: await resetRow.count(),
    });
    if (!resetTargetVisible) throw new Error('Synthetic staff account is missing from reset list.');

    let confirmationAccepted = false;
    adminPage.once('dialog', async (dialog) => {
      confirmationAccepted = dialog.type() === 'confirm';
      await dialog.accept();
    });
    const resetForm = resetRow.locator('form');
    const resetAction = await resetForm.getAttribute('action');
    const resetPath = new URL(resetAction, baseUrl).pathname;
    const [resetResponse] = await Promise.all([
      adminPage.waitForResponse((response) =>
        response.request().method() === 'POST'
        && new URL(response.url()).pathname === resetPath,
        { timeout: 15000 }),
      adminPage.waitForNavigation({ waitUntil: 'domcontentloaded' }),
      resetForm.getByRole('button', { name: 'Reset sandi' }).click(),
    ]);
    const tempPassword = (await adminPage.locator('.font-mono').innerText()).trim();
    const resetValid = resetResponse.status() === 200
      && confirmationAccepted
      && /^[A-Za-z2-9]{10}$/.test(tempPassword)
      && (resetResponse.headers()['cache-control'] || '').includes('no-store')
      && (await adminPage.locator('body').innerText()).includes(username);
    record('admin-resets-account-and-shows-one-time-password', resetValid, {
      status: resetResponse.status(),
      confirmationAccepted,
      temporaryPasswordDisplayed: tempPassword.length === 10,
      noStore: (resetResponse.headers()['cache-control'] || '').includes('no-store'),
      secretRecorded: false,
    });
    if (!resetValid) throw new Error('Reset response did not satisfy one-time password safeguards.');

    loginContext = await browser.newContext();
    const loginPage = await loginContext.newPage();
    const targetLoginStatus = await login(loginPage, username, tempPassword, '/tu');
    const targetDashboardStatus = await loginPage.locator('body').innerText();
    const targetLoginValid = targetLoginStatus === 200
      && targetDashboardStatus.includes('Meja Tata Usaha');
    record('account-can-login-with-reset-password', targetLoginValid, {
      status: targetLoginStatus,
      dashboardVisible: targetDashboardStatus.includes('Meja Tata Usaha'),
      resetPasswordRecorded: false,
    });
    if (!targetLoginValid) throw new Error('Reset credentials did not reach the TU dashboard.');

    await loginContext.close();
    loginContext = null;
    accountDeleted = await deleteTestAccount(adminPage);
    const readBack = await adminPage.goto(
      `${baseUrl}/kepsek/pengguna?cari=${encodeURIComponent(username)}`,
      { waitUntil: 'domcontentloaded' }
    );
    const remaining = await adminPage.locator('tbody tr').filter({ hasText: username }).count();
    const cleanupPassed = accountDeleted && readBack.status() === 200 && remaining === 0;
    record('cleanup-account-and-read-back', cleanupPassed, {
      status: readBack.status(),
      remainingMatches: remaining,
    });
    if (!cleanupPassed) throw new Error('Synthetic account cleanup failed.');
  } catch (error) {
    record('runner-exception', false, { message: error.message });
  } finally {
    if (loginContext) await loginContext.close();
    if (accountCreated && !accountDeleted) {
      try {
        accountDeleted = await deleteTestAccount(adminPage);
        record('cleanup-retry', accountDeleted, { username });
      } catch (error) {
        record('cleanup-retry', false, { message: error.message, username });
      }
    }
    await adminContext.close();
    await browser.close();
  }

  const failures = results.filter((item) => item.result !== 'PASS').length;
  console.log(JSON.stringify({
    summary: true,
    database,
    tests: results.length,
    passed: results.length - failures,
    failures,
    syntheticAccountDeleted: accountDeleted,
    exit_code: failures === 0 && accountDeleted ? 0 : 1,
  }));
  if (failures > 0 || !accountDeleted) process.exitCode = 1;
}

run().catch((error) => {
  console.error(`admin-reset-password-browser-smoke=ERROR ${error.message}`);
  process.exitCode = 1;
});
