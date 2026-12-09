const assert = require('node:assert/strict');
const path = require('node:path');
const { chromium } = require(path.join(process.env.PLAYWRIGHT_NODE_MODULES, 'playwright'));

const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8081';
const password = process.env.DEMO_ROLE_PASSWORD;
const runId = process.env.E2E_IMPORT_RUN_ID;
const groupName = process.env.E2E_IMPORT_GROUP_NAME;
const results = [];

if (!password || !runId || !groupName || !process.env.PLAYWRIGHT_NODE_MODULES) {
  throw new Error('Required isolated E2E configuration is missing; no login was attempted.');
}

const nipRollback = `E2E-${runId}-ROLLBACK`;
const nipValid = `E2E-${runId}-VALID`;
const importUrl = `${baseUrl}/kepsek/admin/impor-data-master`;

function record(name, passed, details = {}) {
  results.push({ name, result: passed ? 'PASS' : 'FAIL', ...details });
  console.log(JSON.stringify(results[results.length - 1]));
}

function csvCell(value) {
  const text = String(value ?? '');
  return `"${text.replaceAll('"', '""')}"`;
}

function guruCsv(rows, header = ['NIP', 'Nama', 'Email', 'Telepon', 'Rumpun']) {
  return [
    header.map(csvCell).join(','),
    ...rows.map((row) => row.map(csvCell).join(',')),
  ].join('\r\n');
}

async function uploadGuruCsv(page, fileName, contents) {
  await page.goto(importUrl, { waitUntil: 'domcontentloaded' });
  const form = page.locator('form:has(input[data-file-dropzone-input])').first();
  await form.locator('input[data-file-dropzone-input]').setInputFiles({
    name: fileName,
    mimeType: 'text/csv',
    buffer: Buffer.from(contents, 'utf8'),
  });

  const [response] = await Promise.all([
    page.waitForResponse((candidate) =>
      candidate.request().method() === 'POST'
      && new URL(candidate.url()).pathname.endsWith('/impor-data-master/data_guru')),
    page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
    form.getByRole('button', { name: 'Pratinjau Impor Guru' }).click(),
  ]);

  return response;
}

(async () => {
  const browser = await chromium.launch({ headless: true });
  const context = await browser.newContext();
  const page = await context.newPage();
  const pageErrors = [];
  page.on('pageerror', (error) => pageErrors.push(error.message));

  try {
    await page.goto(`${baseUrl}/masuk`, { waitUntil: 'domcontentloaded' });
    await page.locator('input[name="username"]').fill('demo_admin');
    await page.locator('input[name="password"]').fill(password);
    await page.getByRole('button', { name: 'Masuk' }).click();
    await page.waitForURL((url) => url.pathname === '/admin', { timeout: 15000 });
    record('admin-login', true, { route: '/admin' });

    const templateResponse = await context.request.get(`${importUrl}/templat/data_guru`);
    const templateBody = await templateResponse.text();
    const templateHeader = templateBody.split(/\r?\n/)[0];
    record(
      'guru-template-download',
      templateResponse.status() === 200
        && (templateResponse.headers()['content-type'] || '').includes('text/csv')
        && templateHeader === 'NIP,Nama,Email,Telepon,Rumpun',
      { status: templateResponse.status(), header: templateHeader }
    );

    const invalidResponse = await uploadGuruCsv(
      page,
      `E2E-${runId}-invalid-header.csv`,
      guruCsv([['NIP', 'Nama', 'Email', 'Telepon', 'Rumpun']], ['Kode', 'Nama', 'Email', 'Telepon', 'Rumpun'])
    );
    const invalidError = 'Susunan kolom tidak sesuai dengan templat impor yang dipilih.';
    const invalidErrorVisible = await page
      .waitForFunction((message) => document.body.innerText.includes(message), invalidError, { timeout: 5000 })
      .then(() => true)
      .catch(() => false);
    const invalidFeedback = (await page.locator('[role="alert"]').allInnerTexts()).join(' | ');
    record(
      'invalid-header-rejected',
      [302, 303].includes(invalidResponse.status()) && invalidErrorVisible,
      {
        status: invalidResponse.status(),
        location: invalidResponse.headers()['location'] || null,
        path: new URL(page.url()).pathname,
        validationMessageVisible: invalidErrorVisible,
        feedback: invalidFeedback,
      }
    );

    const mixedResponse = await uploadGuruCsv(
      page,
      `E2E-${runId}-mixed.csv`,
      guruCsv([
        [nipRollback, 'Guru Uji Rollback', '', '', groupName],
        [`${nipRollback}-BAD`, 'Guru Uji Rumpun Tidak Ada', '', '', `Rumpun Tidak Ada ${runId}`],
      ])
    );
    const mixedPath = new URL(page.url()).pathname;
    const mixedPreviewVisible = /\/kepsek\/admin\/impor-data-master\/\d+$/.test(mixedPath);
    const mixedBatchId = mixedPreviewVisible ? mixedPath.split('/').pop() : null;
    const mixedRows = page.locator('tbody tr');
    const mixedRowCount = mixedPreviewVisible ? await mixedRows.count() : 0;
    const firstMixedRow = mixedRowCount ? await mixedRows.nth(0).innerText() : '';
    const secondMixedRow = mixedRowCount > 1 ? await mixedRows.nth(1).innerText() : '';
    const mixedPreviewValid = [302, 303].includes(mixedResponse.status())
      && mixedPreviewVisible
      && mixedRowCount === 2
      && firstMixedRow.includes('Valid')
      && secondMixedRow.includes('Gagal')
      && secondMixedRow.includes('Rumpun harus cocok dengan data rumpun yang sudah tersedia.');
    record('mixed-import-preview', mixedPreviewValid, {
      status: mixedResponse.status(),
      location: mixedResponse.headers()['location'] || null,
      path: mixedPath,
      batchId: mixedBatchId,
      rows: mixedRowCount,
      validAndFailedVisible: mixedPreviewValid,
    });

    if (mixedBatchId) {
      await page.getByRole('checkbox', { name: 'Batalkan seluruh penerapan jika ada baris gagal' }).check();
      const [rollbackResponse] = await Promise.all([
        page.waitForResponse((candidate) =>
          candidate.request().method() === 'POST'
          && new URL(candidate.url()).pathname.endsWith(`/impor-data-master/${mixedBatchId}/terapkan`)),
        page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
        page.getByRole('button', { name: 'Terapkan Baris Valid' }).click(),
      ]);
      const rollbackStatusExpected = [302, 303].includes(rollbackResponse.status());
      const rollbackMessage = 'Batch memiliki baris gagal dan opsi batalkan semua dipilih';
      const rollbackFeedbackVisible = await page
        .waitForFunction((message) => document.body.innerText.includes(message), rollbackMessage, { timeout: 5000 })
        .then(() => true)
        .catch(() => false);
      record('mixed-import-cancel-request', rollbackStatusExpected && rollbackFeedbackVisible, {
        status: rollbackResponse.status(),
        batchId: mixedBatchId,
        rollbackFeedbackVisible,
        rollbackSemanticsVerifiedByScratchReadback: 'pending',
      });
    } else {
      record('mixed-import-cancel-request', false, { skipped: 'No mixed-import preview was rendered.' });
    }

    const validResponse = await uploadGuruCsv(
      page,
      `E2E-${runId}-valid.csv`,
      guruCsv([[nipValid, 'Guru Uji Impor Valid', '', '', groupName]])
    );
    const validPath = new URL(page.url()).pathname;
    const validPreviewVisible = /\/kepsek\/admin\/impor-data-master\/\d+$/.test(validPath);
    const validBatchId = validPreviewVisible ? validPath.split('/').pop() : null;
    const validRows = page.locator('tbody tr');
    const validPreviewRowCount = validPreviewVisible ? await validRows.count() : 0;
    const validPreviewBody = validPreviewRowCount ? await validRows.first().innerText() : '';
    const validFeedback = (await page.locator('[role="alert"]').allInnerTexts()).join(' | ');
    const validPreview = [302, 303].includes(validResponse.status())
      && validPreviewRowCount === 1
      && validPreviewBody.includes('Valid')
      && validPreviewBody.includes(nipValid);
    record('valid-import-preview', validPreview, {
      status: validResponse.status(),
      location: validResponse.headers()['location'] || null,
      path: validPath,
      batchId: validBatchId,
      rows: validPreviewRowCount,
      feedback: validFeedback,
    });

    if (validBatchId) {
      const [applyResponse] = await Promise.all([
        page.waitForResponse((candidate) =>
          candidate.request().method() === 'POST'
          && new URL(candidate.url()).pathname.endsWith(`/impor-data-master/${validBatchId}/terapkan`)),
        page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
        page.getByRole('button', { name: 'Terapkan Baris Valid' }).click(),
      ]);
      const applyBody = await page.locator('body').innerText();
      const validApply = [302, 303].includes(applyResponse.status()) && applyBody.includes('Diterapkan');
      record('valid-import-apply-readback', validApply, {
        status: applyResponse.status(),
        batchId: validBatchId,
        appliedStatusVisible: applyBody.includes('Diterapkan'),
      });
    } else {
      record('valid-import-apply-readback', false, { skipped: 'No valid-import preview was rendered.' });
    }

    record('browser-page-errors', pageErrors.length === 0, { count: pageErrors.length });
  } catch (error) {
    record('runner-exception', false, { message: error.message });
  } finally {
    await context.close();
    await browser.close();
  }

  const failures = results.filter((result) => result.result !== 'PASS').length;
  console.log(JSON.stringify({ summary: true, tests: results.length, failures, exit_code: failures ? 1 : 0 }));
  if (failures) process.exitCode = 1;
})().catch((error) => {
  console.error(`admin-master-import-browser-smoke=FAIL reason=${error.message}`);
  process.exitCode = 1;
});
