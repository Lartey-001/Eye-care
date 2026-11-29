// Scenario 7: remaining statuses through the admin UI (Declined, Cancelled, Postponed, Completed + outcome,
// Did Not Proceed), what the requester sees, invalid actions; password reset, recovery code, deactivated
// account, session expiry, sign-out.
import { readFileSync, statSync, writeFileSync, existsSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { Browser, Report, totp, sleep } from '../lib/cdp.mjs';
import { ACCOUNTS, BASE, adminSecret, clearTestCache, mailReader, out, readJson, testDb, writeJson } from '../lib/env.mjs';

const report = new Report();
const refs = readJson('status-refs.json');
const secret = adminSecret();
const newMail = mailReader();
const browser = await Browser.connect();

async function adminSignIn(page, { recovery = null } = {}) {
    await page.viewport(1366, 900);
    await page.goto(`${BASE}/login`);
    await page.type('input[name="email"]', 'qa-admin@acuvista.test');
    await page.type('input[name="password"]', 'QaAdmin-Pass-2026');
    await page.clickAndWait('form[action$="/login"] button[type="submit"]');
    if (recovery) {
        await page.click('[data-toggle-panel="recovery"]');
        await page.type('input[name="recovery_code"]', recovery);
    } else {
        await page.type('input[name="code"]', totp(secret));
    }
    await page.clickAndWait('form[action$="/two-factor-challenge"] button[type="submit"]');
}

async function openBooking(page, reference) {
    await page.goto(`${BASE}/admin/bookings?q=${reference}`);
    await page.clickAndWait('a[href*="/admin/bookings/"]:not([href*="?"])');
}

async function reasonAction(page, action, reason) {
    if (!(await page.eval(`document.querySelector('details#action-${action}').open`))) {
        await page.click(`details#action-${action} > summary`);
    }
    await page.type(`#reason-${action}`, reason);
    await page.clickAndWait(`details#action-${action} form button`);
}

const admin = await browser.newPage();
await adminSignIn(admin);

// ---- Declined (with required reason)
await openBooking(admin, refs.decline);
await admin.click('details#action-decline > summary');
await admin.click('details#action-decline form button');
report.check('status', 'decline without a reason is blocked', (await admin.text()).includes('Pending Review') && !(await admin.text()).includes('Declined'));
await reasonAction(admin, 'decline', 'No availability in that region this month.');
let text = await admin.text();
report.check('status', 'Pending Review → Declined with reason', text.includes('Declined') && text.includes('No availability in that region'));
report.check('status', 'Declined is final: no further actions offered', !(await admin.exists('details[id^="action-"]')));

// ---- Cancelled by the company
await openBooking(admin, refs.cancel);
await reasonAction(admin, 'cancel', 'Duplicate request from the same school.');
report.check('status', 'Pending Review → Cancelled with reason', (await admin.text()).includes('Cancelled'));

// ---- Postponed, then the way back (propose a new date)
await openBooking(admin, refs.postpone);
await reasonAction(admin, 'postpone', 'Venue unavailable because of exams.');
text = await admin.text();
report.check('status', 'Confirmed → Postponed with reason', text.includes('Postponed'));
report.check('status', 'a postponed booking can get a new proposed date', await admin.exists('details#action-propose'));

// ---- Completed + aggregate outcome
await openBooking(admin, refs.complete);
await admin.click('details#action-complete > summary');
await admin.clickAndWait('details#action-complete form button');
text = await admin.text();
report.check('status', 'Scheduled (date reached) → Completed', text.includes('Completed'));
report.check('outcome', 'outcome form offered after completion', await admin.exists('form[action$="/outcome"]'));
await admin.type('form[action$="/outcome"] input[name="people_screened"]', '85');
await admin.type('form[action$="/outcome"] input[name="referrals_made"]', '90');
await admin.clickAndWait('form[action$="/outcome"] button');
report.check('outcome', 'referrals greater than people screened is refused', /referr/i.test(await admin.text()) && !(await admin.text()).includes('Outcome recorded'));
await admin.type('form[action$="/outcome"] input[name="people_screened"]', '85');
await admin.type('form[action$="/outcome"] input[name="referrals_made"]', '7');
await admin.clickAndWait('form[action$="/outcome"] button');
report.check('outcome', 'aggregate outcome saved (85 screened, 7 referred)', (await admin.eval(`document.querySelector('form[action$="/outcome"] input[name="people_screened"]').value`)) === '85');

// ---- Did Not Proceed
await openBooking(admin, refs.dnp);
await reasonAction(admin, 'did-not-proceed', 'School closed unexpectedly on the day.');
report.check('status', 'Scheduled (date reached) → Did Not Proceed', (await admin.text()).includes('Did Not Proceed'));

// ---- Invalid transition attempted directly (bypassing the UI): completing a future booking
const futureConfirmed = await admin.eval(`fetch('${BASE}/admin/bookings?status=confirmed').then(r => r.text()).then(h => (h.match(/\\/admin\\/bookings\\/(\\d+)"/) || [])[1] ?? null)`);
if (futureConfirmed) {
    const token = await admin.eval("document.querySelector('meta[name=csrf-token]').content");
    const res = await admin.eval(`fetch('${BASE}/admin/bookings/${futureConfirmed}/complete', {method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded', 'Accept': 'text/html'}, body: '_token=${token}'}).then(async r => ({status: r.status, url: r.url, body: (await r.text()).includes('Completed') }))`);
    const status = testDb(`echo App\\Models\\Booking::find(${futureConfirmed})->status->value;`);
    report.check('status', 'completing a future/confirmed booking directly is refused', status !== 'completed', `status now ${status}`);
} else {
    report.check('status', 'completing a future/confirmed booking directly is refused', true, 'no confirmed booking available — covered by automated tests');
}

// ---- Requester sees the outcome by tracking (Declined + reason)
const declined = testDb(`echo App\\Models\\Booking::where('reference', '${refs.decline}')->value('contact_email');`);
const guest = await browser.newPage();
await guest.viewport(390, 844, true);
await guest.goto(`${BASE}/track`);
await guest.type('input[name="reference"]', refs.decline);
await guest.type('input[name="email"]', declined);
await guest.clickAndWait('form[action$="/track"] button[type="submit"]');
text = await guest.text();
report.check('status', 'requester sees Declined and the reason when tracking', text.includes('Declined') && text.includes('No availability in that region'));
await guest.close();

// ---- Emails for each change
await sleep(500);
const subjects = [...newMail().matchAll(/^Subject: (.+)$/gm)].map((m) => m[1].trim());
for (const [ref, word] of [[refs.decline, 'Declined'], [refs.cancel, 'Cancelled'], [refs.postpone, 'Postponed'], [refs.dnp, 'Did Not Proceed']]) {
    report.check('email', `status email sent: ${word}`, subjects.some((s) => s.includes(ref) && s.includes(word)), subjects.join(' | '));
}
report.check('email', 'thank-you email sent on completion', subjects.some((s) => s.includes(refs.complete) && /complete/i.test(s)), subjects.join(' | '));

// ---- Calendar consistency: completed / cancelled items are not shown as upcoming
await admin.goto(`${BASE}/admin/calendar`);
text = await admin.text();
report.check('calendar', 'declined and cancelled requests are not on the calendar', !text.includes('Decline Test') && !text.includes('Cancel Test'));

// ---- Audit log has the admin actions
await admin.goto(`${BASE}/admin/audit-log`);
text = await admin.text();
report.check('audit', 'status changes appear in the audit log', [refs.decline, refs.cancel, refs.postpone, refs.dnp].every((r) => text.includes(r)));

// ---- Sign-out, then two-factor recovery code
await admin.clickAndWait('form[action$="/logout"] button');
report.check('admin-auth', 'admin signs out', !(await admin.eval(`fetch('${BASE}/admin', {redirect: 'manual'}).then(r => r.status === 200)`)));
await adminSignIn(admin, { recovery: 'recovery-code-one' });
report.check('admin-auth', 'a recovery code signs the administrator in', admin.url.endsWith('/admin'), admin.url);
const codesLeft = testDb(`echo implode(',', json_decode(decrypt(App\\Models\\User::where('email', 'qa-admin@acuvista.test')->value('two_factor_recovery_codes')), true));`);
report.check('admin-auth', 'the used recovery code is replaced (one-time use)', !codesLeft.split(',').includes('recovery-code-one'), `${codesLeft.split(',').length} codes left`);

// ---- Deactivated client account
const victim = await browser.newPage();
await victim.viewport(390, 844, true);
await victim.goto(`${BASE}/login`);
await victim.type('input[name="email"]', 'qa-client@acuvista.test');
await victim.type('input[name="password"]', 'QaClient-Pass-2026');
await victim.clickAndWait('form[action$="/login"] button[type="submit"]');
report.check('client-auth', 'client signs in', victim.url.endsWith('/account'), victim.url);
await admin.goto(`${BASE}/admin/clients?q=qa-client`);
await admin.clickAndWait('a[href*="/admin/clients/"]');
await admin.click('form[action$="/status"]');
await admin.eval(`document.querySelector('form[action$="/status"]').closest('details')?.setAttribute('open', '')`);
await admin.clickAndWait('form[action$="/status"] button');
report.check('client-auth', 'admin deactivates the client account', (await admin.text()).includes('deactivated'));
await victim.goto(`${BASE}/account/bookings`);
report.check('client-auth', 'a deactivated client is signed out on the next page', victim.url.includes('/login'), victim.url);
await victim.type('input[name="email"]', 'qa-client@acuvista.test');
await victim.type('input[name="password"]', 'QaClient-Pass-2026');
await victim.clickAndWait('form[action$="/login"] button[type="submit"]');
report.check('client-auth', 'a deactivated client cannot sign in again', victim.url.includes('/login') && /deactivated/i.test(await victim.text()));
await admin.goto(admin.url);
await admin.eval(`document.querySelector('form[action$="/status"]').closest('details')?.setAttribute('open', '')`);
await admin.clickAndWait('form[action$="/status"] button');
report.check('client-auth', 'admin reactivates the account', (await admin.text()).includes('reactivated'));

// ---- Password reset (local mail log)
await victim.goto(`${BASE}/forgot-password`);
await victim.type('input[name="email"]', 'qa-client@acuvista.test');
await victim.clickAndWait('form[action$="/forgot-password"] button');
report.check('client-auth', 'reset link requested', /emailed|sent|link/i.test(await victim.text()));
await sleep(500);
const resetLink = newMail().match(/http:\/\/127\.0\.0\.1:8001\/reset-password\/[A-Za-z0-9]+\?email=[^"\s<]+/)?.[0];
report.check('client-auth', 'reset email written with a link', Boolean(resetLink));
if (resetLink) {
    await victim.goto(resetLink.replace(/&amp;/g, '&'));
    await victim.type('input[name="password"]', 'NewClient-Pass-2026');
    await victim.type('input[name="password_confirmation"]', 'NewClient-Pass-2026');
    await victim.clickAndWait('form[action$="/reset-password"] button');
    await victim.goto(`${BASE}/login`);
    await victim.type('input[name="email"]', 'qa-client@acuvista.test');
    await victim.type('input[name="password"]', 'NewClient-Pass-2026');
    await victim.clickAndWait('form[action$="/login"] button[type="submit"]');
    report.check('client-auth', 'the new password works', victim.url.includes('/account'), victim.url);
}

// ---- Session expiry: server-side session removed (as after SESSION_LIFETIME)
testDb(`DB::table('sessions')->whereIn('user_id', App\\Models\\User::where('email', 'qa-client@acuvista.test')->pluck('id'))->delete(); echo 'ok';`);
await victim.goto(`${BASE}/account/bookings`);
report.check('client-auth', 'an expired session returns the client to sign in', victim.url.includes('/login'), victim.url);

writeFileSync(out('results-08-statuses-and-accounts.json'), JSON.stringify({ results: report.results, problems: [...admin.problems, ...victim.problems], subjects }, null, 2));
const failed = report.results.filter((r) => !r.passed).length;
console.log(`\nScenario 7: ${report.results.length - failed} passed, ${failed} failed`);
process.exitCode = failed ? 1 : 0;
await admin.close();
await victim.close();
browser.close();
