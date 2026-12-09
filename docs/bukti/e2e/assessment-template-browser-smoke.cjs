const path = require('node:path');
const { chromium } = require(path.join(process.env.PLAYWRIGHT_NODE_MODULES, 'playwright'));

const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8085';
const password = process.env.DEMO_ROLE_PASSWORD;
const today = process.env.E2E_TODAY;
const assignmentId = process.env.E2E_GRADE_ASSIGNMENT;
const periodId = process.env.E2E_ASSESSMENT_PERIOD;
const classId = process.env.E2E_WALI_CLASS;
const semesterId = process.env.E2E_WALI_SEMESTER;
const results = [];

if (![password, today, assignmentId, periodId, classId, semesterId].every(Boolean)
  || !process.env.PLAYWRIGHT_NODE_MODULES) {
  throw new Error('Required isolated E2E configuration is missing.');
}

function record(name, passed, details = {}) {
  results.push({ name, result: passed ? 'PASS' : 'FAIL', ...details });
  console.log(JSON.stringify(results[results.length - 1]));
  if (!passed) {
    throw new Error(`${name} failed.`);
  }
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

async function downloadCsv(context, pathWithQuery, expectedHeader) {
  const response = await context.request.get(`${baseUrl}${pathWithQuery}`, {
    maxRedirects: 0,
    timeout: 15000,
  });
  const body = await response.text();
  const contentType = response.headers()['content-type'] || '';
  return {
    status: response.status(),
    contentType,
    body,
    valid: response.status() === 200
      && contentType.includes('text/csv')
      && body.split(/\r?\n/)[0] === expectedHeader,
  };
}

async function setPeriod(page, status, startDate, endDate) {
  await page.goto(`${baseUrl}/akademik/penilaian`, { waitUntil: 'domcontentloaded' });
  const form = page.locator('form').filter({
    has: page.locator(`input[name="id_periode_penilaian"][value="${periodId}"]`),
  });
  await form.locator('select[name="status"]').selectOption(status);
  await form.locator('input[name="tanggal_mulai_input"]').fill(startDate);
  await form.locator('input[name="tanggal_akhir_input"]').fill(endDate);
  await form.getByRole('button', { name: 'Simpan Periode' }).click();
  await page.getByText('Pengaturan periode penilaian berhasil disimpan.').waitFor({ timeout: 10000 });
}

(async () => {
  const browser = await chromium.launch({ headless: true });
  const contexts = [];
  let periodEnabled = false;

  try {
    const kurikulum = await login(browser, 'demo_pks_kurikulum', '/kurikulum');
    contexts.push(kurikulum.context);
    periodEnabled = true;
    await setPeriod(kurikulum.page, 'dibuka', today, today);
    record('open-assessment-period', true, { periodId, scratchOnly: true });

    const teacher = await login(browser, 'demo_guru_mapel', '/guru');
    contexts.push(teacher.context);
    const grade = await downloadCsv(
      teacher.context,
      `/guru/nilai/impor/templat?id_penugasan_mengajar=${assignmentId}&id_periode_penilaian=${periodId}`,
      'NISN,NIS,Nama,Pengetahuan,Tugas,Praktikum',
    );
    record('guru-grade-template', grade.valid, {
      status: grade.status,
      contentType: grade.contentType,
      rosterRows: Math.max(0, grade.body.trimEnd().split(/\r?\n/).length - 1),
    });

    const wali = await login(browser, 'demo_wali_kelas', '/wali');
    contexts.push(wali.context);
    const personality = await downloadCsv(
      wali.context,
      `/wali/penilaian-impor/kepribadian/templat?id_kelas=${classId}&id_periode_penilaian=${periodId}`,
      'NISN,NIS,Nama,Perilaku,Kerajinan,Kerapian,Kebersihan',
    );
    record('wali-personality-template', personality.valid, {
      status: personality.status,
      contentType: personality.contentType,
      rosterRows: Math.max(0, personality.body.trimEnd().split(/\r?\n/).length - 1),
    });

    const extracurricular = await downloadCsv(
      wali.context,
      `/wali/penilaian-impor/ekskul/templat?id_semester=${semesterId}&id_kelas=${classId}`,
      'NISN,NIS,Nama,Ekstrakurikuler,Nilai,Keterangan',
    );
    record('wali-extracurricular-template', extracurricular.valid, {
      status: extracurricular.status,
      contentType: extracurricular.contentType,
      rosterRows: Math.max(0, extracurricular.body.trimEnd().split(/\r?\n/).length - 1),
    });

    const invalidClass = await downloadCsv(
      wali.context,
      `/wali/penilaian-impor/kepribadian/templat?id_kelas=999999&id_periode_penilaian=${periodId}`,
      'NISN,NIS,Nama,Perilaku,Kerajinan,Kerapian,Kebersihan',
    );
    record('wali-cannot-download-unassigned-class-template', invalidClass.status === 404, {
      status: invalidClass.status,
    });

    const student = await login(browser, 'demo_siswa', '/siswa');
    contexts.push(student.context);
    const denied = await student.context.request.get(
      `${baseUrl}/guru/nilai/impor/templat?id_penugasan_mengajar=${assignmentId}&id_periode_penilaian=${periodId}`,
      { maxRedirects: 0, timeout: 15000 },
    );
    record('student-denied-grade-template', denied.status() === 404, {
      status: denied.status(),
    });
  } finally {
    let cleanupError;
    try {
      if (periodEnabled) {
        const kurikulum = contexts[0];
        const page = kurikulum.pages()[0];
        await setPeriod(page, 'belum_dibuka', '', '');
        record('restore-assessment-period', true, { periodId, scratchOnly: true });
      }
    } catch (error) {
      cleanupError = error;
    } finally {
      for (const context of contexts) {
        await context.close();
      }
      await browser.close();
    }
    if (cleanupError) throw cleanupError;
  }

  console.log(JSON.stringify({
    summary: true,
    tests: results.length,
    failures: results.filter((result) => result.result !== 'PASS').length,
  }));
})().catch((error) => {
  console.error(`assessment-template-browser-smoke=FAIL reason=${error.message}`);
  process.exitCode = 1;
});
