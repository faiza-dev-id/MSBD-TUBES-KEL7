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
    check('login_kepsek', new URL(page.url()).pathname === '/kepsek');

    const response = await page.goto(`${baseUrl}/notifikasi`);
    const body = await page.locator('body').innerText();
    const cards = await page.locator('ul > li.card').count();
    const unreadBadges = await page.getByText('Belum dibaca', { exact: true }).count();
    const readBadges = await page.getByText('Dibaca', { exact: true }).count();
    const unreadSummary = body.match(/(\d+) notifikasi belum dibaca\./);
    const hasAllReadSummary = body.includes('Semua notifikasi sudah dibaca.');
    const hasEmptySummary = body.includes('Belum ada notifikasi.');
    const markAllButton = await page.getByRole('button', { name: 'Tandai semua dibaca' }).count();

    check('notifications_page', response?.status() === 200 && body.includes('Notifikasi'));
    check('notification_state_present', Boolean(unreadSummary || hasAllReadSummary || hasEmptySummary));
    if (unreadSummary) {
      const unreadCount = Number(unreadSummary[1]);
      check('unread_count_matches_items', unreadCount === unreadBadges, `unread=${unreadCount} badges=${unreadBadges}`);
      check('mark_all_available_when_unread', unreadCount > 0 && markAllButton === 1);
    } else if (hasAllReadSummary) {
      check('all_read_state_matches_items', cards === readBadges && unreadBadges === 0);
      check('mark_all_unavailable_after_read', markAllButton === 0);
    } else if (hasEmptySummary) {
      check('empty_state_has_no_items', cards === 0 && readBadges === 0 && unreadBadges === 0);
      check('mark_all_unavailable_when_empty', markAllButton === 0);
    } else {
      check('mark_all_unavailable_without_unread_summary', markAllButton === 0);
    }

    await page.locator('form[action$="/keluar"] button').click();
    await page.waitForURL((url) => url.pathname === '/masuk', { waitUntil: 'domcontentloaded' });
  } finally {
    await browser.close();
  }

  console.log(`checks=${checks} failures=${failures}`);
  process.exitCode = failures === 0 ? 0 : 1;
})().catch((error) => {
  console.error(`notification-page-smoke=FAIL reason=${error.message}`);
  process.exitCode = 1;
});
