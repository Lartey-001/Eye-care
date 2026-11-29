// Scenario 3: client journey (register, book, confirm email, admin proposes, client accepts in the portal,
// notifications, profile, cancel) and permission spot checks; email review of everything sent in this run.
import { readFileSync, statSync, writeFileSync, existsSync } from 'node:fs';
import { Browser, Report, totp, sleep } from '../lib/cdp.mjs';
import { ACCOUNTS, BASE, adminSecret, clearTestCache, mailReader, out, readJson, testDb, writeJson } from '../lib/env.mjs';

const report = new Report();
const secret = adminSecret();
const state = readJson('state.json');
const newMail = mailReader();
const browser = await Browser.connect();
const client = await browser.newPage();
const admin = await browser.newPage();
const stamp = Date.now().toString().slice(-6);
const email = `client.${stamp}@example.com`;
const ids = async (page) => page.eval("(() => { const ids = [...document.querySelectorAll('[id]')].map(e => e.id); return [...new Set(ids.filter((id, i) => ids.indexOf(id) !== i))]; })()");

// ---- Register (phone width)
await client.viewport(390, 844, true);
await client.goto(`${BASE}/register`);
await client.type('input[name="name"]', 'Kofi QA Client');
await client.type('input[name="email"]', email);
await client.type('input[name="password"]', 'short');
await client.type('input[name="password_confirmation"]', 'short');
await client.clickAndWait('form[action$="/register"] button[type="submit"]');
report.check('client-register', 'weak password refused with a message', client.url.endsWith('/register') && /at least|characters/i.test(await client.text()));
await client.type('input[name="password"]', 'Client-Pass-2026x');
await client.type('input[name="password_confirmation"]', 'Client-Pass-2026x');
await client.clickAndWait('form[action$="/register"] button[type="submit"]');
report.check('client-register', 'registration signs in to the client dashboard', client.url.endsWith('/account'), client.url);
report.check('client-portal', 'dashboard: no horizontal scroll (phone)', !(await client.overflowsHorizontally()));
report.check('client-portal', 'dashboard: unique ids', (await ids(client)).length === 0);

// ---- Book as a client (email fixed to the account)
await client.goto(`${BASE}/book`);
report.check('client-booking', 'email field is the account email and read-only', await client.eval(`(() => { const e = document.querySelector('input[name="contact_email"]'); return e.readOnly && e.value === ${JSON.stringify(email)}; })()`));
await client.click('label:has(input[name="request_type"][value="individual"])');
await client.click('[data-step-next]');
await client.click('label:has(input[name="service_id"])');
await client.click('[data-step-next]');
const in20 = new Date(Date.now() + 20 * 864e5).toISOString().slice(0, 10);
await client.setValue('input[name="preferred_date"]', in20);
await client.type('input[name="location"]', 'Osu, Accra');
await client.type('input[name="estimated_participants"]', '1');
await client.click('[data-step-next]');
await client.type('input[name="contact_phone"]', '+233 20 123 4567');
await client.click('[data-step-next]');
await client.click('label[for="privacy_accepted"]');
await client.waitFor("(document.querySelector('[name=\"cf-turnstile-response\"]')?.value ?? '').length > 0 || !document.querySelector('.cf-turnstile')", 20000);
await client.clickAndWait('[data-submit]');
const reference = await client.eval("document.querySelector('[data-booking-reference]')?.textContent.trim()");
report.check('client-booking', 'request sent with a reference', /^EC-\d{4}-\d{4}$/.test(reference ?? ''), reference);
const needsConfirmation = (await client.text()).includes('confirm your email address');
report.check('client-booking', 'unconfirmed account email: request also needs email confirmation', needsConfirmation);
await sleep(500);
const verifyLink = newMail().match(new RegExp(`http://127\\.0\\.0\\.1:8001/book/verify/${reference}/[A-Za-z0-9]{48}`))?.[0];
report.check('client-booking', 'confirmation link emailed', Boolean(verifyLink));
if (verifyLink) {
    await client.goto(verifyLink);
}
await client.goto(`${BASE}/account/bookings`);
report.check('client-portal', 'My bookings lists the request', (await client.text()).includes(reference));
await client.clickAndWait(`a[href*="/account/bookings/"]`);
const clientBookingUrl = client.url;
report.check('client-portal', 'booking details show Pending Review and the timeline', (await client.text()).includes('Pending Review'));
report.check('client-portal', 'booking details: unique ids', (await ids(client)).length === 0, (await ids(client)).join(', '));

// ---- Admin proposes an alternative
await admin.viewport(1280, 900);
await admin.goto(`${BASE}/login`);
await admin.type('input[name="email"]', 'qa-admin@acuvista.test');
await admin.type('input[name="password"]', 'QaAdmin-Pass-2026');
await admin.clickAndWait('form[action$="/login"] button[type="submit"]');
let code = totp(secret);
await admin.type('input[name="code"]', code);
await admin.clickAndWait('form[action$="/two-factor-challenge"] button[type="submit"]');
await admin.goto(`${BASE}/admin/bookings?q=${reference}`);
await admin.clickAndWait(`a[href*="/admin/bookings/"]:not([href*="?"])`);
report.check('admin', 'client request reached the admin queue as a client-account request', (await admin.text()).includes('Client account'));
await admin.click('details:has(form[action$="/propose"]) > summary');
const in25 = new Date(Date.now() + 25 * 864e5).toISOString().slice(0, 10);
await admin.setValue('form[action$="/propose"] input[name="proposed_date"]', in25);
await admin.type('form[action$="/propose"] textarea[name="message"]', 'Our team is fully booked that day; could we come a few days later?');
await admin.clickAndWait('form[action$="/propose"] button[type="submit"]');
report.check('admin', 'alternative proposed (Awaiting Client Response)', (await admin.text()).includes('Awaiting Client Response'));

// ---- Client: notification badge, accept in the portal
await client.goto(`${BASE}/account`);
const badge = await client.eval(`[...document.querySelectorAll('a[href$="/account/notifications"]')].map(a => a.innerText).join(' ')`);
report.check('client-portal', 'unread notification badge appears', /\d/.test(badge), badge);
await client.goto(`${BASE}/account/notifications`);
report.check('client-portal', 'notification describes the proposal', /propos/i.test(await client.text()));
await client.goto(clientBookingUrl);
report.check('client-portal', 'proposal with accept/decline shown', await client.exists('form[action$="/accept"]'));
await client.clickAndWait('form[action$="/accept"] button[type="submit"]');
report.check('client-portal', 'accepting confirms the booking', (await client.text()).includes('Confirmed'));

// ---- Profile contact details
await client.goto(`${BASE}/account/profile`);
report.check('client-portal', 'profile: unique ids', (await ids(client)).length === 0, (await ids(client)).join(', '));
await client.type('form[action$="/profile/contact"] input[name="phone"]', '+233 20 999 8888');
await client.type('form[action$="/profile/contact"] input[name="town_city"]', 'Accra');
await client.clickAndWait('form[action$="/profile/contact"] button[type="submit"]');
report.check('client-portal', 'contact details saved', (await client.text()).toLowerCase().includes('saved') || (await client.eval(`document.querySelector('form[action$="/profile/contact"] input[name="phone"]').value`)) === '+233 20 999 8888');

// ---- Cancel with a reason
await client.goto(clientBookingUrl);
const cancelForm = await client.exists('form[action$="/cancel"]');
report.check('client-portal', 'cancel option available more than 48 h before', cancelForm);
if (cancelForm) {
    if (!(await client.visible('form[action$="/cancel"] textarea'))) {
        await client.click('details:has(form[action$="/cancel"]) > summary');
        report.check('client-portal', '"Cancel booking" opens the cancellation form', await client.eval(`document.querySelector('form[action$="/cancel"]').closest('details').open`));
    }
    await client.type('form[action$="/cancel"] textarea[name="reason"]', 'Plans changed.');
    await client.clickAndWait('form[action$="/cancel"] button');
    report.check('client-portal', 'cancelled with a reason', (await client.text()).includes('Cancelled'));
}

// ---- Permission spot checks as the client
const status = (url) => client.eval(`fetch(${JSON.stringify(url)}, {redirect: 'manual'}).then(r => r.status)`);
report.check('permissions', 'client → /admin is forbidden', (await status(`${BASE}/admin`)) === 403);
report.check('permissions', 'client → admin booking page is forbidden', (await status(state.bookingUrl)) === 403);
const otherId = state.bookingUrl.split('/').pop();
const otherStatus = await status(`${BASE}/account/bookings/${otherId}`);
report.check('permissions', "client → someone else's booking in the portal is refused", [403, 404].includes(otherStatus), otherStatus);
report.check('permissions', 'client → admin CSV export is forbidden', (await status(`${BASE}/admin/reports/export/bookings`)) === 403);

// ---- Admin → client-only area
const adminPortal = await admin.eval(`fetch('${BASE}/account', {redirect: 'manual'}).then(r => r.status)`);
report.check('permissions', 'admin → client portal is forbidden', adminPortal === 403, adminPortal);

// ---- Sign out
await client.goto(`${BASE}/account`);
if (!(await client.visible('form[action$="/logout"] button'))) {
    await client.click('[data-sidebar-open]');
}
await client.clickAndWait('form[action$="/logout"] button');
report.check('client-portal', 'sign out returns to the public site', !client.url.includes('/account'), client.url);
report.check('permissions', 'signed-out visitor → portal redirects to sign in', (await client.eval(`fetch('${BASE}/account/bookings', {redirect: 'manual'}).then(r => r.type === 'opaqueredirect' || r.status === 302)`)));

// ---- Email review: everything sent during this run
await sleep(500);
const mail = newMail();
const subjects = [...mail.matchAll(/^Subject: (.+)$/gm)].map((m) => m[1].trim());
report.check('email', 'emails sent during the client journey', subjects.length >= 4, subjects.join(' | '));
report.check('email', 'all emails show the company name', !/Laravel/.test(mail) && /Insight Eye Services/.test(mail) && !/AcuVista/.test(mail));
report.check('email', 'every link in the emails points at the app URL', [...mail.matchAll(/href="([^"]+)"/g)].every((m) => m[1].startsWith('http://127.0.0.1:8001') || m[1].startsWith('mailto:') || m[1].startsWith('tel:')), [...mail.matchAll(/href="([^"]+)"/g)].map((m) => m[1]).filter((h) => !h.startsWith('http://127.0.0.1:8001')).join(' '));
writeFileSync(out('mail-client-journey.txt'), mail);

writeFileSync(out('results-04-client.json'), JSON.stringify({ results: report.results, problems: [...client.problems, ...admin.problems], subjects }, null, 2));
const failed = report.results.filter((r) => !r.passed).length;
console.log(`\nScenario 3: ${report.results.length - failed} passed, ${failed} failed`);
process.exitCode = failed ? 1 : 0;
await client.close();
await admin.close();
browser.close();
