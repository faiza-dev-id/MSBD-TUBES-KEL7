const path = require('node:path');
const { chromium } = require(path.join(process.env.PLAYWRIGHT_NODE_MODULES, 'playwright'));

const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8094';
const password = process.env.DEMO_ROLE_PASSWORD;

if (!password || !process.env.PLAYWRIGHT_NODE_MODULES) {
  throw new Error('DEMO_ROLE_PASSWORD and PLAYWRIGHT_NODE_MODULES must be set.');
}

(async () => {
  const browser = await chromium.launch({ headless: true });
  let failures = 0;
  const check = (name, passed, details = '') => {
    console.log(`${name}=${passed ? 'PASS' : 'FAIL'}${details ? ` ${details}` : ''}`);
    if (!passed) failures++;
  };

  try {
    const context = await browser.newContext();
    const page = await context.newPage();

    await page.goto(`${baseUrl}/masuk`);
    await page.locator('input[name="username"]').fill('demo_kepsek');
    await page.locator('input[name="password"]').fill(password);
    await Promise.all([
      page.waitForURL((url) => url.pathname === '/kepsek', { waitUntil: 'domcontentloaded' }),
      page.getByRole('button', { name: 'Masuk' }).click(),
    ]);
    check('login_kepsek', new URL(page.url()).pathname === '/kepsek');

    const roleOptions = await page.locator('#role_aktif option').evaluateAll((options) =>
      options.map((option) => option.value)
    );
    check(
      'multi_role_options',
      ['kepsek', 'wali_kelas', 'guru_mapel'].every((role) => roleOptions.includes(role)),
      `count=${roleOptions.length}`
    );

    await page.locator('#role_aktif').selectOption('guru_mapel');
    await Promise.all([
      page.waitForURL((url) => url.pathname === '/guru', { waitUntil: 'domcontentloaded' }),
      page.getByRole('button', { name: 'Ganti' }).click(),
    ]);
    check('switch_to_guru_mapel', new URL(page.url()).pathname === '/guru');
    check('active_role_readback', await page.locator('#role_aktif').inputValue() === 'guru_mapel');

    const directKepsek = await page.goto(`${baseUrl}/kepsek`);
    const kepsekRoleAfterDirectAccess = directKepsek?.status() === 200
      ? await page.locator('#role_aktif').inputValue()
      : 'unavailable';
    check(
      'direct_assigned_role_auto_selection',
      directKepsek?.status() === 200 && kepsekRoleAfterDirectAccess === 'kepsek',
      `status=${directKepsek?.status()} role=${kepsekRoleAfterDirectAccess}`
    );

    const directGuru = await page.goto(`${baseUrl}/guru`);
    const guruRoleAfterDirectAccess = directGuru?.status() === 200
      ? await page.locator('#role_aktif').inputValue()
      : 'unavailable';
    check(
      'direct_guru_role_auto_selection',
      directGuru?.status() === 200 && guruRoleAfterDirectAccess === 'guru_mapel',
      `status=${directGuru?.status()} role=${guruRoleAfterDirectAccess}`
    );
    await page.locator('#role_aktif').selectOption('kepsek');
    await Promise.all([
      page.waitForURL((url) => url.pathname === '/kepsek', { waitUntil: 'domcontentloaded' }),
      page.getByRole('button', { name: 'Ganti' }).click(),
    ]);
    check('switch_back_to_kepsek', new URL(page.url()).pathname === '/kepsek');

    const logoutResponsePromise = page.waitForResponse((response) =>
      new URL(response.url()).pathname === '/keluar'
      && response.request().method() === 'POST'
    );
    await Promise.all([
      page.waitForURL((url) => url.pathname === '/masuk', { waitUntil: 'domcontentloaded' }),
      page.getByRole('button', { name: 'Keluar' }).click(),
    ]);
    const logoutResponse = await logoutResponsePromise;
    check('logout_redirect', new URL(page.url()).pathname === '/masuk');
    check('logout_no_store', /no-store/.test(logoutResponse.headers()['cache-control'] || ''));
    check(
      'protected_route_denied_after_logout',
      (await page.goto(`${baseUrl}/kepsek`))?.status() === 404
    );
    await context.close();
  } finally {
    await browser.close();
  }

  console.log(`checks=10 failures=${failures}`);
  process.exitCode = failures === 0 ? 0 : 1;
})().catch((error) => {
  console.error(`role-switch-logout-smoke=FAIL reason=${error.message}`);
  process.exitCode = 1;
});
