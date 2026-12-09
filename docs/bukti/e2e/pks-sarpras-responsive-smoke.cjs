const assert = require('node:assert/strict');
const path = require('node:path');
const { chromium } = require(path.join(process.env.PLAYWRIGHT_NODE_MODULES, 'playwright'));

const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8081';
const password = process.env.DEMO_ROLE_PASSWORD;

if (!password) {
  throw new Error('DEMO_ROLE_PASSWORD is unavailable; no login was attempted.');
}

async function checkViewport(browser, viewport, label) {
  const context = await browser.newContext({ viewport });
  const page = await context.newPage();
  const pageErrors = [];
  page.on('pageerror', (error) => pageErrors.push(error.message));

  try {
    await page.goto(`${baseUrl}/masuk`);
    await page.locator('input[name="username"]').fill('demo_pks_sarpras');
    await page.locator('input[name="password"]').fill(password);
    await page.getByRole('button', { name: 'Masuk' }).click();
    await page.waitForURL((url) => url.pathname === '/sarpras', { timeout: 15000 });

    const response = await page.goto(`${baseUrl}/sarpras/kondisi-kelas`);
    assert.equal(response.status(), 200);
    const layout = await page.evaluate(() => {
      const container = document.querySelector('.overflow-x-auto');
      const table = container?.querySelector('table');

      return {
        viewportWidth: window.innerWidth,
        documentWidth: document.documentElement.scrollWidth,
        containerWidth: container?.clientWidth ?? 0,
        containerScrollWidth: container?.scrollWidth ?? 0,
        containerOverflowX: container ? getComputedStyle(container).overflowX : '',
        tableWidth: table?.scrollWidth ?? 0,
        rows: document.querySelectorAll('[data-sarpras-condition-row]').length,
      };
    });

    assert.ok(layout.rows > 0, 'No active class condition rows are rendered.');
    assert.ok(layout.tableWidth >= 1050, 'The condition table does not retain its expected minimum width.');
    assert.ok(layout.documentWidth <= viewport.width, 'The page overflows horizontally outside its scroll container.');
    assert.deepEqual(pageErrors, [], 'The browser emitted a page error.');
    if (viewport.width < 600) {
      assert.ok(layout.containerScrollWidth > layout.containerWidth, 'The mobile condition table cannot scroll horizontally.');
      assert.ok(['auto', 'scroll'].includes(layout.containerOverflowX), 'The mobile table wrapper does not allow horizontal scrolling.');
    }

    await page.screenshot({
      path: path.join('docs', 'bukti', 'e2e', `pks-sarpras-condition-${label}-20261209.png`),
      fullPage: true,
    });
    console.log(`sarpras_responsive_${label}=PASS ${JSON.stringify(layout)}`);
  } finally {
    await context.close();
  }
}

(async () => {
  const browser = await chromium.launch({ headless: true });

  try {
    await checkViewport(browser, { width: 1440, height: 900 }, 'desktop');
    await checkViewport(browser, { width: 390, height: 844 }, 'mobile');
    console.log('sarpras_responsive_smoke=PASS checks=2');
  } catch (error) {
    console.error(`sarpras_responsive_smoke=FAIL reason=${error.message}`);
    process.exitCode = 1;
  } finally {
    await browser.close();
  }
})();
