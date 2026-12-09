const path = require('node:path');
const { chromium } = require(path.join(process.env.PLAYWRIGHT_NODE_MODULES, 'playwright'));

const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8096';
const password = process.env.DEMO_ROLE_PASSWORD;
const desktopScreenshot = process.env.E2E_TOPBAR_DESKTOP_SCREENSHOT;
const mobileScreenshot = process.env.E2E_TOPBAR_MOBILE_SCREENSHOT;
const mobileMenuScreenshot = process.env.E2E_TOPBAR_MOBILE_MENU_SCREENSHOT;

if (!password || !process.env.PLAYWRIGHT_NODE_MODULES
    || !desktopScreenshot || !mobileScreenshot || !mobileMenuScreenshot) {
  throw new Error('Password, Playwright, and screenshot output paths are required.');
}

(async () => {
  const browser = await chromium.launch({ headless: true });
  let checks = 0;
  let failures = 0;
  const check = (name, passed, details = '') => {
    checks++;
    console.log(`${name}=${passed ? 'PASS' : 'FAIL'}${details ? ` ${details}` : ''}`);
    if (!passed) failures++;
  };

  try {
    const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
    const loginResponse = await page.goto(`${baseUrl}/masuk`);
    check('login_page', loginResponse?.status() === 200);
    await page.locator('input[name="username"]').fill('demo_kepsek');
    await page.locator('input[name="password"]').fill(password);
    const postResponsePromise = page.waitForResponse((response) =>
      new URL(response.url()).pathname === '/masuk'
      && response.request().method() === 'POST'
    );
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
      page.getByRole('button', { name: 'Masuk' }).click(),
    ]);
    const loginPost = await postResponsePromise;
    check('kepsek_login_redirect', [302, 303].includes(loginPost.status())
      && new URL(page.url()).pathname === '/kepsek',
    `post=${loginPost.status()} route=${new URL(page.url()).pathname}`);

    const header = page.locator('header').first();
    const notification = header.locator('a[aria-label^="Notifikasi ("]');
    const desktopRoleForm = header.locator('form[action$="/ganti-role"]');
    const desktopLayout = await header.evaluate((element) => {
      const bounds = (selector) => {
        const node = element.querySelector(selector);
        if (!node) return null;
        const rect = node.getBoundingClientRect();
        return { left: rect.left, right: rect.right, width: rect.width, height: rect.height };
      };
      return {
        viewportWidth: window.innerWidth,
        documentWidth: document.documentElement.scrollWidth,
        headerWidth: element.clientWidth,
        brand: bounds('.min-w-0.leading-tight'),
        actions: bounds('.ml-auto.flex'),
      };
    });
    check('desktop_header_controls', await notification.isVisible()
      && await desktopRoleForm.isVisible()
      && await header.locator('.hidden.text-right').isVisible());
    check('desktop_header_fits', desktopLayout.documentWidth <= desktopLayout.viewportWidth
      && desktopLayout.headerWidth <= desktopLayout.viewportWidth
      && desktopLayout.brand
      && desktopLayout.actions
      && desktopLayout.brand.right <= desktopLayout.actions.left,
    JSON.stringify(desktopLayout));
    await page.screenshot({ path: desktopScreenshot, fullPage: true });

    await page.setViewportSize({ width: 390, height: 844 });
    await page.waitForTimeout(150);
    const mobileLayout = await header.evaluate((element) => {
      const bounds = (selector) => {
        const node = element.querySelector(selector);
        if (!node) return null;
        const rect = node.getBoundingClientRect();
        return { left: rect.left, right: rect.right, width: rect.width, height: rect.height };
      };
      return {
        viewportWidth: window.innerWidth,
        documentWidth: document.documentElement.scrollWidth,
        headerWidth: element.clientWidth,
        brand: bounds('.min-w-0.leading-tight'),
        actions: bounds('.ml-auto.flex'),
        roleFormVisible: Boolean(element.querySelector('form[action$="/ganti-role"]')
          && getComputedStyle(element.querySelector('form[action$="/ganti-role"]')).display !== 'none'),
      };
    });
    check('mobile_header_controls', await notification.isVisible()
      && await header.locator('#sbBtn').isVisible()
      && !mobileLayout.roleFormVisible
      && !await header.locator('.hidden.text-right').isVisible());
    check('mobile_header_fits', mobileLayout.documentWidth <= mobileLayout.viewportWidth
      && mobileLayout.headerWidth <= mobileLayout.viewportWidth
      && mobileLayout.brand
      && mobileLayout.actions
      && mobileLayout.brand.right <= mobileLayout.actions.left,
    JSON.stringify(mobileLayout));
    await page.screenshot({ path: mobileScreenshot, fullPage: true });

    await header.locator('#sbBtn').click();
    await page.waitForFunction(
      () => document.querySelector('#sb')?.getBoundingClientRect().left >= 0,
      null,
      { timeout: 3000 }
    );
    const sidebarRect = await page.locator('#sb').evaluate((element) => {
      const rect = element.getBoundingClientRect();
      return { left: rect.left, right: rect.right, width: rect.width };
    });
    check('mobile_menu_opens', sidebarRect.left >= 0 && sidebarRect.right > 0,
      JSON.stringify(sidebarRect));
    await page.screenshot({ path: mobileMenuScreenshot, fullPage: true });

    await page.locator('form[action$="/keluar"] button').click();
    await page.waitForURL((url) => url.pathname === '/masuk', { waitUntil: 'domcontentloaded' });
    check('logout_returns_to_login', new URL(page.url()).pathname === '/masuk');
  } finally {
    await browser.close();
  }

  console.log(`checks=${checks} failures=${failures}`);
  process.exitCode = failures === 0 ? 0 : 1;
})().catch((error) => {
  console.error(`kepsek-topbar-responsive-smoke=FAIL reason=${error.message}`);
  process.exitCode = 1;
});
