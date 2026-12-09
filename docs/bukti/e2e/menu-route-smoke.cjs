const assert = require('node:assert/strict');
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
  ['demo_guru_mapel', '/guru'],
  ['demo_siswa', '/siswa'],
];

if (!password) {
  throw new Error('DEMO_ROLE_PASSWORD is unavailable; no login was attempted.');
}

(async () => {
  const browser = await chromium.launch({ headless: true });
  let failures = 0;
  let routesChecked = 0;

  try {
    for (const [username, expectedPath] of accounts) {
      const context = await browser.newContext();
      const page = await context.newPage();

      try {
        await page.goto(`${baseUrl}/masuk`);
        await page.locator('input[name="username"]').fill(username);
        await page.locator('input[name="password"]').fill(password);
        await page.getByRole('button', { name: 'Masuk' }).click();
        await page.waitForURL((url) => url.pathname === expectedPath, { timeout: 15000 });

        const links = await page.locator('#sbNav a[href]').evaluateAll((anchors) =>
          anchors.map((anchor) => ({
            href: anchor.href,
            label: anchor.innerText.trim().replace(/\s+/g, ' '),
          }))
        );
        const uniqueLinks = [...new Map(links.map((link) => [link.href, link])).values()];
        assert.ok(uniqueLinks.length > 0, `${username} has no visible sidebar links.`);

        for (const link of uniqueLinks) {
          const target = new URL(link.href);
          assert.equal(target.origin, new URL(baseUrl).origin, 'Sidebar link escaped the application origin.');
          const response = await page.goto(target.toString(), { waitUntil: 'domcontentloaded' });
          const body = await page.locator('body').innerText();
          routesChecked++;

          if (response.status() !== 200 || !body.trim() || body.includes('Terjadi Kesalahan')) {
            failures++;
            console.log(`${username} route=${target.pathname} label=${link.label} status=${response.status()} result=FAIL`);
          } else {
            console.log(`${username} route=${target.pathname} label=${link.label} status=200 result=PASS`);
          }
        }

        console.log(`${username} sidebar_routes=${uniqueLinks.length}`);
      } catch (error) {
        failures++;
        console.log(`${username}=FAIL reason=${error.message}`);
      } finally {
        await context.close();
      }
    }
  } finally {
    await browser.close();
  }

  console.log(`sidebar_routes_checked=${routesChecked} failures=${failures}`);
  process.exitCode = failures === 0 ? 0 : 1;
})().catch((error) => {
  console.error(`menu-route-smoke=FAIL reason=${error.message}`);
  process.exitCode = 1;
});
