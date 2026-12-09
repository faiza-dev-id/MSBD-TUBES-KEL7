const assert = require('node:assert/strict');
const crypto = require('node:crypto');
const path = require('node:path');
const { chromium } = require(path.join(process.env.PLAYWRIGHT_NODE_MODULES, 'playwright'));

const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8127';
const database = process.env.E2E_EXPECTED_DATABASE;
const password = process.env.DEMO_ROLE_PASSWORD;
const targetUrl = new URL(baseUrl);

if (targetUrl.protocol !== 'http:'
  || !['127.0.0.1', 'localhost'].includes(targetUrl.hostname)
  || targetUrl.port !== '8127'
  || !database?.startsWith('msbd_scratch_')
  || !password) {
  throw new Error('A local test server, named scratch database, and demo password are required.');
}

const suffix = `${Date.now()}_${crypto.randomBytes(3).toString('hex')}`;
const originalTitle = `Pengumuman fiktif ${suffix}`;
const updatedTitle = `Pengumuman diperbarui fiktif ${suffix}`;
const originalBody = `Isi awal untuk uji fiktif ${suffix}`;
const updatedBody = `Isi setelah perubahan untuk uji fiktif ${suffix}`;
const results = [];

function record(name, passed, details = {}) {
  results.push({ name, result: passed ? 'PASS' : 'FAIL', ...details });
  console.log(JSON.stringify(results[results.length - 1]));
}

async function login(page) {
  await page.goto(`${baseUrl}/masuk`, { waitUntil: 'domcontentloaded' });
  await page.locator('input[name="username"]').fill('demo_pks_sarpras');
  await page.locator('input[name="password"]').fill(password);
  await page.getByRole('button', { name: 'Masuk' }).click();
  await page.waitForURL((url) => url.pathname === '/sarpras', { timeout: 15000 });
}

(async () => {
  const browser = await chromium.launch({ headless: true });
  const page = await browser.newPage();
  let created = false;
  let archived = false;

  try {
    await login(page);
    let response = await page.goto(`${baseUrl}/pengumuman`, { waitUntil: 'domcontentloaded' });
    assert.equal(response.status(), 200);
    const form = page.locator('[data-announcement-target-form]');
    await form.locator('input[name="judul"]').fill(originalTitle);
    await form.locator('textarea[name="isi"]').fill(originalBody);
    await form.locator('[data-announcement-all-targets]').check();
    created = true;
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
      form.getByRole('button', { name: 'Simpan pengumuman' }).click(),
    ]);
    let article = page.locator('article').filter({ hasText: originalTitle });
    await article.waitFor({ state: 'visible', timeout: 10000 });
    record('create-and-read-back', true, { title: originalTitle });

    await article.getByRole('link', { name: 'Ubah' }).click();
    await page.waitForURL((url) => /\/pengumuman\/\d+\/edit$/.test(url.pathname), { timeout: 15000 });
    const editForm = page.locator('[data-announcement-target-form]');
    assert.equal(await editForm.locator('input[name="judul"]').inputValue(), originalTitle);
    assert.equal(await editForm.locator('textarea[name="isi"]').inputValue(), originalBody);
    assert.equal(await editForm.locator('[data-announcement-all-targets]').isChecked(), true);
    await editForm.locator('input[name="judul"]').fill(updatedTitle);
    await editForm.locator('textarea[name="isi"]').fill(updatedBody);
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
      editForm.getByRole('button', { name: 'Perbarui pengumuman' }).click(),
    ]);
    article = page.locator('article').filter({ hasText: updatedTitle });
    await article.waitFor({ state: 'visible', timeout: 10000 });
    await article.getByText(updatedBody, { exact: true }).waitFor({ state: 'visible' });
    record('edit-and-read-back', true, { title: updatedTitle, targets: 'all users retained' });

    page.once('dialog', (dialog) => dialog.accept());
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
      article.getByRole('button', { name: 'Arsipkan' }).click(),
    ]);
    await article.getByText('Arsip', { exact: true }).waitFor({ state: 'visible', timeout: 10000 });
    assert.equal(await article.getByRole('link', { name: 'Ubah' }).count(), 0);
    archived = true;
    record('archive-test-announcement', true);
  } catch (error) {
    record('browser-flow', false, { message: error.message });
    process.exitCode = 1;
  } finally {
    if (created && !archived) {
      try {
        let currentUrl = new URL(page.url());
        let editMatch = currentUrl.pathname.match(/^\/pengumuman\/(\d+)\/edit$/);
        if (!editMatch) {
          if (currentUrl.pathname !== '/pengumuman') {
            await page.goto(`${baseUrl}/pengumuman`);
          }
          const row = page.locator('article').filter({ hasText: originalTitle });
          if (await row.count()) {
            await row.getByRole('link', { name: 'Ubah' }).click();
            await page.waitForURL((url) => /\/pengumuman\/\d+\/edit$/.test(url.pathname));
            currentUrl = new URL(page.url());
            editMatch = currentUrl.pathname.match(/^\/pengumuman\/(\d+)\/edit$/);
          }
        }

        if (editMatch) {
          const token = await page.locator('[data-announcement-target-form] input[name="_token"]').inputValue();
          await page.request.post(`${baseUrl}/pengumuman/${editMatch[1]}/arsip`, {
            form: { _token: token, _method: 'PATCH' },
          });
        }
      } catch (cleanupError) {
        console.error(`scratch-only cleanup failed: ${cleanupError.message}`);
      }
    }

    await browser.close();
    console.log(JSON.stringify({
      summary: { passed: results.filter((result) => result.result === 'PASS').length,
        failed: results.filter((result) => result.result === 'FAIL').length },
    }));
  }
})();
