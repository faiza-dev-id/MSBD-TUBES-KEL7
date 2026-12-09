const assert = require('node:assert/strict');
const path = require('node:path');
const { chromium } = require(path.join(process.env.PLAYWRIGHT_NODE_MODULES, 'playwright'));

const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8081';
const password = process.env.DEMO_ROLE_PASSWORD;

if (!password) {
  throw new Error('DEMO_ROLE_PASSWORD is unavailable; no login was attempted.');
}

const pages = [
  ['/kepsek', 'Ringkasan Kepala Sekolah'],
  ['/kepsek/rapor/alur', 'Pilih kelas dan periode'],
  ['/kepsek/tanda-tangan', 'Tanda Tangan Saya'],
  ['/kepsek/mutasi', 'Mutasi'],
  ['/legger', 'Legger Penilaian'],
  ['/kepsek/log-login', 'Log Login'],
  ['/kepsek/audit', 'Jejak Audit'],
  ['/pengumuman', 'Pengumuman'],
  ['/akun/sandi', 'Ganti Kata Sandi'],
];

async function login(page) {
  await page.goto(`${baseUrl}/masuk`);
  await page.locator('input[name="username"]').fill('demo_kepsek');
  await page.locator('input[name="password"]').fill(password);
  await page.getByRole('button', { name: 'Masuk' }).click();
  await page.waitForURL((url) => url.pathname === '/kepsek', { timeout: 15000 });
}

async function verifyApprovalQueue(page) {
  for (const [label, query] of [['berjalan', ''], ['arsip', '?arsip=1']]) {
    await page.goto(`${baseUrl}/kepsek/rapor/alur${query}`);
    const periodValues = await page.locator('#id_periode option').evaluateAll((options) =>
      options.map((option) => option.value).filter(Boolean)
    );
    console.log(`approval-period-options-${label}=${periodValues.length}`);

    const items = page.locator('[data-kelas-item]');
    const total = await items.count();
    console.log(`approval-queue-classes-${label}=${total}`);

    if (total > 0) {
      const search = page.locator('[data-cari-kelas]');
      const firstClassName = (await items.first().locator('.font-semibold').innerText()).trim();
      await search.fill(firstClassName);
      assert.ok(await page.locator('[data-kelas-item]:visible').count() > 0, 'Searching for a queued class hid all results.');

      await search.fill('');
      await page.getByRole('button', { name: 'Pilih semua kelas' }).click();
      assert.equal(await page.locator('[data-kelas-checkbox]:checked').count(), total, 'Select all did not select the queue.');
      await page.getByRole('button', { name: 'Batalkan pilihan' }).click();
      assert.equal(await page.locator('[data-kelas-checkbox]:checked').count(), 0, 'Cancel selection left a class selected.');
      console.log(`approval-queue-filter-select-cancel-${label}=PASS`);
    } else {
      console.log(`approval-queue-filter-select-cancel-${label}=UNVERIFIED empty queue`);
    }

    const classes = await page.locator('#id_kelas option').evaluateAll((options) =>
      options.map((option) => option.value).filter(Boolean)
    );
    if (classes.length && periodValues.length > 1) {
      await page.locator('#id_kelas').selectOption(classes[0]);
      await page.locator('#id_periode').selectOption(periodValues[1]);
      await page.getByRole('button', { name: 'Tampilkan' }).click();
      await page.waitForLoadState('domcontentloaded');
      assert.equal(new URL(page.url()).searchParams.get('id_periode'), periodValues[1], 'Period filter was not applied.');
      console.log(`approval-period-filter-${label}=PASS`);
    } else {
      console.log(`approval-period-filter-${label}=UNVERIFIED insufficient options`);
    }
  }

  const previewLinks = await page.locator('a[href*="/rapor/"][href*="pdf"]').count();
  console.log(`kepsek-report-pdf-preview-links=${previewLinks}`);
}

async function verifyLeggerFilter(page) {
  await page.goto(`${baseUrl}/legger`);
  const classes = await page.locator('#id_kelas option').evaluateAll((options) =>
    options.map((option) => option.value).filter(Boolean)
  );
  const periods = await page.locator('#id_periode option').evaluateAll((options) =>
    options.map((option) => option.value).filter(Boolean)
  );

  if (!classes.length || !periods.length) {
    console.log('legger-class-period-filter=UNVERIFIED missing options');
    return;
  }

  const targetUrl = new URL('/legger', baseUrl);
  targetUrl.searchParams.set('id_kelas', classes[0]);
  targetUrl.searchParams.set('id_periode', periods[0]);
  const response = await page.goto(targetUrl.toString(), { waitUntil: 'domcontentloaded' });
  assert.equal(response.status(), 200, `Legger filter returned HTTP ${response.status()}.`);
  assert.equal(new URL(page.url()).searchParams.get('id_kelas'), classes[0]);
  assert.equal(new URL(page.url()).searchParams.get('id_periode'), periods[0]);
  console.log('legger-class-period-filter=PASS');
}

async function verifySignatureEditor(page) {
  await page.goto(`${baseUrl}/kepsek/tanda-tangan`);
  const activePreview = page.locator('img[alt="Pratinjau tanda tangan aktif"]');
  if (await activePreview.count()) {
    await activePreview.waitFor({ state: 'visible', timeout: 5000 }).catch(() => {});
    const activePreviewLoaded = await activePreview.evaluate((image) =>
      image.complete && image.naturalWidth > 0
    ).catch(() => false);
    console.log(`active-signature-preview=${activePreviewLoaded ? 'PASS' : 'FAIL not-loaded'}`);
  } else {
    console.log('active-signature-preview=NONE');
  }

  const canvas = page.locator('#signature-canvas');
  const bounds = await canvas.boundingBox();
  assert.ok(bounds, 'Signature canvas is not visible.');
  await page.mouse.move(bounds.x + bounds.width * 0.25, bounds.y + bounds.height * 0.5);
  await page.mouse.down();
  await page.mouse.move(bounds.x + bounds.width * 0.55, bounds.y + bounds.height * 0.4, { steps: 5 });
  await page.mouse.up();

  const drawnPixels = await page.evaluate(() => {
    const canvasElement = document.querySelector('#signature-canvas');
    const data = canvasElement.getContext('2d').getImageData(0, 0, canvasElement.width, canvasElement.height).data;
    let count = 0;
    for (let index = 3; index < data.length; index += 4) {
      if (data[index] > 0) count++;
    }
    return count;
  });
  assert.ok(drawnPixels > 0, 'Pointer drawing did not change the signature canvas.');
  assert.match(await page.locator('#signature-preview').getAttribute('src'), /^data:image\/png;base64,/);

  await page.getByRole('button', { name: 'Urung' }).click();
  const pixelsAfterUndo = await page.evaluate(() => {
    const canvasElement = document.querySelector('#signature-canvas');
    const data = canvasElement.getContext('2d').getImageData(0, 0, canvasElement.width, canvasElement.height).data;
    return data.filter ? data.filter((value, index) => index % 4 === 3 && value > 0).length : 0;
  });
  assert.equal(pixelsAfterUndo, 0, 'Undo did not clear the only test stroke.');
  console.log('signature-canvas-draw-preview-undo=PASS');

  const png = Buffer.from(
    'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lS8AAAAASUVORK5CYII=',
    'base64'
  );
  await page.locator('#signature-upload').setInputFiles({
    name: 'uji-tanda-tangan.png',
    mimeType: 'image/png',
    buffer: png,
  });
  await page.waitForFunction(() => {
    const preview = document.querySelector('#upload-preview');
    return preview.src.startsWith('blob:') && preview.complete && preview.naturalWidth > 0;
  });
  console.log('signature-upload-local-preview=PASS; submit=NOT PERFORMED');
}

(async () => {
  const browser = await chromium.launch({ headless: true });
  const context = await browser.newContext();
  const page = await context.newPage();

  try {
    const invalidContext = await browser.newContext();
    try {
      const invalidPage = await invalidContext.newPage();
      await invalidPage.goto(`${baseUrl}/masuk`);
      await invalidPage.locator('input[name="username"]').fill('demo_kepsek');
      await invalidPage.locator('input[name="password"]').fill('invalid-e2e-r2');
      await invalidPage.getByRole('button', { name: 'Masuk' }).click();
      await invalidPage.waitForURL((url) => url.pathname === '/masuk', { timeout: 10000 });
      assert.equal(await invalidPage.locator('input[name="username"]').inputValue(), 'demo_kepsek');
      console.log('kepsek-invalid-login=PASS rejected');
    } finally {
      await invalidContext.close();
    }

    await login(page);
    console.log('kepsek-login=PASS route=/kepsek');

    for (const [route, marker] of pages) {
      const response = await page.goto(`${baseUrl}${route}`, { waitUntil: 'domcontentloaded' });
      const body = await page.locator('body').innerText();
      assert.equal(response.status(), 200, `${route} returned HTTP ${response.status()}`);
      assert.ok(body.trim().length > 0, `${route} rendered an empty page`);
      assert.ok(!body.includes('Terjadi Kesalahan'), `${route} rendered an application error`);
      assert.ok(body.includes(marker), `${route} did not render expected text: ${marker}`);
      console.log(`kepsek-page=PASS route=${route} status=${response.status()} marker=${marker}`);
    }

    await page.goto(`${baseUrl}/kepsek/log-login?cari=demo_kepsek&hasil=gagal`);
    const failedLoginLog = await page.locator('body').innerText();
    assert.ok(failedLoginLog.includes('demo_kepsek'), 'Failed Kepsek login was not found in the login log.');
    assert.ok(failedLoginLog.includes('Gagal'), 'Login log did not label the failed attempt.');
    console.log('kepsek-invalid-login-log-readback=PASS');

    await verifyApprovalQueue(page);
    await verifyLeggerFilter(page);
    await verifySignatureEditor(page);
    console.log('kepsek-browser=PASS read-only workflow checks complete');
  } catch (error) {
    console.error(`kepsek-browser=FAIL reason=${error.message}`);
    process.exitCode = 1;
  } finally {
    await context.close();
    await browser.close();
  }
})().catch((error) => {
  console.error(`kepsek-browser=FAIL reason=${error.message}`);
  process.exitCode = 1;
});
