const path = require('node:path');
const { chromium } = require(path.join(process.env.PLAYWRIGHT_NODE_MODULES, 'playwright'));

const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8081';
const expectedDatabase = process.env.E2E_EXPECTED_DATABASE;
const password = process.env.DEMO_ROLE_PASSWORD;
const usersPath = '/kepsek/pengguna';
const staffPath = '/kepsek/staf';
const results = [];

if (!process.env.PLAYWRIGHT_NODE_MODULES || !expectedDatabase?.startsWith('msbd_scratch_')
  || !password) {
  throw new Error('Scratch database, Playwright, and demo password are required; login not attempted.');
}

const base = new URL(baseUrl);
if (base.protocol !== 'http:' || !['127.0.0.1', 'localhost'].includes(base.hostname)
  || base.port !== '8081') {
  throw new Error('A local E2E server on port 8081 is required.');
}

function record(name, passed, details = {}) {
  results.push({ name, result: passed ? 'PASS' : 'FAIL', ...details });
  console.log(JSON.stringify(results[results.length - 1]));
}

async function applyTextFilter(page, pathname, value) {
  await page.goto(`${baseUrl}${pathname}`, { waitUntil: 'domcontentloaded' });
  const field = page.locator('form[data-auto-filter] input[name="cari"]');
  const [response] = await Promise.all([
    page.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 12000 }),
    field.fill(value),
  ]);
  if (!response) {
    throw new Error(`${pathname} filter did not produce a document navigation.`);
  }
  assertResponseOk(response, pathname);
  return response.status();
}

function assertResponseOk(response, pathname) {
  if (response.status() !== 200) {
    throw new Error(`${pathname} filter returned HTTP ${response.status()}.`);
  }
}

async function rows(table) {
  return table.locator('tbody tr').evaluateAll((items) => items.map((item) =>
    Array.from(item.querySelectorAll('td')).map((cell) => cell.innerText.trim())
  ));
}

function sectionCard(page, title) {
  return page.locator('.card').filter({
    has: page.locator('h2').filter({ hasText: title }),
  });
}

async function main() {
  const browser = await chromium.launch({ headless: true });
  const context = await browser.newContext();
  const page = await context.newPage();
  const pageErrors = [];
  page.on('pageerror', (error) => pageErrors.push(error.message));

  try {
    const loginResponse = await page.goto(`${baseUrl}/masuk`, { waitUntil: 'domcontentloaded' });
    await page.locator('input[name="username"]').fill('demo_admin');
    await page.locator('input[name="password"]').fill(password);
    await page.getByRole('button', { name: 'Masuk' }).click();
    await page.waitForURL((url) => url.pathname === '/admin', { timeout: 15000 });
    record('admin-login', loginResponse.status() === 200, { dashboard: '/admin' });

    const initialResponse = await page.goto(`${baseUrl}${usersPath}`, { waitUntil: 'domcontentloaded' });
    const initialRows = await rows(page);
    record('users-list-loads', initialResponse.status() === 200 && initialRows.length > 0, {
      status: initialResponse.status(),
      rows: initialRows.length,
    });

    const userSearchStatus = await applyTextFilter(page, usersPath, 'demo_tu');
    const tuRows = await rows(page);
    const tuMatch = tuRows.length === 1 && tuRows[0][1] === 'demo_tu'
      && tuRows[0][2] === 'Tata Usaha';
    record('users-search-by-username', tuMatch, {
      status: userSearchStatus,
      matches: tuRows.length,
      expectedAccountVisible: tuRows.some((row) => row[1] === 'demo_tu'),
      roleVisible: tuRows.length === 1 && tuRows[0][2] === 'Tata Usaha',
    });

    const roleSearchStatus = await applyTextFilter(page, usersPath, 'Wali Kelas');
    const waliRows = await rows(page);
    const allWaliRoles = waliRows.length >= 2 && waliRows.every((row) => row[2] === 'Wali Kelas');
    record('users-search-by-role', allWaliRoles, {
      status: roleSearchStatus,
      matches: waliRows.length,
      allMatchesHaveWaliRole: waliRows.every((row) => row[2] === 'Wali Kelas'),
    });

    const quotedUserSearchStatus = await applyTextFilter(page, usersPath, "' OR '1'='1");
    const injectionRows = await rows(page);
    const injectionRejected = injectionRows.length === 0;
    record('users-search-quoted-input-does-not-expand-results', injectionRejected, {
      status: quotedUserSearchStatus,
      matches: injectionRows.length,
    });

    await applyTextFilter(page, usersPath, 'demo_tu');
    const [resetResponse] = await Promise.all([
      page.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 12000 }),
      page.getByRole('link', { name: 'Reset', exact: true }).click(),
    ]);
    if (!resetResponse) {
      throw new Error('Reset pengguna filter did not produce a document navigation.');
    }
    await page.waitForURL((url) => url.pathname === usersPath && !url.searchParams.has('cari'), {
      timeout: 8000,
    });
    const resetRows = await rows(page);
    const resetValid = resetResponse.status() === 200
      && resetRows.some((row) => row[1] === 'demo_tu')
      && resetRows.length === initialRows.length;
    record('users-filter-reset', resetValid, {
      status: resetResponse.status(),
      queryCleared: !new URL(page.url()).searchParams.has('cari'),
      rowsAfterReset: resetRows.length,
      initialRows: initialRows.length,
    });

    const staffUsernameSearchStatus = await applyTextFilter(page, staffPath, 'demo_tu');
    const staffCard = sectionCard(page, 'Data Staf');
    const staffRows = await rows(staffCard);
    const staffMatch = staffRows.length === 1 && staffRows[0][3] === 'demo_tu';
    const waliCard = sectionCard(page, 'Data Wali Kelas');
    const staffPageWaliRows = await rows(waliCard);
    const waliListEmpty = staffPageWaliRows.length === 1
      && staffPageWaliRows[0][0].includes('Belum ada akun');
    record('staff-search-by-account-username', staffMatch && waliListEmpty, {
      status: staffUsernameSearchStatus,
      staffMatches: staffRows.length,
      staffAccountVisible: staffRows.some((row) => row[3] === 'demo_tu'),
      waliListEmpty,
    });

    const staffNameSearchStatus = await applyTextFilter(page, staffPath, 'Staf TU Demo');
    const nameRows = await rows(sectionCard(page, 'Data Staf'));
    record('staff-search-by-name', nameRows.length === 1 && nameRows[0][0] === 'Staf TU Demo', {
      status: staffNameSearchStatus,
      matches: nameRows.length,
      expectedNameVisible: nameRows.length === 1 && nameRows[0][0] === 'Staf TU Demo',
    });

    const staffJobSearchStatus = await applyTextFilter(page, staffPath, 'Tata Usaha');
    const jobRows = await rows(sectionCard(page, 'Data Staf'));
    const jobMatch = jobRows.length === 1 && jobRows[0][1] === 'Tata Usaha';
    record('staff-search-by-job-title', jobMatch, {
      status: staffJobSearchStatus,
      matches: jobRows.length,
      jobTitleVisible: jobRows.length === 1 && jobRows[0][1] === 'Tata Usaha',
    });

    const staffNipSearchStatus = await applyTextFilter(page, staffPath, 'DEMO-GURU-8');
    const nipRows = await rows(sectionCard(page, 'Data Wali Kelas'));
    record('staff-search-by-teacher-nip', nipRows.length === 1 && nipRows[0][1] === 'DEMO-GURU-8', {
      status: staffNipSearchStatus,
      matches: nipRows.length,
      expectedNipVisible: nipRows.length === 1 && nipRows[0][1] === 'DEMO-GURU-8',
    });

    const quotedStaffSearchStatus = await applyTextFilter(page, staffPath, "' OR '1'='1");
    const quotedStaffRows = [
      ...await rows(sectionCard(page, 'Data Staf')),
      ...await rows(sectionCard(page, 'Data Wali Kelas')),
    ];
    record('staff-search-quoted-input-does-not-expand-results', quotedStaffRows.length === 2
      && quotedStaffRows.every((row) => row[0].includes('Tidak ada data') || row[0].includes('Belum ada akun')), {
      status: quotedStaffSearchStatus,
      resultRows: quotedStaffRows.length,
      noAccountRowsReturned: quotedStaffRows.length === 2
        && quotedStaffRows.every((row) => row[0].includes('Tidak ada data') || row[0].includes('Belum ada akun')),
    });

    record('browser-page-errors', pageErrors.length === 0, { count: pageErrors.length });
  } catch (error) {
    record('runner-exception', false, { message: error.message });
  } finally {
    await context.close();
    await browser.close();
  }

  const failures = results.filter((result) => result.result !== 'PASS').length;
  console.log(JSON.stringify({
    summary: true,
    database: expectedDatabase,
    tests: results.length,
    passed: results.length - failures,
    failures,
    exit_code: failures === 0 ? 0 : 1,
  }));
  if (failures > 0) process.exitCode = 1;
}

main().catch((error) => {
  console.error(`admin-search-staff-browser-smoke=ERROR ${error.message}`);
  process.exitCode = 1;
});
