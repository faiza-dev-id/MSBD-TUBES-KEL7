const path = require('node:path');
const nodeModules = process.env.PLAYWRIGHT_NODE_MODULES;

if (!nodeModules) {
  throw new Error('PLAYWRIGHT_NODE_MODULES is required.');
}

const { chromium } = require(path.join(nodeModules, 'playwright'));
const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8087';
const database = process.env.E2E_EXPECTED_DATABASE;
const password = process.env.DEMO_ROLE_PASSWORD;
const documentId = process.env.E2E_TEST_DOCUMENT_ID;
const targetUrl = new URL(baseUrl);

if (targetUrl.protocol !== 'http:' || !['127.0.0.1', 'localhost'].includes(targetUrl.hostname)
  || targetUrl.port !== '8087' || !database || !database.startsWith('msbd_scratch_')
  || !password || !documentId || !/^\d+$/.test(documentId)) {
  throw new Error('A local scratch server and a synthetic document fixture are required.');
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
  const contexts = [];

  try {
    const guest = await browser.newContext();
    contexts.push(guest);
    const guestResponse = await guest.request.get(
      `${baseUrl}/siswa/dokumen/${documentId}/preview`,
      { maxRedirects: 0 },
    );
    record('guest-cannot-preview-student-document', guestResponse.status() === 404, {
      status: guestResponse.status(),
    });

    const owner = await login(browser, 'demo_siswa', '/siswa');
    contexts.push(owner);
    const profile = await owner.request.get(`${baseUrl}/siswa/profil`, { maxRedirects: 0 });
    const profileText = await profile.text();
    record('owner-profile-lists-own-synthetic-document',
      profile.status() === 200 && profileText.includes('e2e-synthetic.pdf'), {
        status: profile.status(),
        filenameVisible: profileText.includes('e2e-synthetic.pdf'),
      });

    const inline = await owner.request.get(
      `${baseUrl}/siswa/dokumen/${documentId}/preview`,
      { maxRedirects: 0 },
    );
    const inlineBytes = await inline.body();
    const inlineDisposition = inline.headers()['content-disposition'] || '';
    record('owner-can-preview-own-private-pdf',
      inline.status() === 200
        && (inline.headers()['content-type'] || '').includes('application/pdf')
        && inlineBytes.subarray(0, 4).toString() === '%PDF'
        && inlineDisposition.includes('inline'), {
        status: inline.status(),
        contentType: inline.headers()['content-type'] || '',
        bytes: inlineBytes.length,
        disposition: inlineDisposition.startsWith('inline') ? 'inline' : 'other',
      });

    const download = await owner.request.get(
      `${baseUrl}/siswa/dokumen/${documentId}/preview?download=1`,
      { maxRedirects: 0 },
    );
    const downloadBytes = await download.body();
    const downloadDisposition = download.headers()['content-disposition'] || '';
    record('owner-can-download-own-private-pdf',
      download.status() === 200
        && (download.headers()['content-type'] || '').includes('application/pdf')
        && downloadBytes.subarray(0, 4).toString() === '%PDF'
        && downloadDisposition.startsWith('attachment'), {
        status: download.status(),
        contentType: download.headers()['content-type'] || '',
        bytes: downloadBytes.length,
        disposition: downloadDisposition.startsWith('attachment') ? 'attachment' : 'other',
      });

    const otherStudent = await login(browser, 'demo_siswa_rapor', '/siswa');
    contexts.push(otherStudent);
    const otherResponse = await otherStudent.request.get(
      `${baseUrl}/siswa/dokumen/${documentId}/preview`,
      { maxRedirects: 0 },
    );
    record('other-student-cannot-preview-private-document',
      otherResponse.status() === 403 || otherResponse.status() === 404, {
        status: otherResponse.status(),
        expected: '403 or 404',
      });

    const tu = await login(browser, 'demo_tu', '/tu');
    contexts.push(tu);
    const tuResponse = await tu.request.get(
      `${baseUrl}/siswa/dokumen/${documentId}/preview`,
      { maxRedirects: 0 },
    );
    record('tu-cannot-use-student-only-preview-route', tuResponse.status() === 404, {
      status: tuResponse.status(),
    });
  } finally {
    for (const context of contexts) await context.close();
    await browser.close();
  }

  const failures = results.filter((result) => result.result !== 'PASS').length;
  console.log(JSON.stringify({
    summary: true,
    database,
    tests: results.length,
    passed: results.length - failures,
    failures,
    exit_code: failures === 0 ? 0 : 1,
  }));
  if (failures > 0) process.exitCode = 1;
})().catch((error) => {
  console.error(`student-document-preview-browser-smoke=ERROR ${error.message}`);
  process.exit(1);
});
