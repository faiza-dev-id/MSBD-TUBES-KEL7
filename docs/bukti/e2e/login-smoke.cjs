const path = require('node:path');
const { chromium } = require(path.join(process.env.PLAYWRIGHT_NODE_MODULES, 'playwright'));

const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8081';
const password = process.env.DEMO_ROLE_PASSWORD;
const accounts = [
  ['demo_admin', '/admin'],
  ['demo_kepsek', '/kepsek'],
  ['demo_pks_kurikulum', '/kurikulum'],
  ['demo_pks_kesiswaan', '/kesiswaan'],
  ['demo_pks_sarpras', '/sarpras'],
  ['demo_tu', '/tu'],
  ['demo_wali_kelas', '/wali'],
  ['demo_wali_kelas_2', '/wali'],
  ['demo_guru_mapel', '/guru'],
  ['demo_guru_fisika', '/guru'],
  ['demo_guru_inggris', '/guru'],
  ['demo_guru_mandarin', '/guru'],
  ['demo_guru_informatika', '/guru'],
  ['demo_guru_agama', '/guru'],
  ['demo_guru_pancasila', '/guru'],
  ['demo_siswa', '/siswa'],
  ['demo_siswa_rapor', '/siswa'],
];

if (!password) {
  throw new Error('DEMO_ROLE_PASSWORD is unavailable; no login was attempted.');
}

(async () => {
  const browser = await chromium.launch({ headless: true });
  let failures = 0;

  try {
    const invalidContext = await browser.newContext();
    const invalidPage = await invalidContext.newPage();
    await invalidPage.goto(`${baseUrl}/masuk`);
    await invalidPage.locator('input[name="username"]').fill('uji_akun_tidak_ada');
    await invalidPage.locator('input[name="password"]').fill('invalid-password-for-e2e');
    await Promise.all([
      invalidPage.waitForNavigation({ waitUntil: 'domcontentloaded' }),
      invalidPage.getByRole('button', { name: 'Masuk' }).click(),
    ]);
    const invalidAccepted = await invalidPage.locator('body').innerText()
      .then((text) => text.includes('Login gagal. Periksa username dan kata sandi.'));
    if (invalidAccepted) {
      console.log('invalid-login=PASS expected rejection');
    } else {
      failures++;
      console.log(`invalid-login=FAIL url=${new URL(invalidPage.url()).pathname}`);
    }
    await invalidContext.close();

    for (const [username, expectedPath] of accounts) {
      const context = await browser.newContext();
      const page = await context.newPage();
      try {
        await page.goto(`${baseUrl}/masuk`);
        await page.locator('input[name="username"]').fill(username);
        await page.locator('input[name="password"]').fill(password);
        await page.getByRole('button', { name: 'Masuk' }).click();
        await page.waitForURL((url) => url.pathname === expectedPath, { timeout: 15000 });
        const hasApplicationError = await page.locator('body').innerText()
          .then((text) => text.includes('Terjadi Kesalahan'));
        if (hasApplicationError) {
          throw new Error('dashboard rendered the application error page');
        }
        console.log(`${username}=PASS route=${expectedPath}`);
      } catch (error) {
        failures++;
        console.log(`${username}=FAIL route=${expectedPath} reason=${error.message}`);
      } finally {
        await context.close();
      }
    }
  } finally {
    await browser.close();
  }

  console.log(`accounts=${accounts.length} failures=${failures}`);
  process.exitCode = failures === 0 ? 0 : 1;
})().catch((error) => {
  console.error(`browser-smoke=FAIL reason=${error.message}`);
  process.exitCode = 1;
});
