const assert = require('node:assert/strict');
const path = require('node:path');
const { chromium } = require(path.join(process.env.PLAYWRIGHT_NODE_MODULES, 'playwright'));

const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8081';
const password = process.env.DEMO_ROLE_PASSWORD;

if (!password) {
  throw new Error('DEMO_ROLE_PASSWORD is unavailable; no login was attempted.');
}

async function saveDrawnSignature(page) {
  await page.goto(`${baseUrl}/kepsek/tanda-tangan`, { waitUntil: 'domcontentloaded' });
  const canvas = page.locator('#signature-canvas');
  const bounds = await canvas.boundingBox();
  assert.ok(bounds, 'Signature canvas is not visible.');
  await page.mouse.move(bounds.x + bounds.width * 0.2, bounds.y + bounds.height * 0.6);
  await page.mouse.down();
  await page.mouse.move(bounds.x + bounds.width * 0.45, bounds.y + bounds.height * 0.35, { steps: 6 });
  await page.mouse.move(bounds.x + bounds.width * 0.7, bounds.y + bounds.height * 0.65, { steps: 6 });
  await page.mouse.up();

  assert.match(await page.locator('#signature-preview').getAttribute('src'), /^data:image\/png;base64,/);
  const navigation = page.waitForNavigation({ waitUntil: 'domcontentloaded' });
  await page.getByRole('button', { name: 'Simpan gambar tanda tangan' }).click();
  await navigation;
  assert.ok((await page.locator('body').innerText()).includes('Tanda tangan berhasil disimpan secara privat.'));

  const preview = page.locator('img[alt="Pratinjau tanda tangan aktif"]');
  await preview.waitFor({ state: 'visible' });
  const response = await page.request.get(await preview.getAttribute('src'));
  const body = await response.body();
  assert.equal(response.status(), 200);
  assert.ok((response.headers()['content-type'] || '').includes('image/png'));
  assert.equal(body.subarray(0, 8).toString('hex'), '89504e470d0a1a0a');
  console.log('kepsek-signature-save-preview-readback=PASS private PNG response verified');
}

(async () => {
  const browser = await chromium.launch({ headless: true });
  const page = await browser.newPage();

  try {
    await page.goto(`${baseUrl}/masuk`);
    await page.locator('input[name="username"]').fill('demo_kepsek');
    await page.locator('input[name="password"]').fill(password);
    await page.getByRole('button', { name: 'Masuk' }).click();
    await page.waitForURL((url) => url.pathname === '/kepsek', { timeout: 15000 });
    console.log('kepsek-login=PASS route=/kepsek');

    await saveDrawnSignature(page);

    page.on('dialog', (dialog) => dialog.accept());
    const navigation = page.waitForNavigation({ waitUntil: 'domcontentloaded' });
    await page.getByRole('button', { name: 'Cabut tanda tangan aktif' }).click();
    await navigation;
    assert.ok((await page.locator('body').innerText()).includes('Belum ada tanda tangan aktif.'));
    assert.equal(await page.locator('img[alt="Pratinjau tanda tangan aktif"]').count(), 0);
    console.log('kepsek-signature-revoke-readback=PASS');

    await saveDrawnSignature(page);
    console.log('kepsek-signature-persistence=PASS');
  } catch (error) {
    console.error(`kepsek-signature-persistence=FAIL reason=${error.message}`);
    process.exitCode = 1;
  } finally {
    await browser.close();
  }
})().catch((error) => {
  console.error(`kepsek-signature-persistence=FAIL reason=${error.message}`);
  process.exitCode = 1;
});
