// Scenario 1: public pages (desktop + phone), mobile navigation, guided booking form, guest journey up to email confirmation.
import { readFileSync, statSync, writeFileSync, existsSync } from 'node:fs';
import { Browser, Report, sleep } from '../lib/cdp.mjs';
import { ACCOUNTS, BASE, adminSecret, clearTestCache, mailReader, out, readJson, testDb, writeJson } from '../lib/env.mjs';

const SHOTS = out('shots/');
const report = new Report();
const browser = await Browser.connect();
const page = await browser.newPage();

const newMail = mailReader();

// ---- Public pages at three widths: render, title, no horizontal scroll, no JS/HTTP errors
const pages = ['/', '/about', '/services', '/who-we-serve', '/how-it-works', '/gallery', '/contact', '/privacy-policy', '/terms-of-use', '/track', '/book', '/login', '/register', '/forgot-password'];
for (const [width, label] of [[1280, 'desktop'], [768, 'tablet'], [360, 'phone']]) {
    await page.viewport(width, 900, width < 700);
    for (const path of pages) {
        const before = page.problems.length;
        await page.goto(BASE + path);
        const title = await page.eval('document.title');
        report.check(`public-${label}`, `${path} has a branded title`, title.includes('Insight Eye Services'), title);
        report.check(`public-${label}`, `${path} has no horizontal scroll at ${width}px`, !(await page.overflowsHorizontally()), await page.eval('document.documentElement.scrollWidth'));
        const problems = page.problems.slice(before);
        report.check(`public-${label}`, `${path} has no JS errors or failed requests`, problems.length === 0, JSON.stringify(problems));
        const dupIds = await page.eval("(() => { const ids = [...document.querySelectorAll('[id]')].map(e => e.id); return [...new Set(ids.filter((id, i) => ids.indexOf(id) !== i))]; })()");
        report.check(`public-${label}`, `${path} has unique element ids`, dupIds.length === 0, dupIds.join(', '));
    }
    await page.screenshot(`${SHOTS}home-${label}.png`);
}

// ---- Mobile navigation
await page.viewport(390, 844, true);
await page.goto(BASE + '/');
report.check('mobile-nav', 'menu panel hidden before opening', !(await page.visible('[data-nav-panel]')));
await page.click('[data-nav-toggle]');
report.check('mobile-nav', 'menu opens on tap', await page.visible('[data-nav-panel]'));
report.check('mobile-nav', 'aria-expanded becomes true', (await page.eval("document.querySelector('[data-nav-toggle]').getAttribute('aria-expanded')")) === 'true');
await page.press('Escape');
report.check('mobile-nav', 'Escape closes the menu', !(await page.visible('[data-nav-panel]')));
report.check('mobile-nav', 'focus returns to the menu button', await page.eval("document.activeElement === document.querySelector('[data-nav-toggle]')"));
await page.click('[data-nav-toggle]');
await page.clickAndWait('[data-nav-panel] a[href$="/services"]');
report.check('mobile-nav', 'a menu link navigates', page.url.endsWith('/services'), page.url);

// ---- Guided booking form (phone width)
await page.goto(BASE + '/book');
const stepVisible = (n) => page.eval(`(() => { const s = document.querySelectorAll('[data-step]')[${n}]; return !!s && !s.hidden; })()`);
report.check('booking-form', 'starts on step 1 only', (await stepVisible(0)) && !(await stepVisible(1)));
report.check('booking-form', 'counter says Step 1 of 5', (await page.text('[data-step-counter]')).includes('Step 1 of 5'));
await page.click('[data-step-next]');
report.check('booking-form', 'cannot continue without choosing a request type', await stepVisible(0));
await page.click('label:has(input[name="request_type"][value="school"])');
report.check('booking-form', 'organisation fields enabled for a school request', await page.eval("!document.querySelector('[data-group-only]').hidden && !document.querySelector('[data-group-required]').disabled"));
await page.click('label:has(input[name="request_type"][value="individual"])');
report.check('booking-form', 'organisation fields hidden and disabled for an individual request', await page.eval("document.querySelector('[data-group-only]').hidden && document.querySelector('[data-group-required]').disabled"));
await page.click('label:has(input[name="request_type"][value="school"])');
await page.click('[data-step-next]');
report.check('booking-form', 'continues to step 2 (service)', await stepVisible(1));
await page.click('label:has(input[name="service_id"])');
await page.click('[data-step-next]');
report.check('booking-form', 'continues to step 3 (date and place)', await stepVisible(2));
const inTwoWeeks = new Date(Date.now() + 14 * 864e5).toISOString().slice(0, 10);
await page.setValue('input[name="preferred_date"]', inTwoWeeks);
await page.type('input[name="location"]', 'Hope Academy, Kumasi');
await page.type('input[name="estimated_participants"]', '120');
await page.click('[data-step-next]');
report.check('booking-form', 'continues to step 4 (contact)', await stepVisible(3));
await page.type('input[name="organisation_name"]', 'Hope Academy');
await page.type('input[name="contact_name"]', 'Abena Owusu');
await page.type('input[name="contact_email"]', 'abena.qa@example.com');
await page.type('input[name="contact_phone"]', '+233 24 000 1111');
await page.type('textarea[name="requester_notes"]', 'Please bring [Click here](https://evil.test) materials.');
await page.click('[data-step-back]');
report.check('booking-form', 'Back returns to step 3 with values kept', (await stepVisible(2)) && (await page.eval("document.querySelector('input[name=location]').value")) === 'Hope Academy, Kumasi');
await page.click('[data-step-next]');
await page.click('[data-step-next]');
report.check('booking-form', 'reaches step 5 (review)', await stepVisible(4));
const review = await page.text('[data-step]:nth-of-type(5) dl');
report.check('booking-form', 'review summary shows the entered details', ['School', 'Hope Academy', 'Abena Owusu', 'abena.qa@example.com', '120'].every((v) => review.includes(v)), review);
report.check('booking-form', 'empty optional rows are hidden in the review', !(await page.visible('[data-review-row="alternative_date"]')));
report.check('booking-form', 'no horizontal scroll on the booking form', !(await page.overflowsHorizontally()));
await page.screenshot(`${SHOTS}booking-review-phone.png`);

// Submitting without the privacy box: browser validation keeps us on the page
await page.click('[data-submit]');
report.check('booking-form', 'cannot send without accepting the privacy notice', page.url.endsWith('/book') && (await stepVisible(4)));
await page.click('label[for="privacy_accepted"]');
const turnstileReady = await page.waitFor("(document.querySelector('[name=\"cf-turnstile-response\"]')?.value ?? '').length > 0 || !document.querySelector('.cf-turnstile')", 20000);
report.check('booking-form', 'spam check (Turnstile test key) completes', turnstileReady);
await page.clickAndWait('[data-submit]');
report.check('guest', 'confirmation page after sending', page.url.endsWith('/book/received'), page.url);
const reference = await page.eval("document.querySelector('[data-booking-reference]')?.textContent.trim()");
report.check('guest', 'reference shown in EC-YYYY-NNNN format', /^EC-\d{4}-\d{4}$/.test(reference ?? ''), reference);
report.check('guest', 'page asks for email confirmation', (await page.text()).includes('confirm your email address'));
await page.screenshot(`${SHOTS}booking-confirmation-phone.png`);

// Back button + resubmit (double submit) must not create a second request: verified server-side by tests;
// here check refreshing the confirmation keeps working within the session.
await page.goto(BASE + '/book/received');
report.check('guest', 'refreshing the confirmation page redirects safely', page.url.endsWith('/book') || page.url.endsWith('/book/received'), page.url);

// ---- Email (mail log) contains the confirmation link
await sleep(500);
const mail = newMail();
const link = mail.match(/http:\/\/127\.0\.0\.1:8001\/book\/verify\/[A-Z0-9-]+\/[A-Za-z0-9]{48}/)?.[0];
report.check('email', 'acknowledgement email written with the confirmation link', Boolean(link), mail.slice(0, 300));
report.check('email', 'email subject contains the reference', mail.includes(`We have received your screening request ${reference}`));
report.check('email', 'requester notes with a Markdown link are not turned into a link', !/href="https:\/\/evil\.test"/.test(mail));

// ---- Tracking before confirmation; wrong email; resend
await page.goto(BASE + '/track');
await page.type('input[name="reference"]', reference.toLowerCase());
await page.type('input[name="email"]', 'ABENA.qa@example.com');
await page.clickAndWait('form[action$="/track"] button[type="submit"]');
let trackText = await page.text();
report.check('tracking', 'lowercase reference + uppercase email finds the request', trackText.includes(reference) && trackText.includes('Awaiting email confirmation'), trackText.slice(0, 200));
report.check('tracking', 'resend button offered', await page.exists('form[action$="/track/resend-confirmation"]'));
await page.clickAndWait('form[action$="/track/resend-confirmation"] button');
report.check('tracking', 'resend straight after submitting asks to wait', (await page.text()).includes('sent a moment ago'));
await page.goto(BASE + '/track');
await page.type('input[name="reference"]', reference);
await page.type('input[name="email"]', 'someone.else@example.com');
await page.clickAndWait('form[action$="/track"] button[type="submit"]');
trackText = await page.text();
report.check('tracking', 'wrong email shows "could not find" and no details', trackText.includes('We could not find that request') && !trackText.includes('Hope Academy'));

// ---- Confirm the email address with the link
await page.goto(link);
report.check('guest', 'confirmation link confirms the request', (await page.text()).includes('your email address is confirmed'));
await page.goto(link);
report.check('guest', 'opening the link again says already confirmed', (await page.text()).includes('already confirmed'));
await page.goto(link.replace(/[A-Za-z0-9]{48}$/, 'x'.repeat(48)));
report.check('guest', 'tampered link is refused', (await page.text()).includes('not valid'));

writeJson('state.json', { reference });
writeFileSync(out('results-01-public-and-guest.json'), JSON.stringify({ results: report.results, problems: page.problems }, null, 2));
const failed = report.results.filter((r) => !r.passed).length;
console.log(`\nScenario 1: ${report.results.length - failed} passed, ${failed} failed`);
process.exitCode = failed ? 1 : 0;
await page.close();
browser.close();
