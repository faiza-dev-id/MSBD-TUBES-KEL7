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

const results = [];

function record(name, result, details = {}) {
  results.push({ name, result, ...details });
  console.log(JSON.stringify(results[results.length - 1]));
}

(async () => {
  const browser = await chromium.launch({ headless: true });
  const guest = await browser.newContext();
  let context;
  let tuContext;

  try {
    const guestResponse = await guest.request.get(`${baseUrl}/siswa/profil`, {
      maxRedirects: 0,
    });
    const guestLocation = guestResponse.headers()['location'] || '';
    record('guest-cannot-view-student-profile',
      guestResponse.status() === 404
        || ([302, 303].includes(guestResponse.status()) && guestLocation.includes('/masuk'))
        ? 'PASS' : 'FAIL', {
        status: guestResponse.status(),
        denied: guestResponse.status() === 404 || guestLocation.includes('/masuk'),
      });

    context = await browser.newContext();
    const page = await context.newPage();
    await page.goto(`${baseUrl}/masuk`, { waitUntil: 'domcontentloaded' });
    await page.locator('input[name="username"]').fill('demo_siswa_rapor');
    await page.locator('input[name="password"]').fill(password);
    await page.getByRole('button', { name: 'Masuk' }).click();
    await page.waitForURL((url) => url.pathname === '/siswa', { timeout: 15000 });

    const response = await page.goto(`${baseUrl}/siswa/profil`, {
      waitUntil: 'domcontentloaded',
    });
    const text = (await page.locator('body').innerText()).replace(/\s+/g, ' ');
    const profileSectionsPresent = text.includes('Profil Siswa')
      && text.includes('Rincian data master saat ini')
      && text.includes('Dokumen PPDB');
    record('student-profile-page-renders-own-profile-sections',
      response.status() === 200 && profileSectionsPresent ? 'PASS' : 'FAIL', {
        status: response.status(),
        expectedSectionsPresent: profileSectionsPresent,
      });

    tuContext = await browser.newContext();
    const tuPage = await tuContext.newPage();
    await tuPage.goto(`${baseUrl}/masuk`, { waitUntil: 'domcontentloaded' });
    await tuPage.locator('input[name="username"]').fill('demo_tu');
    await tuPage.locator('input[name="password"]').fill(password);
    await tuPage.getByRole('button', { name: 'Masuk' }).click();
    await tuPage.waitForURL((url) => url.pathname === '/tu', { timeout: 15000 });
    const staffResponse = await tuContext.request.get(`${baseUrl}/siswa/profil`, {
      maxRedirects: 0,
    });
    record('tu-cannot-view-student-profile-route', staffResponse.status() === 404
      ? 'PASS' : 'FAIL', {
      status: staffResponse.status(),
    });

    const photoInputs = await page.locator('input[type="file"]').count();
    const photoActions = await page.locator('a, button').evaluateAll((elements) =>
      elements.filter((element) => /\b(unggah|upload|pas foto)\b/i.test(element.innerText || '')).length,
    );
    record('student-profile-photo-upload-control',
      photoInputs > 0 || photoActions > 0 ? 'AVAILABLE' : 'GAP', {
        fileInputs: photoInputs,
        uploadActions: photoActions,
        detail: 'No photo-upload control is present on the student profile page.',
      });
  } finally {
    if (context) await context.close();
    if (tuContext) await tuContext.close();
    await guest.close();
    await browser.close();
  }

  const failures = results.filter((result) => result.result === 'FAIL').length;
  const gaps = results.filter((result) => result.result === 'GAP').length;
  console.log(JSON.stringify({
    summary: true,
    database,
    checks: results.length,
    failures,
    gaps,
    exit_code: failures === 0 ? 0 : 1,
  }));
  if (failures > 0) process.exitCode = 1;
})().catch((error) => {
  console.error(`student-profile-browser-smoke=ERROR ${error.message}`);
  process.exit(1);
});
