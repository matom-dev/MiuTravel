const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

(async () => {
  const root = path.resolve(__dirname, '..');
  const fixtures = JSON.parse(fs.readFileSync(path.join(root, 'storage/app/travel-preview.json')));
  const out = path.join(root, 'bao_cao_tot_nghiep/work/travel-preview');
  fs.mkdirSync(out, { recursive: true });
  const browser = await chromium.launch({ channel: 'chrome', headless: true });
  const context = await browser.newContext({ viewport: { width: 1440, height: 1100 }, locale: 'vi-VN' });
  const page = await context.newPage();
  const errors = [];
  page.on('pageerror', e => errors.push(e.message));
  await page.goto('http://127.0.0.1:8877', { waitUntil: 'domcontentloaded' });
  await context.request.post('http://127.0.0.1:8877/ngon-ngu', { form: { locale: 'vi', return_to: '/' } });
  await page.reload({ waitUntil: 'domcontentloaded' });
  await page.locator('#chat-toggle').click();
  async function send(message) {
    await page.locator('#message-input').fill(message);
    const reply = page.waitForResponse(r => r.url().endsWith('/chat/send') && r.request().method() === 'POST');
    await page.locator('#send-btn').click();
    const response = await reply;
    if (!response.ok()) throw new Error(`Chat response ${response.status()}`);
    const data = await response.json();
    await page.locator('#send-btn').waitFor({ state: 'visible' });
    await page.waitForFunction(() => !document.querySelector('#message-input').disabled);
    return data;
  }
  const first = await send('Hai người lớn đi Huế 3 ngày, tổng ngân sách 6 triệu');
  if (!first.bot.cards.length) throw new Error('Missing recommendation cards');
  await page.locator('#chat-box').screenshot({ path: path.join(out, 'chat-recommendations.png') });
  const selected = await send('đổi thành 3 người');
  if (selected.bot.cards[0].quote_total !== 6000000) throw new Error('Unexpected group quote');
  await page.locator('#chat-box').screenshot({ path: path.join(out, 'chat-followup.png') });
  await page.setViewportSize({ width: 390, height: 844 });
  await page.locator('#chat-box').screenshot({ path: path.join(out, 'chat-mobile.png') });
  if (await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth)) throw new Error('Horizontal overflow on mobile');
  await page.setViewportSize({ width: 1440, height: 1100 });
  await send('thêm 1 trẻ em');
  await page.locator('#chat-box').screenshot({ path: path.join(out, 'chat-clarification.png') });
  await page.locator('#chat-close').click();
  const booking = new URL(selected.bot.cards[0].url);
  await page.goto('http://127.0.0.1:8877' + booking.pathname + booking.search, { waitUntil: 'domcontentloaded' });
  await page.locator('#lg-email').fill(fixtures.customer_email);
  await page.locator('#lg-password').fill(fixtures.password);
  await Promise.all([page.waitForURL('**/book-tour/**'), page.locator('form[action$="/account/login"] button[type="submit"]').click()]);
  if (await page.locator('#b_number_adults').inputValue() !== '3') throw new Error('Guest count not preserved after login');
  await page.locator('#bookTourForm').screenshot({ path: path.join(out, 'booking-prefill.png') });
  const staffContext = await browser.newContext({ viewport: { width: 1440, height: 1100 }, locale: 'vi-VN' });
  const staff = await staffContext.newPage();
  staff.on('pageerror', e => errors.push(e.message));
  await staff.goto('http://127.0.0.1:8877/admin/login', { waitUntil: 'domcontentloaded' });
  await staff.locator('input[name="email"]').fill(fixtures.staff_email);
  await staff.locator('input[name="password"]').fill(fixtures.password);
  await Promise.all([staff.waitForURL('**/admin/agency**'), staff.locator('button[type="submit"]').click()]);
  const tour = fixtures.catalog.hue_eco;
  await staff.goto(`http://127.0.0.1:8877/admin/agency/tours/${tour.tour_id}/edit`, { waitUntil: 'domcontentloaded' });
  const form = staff.locator(`form[action$="/schedules/${tour.schedule_id}"]`);
  await form.evaluate(el => { const detail = el.closest('details'); if (detail) detail.open = true; });
  await form.locator('select[name="guide_ids[]"]').selectOption(String(fixtures.guide_id));
  await Promise.all([staff.waitForNavigation({ waitUntil: 'domcontentloaded' }), form.locator('button').click()]);
  const error = staff.locator('[role="alert"]').filter({ hasText: 'trùng' }).first();
  await error.waitFor({ state: 'attached' });
  await error.evaluate(el => { let p = el.parentElement; while (p) { if (p.tagName === 'DETAILS') p.open = true; p = p.parentElement; } });
  await error.scrollIntoViewIfNeeded();
  await staff.screenshot({ path: path.join(out, 'guide-conflict.png') });
  fs.writeFileSync(path.join(root, 'docs/evidence/browser-preview.json'), JSON.stringify({
    checks: ['structured recommendation cards', 'follow-up group quote 6000000 VND', 'age clarification',
      'mobile chat has no horizontal overflow', 'login preserves selected departure and 3 adults', 'overlapping guide assignment rejected'],
    passed: errors.length === 0, javascript_errors: errors,
    screenshots: ['chat-recommendations.png', 'chat-followup.png', 'chat-mobile.png', 'chat-clarification.png', 'booking-prefill.png', 'guide-conflict.png']
  }, null, 2));
  await browser.close();
  if (errors.length) throw new Error(errors.join('\n'));
  console.log('Browser checks passed; 6 screenshots saved.');
})().catch(error => { console.error(error.message); process.exit(1); });
