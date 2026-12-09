const path = require('node:path');
const { chromium } = require(path.join(process.env.PLAYWRIGHT_NODE_MODULES, 'playwright'));

const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8096';
const password = process.env.DEMO_ROLE_PASSWORD;
const screenshot = process.env.E2E_PPDB_SUBMIT_SCREENSHOT;
const database = process.env.E2E_EXPECTED_DATABASE;
const targetYearId = process.env.E2E_PPDB_TARGET_YEAR || '3';
const applicant = {
  name: 'Calon Siswa Fiktif E2E 20261209',
  nisn: '8202612091',
  nik: '9900120261209011',
  noKk: '9900120261209012',
  phone: '082026120901',
  email: 'uji.ppdb.20261209@example.invalid',
};

if (
  process.env.E2E_PPDB_SUBMIT !== '1'
  || !database?.startsWith('msbd_scratch_')
  || !process.env.PLAYWRIGHT_NODE_MODULES
  || !password
  || !screenshot
) {
  throw new Error('A scratch database, explicit submit opt-in, Playwright, demo password, and screenshot path are required.');
}

(async () => {
  const browser = await chromium.launch({ headless: true });
  let checks = 0;
  let failures = 0;
  const pageErrors = [];
  const check = (name, passed, details = '') => {
    checks++;
    console.log(`${name}=${passed ? 'PASS' : 'FAIL'}${details ? ` ${details}` : ''}`);
    if (!passed) failures++;
  };

  try {
    const operatorContext = await browser.newContext();
    const operatorPage = await operatorContext.newPage();
    const loginResponse = await operatorPage.goto(`${baseUrl}/masuk`, { waitUntil: 'domcontentloaded' });
    check('operator_login_page', loginResponse?.status() === 200, `http=${loginResponse?.status()}`);
    await operatorPage.locator('input[name="username"]').fill('demo_pks_kurikulum');
    await operatorPage.locator('input[name="password"]').fill(password);
    await Promise.all([
      operatorPage.waitForURL((url) => url.pathname === '/kurikulum', { timeout: 15000 }),
      operatorPage.getByRole('button', { name: 'Masuk' }).click(),
    ]);

    const targetResponse = await operatorPage.goto(`${baseUrl}/akademik/ppdb-target`, { waitUntil: 'domcontentloaded' });
    const targetSelect = operatorPage.locator('#id_tahun_ajaran');
    const initialTarget = await targetSelect.inputValue();
    check('target_setting_page_and_initially_empty',
      targetResponse?.status() === 200 && initialTarget === '',
      `http=${targetResponse?.status()} target=${initialTarget || 'NULL'}`);
    if (targetResponse?.status() !== 200 || initialTarget !== '') {
      throw new Error('Scratch PPDB target was not empty; refusing to overwrite an existing setting.');
    }

    await targetSelect.selectOption(targetYearId);
    await Promise.all([
      operatorPage.waitForNavigation({ waitUntil: 'domcontentloaded' }),
      operatorPage.getByRole('button', { name: 'Simpan target PPDB' }).click(),
    ]);
    const targetSaved = await targetSelect.inputValue();
    check('target_year_saved_in_scratch',
      targetSaved === targetYearId,
      `year_id=${targetSaved}`);
    await operatorContext.close();

    const publicContext = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
    const page = await publicContext.newPage();
    const submittedRequests = [];
    const mutationResponses = [];
    let ppdbPostRedirect = 'none';
    let freezeRedirectBack = false;
    await page.route('**/*', async (route) => {
      const request = route.request();
      const requestPath = new URL(request.url()).pathname;

      if (requestPath === '/_boost/browser-logs') {
        await route.abort();
        return;
      }

      if (
        freezeRedirectBack
        && request.method() === 'GET'
        && requestPath === '/ppdb'
      ) {
        console.log('diagnostic_redirect_back_get_blocked=true');
        await route.abort();
        return;
      }
      await route.continue();
    });
    page.on('pageerror', (error) => pageErrors.push(error.message));
    page.on('request', (request) => {
      if (!['GET', 'HEAD'].includes(request.method())) {
        submittedRequests.push(`${request.method()} ${new URL(request.url()).pathname}`);
      }
    });
    page.on('response', (response) => {
      if (!['GET', 'HEAD'].includes(response.request().method())) {
        mutationResponses.push(`${response.request().method()} ${new URL(response.url()).pathname} http=${response.status()}`);
        if (response.request().method() === 'POST' && new URL(response.url()).pathname === '/ppdb') {
          const location = response.headers().location;
          ppdbPostRedirect = location ? new URL(location, baseUrl).pathname : 'none';
        }
      }
    });

    const formResponse = await page.goto(`${baseUrl}/ppdb`, { waitUntil: 'networkidle' });
    check('public_form_loads', formResponse?.status() === 200, `http=${formResponse?.status()}`);
    const classOptions = await page.locator('#kelas_tujuan option').evaluateAll((options) =>
      options.filter((option) => option.value !== '').map((option) => option.value));
    check('target_year_classes_available', classOptions.length > 0, `classes=${classOptions.length}`);

    const fillRequiredFields = async (stepNumber) => {
      const step = page.locator(`[data-step="${stepNumber}"]`);
      const requiredFields = step.locator('[data-wajib]');
      for (let index = 0; index < await requiredFields.count(); index++) {
        const field = requiredFields.nth(index);
        const type = (await field.getAttribute('type')) || '';
        const tag = await field.evaluate((element) => element.tagName.toLowerCase());
        const name = (await field.getAttribute('name')) || '';

        if (type === 'file') continue;
        if (type === 'checkbox') {
          await field.check();
          continue;
        }
        if (tag === 'select') {
          if (name === 'kota' || name === 'prov') continue;
          const value = await field.locator('option').evaluateAll((options) => {
            const option = options.find((item) => item.value !== '' && !item.disabled);
            return option ? option.value : '';
          });
          if (!value) throw new Error(`No selectable option for required field ${name}.`);
          await field.selectOption(value);
          continue;
        }
        if (type === 'date') {
          await field.fill('2008-05-01');
        } else if (type === 'number') {
          await field.fill('1');
        } else if (type === 'email') {
          await field.fill(applicant.email);
        } else if (name === 'password' || name === 'password_confirmation') {
          await field.fill('UjiPpdb123!');
        } else if (await field.getAttribute('data-digit') !== null) {
          await field.fill('1'.repeat(Number(await field.getAttribute('data-digit'))));
        } else if (await field.getAttribute('data-hp') !== null) {
          await field.fill(applicant.phone);
        } else {
          await field.fill(`Data Uji Fiktif ${name}`);
        }
      }
    };

    await fillRequiredFields(0);
    await page.locator('input[name="jenis_kelamin"][value="P"]').check();
    await page.locator('[name="nama_lengkap"]').fill(applicant.name);
    await page.locator('[name="nisn"]').fill(applicant.nisn);
    await page.locator('[name="nik"]').fill(applicant.nik);
    await page.locator('[name="no_kk"]').fill(applicant.noKk);
    await page.locator('[name="no_hp"]').fill(applicant.phone);
    await page.locator('[name="email"]').fill(applicant.email);
    await page.locator('[name="sekolah_asal"]').fill('SMP Fiktif E2E');
    await page.locator('[name="rt"]').fill('001');
    await page.locator('[name="rw"]').fill('002');
    const provinceId = await page.locator('#w-prov option').nth(1).getAttribute('data-id');
    const cityResponse = page.waitForResponse((response) =>
      response.url().endsWith(`/api/kabupaten/${provinceId}`)
      && response.request().method() === 'GET',
    { timeout: 10000 });
    await page.locator('#w-prov').selectOption({ index: 1 });
    const cityResponseResult = await cityResponse;
    if (!cityResponseResult.ok()) throw new Error(`Province lookup returned HTTP ${cityResponseResult.status()}.`);
    await page.waitForFunction(() => {
      const select = document.querySelector('#w-kota');
      return select && !select.disabled && select.options.length > 1;
    }, null, { timeout: 10000 });
    await page.locator('#w-kota').selectOption({ index: 1 });
    check('province_and_city_selected',
      Boolean(await page.locator('#w-prov').inputValue())
      && Boolean(await page.locator('#w-kota').inputValue()));
    await page.locator('#w-kec').fill('Kecamatan Uji');
    await page.locator('#w-kel').fill('Kelurahan Uji');
    await page.locator('#next').click();
    const stepOneVisible = await page.locator('[data-step="1"]').isVisible()
      && (await page.locator('#stepLabel').innerText()).includes('Orang tua');
    check('step_one_validation_passes', stepOneVisible);
    if (!stepOneVisible) throw new Error('Step one validation failed.');

    await fillRequiredFields(1);
    await page.locator('#next').click();
    const stepTwoVisible = await page.locator('[data-step="2"]').isVisible()
      && (await page.locator('#stepLabel').innerText()).includes('Data periodik');
    check('step_two_validation_passes', stepTwoVisible);
    if (!stepTwoVisible) throw new Error('Step two validation failed.');

    const fixture = (name) => ({
      name,
      mimeType: 'application/pdf',
      buffer: Buffer.from('%PDF-1.4\nE2E data fiktif\n%%EOF\n'),
    });
    const files = [
      fixture('kk-e2e-fiktif-20261209.pdf'),
      fixture('akta-e2e-fiktif-20261209.pdf'),
      fixture('ijazah-e2e-fiktif-20261209.pdf'),
      fixture('pas-foto-e2e-fiktif-20261209.pdf'),
    ];
    const fileInputs = page.locator('[data-step="2"] input[type="file"]');
    for (let index = 0; index < files.length; index++) {
      await fileInputs.nth(index).setInputFiles(files[index]);
    }
    check('four_fictitious_pdf_files_selected',
      await fileInputs.count() === 4
      && (await fileInputs.evaluateAll((inputs) => inputs.map((input) => input.files[0]?.name))).join('|')
        === files.map((file) => file.name).join('|'));
    await page.locator('#next').click();
    const reviewStepVisible = await page.locator('[data-step="3"]').isVisible()
      && (await page.locator('#stepLabel').innerText()).includes('Periksa & kirim');
    check('review_step_reached', reviewStepVisible);
    if (!reviewStepVisible) throw new Error('Review step was not reached.');

    await fillRequiredFields(3);
    await page.locator('#nama_ortu_wali').fill('Orang Tua Fiktif E2E');
    const consentsChecked = await page.locator('input[name="pernyataan"]').isChecked()
      && await page.locator('input[name="persetujuan_ortu"]').isChecked();
    check('review_consents_and_fictitious_parent', consentsChecked);
    if (!consentsChecked) throw new Error('Required consent was not checked.');
    const submittedFieldNames = await page.locator('form').evaluate((form) =>
      Array.from(new FormData(form).keys()).sort());
    check('required_gender_is_submitted', submittedFieldNames.includes('jenis_kelamin'));

    try {
      freezeRedirectBack = true;
      await Promise.all([
        page.waitForURL((url) => url.pathname === '/ppdb/status', { timeout: 12000 }),
        page.getByRole('button', { name: 'Kirim pendaftaran' }).click(),
      ]);
    } catch (error) {
      const step = await page.locator('[data-step]:visible').getAttribute('data-step').catch(() => 'unknown');
      const label = await page.locator('#stepLabel').innerText().catch(() => 'unavailable');
      const validationErrors = (await page.locator('.err').allTextContents())
        .map((message) => message.trim())
        .filter(Boolean);
      const alerts = (await page.locator('[role="alert"]').allTextContents())
        .map((message) => message.trim())
        .filter(Boolean);
      const requests = submittedRequests.join('|') || 'none';
      console.error(`submission_debug url=${page.url()} step=${step} label=${label} validation_errors=${JSON.stringify(validationErrors)} alerts=${JSON.stringify(alerts)} requests=${requests} responses=${mutationResponses.join('|') || 'none'} post_redirect=${ppdbPostRedirect} submitted_fields=${submittedFieldNames.join('|')}`);
      await page.screenshot({ path: screenshot, fullPage: true });
      throw new Error(`Submission did not reach the status page: ${error.message}`);
    }
    const statusText = await page.locator('body').innerText();
    const submitted = new URL(page.url()).pathname === '/ppdb/status';
    const expectedStatus = statusText.toLowerCase().includes('menunggu verifikasi')
      && statusText.includes(applicant.name);
    check('submission_redirects_to_status', submitted, `path=${new URL(page.url()).pathname}`);
    check('status_page_confirms_pending_applicant', expectedStatus);
    check('one_public_post_to_ppdb',
      submittedRequests.filter((request) => request === 'POST /ppdb').length === 1,
      `requests=${submittedRequests.join('|')}`);
    check('ppdb_post_returns_redirect',
      mutationResponses.some((response) => response.startsWith('POST /ppdb http=302')),
      `responses=${mutationResponses.join('|')}`);
    check('no_unhandled_page_errors', pageErrors.length === 0, `errors=${pageErrors.length}`);
    await page.screenshot({ path: screenshot, fullPage: true });
    await publicContext.close();
  } finally {
    await browser.close();
  }

  console.log(`applicant_nisn=${applicant.nisn}`);
  console.log(`checks=${checks} failures=${failures}`);
  process.exitCode = failures === 0 ? 0 : 1;
})().catch((error) => {
  console.error(`ppdb-valid-submit-browser-smoke=FAIL reason=${error.message}`);
  process.exitCode = 1;
});
