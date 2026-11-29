// Scenario 2: administrator journey in the browser — 2FA sign-in, sidebar, bookings, confirm, schedule with clash
// warning, calendar, reports/CSV, email wording, settings, gallery upload → processing → bulk publish → public lightbox.
import { readFileSync, writeFileSync } from 'node:fs';
import { Browser, Report, totp, sleep } from '../lib/cdp.mjs';
import { ACCOUNTS, BASE, adminSecret, clearTestCache, mailReader, out, readJson, testDb, writeJson } from '../lib/env.mjs';

const report = new Report();
const state = readJson('state.json');
const secret = adminSecret();
const browser = await Browser.connect();
const page = await browser.newPage();
const pageCheck = async (area, name) => {
    const dupIds = await page.eval("(() => { const ids = [...document.querySelectorAll('[id]')].map(e => e.id); return [...new Set(ids.filter((id, i) => ids.indexOf(id) !== i))]; })()");
    report.check(area, `${name}: unique element ids`, dupIds.length === 0, dupIds.join(', '));
    report.check(area, `${name}: no horizontal scroll`, !(await page.overflowsHorizontally()), await page.eval('document.documentElement.scrollWidth'));
};
const errorsSince = (mark) => page.problems.slice(mark);

// ---- Sign in with password + 2FA
await page.viewport(1280, 900);
await page.goto(`${BASE}/login`);
await page.type('input[name="email"]', 'qa-admin@acuvista.test');
await page.type('input[name="password"]', 'QaAdmin-Pass-2026');
await page.clickAndWait('form[action$="/login"] button[type="submit"]');
report.check('admin-auth', 'password accepted → two-factor challenge', page.url.includes('two-factor-challenge'), page.url);
report.check('admin-auth', 'recovery-code field hidden initially', !(await page.visible('[data-panel="recovery"]')));
await page.click('[data-toggle-panel="recovery"]');
report.check('admin-auth', 'switch to recovery code shows that field and disables the code field', (await page.visible('[data-panel="recovery"]')) && (await page.eval("document.querySelector('[data-panel=\"code\"] input').disabled")));
await page.click('[data-toggle-panel="code"]');
await page.type('input[name="code"]', '000000');
await page.clickAndWait('form[action$="/two-factor-challenge"] button[type="submit"]');
report.check('admin-auth', 'wrong 2FA code is refused', page.url.includes('two-factor-challenge') || page.url.includes('/login'), page.url);
if (page.url.includes('/login')) {
    await page.type('input[name="email"]', 'qa-admin@acuvista.test');
    await page.type('input[name="password"]', 'QaAdmin-Pass-2026');
    await page.clickAndWait('form[action$="/login"] button[type="submit"]');
}
await page.type('input[name="code"]', totp(secret));
await page.clickAndWait('form[action$="/two-factor-challenge"] button[type="submit"]');
report.check('admin-auth', 'correct 2FA code signs in to the admin dashboard', page.url.endsWith('/admin'), page.url);
await pageCheck('admin', 'dashboard');

// ---- Sidebar on a phone
await page.viewport(390, 844, true);
await page.goto(`${BASE}/admin`);
report.check('admin-mobile', 'sidebar hidden on a phone', !(await page.visible('.app-sidebar')));
await page.click('[data-sidebar-open]');
report.check('admin-mobile', 'menu button opens the sidebar', await page.visible('.app-sidebar'));
await page.press('Escape');
report.check('admin-mobile', 'Escape closes the sidebar', !(await page.visible('.app-sidebar')));
await pageCheck('admin-mobile', 'dashboard (phone)');
await page.goto(`${BASE}/admin/bookings`);
await pageCheck('admin-mobile', 'bookings (phone)');
await page.viewport(1280, 900);

// ---- Bookings: guest filter, open the guest request
await page.goto(`${BASE}/admin/bookings?source=guest`);
report.check('admin-bookings', 'guest filter lists the confirmed guest request', (await page.text()).includes(state.reference));
await page.goto(`${BASE}/admin/bookings?source=account`);
report.check('admin-bookings', 'account filter excludes it', !(await page.text()).includes(state.reference));
await page.goto(`${BASE}/admin/bookings?q=${state.reference}`);
await page.clickAndWait(`a[href*="/admin/bookings/"]:not([href*="?"])`);
const bookingUrl = page.url;
let text = await page.text();
report.check('admin-bookings', 'booking page shows requester details and guest label', text.includes('Abena Owusu') && text.includes('Guest request') && text.includes('abena.qa@example.com'));
report.check('admin-bookings', 'requester notes shown as plain text', text.includes('[Click here](https://evil.test)'));
await pageCheck('admin-bookings', 'booking page');

// ---- Confirm
await page.click('details:has(form[action$="/confirm"]) > summary');
report.check('admin-workflow', 'confirm panel opens', await page.visible('form[action$="/confirm"]'));
await page.clickAndWait('form[action$="/confirm"] button[type="submit"]');
text = await page.text();
report.check('admin-workflow', 'request confirmed (status and success message)', text.includes('Confirmed'), text.slice(0, 300));
report.check('admin-ui', 'success message can be dismissed', await page.exists('[data-module~="dismissible"] [data-dismiss]'));
if (await page.exists('[data-module~="dismissible"] [data-dismiss]')) {
    await page.click('[data-module~="dismissible"] [data-dismiss]');
    report.check('admin-ui', 'dismissed message disappears', !(await page.exists('[data-module~="dismissible"]')));
}

// ---- Schedule with a clashing staff member
await page.click('details:has(form[action$="/schedule"]) > summary');
await page.setValue('form[action$="/schedule"] input[name="starts_at"]', '10:00');
await page.setValue('form[action$="/schedule"] input[name="ends_at"]', '12:00');
const esi = await page.eval(`[...document.querySelectorAll('form[action$="/schedule"] label')].find(l => l.innerText.includes('Nurse Esi'))?.querySelector('input')?.value`);
await page.eval(`document.querySelector('form[action$="/schedule"] input[name="staff_ids[]"][value="${esi}"]').closest('label').click()`);
await page.clickAndWait('form[action$="/schedule"] button[type="submit"]');
text = await page.text();
report.check('admin-workflow', 'clash with another activity is reported before saving', /clash|also assigned|overlap/i.test(text), text.slice(0, 400));
const assignAnyway = await page.exists('form[action$="/schedule"] input[name="allow_conflicts"]');
report.check('admin-workflow', '"Assign anyway" option offered', assignAnyway);
if (assignAnyway) {
    if (!(await page.visible('form[action$="/schedule"]'))) {
        await page.click('details:has(form[action$="/schedule"]) > summary');
    }
    await page.eval(`document.querySelector('form[action$="/schedule"] input[name="allow_conflicts"]').closest('div').querySelector('label')?.click() ?? document.querySelector('form[action$="/schedule"] input[name="allow_conflicts"]').click()`);
    await page.clickAndWait('form[action$="/schedule"] button[type="submit"]');
    text = await page.text();
    report.check('admin-workflow', 'scheduled after choosing "Assign anyway"', text.includes('Scheduled'), text.slice(0, 300));
}

// ---- Calendar
const month = new Date(Date.now() + 14 * 864e5).toISOString().slice(0, 7);
await page.goto(`${BASE}/admin/calendar?month=${month}`);
text = await page.text();
report.check('admin-calendar', 'calendar shows the scheduled activity', text.includes('Hope Academy') || text.includes(state.reference), text.slice(0, 200));
await pageCheck('admin-calendar', 'calendar');
await page.viewport(390, 844, true);
await page.goto(`${BASE}/admin/calendar?month=${month}`);
await pageCheck('admin-calendar', 'calendar (phone)');
await page.viewport(1280, 900);

// ---- Reports + CSV
await page.goto(`${BASE}/admin/reports`);
report.check('admin-reports', 'reports page renders figures', (await page.text()).includes('Requests received'));
await pageCheck('admin-reports', 'reports');
const csv = await page.eval(`fetch('${BASE}/admin/reports/export/bookings').then(async r => ({type: r.headers.get('content-type'), disposition: r.headers.get('content-disposition'), body: (await r.text()).slice(0, 400)}))`);
report.check('admin-reports', 'bookings CSV downloads with headings', csv.type?.startsWith('text/csv') && csv.disposition?.includes('attachment') && csv.body.includes('Reference,Received'), JSON.stringify(csv));
report.check('admin-reports', 'CSV has no contact email', !csv.body.includes('abena.qa@example.com'));

// ---- Email wording, email log, settings, audit, other admin pages
for (const [path, expect] of [['/admin/emails', 'Request received'], ['/admin/emails/booking.submitted', 'Placeholders'], ['/admin/emails/log', 'Emails sent'], ['/admin/settings', 'Organisation details'], ['/admin/audit-log', 'booking'], ['/admin/clients', 'Clients'], ['/admin/organisations', 'Organisations'], ['/admin/services', 'Services'], ['/admin/staff', 'Staff'], ['/admin/gallery', 'Gallery'], ['/admin/consent-records', 'Consent records'], ['/admin/security', '']]) {
    const mark = page.problems.length;
    await page.goto(BASE + path);
    report.check('admin-pages', `${path} renders`, expect === '' || (await page.text()).includes(expect), page.url);
    report.check('admin-pages', `${path} no JS/HTTP errors`, errorsSince(mark).length === 0, JSON.stringify(errorsSince(mark)));
    await pageCheck('admin-pages', path);
}

// ---- Gallery: upload with previews, consent, processing, bulk publish
await page.goto(`${BASE}/admin/gallery/upload`);
await page.setFiles('input[name="photos[]"]', [`${out('img/')}school-day.jpg`, `${out('img/')}awareness-talk.jpg`]);
await sleep(800);
report.check('gallery', 'previews shown for the chosen photos', (await page.eval("document.querySelectorAll('[data-photo-previews] img').length")) === 2, await page.eval("document.querySelector('[data-photo-previews]')?.innerHTML.slice(0, 200)"));
report.check('gallery', 'summary text counts the photos', /2/.test(await page.text('[data-photo-summary]')), await page.text('[data-photo-summary]'));
await page.eval(`document.querySelector('input[type="radio"][name="consent_mode"][value="new"]')?.closest('label').click()`);
await sleep(300);
report.check('gallery', 'choosing "new consent" shows the consent fields', await page.visible('input[name="consent_label"]'));
await page.type('input[name="consent_label"]', 'Hope Academy screening');
await page.click('label[for="consent_obtained"]');
await page.type('input[name="consent_given_by"]', 'Head teacher');
await page.setValue('input[name="consent_date"]', new Date().toISOString().slice(0, 10));
await page.type('input[name="consent_form_reference"]', 'CF-QA-001');
await page.eval(`document.querySelector('input[name="minors_pictured"][value="1"]').closest('label').click()`);
await page.clickAndWait('form[action$="/gallery/upload"] [data-submit], form[action$="/gallery/upload"] button[type="submit"]');
text = await page.text();
report.check('gallery', 'upload succeeds and lists the photographs', text.includes('uploaded') && text.includes('Hope Academy screening'), text.slice(0, 300));
report.check('gallery', 'photographs processed (drafts, not processing)', !text.includes('Processing…') && text.includes('Draft'), text.slice(0, 400));
await page.click('[data-select-all]');
report.check('gallery', 'select-all ticks every photograph', (await page.eval("[...document.querySelectorAll('[data-select-item]')].every(i => i.checked)")) && (await page.text('[data-selected-count]')).includes('2'));
await page.clickAndWait('button[name="action"][value="publish"]');
text = await page.text();
report.check('gallery', 'bulk publish publishes both', text.includes('2 photographs published'), text.slice(0, 300));

// ---- Public gallery lightbox
await page.goto(`${BASE}/gallery`);
report.check('lightbox', 'published photographs appear publicly', (await page.eval("document.querySelectorAll('[data-lightbox-item]').length")) === 2);
await page.click('[data-lightbox-item]');
report.check('lightbox', 'clicking a photo opens the viewer', await page.eval("!!document.querySelector('dialog[open]')"));
const first = await page.eval("document.querySelector('dialog[open] img').getAttribute('src')");
await page.press('ArrowRight');
report.check('lightbox', 'ArrowRight shows the next photo', (await page.eval("document.querySelector('dialog[open] img').getAttribute('src')")) !== first);
report.check('lightbox', 'counter shows "2 of 2"', (await page.text('dialog[open] [data-counter]')).includes('2 of 2'));
await page.press('Escape');
report.check('lightbox', 'Escape closes the viewer', !(await page.eval("!!document.querySelector('dialog[open]')")));
report.check('lightbox', 'focus returns to the photo link', await page.eval("document.activeElement?.matches('[data-lightbox-item]')"));
const leaked = await page.eval(`fetch(document.querySelector('[data-lightbox-item]').href).then(r => r.arrayBuffer()).then(b => { const s = new TextDecoder('latin1').decode(b); return /Exif|GPS/.test(s); })`);
report.check('lightbox', 'public image contains no EXIF/GPS metadata', !leaked);

writeJson('state.json', { ...state, bookingUrl });
writeFileSync(out('results-02-admin.json'), JSON.stringify({ results: report.results, problems: page.problems, dialogs: page.dialogs }, null, 2));
const failed = report.results.filter((r) => !r.passed).length;
console.log(`\nScenario 2: ${report.results.length - failed} passed, ${failed} failed`);
process.exitCode = failed ? 1 : 0;
await page.close();
browser.close();
