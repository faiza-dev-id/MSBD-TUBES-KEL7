const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require(path.join(process.env.PLAYWRIGHT_NODE_MODULES, 'playwright'));

const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8096';
const password = process.env.DEMO_ROLE_PASSWORD;
const outputDir = process.env.E2E_ROLE_VISUAL_DIR;
const accounts = [
  ['admin', 'demo_admin', '/admin'],
  ['kepsek', 'demo_kepsek', '/kepsek'],
  ['pks-kurikulum', 'demo_pks_kurikulum', '/kurikulum'],
  ['pks-kesiswaan', 'demo_pks_kesiswaan', '/kesiswaan'],
  ['pks-sarpras', 'demo_pks_sarpras', '/sarpras'],
  ['tu', 'demo_tu', '/tu'],
  ['wali-kelas', 'demo_wali_kelas', '/wali'],
  ['guru-mapel', 'demo_guru_mapel', '/guru'],
  ['siswa', 'demo_siswa', '/siswa'],
];

if (!process.env.PLAYWRIGHT_NODE_MODULES || !password || !outputDir) {
  throw new Error('PLAYWRIGHT_NODE_MODULES, DEMO_ROLE_PASSWORD, and E2E_ROLE_VISUAL_DIR are required.');
}

fs.mkdirSync(outputDir, { recursive: true });

(async () => {
  const browser = await chromium.launch({ headless: true });
  let checks = 0;
  let failures = 0;
  const check = (name, passed, details = '') => {
    checks++;
    console.log(`${name}=${passed ? 'PASS' : 'FAIL'}${details ? ` ${details}` : ''}`);
    if (!passed) failures++;
  };

  try {
    for (const [slug, username, expectedPath] of accounts) {
      const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
      const page = await context.newPage();
      const pageErrors = [];
      page.on('pageerror', (error) => pageErrors.push(error.message));

      try {
        const loginResponse = await page.goto(`${baseUrl}/masuk`, { waitUntil: 'domcontentloaded' });
        await page.locator('input[name="username"]').fill(username);
        await page.locator('input[name="password"]').fill(password);
        await Promise.all([
          page.waitForURL((url) => url.pathname === expectedPath, { waitUntil: 'domcontentloaded' }),
          page.getByRole('button', { name: 'Masuk' }).click(),
        ]);
        await page.waitForTimeout(250);

        const header = page.locator('header').first();
        const desktop = await header.evaluate((element) => {
          const brand = element.querySelector('.min-w-0.leading-tight')?.getBoundingClientRect();
          const actions = element.querySelector('.ml-auto.flex')?.getBoundingClientRect();
          return {
            width: element.clientWidth,
            scrollWidth: element.scrollWidth,
            brandRight: brand?.right ?? null,
            actionsLeft: actions?.left ?? null,
          };
        });
        const desktopPassed = loginResponse?.status() === 200
          && new URL(page.url()).pathname === expectedPath
          && await header.isVisible()
          && desktop.scrollWidth <= desktop.width
          && desktop.brandRight !== null
          && desktop.actionsLeft !== null
          && desktop.brandRight <= desktop.actionsLeft;
        const desktopScreenshot = path.join(outputDir, `${slug}-desktop.png`);
        await page.screenshot({ path: desktopScreenshot, clip: { x: 0, y: 0, width: 1440, height: 76 } });
        check(`${slug}_desktop`,
          desktopPassed,
          `http=${loginResponse?.status()} route=${new URL(page.url()).pathname} ${JSON.stringify(desktop)}`);

        await page.setViewportSize({ width: 390, height: 844 });
        await page.waitForTimeout(300);
        const mobile = await header.evaluate((element) => {
          const brand = element.querySelector('.min-w-0.leading-tight')?.getBoundingClientRect();
          const actions = element.querySelector('.ml-auto.flex')?.getBoundingClientRect();
          return {
            width: element.clientWidth,
            scrollWidth: element.scrollWidth,
            brandRight: brand?.right ?? null,
            actionsLeft: actions?.left ?? null,
          };
        });
        const mobilePassed = mobile.scrollWidth <= mobile.width
          && mobile.brandRight !== null
          && mobile.actionsLeft !== null
          && mobile.brandRight <= mobile.actionsLeft;
        const mobileScreenshot = path.join(outputDir, `${slug}-mobile.png`);
        await page.screenshot({ path: mobileScreenshot, clip: { x: 0, y: 0, width: 390, height: 76 } });
        check(`${slug}_mobile`, mobilePassed, JSON.stringify(mobile));
        check(`${slug}_no_page_errors`, pageErrors.length === 0, `errors=${pageErrors.length}`);
      } catch (error) {
        failures++;
        console.log(`${slug}_flow=FAIL reason=${error.message}`);
      } finally {
        await context.close();
      }
    }
  } finally {
    await browser.close();
  }

  console.log(`roles=${accounts.length} checks=${checks} failures=${failures}`);
  process.exitCode = failures === 0 ? 0 : 1;
})().catch((error) => {
  console.error(`role-topbar-visual-review=FAIL reason=${error.message}`);
  process.exitCode = 1;
});
