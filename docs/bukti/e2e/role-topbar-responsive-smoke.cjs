const path = require('node:path');
const { chromium } = require(path.join(process.env.PLAYWRIGHT_NODE_MODULES, 'playwright'));

const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8096';
const password = process.env.DEMO_ROLE_PASSWORD;
const accounts = [
  ['demo_admin', '/admin'],
  ['demo_kepsek', '/kepsek'],
  ['demo_pks_kurikulum', '/kurikulum'],
  ['demo_pks_kesiswaan', '/kesiswaan'],
  ['demo_pks_sarpras', '/sarpras'],
  ['demo_tu', '/tu'],
  ['demo_wali_kelas', '/wali'],
  ['demo_guru_mapel', '/guru'],
  ['demo_siswa', '/siswa'],
];

if (!password || !process.env.PLAYWRIGHT_NODE_MODULES) {
  throw new Error('DEMO_ROLE_PASSWORD and PLAYWRIGHT_NODE_MODULES must be set.');
}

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
    for (const [username, expectedPath] of accounts) {
      const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
      const page = await context.newPage();

      try {
        const loginPage = await page.goto(`${baseUrl}/masuk`);
        await page.locator('input[name="username"]').fill(username);
        await page.locator('input[name="password"]').fill(password);
        await Promise.all([
          page.waitForURL((url) => url.pathname === expectedPath, { waitUntil: 'domcontentloaded' }),
          page.getByRole('button', { name: 'Masuk' }).click(),
        ]);
        check(`${username}_login`, loginPage?.status() === 200
          && new URL(page.url()).pathname === expectedPath);

        const header = page.locator('header').first();
        const notification = header.locator('a[aria-label^="Notifikasi ("]');
        const desktopLayout = await header.evaluate((element) => {
          const bounds = (selector) => {
            const node = element.querySelector(selector);
            if (!node) return null;
            const rect = node.getBoundingClientRect();
            return { left: rect.left, right: rect.right };
          };
          return {
            viewportWidth: window.innerWidth,
            headerWidth: element.clientWidth,
            headerScrollWidth: element.scrollWidth,
            brand: bounds('.min-w-0.leading-tight'),
            actions: bounds('.ml-auto.flex'),
          };
        });
        check(`${username}_desktop_controls`,
          await header.isVisible()
            && await notification.isVisible()
            && await header.locator('.hidden.text-right').isVisible()
            && await header.locator('.grid.size-10').isVisible()
            && await header.locator('#sbToggle').isVisible());
        check(`${username}_desktop_geometry`,
          desktopLayout.headerScrollWidth <= desktopLayout.headerWidth
            && desktopLayout.brand
            && desktopLayout.actions
            && desktopLayout.brand.right <= desktopLayout.actions.left,
        JSON.stringify(desktopLayout));

        await page.setViewportSize({ width: 390, height: 844 });
        await page.waitForTimeout(250);
        const mobileLayout = await header.evaluate((element) => {
          const bounds = (selector) => {
            const node = element.querySelector(selector);
            if (!node) return null;
            const rect = node.getBoundingClientRect();
            return { left: rect.left, right: rect.right };
          };
          return {
            viewportWidth: window.innerWidth,
            headerWidth: element.clientWidth,
            headerScrollWidth: element.scrollWidth,
            brand: bounds('.min-w-0.leading-tight'),
            actions: bounds('.ml-auto.flex'),
          };
        });
        const roleForm = header.locator('form[action$="/ganti-role"]');
        check(`${username}_mobile_controls`,
          await header.locator('#sbBtn').isVisible()
            && await notification.isVisible()
            && await header.locator('.grid.size-10').isVisible()
            && !await header.locator('.hidden.text-right').isVisible()
            && (await roleForm.count() === 0 || !await roleForm.isVisible()));
        check(`${username}_mobile_geometry`,
          mobileLayout.headerScrollWidth <= mobileLayout.headerWidth
            && mobileLayout.brand
            && mobileLayout.actions
            && mobileLayout.brand.right <= mobileLayout.actions.left,
        JSON.stringify(mobileLayout));

      } catch (error) {
        failures++;
        console.log(`${username}_flow=FAIL reason=${error.message}`);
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
  console.error(`role-topbar-responsive-smoke=FAIL reason=${error.message}`);
  process.exitCode = 1;
});
