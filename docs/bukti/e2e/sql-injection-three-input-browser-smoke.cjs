const path = require('node:path');
const { chromium } = require(path.join(process.env.PLAYWRIGHT_NODE_MODULES, 'playwright'));

const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8081';
const password = process.env.DEMO_ROLE_PASSWORD;
const database = process.env.E2E_EXPECTED_DATABASE;

if (!database?.startsWith('msbd_scratch_') || !password) {
  throw new Error('Scratch database and demo password are required.');
}

async function login(browser, username, dashboard) {
  const context = await browser.newContext();
  const page = await context.newPage();
  await page.goto(`${baseUrl}/masuk`);
  await page.locator('input[name="username"]').fill(username);
  await page.locator('input[name="password"]').fill(password);
  await page.getByRole('button', { name: 'Masuk' }).click();
  await page.waitForURL((url) => url.pathname === dashboard, { timeout: 15000 });
  return { context, page };
}

(async () => {
  const browser = await chromium.launch({ headless: true });
  const results = [];
  let failures = 0;

  function record(name, passed, details = {}) {
    results.push({ name, result: passed ? 'PASS' : 'FAIL', ...details });
    console.log(JSON.stringify(results.at(-1)));
    if (!passed) failures++;
  }

  try {
    const admin = await login(browser, 'demo_admin', '/admin');
    try {
      const injected = encodeURIComponent("' OR '1'='1");
      const loginLog = await admin.page.goto(
        `${baseUrl}/kepsek/log-login?cari=${injected}`,
        { waitUntil: 'domcontentloaded' },
      );
      const rows = await admin.page.locator('tbody tr').count();
      record('sql-injection-login-log-search', loginLog.status() === 200 && rows <= 1, {
        status: loginLog.status(),
        rows,
      });

      const reference = await admin.page.goto(
        `${baseUrl}/admin/master/referensi/agama?cari=${injected}`,
        { waitUntil: 'domcontentloaded' },
      );
      const referenceRows = await admin.page.locator('tbody tr').count();
      record('sql-injection-reference-search', reference.status() === 200 && referenceRows <= 1, {
        status: reference.status(),
        rows: referenceRows,
      });
    } finally {
      await admin.context.close();
    }

    const tu = await login(browser, 'demo_tu', '/tu');
    try {
      const injected = encodeURIComponent("' OR '1'='1");
      const studentSearch = await tu.page.goto(
        `${baseUrl}/tu/siswa?cari=${injected}`,
        { waitUntil: 'domcontentloaded' },
      );
      const rows = await tu.page.locator('tbody tr').count();
      record('sql-injection-tu-student-search', studentSearch.status() === 200 && rows <= 1, {
        status: studentSearch.status(),
        rows,
      });
    } finally {
      await tu.context.close();
    }
  } finally {
    await browser.close();
  }

  console.log(JSON.stringify({
    summary: true,
    database,
    checks: results.length,
    failures,
    exit_code: failures === 0 ? 0 : 1,
  }));
  if (failures > 0) process.exitCode = 1;
})().catch((error) => {
  console.error(`sql-injection-browser-smoke=FAIL reason=${error.message}`);
  process.exitCode = 1;
});
