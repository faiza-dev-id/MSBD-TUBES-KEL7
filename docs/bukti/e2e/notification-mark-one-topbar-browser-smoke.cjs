const path = require('node:path');
const { chromium } = require(path.join(process.env.PLAYWRIGHT_NODE_MODULES, 'playwright'));

const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8095';
const password = process.env.DEMO_ROLE_PASSWORD;
const notificationTitle = process.env.E2E_NOTIFICATION_TITLE;
const topbarScreenshotBefore = process.env.E2E_TOPBAR_SCREENSHOT_BEFORE;
const topbarScreenshotAfter = process.env.E2E_TOPBAR_SCREENSHOT_AFTER;

if (!password || !notificationTitle || !process.env.PLAYWRIGHT_NODE_MODULES) {
  throw new Error('DEMO_ROLE_PASSWORD, E2E_NOTIFICATION_TITLE, and PLAYWRIGHT_NODE_MODULES must be set.');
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
    const page = await browser.newPage();
    await page.goto(`${baseUrl}/masuk`);
    await page.locator('input[name="username"]').fill('demo_kepsek');
    await page.locator('input[name="password"]').fill(password);
    await Promise.all([
      page.waitForURL((url) => url.pathname === '/kepsek', { waitUntil: 'domcontentloaded' }),
      page.getByRole('button', { name: 'Masuk' }).click(),
    ]);
    check('kepsek_login', new URL(page.url()).pathname === '/kepsek');

    const pageResponse = await page.goto(`${baseUrl}/notifikasi`);
    const initialBody = await page.locator('body').innerText();
    const initialSummary = initialBody.match(/(\d+) notifikasi belum dibaca\./);
    const initialUnread = initialSummary ? Number(initialSummary[1]) : 0;
    const topbar = page.locator('a[aria-label^="Notifikasi ("]');
    const target = page.locator('ul > li.card').filter({ hasText: notificationTitle });
    check('notification_page', pageResponse?.status() === 200 && initialBody.includes('Notifikasi'));
    check('target_notification_unread', await target.getByText('Belum dibaca', { exact: true }).count() === 1);
    check('topbar_initial_count', await topbar.getAttribute('aria-label') === `Notifikasi (${initialUnread} belum dibaca)`,
      `unread=${initialUnread}`);
    check('mark_one_available', await target.getByRole('button', { name: 'Tandai dibaca' }).count() === 1);
    if (topbarScreenshotBefore) await topbar.screenshot({ path: topbarScreenshotBefore });

    const postResponsePromise = page.waitForResponse((response) =>
      new URL(response.url()).pathname.match(/^\/notifikasi\/\d+\/baca$/)
      && response.request().method() === 'POST'
    );
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
      target.getByRole('button', { name: 'Tandai dibaca' }).click(),
    ]);
    const postResponse = await postResponsePromise;
    check('mark_one_post_redirects', [302, 303].includes(postResponse.status()), `status=${postResponse.status()}`);

    const updatedBody = await page.locator('body').innerText();
    const updatedSummary = updatedBody.match(/(\d+) notifikasi belum dibaca\./);
    const updatedUnread = updatedSummary ? Number(updatedSummary[1]) : 0;
    const updatedTarget = page.locator('ul > li.card').filter({ hasText: notificationTitle });
    check('single_read_persisted', await updatedTarget.getByText('Dibaca', { exact: true }).count() === 1
      && await updatedTarget.getByRole('button', { name: 'Tandai dibaca' }).count() === 0);
    check('unread_summary_decremented', updatedUnread === initialUnread - 1,
      `before=${initialUnread} after=${updatedUnread}`);
    check('topbar_count_decremented', await topbar.getAttribute('aria-label') === `Notifikasi (${updatedUnread} belum dibaca)`);
    if (topbarScreenshotAfter) await topbar.screenshot({ path: topbarScreenshotAfter });

    await page.locator('form[action$="/keluar"] button').click();
    await page.waitForURL((url) => url.pathname === '/masuk', { waitUntil: 'domcontentloaded' });
  } finally {
    await browser.close();
  }

  console.log(`checks=${checks} failures=${failures}`);
  process.exitCode = failures === 0 ? 0 : 1;
})().catch((error) => {
  console.error(`notification-mark-one-topbar-browser-smoke=FAIL reason=${error.message}`);
  process.exitCode = 1;
});
