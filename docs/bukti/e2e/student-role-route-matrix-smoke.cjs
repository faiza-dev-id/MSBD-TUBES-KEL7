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
const studentRoutes = [
  '/siswa/profil',
  '/siswa/konfirmasi',
  '/siswa/pengajuan-perubahan',
  '/siswa/jadwal',
  '/siswa/kehadiran',
  '/siswa/rapor',
];
const accounts = [
  ['demo_admin', '/admin', 404],
  ['demo_kepsek', '/kepsek', 404],
  ['demo_pks_kurikulum', '/kurikulum', 404],
  ['demo_pks_kesiswaan', '/kesiswaan', 404],
  ['demo_pks_sarpras', '/sarpras', 404],
  ['demo_tu', '/tu', 404],
  ['demo_wali_kelas', '/wali', 404],
  ['demo_wali_kelas_2', '/wali', 404],
  ['demo_guru_mapel', '/guru', 404],
  ['demo_guru_fisika', '/guru', 404],
  ['demo_guru_inggris', '/guru', 404],
  ['demo_guru_mandarin', '/guru', 404],
  ['demo_guru_informatika', '/guru', 404],
  ['demo_guru_agama', '/guru', 404],
  ['demo_guru_pancasila', '/guru', 404],
  ['demo_siswa', '/siswa', 200],
  ['demo_siswa_rapor', '/siswa', 200],
];

if (targetUrl.protocol !== 'http:' || !['127.0.0.1', 'localhost'].includes(targetUrl.hostname)
  || targetUrl.port !== '8087' || !database || !database.startsWith('msbd_scratch_') || !password) {
  throw new Error('A local server on port 8087 and a named scratch database are required.');
}

const results = [];

function record(name, passed, details = {}) {
  results.push({ name, result: passed ? 'PASS' : 'FAIL', ...details });
  console.log(JSON.stringify(results[results.length - 1]));
}

async function login(browser, username, dashboard) {
  const context = await browser.newContext();
  const page = await context.newPage();
  await page.goto(`${baseUrl}/masuk`, { waitUntil: 'domcontentloaded' });
  await page.locator('input[name="username"]').fill(username);
  await page.locator('input[name="password"]').fill(password);
  await page.getByRole('button', { name: 'Masuk' }).click();
  await page.waitForURL((url) => url.pathname === dashboard, { timeout: 15000 });
  return context;
}

(async () => {
  const browser = await chromium.launch({ headless: true });

  try {
    const guest = await browser.newContext();
    for (const route of studentRoutes) {
      const response = await guest.request.get(`${baseUrl}${route}`, { maxRedirects: 0 });
      record(`guest-${route}`, response.status() === 404, {
        status: response.status(),
        expectedStatus: 404,
      });
    }
    await guest.close();

    for (const [username, dashboard, expectedStatus] of accounts) {
      const context = await login(browser, username, dashboard);
      try {
        for (const route of studentRoutes) {
          const response = await context.request.get(`${baseUrl}${route}`, {
            maxRedirects: 0,
          });
          record(`${username}-${route}`, response.status() === expectedStatus, {
            status: response.status(),
            expectedStatus,
          });
        }
      } finally {
        await context.close();
      }
    }
  } finally {
    await browser.close();
  }

  const failures = results.filter((result) => result.result !== 'PASS').length;
  console.log(JSON.stringify({
    summary: true,
    database,
    routes: studentRoutes.length,
    contexts: accounts.length + 1,
    tests: results.length,
    passed: results.length - failures,
    failures,
    exit_code: failures === 0 ? 0 : 1,
  }));
  if (failures > 0) process.exitCode = 1;
})().catch((error) => {
  console.error(`student-role-route-matrix-smoke=ERROR ${error.message}`);
  process.exit(1);
});
