const assert = require('node:assert/strict');
const path = require('node:path');
const { chromium } = require(path.join(process.env.PLAYWRIGHT_NODE_MODULES, 'playwright'));

const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8081';
const password = process.env.DEMO_ROLE_PASSWORD;

if (!password) {
  throw new Error('DEMO_ROLE_PASSWORD is unavailable; no login was attempted.');
}

const pages = [
  ['/kurikulum', 'Kurikulum'],
  ['/akademik/kelas', 'Kelas'],
  ['/akademik/kenaikan', 'Kenaikan Kelas'],
  ['/akademik/konfigurasi', 'Konfigurasi'],
  ['/akademik/konfigurasi/tahun-ajaran', 'Tahun Ajaran'],
  ['/akademik/konfigurasi/semester', 'Semester'],
  ['/akademik/konfigurasi/mapel', 'Mata Pelajaran'],
  ['/akademik/jadwal', 'Jadwal'],
  ['/akademik/penilaian', 'Penilaian Akademik'],
  ['/akademik/ppdb-target', 'Tahun Ajaran Target PPDB'],
  ['/akademik/rapor/alur', 'Pilih kelas dan periode'],
  ['/legger', 'Legger Penilaian'],
  ['/pengumuman', 'Pengumuman'],
];

async function login(page) {
  await page.goto(`${baseUrl}/masuk`);
  await page.locator('input[name="username"]').fill('demo_pks_kurikulum');
  await page.locator('input[name="password"]').fill(password);
  await page.getByRole('button', { name: 'Masuk' }).click();
  await page.waitForURL((url) => url.pathname === '/kurikulum', {
    timeout: 15000,
    waitUntil: 'domcontentloaded',
  });
}

async function verifyKenaikanFilters(page) {
  await page.goto(`${baseUrl}/akademik/kenaikan`);
  const years = await page.locator('#tahun_ajaran option').evaluateAll((options) =>
    options.map((option) => option.value).filter(Boolean)
  );
  if (!years.length) {
    console.log('kenaikan-filter=UNVERIFIED no source year');
    return;
  }

  const targetUrl = new URL('/akademik/kenaikan', baseUrl);
  targetUrl.searchParams.set('tahun_ajaran', years[0]);
  targetUrl.searchParams.set('tingkat', 'X');
  targetUrl.searchParams.set('program', 'MIA');
  const response = await page.goto(targetUrl.toString(), { waitUntil: 'domcontentloaded' });
  assert.equal(response.status(), 200, `Kenaikan filter returned HTTP ${response.status()}.`);
  assert.equal(new URL(page.url()).searchParams.get('tahun_ajaran'), years[0]);
  assert.equal(new URL(page.url()).searchParams.get('tingkat'), 'X');
  assert.equal(new URL(page.url()).searchParams.get('program'), 'MIA');
  console.log(`kenaikan-filter=PASS years=${years.length}; execute=NOT PERFORMED`);
}

async function verifySchedule(page) {
  await page.goto(`${baseUrl}/akademik/jadwal`);
  const semesters = await page.locator('#pilih_semester option').evaluateAll((options) =>
    options.map((option) => option.value).filter(Boolean)
  );
  const classes = await page.locator('#pilih_kelas option').evaluateAll((options) =>
    options.map((option) => option.value).filter(Boolean)
  );

  if (!semesters.length || !classes.length) {
    console.log('schedule-filter-and-pdf=UNVERIFIED missing semester/class');
    return;
  }

  const targetUrl = new URL('/akademik/jadwal', baseUrl);
  targetUrl.searchParams.set('semester', semesters[0]);
  targetUrl.searchParams.set('kelas', classes[0]);
  const response = await page.goto(targetUrl.toString(), { waitUntil: 'domcontentloaded' });
  assert.equal(response.status(), 200, `Schedule filter returned HTTP ${response.status()}.`);
  assert.equal(new URL(page.url()).searchParams.get('semester'), semesters[0]);
  assert.equal(new URL(page.url()).searchParams.get('kelas'), classes[0]);

  const firstSubject = page.locator('[data-mapel-select]').first();
  const subjectOptions = await firstSubject.locator('option').evaluateAll((options) =>
    options.map((option) => ({ value: option.value, type: option.dataset.jenis })).filter((option) => option.value)
  );
  if (subjectOptions.length) {
    await firstSubject.selectOption(subjectOptions[0].value);
    const selectedType = subjectOptions[0].type;
    if (selectedType !== 'kegiatan') {
      const assignmentOptions = await page.locator('[data-penugasan-select]').first()
        .locator('option:not([value=""])')
        .evaluateAll((options) => options.map((option) => ({
          hidden: option.hidden,
          subject: option.dataset.mapel,
        })));
      assert.ok(assignmentOptions.every((option) => option.hidden || option.subject === subjectOptions[0].value));
      console.log('schedule-subject-teacher-filter=PASS');
    } else {
      console.log('schedule-nonacademic-subject-toggle=PASS');
    }
  } else {
    console.log('schedule-subject-teacher-filter=UNVERIFIED no subjects');
  }

  const pdfLink = page.locator('a[href*="/akademik/jadwal/pdf"]').first();
  if (await pdfLink.count()) {
    const pdfUrl = new URL(await pdfLink.getAttribute('href'), baseUrl);
    const pdfResponse = await page.request.get(pdfUrl.toString());
    const contentType = pdfResponse.headers()['content-type'] || '';
    const body = await pdfResponse.body();
    assert.equal(pdfResponse.status(), 200, `Schedule PDF returned HTTP ${pdfResponse.status()}.`);
    assert.ok(contentType.includes('application/pdf'), `Schedule PDF content type was ${contentType}.`);
    assert.equal(body.subarray(0, 4).toString(), '%PDF', 'Schedule PDF did not start with the PDF signature.');
    assert.ok(body.length > 0, 'Schedule PDF was empty.');
    console.log(`schedule-pdf=PASS bytes=${body.length}`);
  } else {
    console.log('schedule-pdf=UNVERIFIED no PDF link');
  }
}

async function verifyReportReopenForm(page) {
  await page.goto(`${baseUrl}/akademik/rapor/alur`);
  const periods = await page.locator('#id_periode option').evaluateAll((options) =>
    options.map((option) => option.value).filter(Boolean)
  );
  const classes = await page.locator('#id_kelas option').evaluateAll((options) =>
    options.map((option) => option.value).filter(Boolean)
  );

  if (!periods.length || !classes.length) {
    console.log('report-reopen=UNVERIFIED missing period/class');
    return;
  }

  const targetUrl = new URL('/akademik/rapor/alur', baseUrl);
  targetUrl.searchParams.set('id_periode', periods[0]);
  targetUrl.searchParams.set('id_kelas', classes[0]);
  const response = await page.goto(targetUrl.toString(), { waitUntil: 'domcontentloaded' });
  assert.equal(response.status(), 200, `Report workflow filter returned HTTP ${response.status()}.`);
  const reopenForm = page.locator('form[action*="/akademik/rapor/buka-kembali"]');
  if (await reopenForm.count()) {
    assert.equal(await reopenForm.locator('[name="alasan"]').getAttribute('minlength'), '10');
    console.log('report-reopen-form=PASS; submit=NOT PERFORMED');
  } else {
    console.log('report-reopen-form=UNVERIFIED no reopenable report');
  }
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
      await invalidPage.locator('input[name="username"]').fill(`uji_pks_kurikulum_invalid_${Date.now()}`);
      await invalidPage.locator('input[name="password"]').fill('invalid-e2e-r3');
      await invalidPage.getByRole('button', { name: 'Masuk' }).click();
      await invalidPage.waitForURL((url) => url.pathname === '/masuk', { timeout: 10000 });
      console.log('pks-kurikulum-invalid-login=PASS rejected');
    } finally {
      await invalidContext.close();
    }

    await login(page);
    console.log('pks-kurikulum-login=PASS route=/kurikulum');

    for (const [route, marker] of pages) {
      const response = await page.goto(`${baseUrl}${route}`, { waitUntil: 'domcontentloaded' });
      const body = await page.locator('body').innerText();
      assert.equal(response.status(), 200, `${route} returned HTTP ${response.status()}`);
      assert.ok(body.trim().length > 0, `${route} rendered an empty page`);
      assert.ok(!body.includes('Terjadi Kesalahan'), `${route} rendered an application error`);
      assert.ok(body.includes(marker), `${route} did not render expected text: ${marker}`);
      console.log(`pks-kurikulum-page=PASS route=${route} status=${response.status()} marker=${marker}`);
    }

    await verifyKenaikanFilters(page);
    await verifySchedule(page);
    await verifyReportReopenForm(page);
    console.log('pks-kurikulum-browser=PASS non-destructive workflow checks complete');
  } catch (error) {
    console.error(`pks-kurikulum-browser=FAIL reason=${error.message}`);
    process.exitCode = 1;
  } finally {
    await context.close();
    await browser.close();
  }
})().catch((error) => {
  console.error(`pks-kurikulum-browser=FAIL reason=${error.message}`);
  process.exitCode = 1;
});
