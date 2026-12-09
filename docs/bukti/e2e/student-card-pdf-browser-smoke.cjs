const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require(path.join(process.env.PLAYWRIGHT_NODE_MODULES, 'playwright'));

const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8086';
const database = process.env.E2E_EXPECTED_DATABASE;
const password = process.env.DEMO_ROLE_PASSWORD;
const studentId = process.env.E2E_STUDENT_ID;
const stampImage = process.env.E2E_STAMP_IMAGE;
const stampPath = process.env.E2E_STAMP_PATH;

if (!database?.startsWith('msbd_scratch_') || !password || !studentId
  || (!stampImage && !stampPath)
  || !process.env.PLAYWRIGHT_NODE_MODULES) {
  throw new Error('Isolated scratch and browser configuration are required.');
}

async function login(browser, username, dashboard) {
  const context = await browser.newContext({ acceptDownloads: true });
  const page = await context.newPage();
  await page.goto(`${baseUrl}/masuk`, { waitUntil: 'domcontentloaded' });
  await page.locator('input[name="username"]').fill(username);
  await page.locator('input[name="password"]').fill(password);
  await page.getByRole('button', { name: 'Masuk' }).click();
  await page.waitForURL((url) => url.pathname === dashboard, { timeout: 15000 });
  return { context, page };
}

function assert(condition, message) {
  if (!condition) throw new Error(message);
}

(async () => {
  const browser = await chromium.launch({ headless: true });
  const contexts = [];
  const results = [];
  const record = (name, passed, details = {}) => {
    results.push({ name, result: passed ? 'PASS' : 'FAIL', ...details });
    console.log(JSON.stringify(results[results.length - 1]));
    assert(passed, `${name} failed.`);
  };

  try {
    const tu = await login(browser, 'demo_tu', '/tu');
    contexts.push(tu.context);
    await tu.page.goto(`${baseUrl}/tu/identitas-dokumen`, { waitUntil: 'domcontentloaded' });
    const identityForm = tu.page.locator('form').filter({
      has: tu.page.locator('input[name="_method"][value="PUT"]'),
    });
    await identityForm.locator('input[name="cap"]').setInputFiles({
      name: 'cap-sintetis-e2e.png',
      mimeType: 'image/png',
      buffer: stampPath
        ? fs.readFileSync(stampPath)
        : Buffer.from(stampImage, 'base64'),
    });
    const [identityResponse] = await Promise.all([
      tu.page.waitForResponse((response) =>
        ['POST', 'PUT'].includes(response.request().method())
        && new URL(response.url()).pathname === '/tu/identitas-dokumen',
      { timeout: 15000 }),
      identityForm.getByRole('button', { name: 'Simpan cap dan identitas' }).click(),
    ]);
    await tu.page.waitForLoadState('domcontentloaded');
    const identityBody = await tu.page.locator('body').innerText();
    const identitySaved = [302, 303].includes(identityResponse.status())
      && identityResponse.headers().location?.includes('/tu/identitas-dokumen');
    record('tu-uploaded-synthetic-school-stamp', identitySaved, {
      scratchOnly: true,
      status: identityResponse.status(),
      successVisible: identityBody.includes('Cap dan identitas dokumen berhasil disimpan.'),
      validationVisible: identityBody.includes('tidak dapat') || identityBody.includes('harus') || identityBody.includes('valid'),
    });

    await tu.page.goto(`${baseUrl}/tu/kartu`, { waitUntil: 'domcontentloaded' });
    const issuanceForm = tu.page.locator('form').filter({
      has: tu.page.locator(`input[name="id_siswa[]"][value="${studentId}"]`),
    });
    const cardForm = tu.page.locator('form').filter({
      has: tu.page.locator('input[name="id_kartu[]"]'),
    });
    const initialIds = await cardForm.locator('input[name="id_kartu[]"]').evaluateAll(
      (inputs) => inputs.map((input) => input.value),
    );
    let printCardId;
    if (await issuanceForm.count() === 1) {
      await issuanceForm.locator(`input[name="id_siswa[]"][value="${studentId}"]`).check();
      await issuanceForm.getByRole('button', { name: 'Terbitkan kartu terpilih' }).click();
      await tu.page.getByText(/kartu masuk ke antrean cetak/i).waitFor({ timeout: 15000 });
      const queuedIds = await tu.page.locator('form input[name="id_kartu[]"]').evaluateAll(
        (inputs) => inputs.map((input) => input.value),
      );
      const newIds = queuedIds.filter((id) => !initialIds.includes(id));
      assert(newIds.length === 1, 'Kartu baru tidak ditemukan pada antrean cetak.');
      printCardId = newIds[0];
      record('tu-issued-student-card', true, { queueItems: newIds.length });
    } else {
      if (initialIds.length === 1) {
        printCardId = initialIds[0];
        record('tu-uses-existing-scratch-card', true, { cardId: printCardId });
      } else {
        printCardId = null;
        record('tu-card-already-active-in-rerun', true);
      }
    }

    if (printCardId) {
      const printForm = tu.page.locator('form').filter({
        has: tu.page.locator(`input[name="id_kartu[]"][value="${printCardId}"]`),
      });
      await printForm.locator(`input[name="id_kartu[]"][value="${printCardId}"]`).check();
      const token = await tu.page.locator('input[name="_token"]').first().getAttribute('value');
      const printResult = await tu.page.evaluate(async ({ url, token, printCardId }) => {
        const form = new FormData();
        form.append('_token', token);
        form.append('id_kartu[]', printCardId);
        const response = await fetch(url, {
          method: 'POST',
          body: form,
          credentials: 'include',
        });
        const bytes = new Uint8Array(await response.arrayBuffer());
        return {
          status: response.status,
          contentType: response.headers.get('content-type') || '',
          bytes: bytes.length,
          header: String.fromCharCode(...bytes.slice(0, 4)),
        };
      }, {
        url: `${baseUrl}/tu/kartu/cetak`,
        token,
        printCardId,
      });
      record('tu-printed-card-pdf', printResult.status === 200
        && printResult.contentType.includes('application/pdf')
        && printResult.header === '%PDF'
        && printResult.bytes > 0, {
        status: printResult.status,
        contentType: printResult.contentType,
        bytes: printResult.bytes,
        pdfHeader: printResult.header,
      });
    }

    const student = await login(browser, 'demo_siswa', '/siswa');
    contexts.push(student.context);
    const digitalPage = await student.page.goto(`${baseUrl}/siswa/kartu`, {
      waitUntil: 'domcontentloaded',
    });
    const sideHeadings = await student.page.locator('h2').allTextContents();
    const frontPhoto = await student.page.locator('img[alt="Pas foto siswa"]').count();
    const schoolStamp = await student.page.locator('img[alt="Stempel sekolah"]').count();
    const principalSignature = await student.page.locator('img[alt="Tanda tangan Kepala Sekolah"]').count();
    const verificationQr = await student.page.locator('img[alt="QR verifikasi kartu"]').count();
    record('student-digital-card-renders-two-sides', digitalPage.status() === 200
      && sideHeadings.includes('Sisi Depan')
      && sideHeadings.includes('Sisi Belakang')
      && frontPhoto === 1
      && schoolStamp === 1
      && principalSignature === 1
      && verificationQr === 1, {
      status: digitalPage.status(),
      frontPhoto,
      schoolStamp,
      principalSignature,
      verificationQr,
    });

    const pdf = await student.context.request.get(`${baseUrl}/siswa/kartu/pdf`, {
      maxRedirects: 0,
      timeout: 30000,
    });
    const studentPdf = await pdf.body();
    record('student-downloads-own-card-pdf', pdf.status() === 200
      && (pdf.headers()['content-type'] || '').includes('application/pdf')
      && studentPdf.subarray(0, 4).toString() === '%PDF', {
      status: pdf.status(),
      contentType: pdf.headers()['content-type'] || '',
      bytes: studentPdf.length,
      pdfHeader: studentPdf.subarray(0, 4).toString(),
    });

    const otherStudent = await login(browser, 'demo_siswa_rapor', '/siswa');
    contexts.push(otherStudent.context);
    const denied = await otherStudent.context.request.get(`${baseUrl}/siswa/kartu/pdf`, {
      maxRedirects: 0,
      timeout: 15000,
    });
    record('student-without-card-cannot-download-another-card', denied.status() === 404, {
      status: denied.status(),
    });
  } finally {
    for (const context of contexts) await context.close();
    await browser.close();
  }

  console.log(JSON.stringify({
    summary: true,
    database,
    tests: results.length,
    failures: results.filter((result) => result.result !== 'PASS').length,
  }));
})().catch((error) => {
  console.error(`student-card-pdf-browser-smoke=FAIL reason=${error.message}`);
  process.exitCode = 1;
});
