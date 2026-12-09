const crypto = require('node:crypto');
const path = require('node:path');
const nodeModules = process.env.PLAYWRIGHT_NODE_MODULES;

if (!nodeModules) {
  throw new Error('PLAYWRIGHT_NODE_MODULES is required.');
}

const { chromium } = require(path.join(nodeModules, 'playwright'));
const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8087';
const database = process.env.E2E_EXPECTED_DATABASE;
const password = process.env.DEMO_ROLE_PASSWORD;
const targetUrl = new URL(baseUrl);

if (targetUrl.protocol !== 'http:' || !['127.0.0.1', 'localhost'].includes(targetUrl.hostname)
  || targetUrl.port !== '8087' || !database || !database.startsWith('msbd_scratch_') || !password) {
  throw new Error('A local server on port 8087 and a named scratch database are required.');
}

const suffix = `${Date.now()}_${crypto.randomBytes(3).toString('hex')}`;
const username = `uji_e2e_${suffix}`;
const accountName = `Akun Uji E2E ${suffix}`;
const initialPassword = `Uji-${crypto.randomBytes(12).toString('hex')}`;
const results = [];
let accountCreated = false;
let accountDeleted = false;

function record(name, passed, details = {}) {
  results.push({ name, result: passed ? 'PASS' : 'FAIL', ...details });
  console.log(JSON.stringify(results[results.length - 1]));
}

async function login(page) {
  await page.goto(`${baseUrl}/masuk`, { waitUntil: 'domcontentloaded' });
  await page.locator('input[name="username"]').fill('demo_admin');
  await page.locator('input[name="password"]').fill(password);
  await page.getByRole('button', { name: 'Masuk' }).click();
  await page.waitForURL((url) => url.pathname === '/admin', { timeout: 15000 });
}

async function findAccountRow(page) {
  await page.goto(`${baseUrl}/kepsek/pengguna?cari=${encodeURIComponent(username)}`, {
    waitUntil: 'domcontentloaded',
  });
  return page.locator('tbody tr').filter({ hasText: username });
}

async function removeAccount(page) {
  const row = await findAccountRow(page);
  if (await row.count() === 0) return false;

  await row.getByRole('button', { name: 'Hapus' }).click();
  const dialog = row.locator('dialog');
  await dialog.waitFor({ state: 'visible', timeout: 5000 });
  if (!(await dialog.innerText()).includes(username)) {
    throw new Error('Konfirmasi penghapusan tidak menyebut akun uji yang tepat.');
  }
  await dialog.getByRole('button', { name: 'Hapus permanen' }).click();
  await page.getByText('Akun pengguna berhasil dihapus secara permanen.').waitFor({
    timeout: 15000,
  });
  return true;
}

(async () => {
  const browser = await chromium.launch({ headless: true });
  const context = await browser.newContext();

  try {
    const page = await context.newPage();
    await login(page);

    const pageResponse = await page.goto(`${baseUrl}/kepsek/pengguna/tambah`, {
      waitUntil: 'domcontentloaded',
    });
    if (pageResponse.status() !== 200) {
      throw new Error(`Form tambah akun returned HTTP ${pageResponse.status()}.`);
    }

    await page.locator('input[name="nama"]').fill(accountName);
    await page.locator('input[name="username"]').fill(username);
    await page.locator('select[name="id_role"]').selectOption({ label: 'Tata Usaha' });
    await page.locator('input[name="password"]').fill(initialPassword);
    accountCreated = true;
    const [createResponse] = await Promise.all([
      page.waitForResponse((response) => response.request().method() === 'POST'
        && new URL(response.url()).pathname === '/kepsek/pengguna/simpan', { timeout: 15000 }),
      page.getByRole('button', { name: 'Simpan' }).click(),
    ]);
    const createStatus = createResponse.status();
    const createLocation = createResponse.headers().location || '';
    if (![302, 303].includes(createStatus)
      || !new URL(createLocation, baseUrl).pathname.endsWith('/kepsek/pengguna')) {
      throw new Error(`Create account POST returned HTTP ${createStatus}.`);
    }
    await page.waitForURL((url) => url.pathname === '/kepsek/pengguna', { timeout: 15000 });
    await page.getByText('Pengguna berhasil ditambahkan.').waitFor({ timeout: 10000 });

    const createdRow = await findAccountRow(page);
    const rowCount = await createdRow.count();
    const rowText = rowCount === 1 ? await createdRow.innerText() : '';
    const creationPassed = rowCount === 1
      && rowText.includes('Tata Usaha')
      && rowText.includes('Aktif');
    record('admin-creates-and-reads-back-test-account', creationPassed, {
      matches: rowCount,
      roleVisible: rowText.includes('Tata Usaha'),
      activeVisible: rowText.includes('Aktif'),
      scratchOnly: true,
    });
    if (!creationPassed) throw new Error('Akun baru tidak tampil dengan peran/status yang diharapkan.');

    const editLink = createdRow.getByRole('link', { name: 'Ubah' });
    const editPath = new URL(await editLink.getAttribute('href'), baseUrl).pathname;
    await editLink.click();
    await page.waitForURL((url) => url.pathname === editPath, { timeout: 10000 });

    const prefilledName = await page.locator('input[name="nama"]').inputValue();
    const prefilledUsername = await page.locator('input[name="username"]').inputValue();
    if (prefilledName !== accountName || prefilledUsername !== username) {
      throw new Error('Form edit tidak menampilkan kembali nama dan username akun uji.');
    }

    const updatedPhone = '08123456789';
    await page.locator('input[name="no_hp"]').fill(updatedPhone);
    const [updateResponse] = await Promise.all([
      page.waitForResponse((response) => response.request().method() === 'POST'
        && new URL(response.url()).pathname === editPath.replace(/\/edit$/, '')),
      page.getByRole('button', { name: 'Simpan Perubahan' }).click(),
    ]);
    const updateStatus = updateResponse.status();
    const updateLocation = updateResponse.headers().location || '';
    const updateRedirectPath = new URL(updateLocation, baseUrl).pathname;
    await page.waitForURL((url) => url.pathname === updateRedirectPath, { timeout: 10000 });
    if (![302, 303].includes(updateStatus)
      || !updateRedirectPath.endsWith('/kepsek/pengguna')) {
      const updateFeedback = await page.locator('body').innerText();
      throw new Error(
        `Update account POST returned HTTP ${updateStatus} to ${updateRedirectPath}: ${updateFeedback.slice(0, 1000)}`
      );
    }

    await page.waitForURL((url) => url.pathname === '/kepsek/pengguna', { timeout: 15000 });
    await page.getByText('Pengguna berhasil diperbarui.').waitFor({ timeout: 10000 });
    const editResponse = await page.goto(`${baseUrl}${editPath}`, { waitUntil: 'domcontentloaded' });
    const storedPhone = await page.locator('input[name="no_hp"]').inputValue();
    const updatePassed = editResponse.status() === 200 && storedPhone === updatedPhone;
    record('admin-updates-and-reads-back-test-account', updatePassed, {
      editStatus: editResponse.status(),
      phoneReadBackMatches: storedPhone === updatedPhone,
      scratchOnly: true,
    });
    if (!updatePassed) throw new Error('Nomor telepon akun tidak tersimpan sesuai nilai uji.');

    const deleted = await removeAccount(page);
    if (!deleted) throw new Error('Akun uji tidak ditemukan untuk penghapusan.');

    const remainingRow = await findAccountRow(page);
    const remainingCount = await remainingRow.count();
    record('admin-deletes-and-reads-back-test-account', remainingCount === 0, {
      remainingMatches: remainingCount,
      scratchOnly: true,
    });
    if (remainingCount !== 0) throw new Error('Akun uji masih muncul setelah penghapusan.');
    accountDeleted = true;
  } catch (error) {
    record('admin-account-workflow-error', false, {
      message: error.message,
      username,
    });
  } finally {
    if (accountCreated && !accountDeleted) {
      try {
        const cleaned = await removeAccount(await context.newPage());
        accountDeleted = true;
        record('cleanup-test-account', true, {
          username,
          accountWasPresent: cleaned,
        });
      } catch (error) {
        record('cleanup-test-account', false, {
          username,
          message: error.message,
        });
      }
    }
    await context.close();
    await browser.close();
  }

  const failures = results.filter((result) => result.result !== 'PASS').length;
  console.log(JSON.stringify({
    summary: true,
    database,
    tests: results.length,
    passed: results.length - failures,
    failures,
    accountDeleted,
    exit_code: failures === 0 && accountDeleted ? 0 : 1,
  }));
  if (failures > 0 || !accountDeleted) process.exitCode = 1;
})().catch((error) => {
  console.error(`admin-account-browser-smoke=ERROR ${error.message}`);
  process.exit(1);
});
