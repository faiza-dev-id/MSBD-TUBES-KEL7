const assert = require('node:assert/strict');
const path = require('node:path');
const { chromium } = require(path.join(process.env.PLAYWRIGHT_NODE_MODULES, 'playwright'));

const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8081';
const password = process.env.DEMO_ROLE_PASSWORD;

if (!password) {
  throw new Error('DEMO_ROLE_PASSWORD is unavailable; no login was attempted.');
}

const routes = [
  ['/kesiswaan', 'Kesiswaan'],
  ['/absensi/koreksi', 'Koreksi Absensi'],
  ['/kesiswaan/ekstrakurikuler', 'Master Ekstrakurikuler'],
  ['/kesiswaan/prestasi', 'Prestasi Siswa'],
  ['/kesiswaan/mutasi', 'Mutasi'],
  ['/kesiswaan/kartu', 'Kartu Pelajar'],
  ['/pengumuman', 'Pengumuman'],
];

async function submitForm(page, form, actionPath, expectedMessage) {
  const responsePromise = page.waitForResponse((response) =>
    response.request().method() === 'POST'
    && new URL(response.url()).pathname === actionPath
  );
  const navigationPromise = page.waitForNavigation({ waitUntil: 'domcontentloaded' });
  await form.locator('button[type="submit"]').first().click();
  const [response] = await Promise.all([responsePromise, navigationPromise]);
  assert.equal(response.status(), 302, `${actionPath} returned HTTP ${response.status()}.`);
  await page.waitForURL(`${baseUrl}/kesiswaan/prestasi`);
  const toastPayload = JSON.parse((await page.locator('script[x-ref="initialToasts"]').textContent()) || '[]');
  assert.ok(
    toastPayload.some((toast) => toast.message === expectedMessage),
    `${actionPath} did not return the expected success toast: ${JSON.stringify(toastPayload)}.`,
  );
  await page.getByText(expectedMessage, { exact: true }).waitFor({ state: 'visible', timeout: 5000 });
}

async function cleanupPreviousTestAchievements(page) {
  const testRecords = page.locator('article').filter({
    has: page.locator('input[name="jenis_kegiatan"][value^="uji_e2e_r4_"]'),
  });
  let removed = 0;

  while (await testRecords.count()) {
    const form = testRecords.first().locator('form').nth(1);
    const deletePath = new URL(await form.getAttribute('action')).pathname;
    await submitForm(page, form, deletePath, 'Prestasi siswa berhasil dihapus.');
    removed++;
  }

  console.log(`achievement-test-fixture-cleanup=PASS removed=${removed}`);
}

async function verifyAchievementCrud(page) {
  const student = page.locator('select[name="id_siswa"] option:not([value=""])').first();
  if (!await student.count()) {
    console.log('achievement-crud=UNVERIFIED no active student');
    return;
  }

  const studentId = await student.getAttribute('value');
  const marker = `uji_e2e_r4_${Date.now()}`;
  const updatedMarker = `${marker}_ubah`;
  const createForm = page.locator('form[action$="/kesiswaan/prestasi"]').first();
  await createForm.locator('select[name="id_siswa"]').selectOption(studentId);
  await createForm.locator('input[name="jenis_kegiatan"]').fill(marker);
  await createForm.locator('input[name="keterangan"]').fill('Data fiktif untuk uji CRUD E2E; akan dihapus setelah verifikasi.');
  await submitForm(page, createForm, '/kesiswaan/prestasi', 'Prestasi siswa berhasil dicatat.');
  await page.goto(`${baseUrl}/kesiswaan/prestasi`, { waitUntil: 'domcontentloaded' });

  const record = page.locator('article').filter({
    has: page.locator(`input[name="jenis_kegiatan"][value="${marker}"]`),
  });
  assert.equal(await record.count(), 1, 'Created achievement was not visible after redirect.');

  const updateForm = record.locator('form').first();
  await updateForm.locator('input[name="jenis_kegiatan"]').fill(updatedMarker);
  await updateForm.locator('input[name="keterangan"]').fill('Perubahan fiktif terverifikasi pada klon.');
  await submitForm(page, updateForm, `${await updateForm.getAttribute('action')}`.replace(baseUrl, ''), 'Prestasi siswa berhasil diperbarui.');

  const updatedRecord = page.locator('article').filter({
    has: page.locator(`input[name="jenis_kegiatan"][value="${updatedMarker}"]`),
  });
  assert.equal(await updatedRecord.count(), 1, 'Updated achievement was not visible after redirect.');
  const deleteForm = updatedRecord.locator('form').nth(1);
  const deletePath = new URL(await deleteForm.getAttribute('action')).pathname;
  await submitForm(page, deleteForm, deletePath, 'Prestasi siswa berhasil dihapus.');
  assert.equal(await page.locator(`article input[name="jenis_kegiatan"][value="${updatedMarker}"]`).count(), 0, 'Deleted achievement remained visible.');
  console.log('achievement-crud=PASS create/update/delete; test record removed');
}

(async () => {
  const browser = await chromium.launch({ headless: true });
  const context = await browser.newContext();
  const page = await context.newPage();

  try {
    const loginPage = await page.goto(`${baseUrl}/masuk`, { waitUntil: 'domcontentloaded' });
    assert.equal(loginPage.status(), 200, `Login page returned HTTP ${loginPage.status()}.`);
    const loginForm = page.locator('form[data-validasi]');
    await loginForm.locator('input[name="username"]').fill('demo_pks_kesiswaan');
    await loginForm.locator('input[name="password"]').fill(password);
    const matchesLoginPost = (request) =>
      request.method() === 'POST' && new URL(request.url()).pathname === '/masuk';
    const requestPromise = page.waitForRequest(matchesLoginPost);
    const responsePromise = page.waitForResponse((response) => matchesLoginPost(response.request()));
    await loginForm.locator('button[type="submit"]').click();
    const [loginRequest, loginResponse] = await Promise.all([requestPromise, responsePromise]);
    const submittedData = new URLSearchParams(loginRequest.postData() || '');
    assert.ok((submittedData.get('username') || '').length > 0);
    assert.ok((submittedData.get('password') || '').length > 0);
    console.log('pks-kesiswaan-login-payload=credentials-present; values-hidden');
    await page.waitForLoadState('domcontentloaded');

    const loginPath = new URL(page.url()).pathname;
    if (loginPath !== '/kesiswaan') {
      const errorText = (await page.locator('body').innerText()).replace(/\s+/g, ' ').slice(0, 300);
      console.log(`pks-kesiswaan-login=FAIL status=${loginResponse.status()} path=${loginPath} message=${errorText}`);
      process.exitCode = 1;
      return;
    }

    console.log(`pks-kesiswaan-login=PASS status=${loginResponse.status()} path=${loginPath}`);

    for (const [route, marker] of routes) {
      const response = await page.goto(`${baseUrl}${route}`, { waitUntil: 'domcontentloaded' });
      const body = await page.locator('body').innerText();
      assert.equal(response.status(), 200, `${route} returned HTTP ${response.status()}.`);
      assert.ok(body.includes(marker), `${route} did not contain expected marker "${marker}".`);
      console.log(`pks-kesiswaan-page=PASS route=${route} status=${response.status()}`);

      if (route === '/absensi/koreksi') {
        const correctionForms = await page.locator('form[method="POST"][action*="/absensi/koreksi"]').count();
        console.log(`absence-correction=READ_ONLY rows=${correctionForms}`);
      }

      if (route === '/kesiswaan/ekstrakurikuler') {
        const addForm = await page.locator('form[action$="/kesiswaan/ekstrakurikuler"]').count();
        const templateLink = page.locator('a[href*="/ekstrakurikuler/impor/templat"]').first();
        console.log(`extracurricular=READ_ONLY add_forms=${addForm} template=${await templateLink.count() ? 'available' : 'unavailable'}`);
        if (await templateLink.count()) {
          const href = await templateLink.getAttribute('href');
          const templateResponse = await page.request.get(new URL(href, baseUrl).toString());
          assert.equal(templateResponse.status(), 200, `Import template returned HTTP ${templateResponse.status()}.`);
          console.log(`extracurricular-template=PASS status=${templateResponse.status()} type=${templateResponse.headers()['content-type'] || 'unknown'}`);
        }
      }

      if (route === '/kesiswaan/prestasi') {
        const studentOptions = await page.locator('select[name="id_siswa"] option:not([value=""])').count();
        console.log(`achievement-form=READ_ONLY student_options=${studentOptions}`);
        if (studentOptions > 0) {
          await cleanupPreviousTestAchievements(page);
          await verifyAchievementCrud(page);
        }
      }

      if (route === '/kesiswaan/mutasi') {
        const recommendationForms = await page.locator('form[action*="/rekomendasi"]').count();
        console.log(`mutation-recommendation=READ_ONLY pending_forms=${recommendationForms}`);
      }

      if (route === '/kesiswaan/kartu') {
        const decisionForms = await page.locator('form[data-kartu-decision]').count();
        console.log(`card-reprint-decision=READ_ONLY pending_forms=${decisionForms}`);
      }
    }

    console.log('pks-kesiswaan-browser=PASS read-only route smoke complete');
  } finally {
    await context.close();
    await browser.close();
  }
})().catch((error) => {
  console.error(`pks-kesiswaan-browser=FAIL reason=${error.message}`);
  process.exitCode = 1;
});
