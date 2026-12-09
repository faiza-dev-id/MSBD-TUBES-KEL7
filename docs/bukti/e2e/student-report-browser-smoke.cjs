const path = require('node:path');
const nodeModules = process.env.PLAYWRIGHT_NODE_MODULES;

if (!nodeModules) {
  throw new Error('PLAYWRIGHT_NODE_MODULES is required.');
}

const { chromium } = require(path.join(nodeModules, 'playwright'));
const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8087';
const database = process.env.E2E_EXPECTED_DATABASE;
const password = process.env.DEMO_ROLE_PASSWORD;
const ownReportId = process.env.E2E_OWN_REPORT_ID;
const otherReportId = process.env.E2E_OTHER_REPORT_ID;
const semesterId = process.env.E2E_SEMESTER_ID;
const unreleasedPeriodId = process.env.E2E_UNRELEASED_PERIOD_ID;
const targetUrl = new URL(baseUrl);

if (targetUrl.protocol !== 'http:' || !['127.0.0.1', 'localhost'].includes(targetUrl.hostname)
  || targetUrl.port !== '8087' || !database || !database.startsWith('msbd_scratch_') || !password
  || !ownReportId || !otherReportId || !semesterId || !unreleasedPeriodId) {
  throw new Error('A named scratch database and isolated report fixtures are required.');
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
  return { context, page };
}

(async () => {
  const browser = await chromium.launch({ headless: true });
  const contexts = [];

  try {
    const student = await login(browser, 'demo_siswa_rapor', '/siswa');
    contexts.push(student.context);
    const response = await student.page.goto(`${baseUrl}/siswa/rapor`, {
      waitUntil: 'domcontentloaded',
    });
    const text = (await student.page.locator('body').innerText()).replace(/\s+/g, ' ');
    const disabledPeriods = await student.page.locator(
      'nav[aria-label="Pilih periode rapor"] [aria-disabled="true"]',
    ).allInnerTexts();
    const pdfLinks = await student.page.locator('a[href*="/pdf"]').count();
    const actionableElements = await student.page.locator('a, button').evaluateAll(
      (elements) => elements.filter((element) => {
        const label = (element.innerText || '').trim();
        const href = element.getAttribute('href') || '';
        return /\b(unduh|cetak|download|print)\b/i.test(label)
          || /\/pdf(?:$|[?#])/i.test(href)
          || element.hasAttribute('download');
      }).length,
    );
    const reportContentVisible = text.includes('LAPORAN HASIL BELAJAR')
      && text.includes('Nilai Pengetahuan')
      && text.includes('NIS / NISN');

    record('student-report-page-renders-read-only-content', response.status() === 200
      && reportContentVisible, {
      status: response.status(),
      headingAndFieldsPresent: reportContentVisible,
    });
    record('student-report-is-labeled-nonofficial',
      text.includes('Tampilan informasi, bukan dokumen resmi'));
    record('unreleased-period-is-disabled',
      disabledPeriods.some((label) => label.includes('Belum dirilis')),
      { disabledPeriodCount: disabledPeriods.length });
    record('student-report-has-no-print-or-download-action',
      !(/\b(unduh|cetak)\b/i.test(text)) && pdfLinks === 0 && actionableElements === 0,
      { pdfLinks, actionableElements });
    record('student-view-omits-official-document-fields',
      !(/rata-rata|predikat|nomor dokumen|tanda tangan|stempel|\bQR\b/i.test(text)));

    const unreleased = await student.context.request.get(
      `${baseUrl}/siswa/rapor?semester=${encodeURIComponent(semesterId)}`
        + `&periode=${encodeURIComponent(unreleasedPeriodId)}`,
      { maxRedirects: 0 },
    );
    record('direct-unreleased-period-request-is-rejected', unreleased.status() === 404,
      { status: unreleased.status() });

    const ownPdf = await student.context.request.get(
      `${baseUrl}/siswa/rapor/${encodeURIComponent(ownReportId)}/pdf`,
      { maxRedirects: 0 },
    );
    record('student-cannot-request-own-report-pdf', ownPdf.status() === 404,
      { status: ownPdf.status() });

    const otherPdf = await student.context.request.get(
      `${baseUrl}/siswa/rapor/${encodeURIComponent(otherReportId)}/pdf`,
      { maxRedirects: 0 },
    );
    record('student-cannot-request-another-students-report-pdf', otherPdf.status() === 404,
      { status: otherPdf.status() });

    const tu = await login(browser, 'demo_tu', '/tu');
    contexts.push(tu.context);
    const officialPdf = await tu.context.request.get(
      `${baseUrl}/tu/rapor/${encodeURIComponent(ownReportId)}/pdf`,
      { maxRedirects: 0, timeout: 30000 },
    );
    const bytes = await officialPdf.body();
    const contentType = officialPdf.headers()['content-type'] || '';
    const pdfHeader = bytes.subarray(0, 4).toString();
    record('tu-can-download-a-valid-official-report-pdf',
      officialPdf.status() === 200
        && contentType.includes('application/pdf')
        && pdfHeader === '%PDF', {
        status: officialPdf.status(),
        contentType,
        bytes: bytes.length,
        pdfHeader,
        scratchOnly: true,
      });
  } finally {
    for (const context of contexts) await context.close();
    await browser.close();
  }

  const failed = results.filter((result) => result.result !== 'PASS').length;
  console.log(JSON.stringify({
    summary: true,
    database,
    tests: results.length,
    passed: results.length - failed,
    failures: failed,
    exit_code: failed === 0 ? 0 : 1,
  }));
  if (failed > 0) process.exitCode = 1;
})().catch((error) => {
  console.error(`student-report-browser-smoke=ERROR ${error.message}`);
  process.exit(1);
});
