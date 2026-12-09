const assert = require('node:assert/strict');
const path = require('node:path');

const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8081';
const nodeModules = process.env.PLAYWRIGHT_NODE_MODULES;
const password = process.env.DEMO_ROLE_PASSWORD;
const reportId = process.env.E2E_TEST_REPORT_ID;
const signatureId = process.env.E2E_TEST_SIGNATURE_ID;

if (!nodeModules || !password || !reportId || !signatureId) {
  throw new Error('Required scratch-only credentials or record IDs are unavailable; no login was attempted.');
}

const { chromium } = require(path.join(nodeModules, 'playwright'));

(async () => {
  const browser = await chromium.launch({ headless: true });
  const context = await browser.newContext();
  const page = await context.newPage();
  const pageErrors = [];
  page.on('pageerror', (error) => pageErrors.push(error.message));

  try {
    await page.goto(`${baseUrl}/masuk`);
    await page.locator('input[name="username"]').fill('demo_admin');
    await page.locator('input[name="password"]').fill(password);
    await page.getByRole('button', { name: 'Masuk' }).click();
    await page.waitForURL((url) => url.pathname === '/admin', { timeout: 15000 });
    const csrfToken = await page.locator('input[name="_token"]').first().getAttribute('value');
    assert.ok(csrfToken, 'The authenticated page did not expose a CSRF token for safe denied-write checks.');

    const protectedRoutes = [
      { name: 'grade-entry', path: '/guru/nilai' },
      { name: 'report-queue', path: '/tu/rapor/alur' },
      { name: 'official-report-pdf', path: `/tu/rapor/${reportId}/pdf` },
      { name: 'document-identity-and-seal', path: '/tu/identitas-dokumen' },
      { name: 'signature-management', path: '/kepsek/tanda-tangan' },
      { name: 'signature-file-preview', path: `/kepsek/tanda-tangan/${signatureId}/pratinjau` },
    ];

    for (const route of protectedRoutes) {
      const response = await page.goto(`${baseUrl}${route.path}`);
      assert.ok(response, `${route.name} did not return an HTTP response.`);
      assert.ok(
        [403, 404].includes(response.status()),
        `${route.name} returned unexpected HTTP ${response.status()}.`
      );
      console.log(`admin_${route.name}=PASS status=${response.status()}`);
    }

    const deniedWrites = [
      { name: 'grade-write', method: 'POST', path: '/guru/nilai' },
      { name: 'report-submit-write', method: 'POST', path: '/tu/rapor/ajukan' },
      { name: 'report-release-write', method: 'POST', path: '/tu/rapor/rilis' },
      { name: 'document-identity-update', method: 'PUT', path: '/tu/identitas-dokumen' },
      { name: 'signature-create', method: 'POST', path: '/kepsek/tanda-tangan' },
    ];

    for (const route of deniedWrites) {
      const status = await page.evaluate(async ({ method, path, token }) => {
        const response = await fetch(path, {
          method,
          credentials: 'same-origin',
          headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': token,
          },
          body: JSON.stringify({}),
        });

        return response.status;
      }, { method: route.method, path: route.path, token: csrfToken });
      assert.ok(
        [403, 404].includes(status),
        `${route.name} returned unexpected HTTP ${status}.`
      );
      console.log(`admin_${route.name}=PASS status=${status}`);
    }

    assert.deepEqual(pageErrors, [], 'The browser emitted a page error.');
    console.log(`admin_sensitive_routes=PASS checks=${protectedRoutes.length + deniedWrites.length} page_errors=0`);
  } catch (error) {
    console.error(`admin_sensitive_routes=FAIL reason=${error.message}`);
    process.exitCode = 1;
  } finally {
    await context.close();
    await browser.close();
  }
})();
