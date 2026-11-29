// Scenario 11 (Phase 6.3): touch-target size (WCAG 2.2 SC 2.5.8, including its spacing exception), page
// landmarks, table headers and live regions — on public, client and admin pages at phone width.
import { Browser, Report, totp } from '../lib/cdp.mjs';
import { ACCOUNTS, BASE, adminSecret, writeJson } from '../lib/env.mjs';

const report = new Report();
const browser = await Browser.connect();
const details = {};

const audit = `(() => {
    const visible = (el) => el.checkVisibility ? el.checkVisibility({visibilityProperty: true, opacityProperty: true}) : el.offsetParent !== null;
    const out = {};

    // --- Target size: 24×24 px minimum, or no other target within a 24 px circle around it (spacing exception).
    // Inline links inside a sentence are exempt, as are form controls sized by the browser.
    const targets = [...document.querySelectorAll('a[href], button, input:not([type=hidden]), select, textarea, summary, [role=button]')]
        .filter(el => visible(el) && !el.closest('.sr-only'))
        .filter(el => { const r = el.getBoundingClientRect(); return r.width > 0 && r.height > 0; });
    const inSentence = (el) => el.tagName === 'A' && el.parentElement && [...el.parentElement.childNodes].some(n => n.nodeType === 3 && n.textContent.trim().length > 2);
    const labelled = (el) => el.matches('input[type=checkbox], input[type=radio]') && el.labels && [...el.labels].some(l => { const r = l.getBoundingClientRect(); return r.height >= 24 || r.width >= 24; });
    const boxes = targets.map(el => ({el, r: el.getBoundingClientRect()}));
    const small = boxes.filter(({el, r}) => (r.width < 24 || r.height < 24) && !inSentence(el) && !labelled(el));
    const distToRect = (x, y, r) => Math.hypot(Math.max(r.left - x, 0, x - r.right), Math.max(r.top - y, 0, y - r.bottom));
    out.targetFailures = small.filter(({el, r}) => {
        const cx = r.left + r.width / 2, cy = r.top + r.height / 2;
        return boxes.some(o => o.el !== el && !o.el.contains(el) && !el.contains(o.el) && distToRect(cx, cy, o.r) < 12);
    }).map(({el, r}) => el.tagName.toLowerCase() + ' "' + (el.innerText || el.getAttribute('aria-label') || el.name || '').trim().slice(0, 30) + '" ' + Math.round(r.width) + '×' + Math.round(r.height));
    out.smallButSpaced = small.length - out.targetFailures.length;

    // --- Landmarks
    out.mains = document.querySelectorAll('main').length;
    out.mainIsTarget = !!document.querySelector('main#main-content');
    const navs = [...document.querySelectorAll('nav')].filter(visible);
    out.unlabelledNavs = navs.filter(n => !n.getAttribute('aria-label') && !n.getAttribute('aria-labelledby')).length;
    const labels = navs.map(n => n.getAttribute('aria-label'));
    out.duplicateNavLabels = [...new Set(labels.filter((l, i) => l && labels.indexOf(l) !== i))];

    // --- Tables: header cells present and scoped
    out.tablesWithoutHeaders = [...document.querySelectorAll('table')].filter(t => !t.querySelector('th')).length;
    out.unscopedHeaders = [...document.querySelectorAll('thead th')].filter(th => !th.getAttribute('scope')).length;

    // --- Messages are announced
    out.unannouncedAlerts = [...document.querySelectorAll('[data-module~="dismissible"]')].filter(a => !['status', 'alert'].includes(a.getAttribute('role'))).length;
    return out;
})()`;

async function check(page, area, path) {
    await page.goto(BASE + path);
    const r = await page.eval(audit);
    report.check(area, `${path}: touch targets ≥ 24 px or spaced (WCAG 2.2 2.5.8)`, r.targetFailures.length === 0, r.targetFailures.join('; '));
    report.check(area, `${path}: one <main> landmark, the skip-link target`, r.mains === 1 && r.mainIsTarget, JSON.stringify({ mains: r.mains }));
    report.check(area, `${path}: every visible <nav> is labelled, labels unique`, r.unlabelledNavs === 0 && r.duplicateNavLabels.length === 0, JSON.stringify(r));
    report.check(area, `${path}: tables have scoped header cells`, r.tablesWithoutHeaders === 0 && r.unscopedHeaders === 0, JSON.stringify({ t: r.tablesWithoutHeaders, s: r.unscopedHeaders }));
    report.check(area, `${path}: messages use role status/alert`, r.unannouncedAlerts === 0);
    details[`${area} ${path}`] = r;
}

async function signIn(page, account, twoFactor) {
    await page.goto(`${BASE}/login`);
    await page.type('input[name="email"]', account.email);
    await page.type('input[name="password"]', account.password);
    await page.clickAndWait('form[action$="/login"] button[type="submit"]');
    if (twoFactor) {
        await page.type('input[name="code"]', totp(adminSecret()));
        await page.clickAndWait('form[action$="/two-factor-challenge"] button[type="submit"]');
    }
}

const pub = await browser.newPage();
await pub.viewport(390, 844, true);
for (const path of ['/', '/about', '/services', '/who-we-serve', '/how-it-works', '/gallery', '/contact', '/book', '/track', '/login', '/register', '/forgot-password', '/privacy-policy']) {
    await check(pub, 'public-390', path);
}

const client = await browser.newPage();
await client.viewport(390, 844, true);
await signIn(client, ACCOUNTS.client, false);
for (const path of ['/account', '/account/bookings', '/account/profile', '/account/notifications']) {
    await check(client, 'client-390', path);
}

const admin = await browser.newPage();
await admin.viewport(1366, 900);
await signIn(admin, ACCOUNTS.admin, true);
await admin.viewport(390, 844, true);
for (const path of ['/admin', '/admin/bookings', '/admin/calendar', '/admin/clients', '/admin/organisations', '/admin/staff', '/admin/services', '/admin/gallery', '/admin/gallery/upload', '/admin/consent-records', '/admin/reports', '/admin/emails', '/admin/emails/log', '/admin/settings', '/admin/audit-log']) {
    await check(admin, 'admin-390', path);
}

writeJson('results-11-targets-and-landmarks.json', { results: report.results, details });
const failed = report.results.filter((r) => !r.passed).length;
console.log(`\n11-targets-and-landmarks: ${report.results.length - failed} passed, ${failed} failed`);
process.exitCode = failed ? 1 : 0;
for (const page of [pub, client, admin]) {
    await page.close();
}
browser.close();
