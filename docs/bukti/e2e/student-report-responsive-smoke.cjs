const path = require('node:path');
const nodeModules = process.env.PLAYWRIGHT_NODE_MODULES;

if (!nodeModules) {
  throw new Error('PLAYWRIGHT_NODE_MODULES is required.');
}

const { chromium } = require(path.join(nodeModules, 'playwright'));
const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8087';
const database = process.env.E2E_EXPECTED_DATABASE;
const password = process.env.DEMO_ROLE_PASSWORD;
const outputDirectory = path.resolve(
  process.env.E2E_SCREENSHOT_DIRECTORY || path.join('docs', 'bukti', 'e2e'),
);
const targetUrl = new URL(baseUrl);

if (targetUrl.protocol !== 'http:' || !['127.0.0.1', 'localhost'].includes(targetUrl.hostname)
  || targetUrl.port !== '8087' || !database || !database.startsWith('msbd_scratch_') || !password) {
  throw new Error('A local server on port 8087 and a named scratch database are required.');
}

const results = [];

function record(name, passed, details = {}) {
  results.push({ name, result: passed ? 'PASS' : 'FAIL', ...details });
  console.log(JSON.stringify(results[results.length - 1]));
}

(async () => {
  const browser = await chromium.launch({ headless: true });
  const context = await browser.newContext({
    viewport: { width: 1440, height: 1000 },
  });

  try {
    const page = await context.newPage();
    await page.goto(`${baseUrl}/masuk`, { waitUntil: 'domcontentloaded' });
    await page.locator('input[name="username"]').fill('demo_siswa_rapor');
    await page.locator('input[name="password"]').fill(password);
    await page.getByRole('button', { name: 'Masuk' }).click();
    await page.waitForURL((url) => url.pathname === '/siswa', { timeout: 15000 });

    const desktop = await page.goto(`${baseUrl}/siswa/rapor`, {
      waitUntil: 'domcontentloaded',
    });
    const desktopMetrics = await page.evaluate(() => ({
      viewportWidth: window.innerWidth,
      documentWidth: document.documentElement.scrollWidth,
      reportHeading: document.querySelector('.report-main-title')?.textContent?.trim() || '',
    }));
    await page.screenshot({
      path: path.join(outputDirectory, 'student-report-desktop-20261209.png'),
      fullPage: true,
    });
    record('student-report-desktop-layout', desktop.status() === 200
      && desktopMetrics.documentWidth <= desktopMetrics.viewportWidth
      && desktopMetrics.reportHeading === 'LAPORAN HASIL BELAJAR', {
      status: desktop.status(),
      ...desktopMetrics,
    });

    await page.setViewportSize({ width: 390, height: 844 });
    await page.reload({ waitUntil: 'domcontentloaded' });
    const mobileMetrics = await page.evaluate(() => {
      const scroller = document.querySelector('.report-content .report-academic .overflow-x-auto');
      return {
        viewportWidth: window.innerWidth,
        documentWidth: document.documentElement.scrollWidth,
        tableViewportWidth: scroller?.clientWidth || 0,
        tableContentWidth: scroller?.scrollWidth || 0,
        tableOverflow: scroller ? getComputedStyle(scroller).overflowX : '',
      };
    });
    await page.screenshot({
      path: path.join(outputDirectory, 'student-report-mobile-20261209.png'),
      fullPage: true,
    });
    record('student-report-mobile-layout', mobileMetrics.documentWidth <= mobileMetrics.viewportWidth
      && mobileMetrics.tableViewportWidth > 0
      && mobileMetrics.tableContentWidth > mobileMetrics.tableViewportWidth
      && ['auto', 'scroll'].includes(mobileMetrics.tableOverflow), mobileMetrics);
  } finally {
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
    screenshots: [
      path.join(outputDirectory, 'student-report-desktop-20261209.png'),
      path.join(outputDirectory, 'student-report-mobile-20261209.png'),
    ],
    exit_code: failures === 0 ? 0 : 1,
  }));
  if (failures > 0) process.exitCode = 1;
})().catch((error) => {
  console.error(`student-report-responsive-smoke=ERROR ${error.message}`);
  process.exit(1);
});
