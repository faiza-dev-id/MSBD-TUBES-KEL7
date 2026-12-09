const path = require('node:path');
const { chromium } = require(path.join(process.env.PLAYWRIGHT_NODE_MODULES, 'playwright'));

const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8094';
const password = process.env.DEMO_ROLE_PASSWORD;

if (!password || !process.env.PLAYWRIGHT_NODE_MODULES) {
  throw new Error('DEMO_ROLE_PASSWORD and PLAYWRIGHT_NODE_MODULES must be set.');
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

    const pageResponse = await page.goto(`${baseUrl}/notifikasi`);
    const initialBody = await page.locator('body').innerText();
    const unreadSummary = initialBody.match(/(\d+) notifikasi belum dibaca\./);
    const initialUnread = unreadSummary ? Number(unreadSummary[1]) : 0;
    check('notifications_page', pageResponse?.status() === 200 && initialBody.includes('Notifikasi'));
    check('unread_notification_available', initialUnread > 0, `unread=${initialUnread}`);
    check(
      'mark_all_available',
      initialUnread > 0 && await page.getByRole('button', { name: 'Tandai semua dibaca' }).count() === 1
    );

    if (initialUnread > 0) {
      const postResponsePromise = page.waitForResponse((response) =>
        new URL(response.url()).pathname === '/notifikasi/baca-semua'
        && response.request().method() === 'POST'
      );
      await page.getByRole('button', { name: 'Tandai semua dibaca' }).click();
      const postResponse = await postResponsePromise;
      check('mark_all_post_redirects', [302, 303].includes(postResponse.status()), `status=${postResponse.status()}`);
      await page.waitForFunction(() => document.body.innerText.includes('Semua notifikasi sudah dibaca.'));

      const updatedBody = await page.locator('body').innerText();
      const cards = await page.locator('ul > li.card').count();
      const readBadges = await page.getByText('Dibaca', { exact: true }).count();
      const unreadBadges = await page.getByText('Belum dibaca', { exact: true }).count();
      check('read_state_persisted', updatedBody.includes('Semua notifikasi sudah dibaca.'));
      check('read_badges_match_items', cards === readBadges && unreadBadges === 0);
      check('mark_all_button_removed', await page.getByRole('button', { name: 'Tandai semua dibaca' }).count() === 0);
    }

    await page.locator('form[action$="/keluar"] button').click();
    await page.waitForURL((url) => url.pathname === '/masuk', { waitUntil: 'domcontentloaded' });
  } finally {
    await browser.close();
  }

  console.log(`checks=${checks} failures=${failures}`);
  process.exitCode = failures === 0 ? 0 : 1;
})().catch((error) => {
  console.error(`notification-mark-all-browser-smoke=FAIL reason=${error.message}`);
  process.exitCode = 1;
});
