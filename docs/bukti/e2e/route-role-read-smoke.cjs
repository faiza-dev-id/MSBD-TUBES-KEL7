const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require(path.join(process.env.PLAYWRIGHT_NODE_MODULES, 'playwright'));

const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8084';
const password = process.env.DEMO_ROLE_PASSWORD;
const accounts = [
  { primary: 'admin', username: 'demo_admin', dashboard: '/admin', roles: ['admin'] },
  { primary: 'kepsek', username: 'demo_kepsek', dashboard: '/kepsek', roles: ['kepsek', 'wali_kelas', 'guru_mapel'] },
  { primary: 'pks_kurikulum', username: 'demo_pks_kurikulum', dashboard: '/kurikulum', roles: ['pks_kurikulum', 'wali_kelas', 'guru_mapel'] },
  { primary: 'pks_kesiswaan', username: 'demo_pks_kesiswaan', dashboard: '/kesiswaan', roles: ['pks_kesiswaan', 'wali_kelas', 'guru_mapel'] },
  { primary: 'pks_sarpras', username: 'demo_pks_sarpras', dashboard: '/sarpras', roles: ['pks_sarpras', 'guru_mapel'] },
  { primary: 'tu', username: 'demo_tu', dashboard: '/tu', roles: ['tu'] },
  { primary: 'wali_kelas', username: 'demo_wali_kelas', dashboard: '/wali', roles: ['wali_kelas', 'guru_mapel'] },
  { primary: 'guru_mapel', username: 'demo_guru_mapel', dashboard: '/guru', roles: ['guru_mapel'] },
  { primary: 'siswa', username: 'demo_siswa', dashboard: '/siswa', roles: ['siswa'] },
];

if (!password || !process.env.PLAYWRIGHT_NODE_MODULES) {
  throw new Error('DEMO_ROLE_PASSWORD and PLAYWRIGHT_NODE_MODULES must be set.');
}

const routeInventory = fs.readFileSync(path.join(__dirname, 'routes.json'), 'utf8')
  .replace(/^\uFEFF/, '');
const routes = JSON.parse(routeInventory);
const specPath = path.resolve(__dirname, '..', '..', 'SPEC_ROMBAK_V3.md');
const accessPath = path.resolve(__dirname, '..', '..', 'MATRIKS_HAK_AKSES.md');
const spec = fs.readFileSync(specPath, 'utf8');
const specMatrix = spec.slice(spec.indexOf('### 3.4'), spec.indexOf('## 4.'));
const accessMatrix = fs.readFileSync(accessPath, 'utf8');
const roleColumns = [
  'admin',
  'kepsek',
  'pks_kurikulum',
  'pks_kesiswaan',
  'pks_sarpras',
  'tu',
  'wali_kelas',
  'guru_mapel',
  'siswa',
];
const permissions = new Map(roleColumns.map((role) => [role, new Set()]));

for (const line of specMatrix.split(/\r?\n/)) {
  if (!line.startsWith('|') || !line.includes('`')) {
    continue;
  }
  const cells = line.split('|').slice(1, -1).map((cell) => cell.trim());
  const codes = [...cells[0].matchAll(/`([^`]+)`/g)].map((match) => match[1]);
  if (!codes.length || cells.length < roleColumns.length + 1) {
    continue;
  }
  for (let index = 0; index < roleColumns.length; index++) {
    if (cells[index + 1] === '✓' || cells[index + 1] === 'R') {
      for (const code of codes) {
        permissions.get(roleColumns[index]).add(code);
      }
    }
  }
}

const roleHeadings = new Map([
  ['admin', 'admin'],
  ['kepsek', 'kepsek'],
  ['guru mapel', 'guru_mapel'],
  ['pks kesiswaan', 'pks_kesiswaan'],
  ['pks kurikulum', 'pks_kurikulum'],
  ['pks sarpras', 'pks_sarpras'],
  ['siswa', 'siswa'],
  ['tu', 'tu'],
  ['wali kelas', 'wali_kelas'],
]);
let currentRole = null;
for (const line of accessMatrix.split(/\r?\n/)) {
  const heading = line.match(/^##\s+(.+)$/);
  if (heading) {
    currentRole = roleHeadings.get(heading[1].trim().toLowerCase()) || null;
    continue;
  }
  const permission = line.match(/\|\s*`([^`]+)`\s*\|/);
  if (currentRole && permission) {
    permissions.get(currentRole).add(permission[1]);
  }
}
const knownPermissions = new Set([...permissions.values()].flatMap((set) => [...set]));

const getRoutes = routes.filter((route) =>
  route.method.split('|').includes('GET')
  && !route.uri.startsWith('api/')
  && route.middleware.includes('web')
);
const apiGetRoutes = routes.filter((route) =>
  route.method.split('|').includes('GET')
  && route.uri.startsWith('api/')
  && route.middleware.includes('api')
);
const includeApi = process.env.E2E_INCLUDE_API === '1';
const apiOnly = process.env.E2E_API_ONLY === '1';
const checkedRoutes = apiOnly
  ? apiGetRoutes
  : includeApi ? [...getRoutes, ...apiGetRoutes] : getRoutes;
const selectedApiRoles = new Set(
  (process.env.E2E_API_ACCOUNT_ROLES || '').split(',').map((role) => role.trim()).filter(Boolean)
);
const checkedAccounts = apiOnly && selectedApiRoles.size
  ? accounts.filter((account) => selectedApiRoles.has(account.primary))
  : accounts;

if (apiOnly && selectedApiRoles.size && checkedAccounts.length !== selectedApiRoles.size) {
  throw new Error('E2E_API_ACCOUNT_ROLES contains an unknown or duplicate role.');
}
if ((apiOnly || includeApi) && checkedRoutes.some((route) => route.uri === 'api/absensi/rekap')
  && !/^\d+$/.test(process.env.E2E_API_SEMESTER_ID || '')) {
  throw new Error('E2E_API_SEMESTER_ID must identify an existing scratch semester.');
}

function requestOptions(route) {
  return {
    maxRedirects: 0,
    timeout: 10000,
    ...(route.uri.startsWith('api/') ? { headers: { Origin: baseUrl } } : {}),
  };
}

async function loginApi(context, account) {
  const response = await context.request.post(`${baseUrl}/api/login`, {
    headers: {
      Accept: 'application/json',
      'User-Agent': 'E2E-route-role-api-smoke-20261209',
    },
    data: {
      username: account.username,
      password,
      device_name: 'e2e-route-role-smoke-20261209',
    },
    timeout: 10000,
  });
  if (response.status() !== 200) {
    throw new Error(`API login failed for ${account.primary}: HTTP ${response.status()}`);
  }
  const payload = await response.json();
  if (typeof payload.token !== 'string' || payload.token.length === 0) {
    throw new Error(`API login returned no token for ${account.primary}.`);
  }
  return payload.token;
}

function apiRequestOptions(route, token) {
  const options = requestOptions(route);
  if (!route.uri.startsWith('api/') || !token) {
    return options;
  }
  return {
    ...options,
    headers: {
      ...options.headers,
      Authorization: `Bearer ${token}`,
    },
  };
}

function requestUrl(route) {
  if (route.name === 'rapor.verifikasi' && process.env.E2E_REPORT_CODE) {
    return `${baseUrl}/verifikasi-rapor/${encodeURIComponent(process.env.E2E_REPORT_CODE)}`;
  }
  if (route.name === 'dokumen.verifikasi' && process.env.E2E_CARD_CODE) {
    return `${baseUrl}/verifikasi/${encodeURIComponent(process.env.E2E_CARD_CODE)}`;
  }
  let uri = route.uri.replace(/\{[^}?]+\?\}/g, '');
  uri = uri.replace(/\{([^}]+)\}/g, (_match, name) => {
    const replacements = {
      id: '1',
      id_siswa: '1',
      id_kelas: '83',
      id_periode: '1',
      id_semester: '1',
      id_penugasan: '1',
      id_pengajuan: '1',
      id_dokumen: '1',
      id_kartu: '1',
      id_laporan: '1',
      id_rapor: '1',
      kode: 'E2E-TIDAK-DITEMUKAN',
      tab: 'agama',
    };
    return encodeURIComponent(replacements[name] || '1');
  });
  uri = uri.replace(/\/+/g, '/').replace(/^\/|\/$/g, '');
  const url = `${baseUrl}/${uri}`;
  if (route.uri === 'api/absensi/rekap') {
    return `${url}?id_semester=${encodeURIComponent(process.env.E2E_API_SEMESTER_ID)}`;
  }
  return url;
}

function accessExpectation(route, account, activeRole) {
  const middleware = route.middleware;
  const roleGroups = middleware
    .map((item) => item.match(/(?:EnsureRole|role):(.+)$/))
    .filter(Boolean)
    .map((match) => match[1].split(','));
  for (const group of roleGroups) {
    if (!group.includes(activeRole)) {
      const fallbackRole = group.find((role) => account.roles.includes(role));
      if (!fallbackRole) {
        return { expected: 'DENY', activeRole };
      }
      activeRole = fallbackRole;
    }
  }

  const codes = middleware
    .map((item) => item.match(/(?:CheckPermission|permission):([^,]+)$/))
    .filter(Boolean)
    .map((match) => match[1]);
  if (codes.some((code) => !knownPermissions.has(code))) {
    return { expected: 'UNMAPPED_PERMISSION', activeRole };
  }
  if (codes.some((code) => !permissions.get(activeRole).has(code))) {
    return { expected: 'DENY', activeRole };
  }
  return { expected: 'ALLOW', activeRole };
}

function resultRow(kind, role, route, expected, activeRole, actual, result) {
  console.log(JSON.stringify({
    kind,
    role,
    activeRole,
    method: 'GET',
    uri: `/${route.uri}`,
    name: route.name,
    expected,
    actual,
    result,
  }));
}

function isAllowedStatus(status) {
  return status >= 200 && status < 400;
}

function isDeniedStatus(status) {
  return status === 401 || status === 403 || status === 404;
}

(async () => {
  const browser = await chromium.launch({ headless: true });
  let checks = 0;
  let failures = 0;
  let unverified = 0;
  let apiTokensIssued = 0;
  let apiTokensRevoked = 0;

  try {
    const guestContext = await browser.newContext();
    try {
      for (const route of checkedRoutes) {
        const restricted = route.middleware.some((item) =>
          /(?:EnsureRole|role):/.test(item) || item === 'Illuminate\\Auth\\Middleware\\Authenticate:sanctum'
        );
        const response = await guestContext.request.get(requestUrl(route), requestOptions(route));
        const actual = response ? response.status() : 0;
        const expected = restricted ? 'DENY' : 'ALLOW';
        const passed = restricted ? isDeniedStatus(actual) : isAllowedStatus(actual);
        resultRow('guest', 'guest', route, expected, 'guest', actual, passed ? 'PASS' : 'FAIL');
        checks++;
        if (!passed) failures++;
      }
    } finally {
      await guestContext.close();
    }

    for (const account of checkedAccounts) {
      const context = await browser.newContext();
      let apiToken = null;
      try {
        if (apiOnly) {
          apiToken = await loginApi(context, account);
          apiTokensIssued++;
        } else {
          const page = await context.newPage();
          await page.goto(`${baseUrl}/masuk`);
          await page.locator('input[name="username"]').fill(account.username);
          await page.locator('input[name="password"]').fill(password);
          await Promise.all([
            page.waitForURL((url) => url.pathname === account.dashboard, {
              timeout: 15000,
              waitUntil: 'domcontentloaded',
            }),
            page.getByRole('button', { name: 'Masuk' }).click(),
          ]);
          if (includeApi) {
            apiToken = await loginApi(context, account);
            apiTokensIssued++;
          }
        }
        let activeRole = account.primary;

        for (const route of checkedRoutes) {
          const expectation = accessExpectation(route, account, activeRole);
          const expected = expectation.expected;
          activeRole = expectation.activeRole;
          if (expected === 'UNMAPPED_PERMISSION') {
            resultRow('role', account.primary, route, expected, activeRole, 'not-requested', 'UNVERIFIED');
            unverified++;
            continue;
          }

          const response = await context.request.get(requestUrl(route), apiRequestOptions(route, apiToken));
          const actual = response ? response.status() : 0;
          const passed = expected === 'DENY' ? isDeniedStatus(actual) : isAllowedStatus(actual);
          const result = expected === 'ALLOW' && actual === 404
            ? 'UNVERIFIED_RESOURCE'
            : passed ? 'PASS' : 'FAIL';
          resultRow('role', account.primary, route, expected, activeRole, actual, result);
          checks++;
          if (result === 'FAIL') failures++;
          if (result === 'UNVERIFIED_RESOURCE') unverified++;
        }
      } finally {
        if (apiToken) {
          try {
            const logout = await context.request.post(`${baseUrl}/api/logout`, {
              headers: {
                Accept: 'application/json',
                Authorization: `Bearer ${apiToken}`,
              },
              timeout: 10000,
            });
            if (logout.status() === 200) {
              apiTokensRevoked++;
            } else {
              failures++;
              console.error(`api-token-cleanup=FAIL role=${account.primary} status=${logout.status()}`);
            }
          } catch (error) {
            failures++;
            console.error(`api-token-cleanup=FAIL role=${account.primary} reason=${error.message}`);
          }
        }
        await context.close();
      }
    }
  } finally {
    await browser.close();
  }

  console.log(JSON.stringify({
    summary: true,
    scope: apiOnly
      ? 'static API GET routes only; dynamic routes and writes excluded'
      : includeApi
        ? 'static web/API GET routes only; dynamic routes and writes excluded'
        : 'static web GET routes only; dynamic routes, APIs, and writes excluded',
    routes: checkedRoutes.length,
    apiRoutes: apiOnly || includeApi ? apiGetRoutes.length : 0,
    apiTokensIssued,
    apiTokensRevoked,
    accounts: checkedAccounts.length,
    accountRoles: checkedAccounts.map((account) => account.primary),
    checks,
    unverified,
    failures,
  }));
  process.exitCode = failures === 0 ? 0 : 1;
})().catch((error) => {
  console.error(`route-role-read-smoke=FAIL reason=${error.message}`);
  process.exitCode = 1;
});
