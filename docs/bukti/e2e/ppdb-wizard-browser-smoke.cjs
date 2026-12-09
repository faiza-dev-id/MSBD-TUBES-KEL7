const path = require('node:path');
const { chromium } = require(path.join(process.env.PLAYWRIGHT_NODE_MODULES, 'playwright'));

const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8096';
const password = process.env.DEMO_ROLE_PASSWORD;
const screenshot = process.env.E2E_PPDB_WIZARD_SCREENSHOT;
const targetYearId = process.env.E2E_PPDB_TARGET_YEAR || '3';

if (!process.env.PLAYWRIGHT_NODE_MODULES || !password || !screenshot) {
  throw new Error('PLAYWRIGHT_NODE_MODULES, DEMO_ROLE_PASSWORD, and E2E_PPDB_WIZARD_SCREENSHOT are required.');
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
      targetSaved === targetYearId
      && await operatorPage.locator('body').innerText().then((text) => text.includes('Tahun ajaran target PPDB berhasil disimpan.')),
      `year_id=${targetSaved}`);
    await operatorContext.close();

    const publicContext = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
    const page = await publicContext.newPage();
    const submittedRequests = [];
    page.on('pageerror', (error) => pageErrors.push(error.message));
    page.on('request', (request) => {
      if (!['GET', 'HEAD'].includes(request.method())) {
        submittedRequests.push(`${request.method()} ${new URL(request.url()).pathname}`);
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

        if (type === 'file') {
          continue;
        }
        if (type === 'checkbox') {
          await field.check();
          continue;
        }
        if (tag === 'select') {
          if (name === 'kota') {
            continue;
          }
          const value = await field.locator('option').evaluateAll((options) => {
            const option = options.find((item) => item.value !== '' && !item.disabled);
            return option ? option.value : '';
          });
          if (!value) {
            throw new Error(`No selectable option for required field ${name}.`);
          }
          await field.selectOption(value);
          continue;
        }
        if (type === 'date') {
          await field.fill('2008-05-01');
        } else if (type === 'number') {
          await field.fill('1');
        } else if (type === 'email') {
          await field.fill('uji.ppdb@example.invalid');
        } else if (name === 'password' || name === 'password_confirmation') {
          await field.fill('UjiPpdb123!');
        } else if (await field.getAttribute('data-digit') !== null) {
          await field.fill('1'.repeat(Number(await field.getAttribute('data-digit'))));
        } else if (await field.getAttribute('data-hp') !== null) {
          await field.fill('081234567890');
        } else {
          await field.fill(`Data Uji Fiktif ${name}`);
        }
      }
    };

    await fillRequiredFields(0);
    await page.locator('#w-prov').selectOption({ index: 1 });
    await page.waitForFunction(() => {
      const select = document.querySelector('#w-kota');
      return select && !select.disabled && select.options.length > 1;
    }, null, { timeout: 10000 });
    await page.locator('#w-kota').selectOption({ index: 1 });
    await page.locator('#w-kec').fill('Kecamatan Uji');
    await page.locator('#w-kel').fill('Kelurahan Uji');
    await page.locator('#next').click();
    const stepOneVisible = await page.locator('[data-step="1"]').isVisible()
      && (await page.locator('#stepLabel').innerText()).includes('Orang tua');
    const stepOneErrors = await page.locator('[data-step="0"] .err:not(.hidden)').allTextContents();
    check('step_one_validation_passes', stepOneVisible, JSON.stringify(stepOneErrors));
    if (!stepOneVisible) {
      throw new Error(`Step one did not open; validation messages: ${JSON.stringify(stepOneErrors)}`);
    }

    await fillRequiredFields(1);
    await page.locator('#next').click();
    const stepTwoVisible = await page.locator('[data-step="2"]').isVisible()
      && (await page.locator('#stepLabel').innerText()).includes('Data periodik');
    const stepTwoErrors = await page.locator('[data-step="1"] .err:not(.hidden)').allTextContents();
    check('step_two_validation_passes', stepTwoVisible, JSON.stringify(stepTwoErrors));
    if (!stepTwoVisible) {
      throw new Error(`Step two did not open; validation messages: ${JSON.stringify(stepTwoErrors)}`);
    }

    const fixture = (name, mimeType, content) => ({
      name,
      mimeType,
      buffer: Buffer.from(content),
    });
    const files = [
      fixture('kk-e2e-fiktif.pdf', 'application/pdf', '%PDF-1.4\nfiktif\n%%EOF\n'),
      fixture('akta-e2e-fiktif.pdf', 'application/pdf', '%PDF-1.4\nfiktif\n%%EOF\n'),
      fixture('ijazah-e2e-fiktif.jpg', 'image/jpeg', 'fiktif-jpg'),
      fixture('pas-foto-e2e-fiktif.png', 'image/png', 'fiktif-png'),
    ];
    const fileInputs = page.locator('[data-step="2"] input[type="file"]');
    for (let index = 0; index < files.length; index++) {
      await fileInputs.nth(index).setInputFiles(files[index]);
    }
    check('four_fictitious_files_selected',
      await fileInputs.count() === 4
      && (await fileInputs.evaluateAll((inputs) => inputs.map((input) => input.files[0]?.name))).join('|')
        === files.map((file) => file.name).join('|'));
    await page.locator('#next').click();
    check('review_step_reached',
      await page.locator('[data-step="3"]').isVisible()
      && (await page.locator('#stepLabel').innerText()).includes('Periksa & kirim'),
      await page.locator('#stepLabel').innerText());

    await fillRequiredFields(3);
    await page.locator('#nama_ortu_wali').fill('Orang Tua Fiktif');
    check('review_consents_and_fictitious_parent',
      await page.locator('[data-step="3"]').isVisible()
      && await page.locator('input[name="pernyataan"]').isChecked()
      && await page.locator('input[name="persetujuan_ortu"]').isChecked()
      && (await page.locator('#nama_ortu_wali').inputValue()) === 'Orang Tua Fiktif');
    await page.screenshot({ path: screenshot, fullPage: true });
    check('no_ppdb_submission_or_persistence',
      submittedRequests.length === 0 && new URL(page.url()).pathname === '/ppdb',
      `non_get_requests=${submittedRequests.length}`);
    check('no_unhandled_page_errors', pageErrors.length === 0, `errors=${pageErrors.length}`);
    await publicContext.close();
  } finally {
    await browser.close();
  }

  console.log(`checks=${checks} failures=${failures}`);
  process.exitCode = failures === 0 ? 0 : 1;
})().catch((error) => {
  console.error(`ppdb-wizard-browser-smoke=FAIL reason=${error.message}`);
  process.exitCode = 1;
});
