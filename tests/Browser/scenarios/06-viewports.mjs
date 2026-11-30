// Scenario 5: every public, client and admin page at 320, 375, 390, 768, 1366 and 1920 px —
// horizontal overflow (with the offending element), JS/HTTP errors, and small tap targets on phones.
import { readFileSync, writeFileSync } from 'node:fs';
import { Browser, Report, totp } from '../lib/cdp.mjs';
import { ACCOUNTS, BASE, adminSecret, clearTestCache, mailReader, out, readJson, testDb, writeJson } from '../lib/env.mjs';

const SHOTS = out('shots/');
const WIDTHS = [320, 360, 375, 390, 414, 430, 768, 1024, 1366, 1920];
const report = new Report();
const secret = adminSecret();
const browser = await Browser.connect();
const smallTargets = {};

async function signIn(page, email, password, twoFactor = false) {
    await page.viewport(1366, 900);
    await page.goto(`${BASE}/login`);
    await page.type('input[name="email"]', email);
    await page.type('input[name="password"]', password);
    await page.clickAndWait('form[action$="/login"] button[type="submit"]');
    if (twoFactor) {
        await page.type('input[name="code"]', totp(secret));
        await page.clickAndWait('form[action$="/two-factor-challenge"] button[type="submit"]');
    }
}

const overflowCulprit = `(() => {
    const vw = window.innerWidth;
    let worst = null;
    for (const el of document.querySelectorAll('body *')) {
        const r = el.getBoundingClientRect();
        if (r.width === 0 || getComputedStyle(el).position === 'fixed') continue;
        if (r.right > vw + 1 && !el.closest('[class*="overflow-x-auto"], [class*="overflow-hidden"]')) {
            if (!worst || r.right > worst.right) worst = {right: Math.round(r.right), tag: el.tagName.toLowerCase(), cls: (el.className.baseVal ?? el.className).toString().slice(0, 90), text: (el.innerText ?? '').trim().slice(0, 40)};
        }
    }
    return worst;
})()`;

const tinyTargets = `(() => [...document.querySelectorAll('a[href], button, input:not([type=hidden]), select, textarea, summary, [role=button]')]
    .filter(el => { const r = el.getBoundingClientRect(); const s = getComputedStyle(el); if (r.width === 0 || r.height === 0 || s.visibility === 'hidden') return false; if (el.closest('p, li p, dd, td p') && el.tagName === 'A') return false; if (el.matches('input[type=checkbox], input[type=radio]') && el.closest('label')) return false; if (el.classList.contains('sr-only')) return false; return r.width < 24 || r.height < 24; })
    .map(el => (el.tagName.toLowerCase() + ':' + ((el.innerText || el.getAttribute('aria-label') || el.name || '').trim().slice(0, 25))))
)()`;

async function sweep(signedInPage, area, paths) {
    for (const width of WIDTHS) {
        // A fresh tab per width, sharing the signed-in page's cookies. One tab driven through hundreds of navigations
        // made headless Edge stop responding in long full runs (Phase 6.3 and rebrand runs, 28–30 Nov 2026).
        const page = await browser.newPage({ context: signedInPage.browserContextId });
        // Layout sweep only: the live Cloudflare challenge is blocked (it is tested in scenario 12).
        await page.send('Network.setBlockedURLs', { urls: ['*challenges.cloudflare.com*'] });
        await page.viewport(width, 900, width < 700);
        for (const path of paths) {
            const mark = page.problems.length;
            await page.goto(BASE + path);
            const overflow = await page.overflowsHorizontally();
            const culprit = overflow ? await page.eval(overflowCulprit) : null;
            report.check(`${area}-${width}`, `${path}: no horizontal scroll`, !overflow, JSON.stringify(culprit));
            // The deliberate 404 page reports its own 404 status; that is expected.
            const problems = page.problems.slice(mark).filter((p) => !(path === '/does-not-exist' && /404/.test(`${p.type} ${p.text}`)) && !/challenges.cloudflare.com|Turnstile/i.test(`${p.text}`));
            report.check(`${area}-${width}`, `${path}: no JS errors or failed requests`, problems.length === 0, JSON.stringify(problems));
            if (width <= 390) {
                const tiny = await page.eval(tinyTargets);
                if (tiny.length) {
                    smallTargets[`${area} ${path} @${width}`] = tiny;
                }
            }
        }
        await page.close();
    }
}

// ---- Public pages
const pub = await browser.newPage();
await sweep(pub, 'public', ['/', '/about', '/services', '/who-we-serve', '/how-it-works', '/gallery', '/contact', '/privacy-policy', '/terms-of-use', '/track', '/book', '/login', '/register', '/forgot-password', '/does-not-exist']);

// ---- Client portal (QA client)
const client = await browser.newPage();
await signIn(client, 'qa-client@acuvista.test', 'QaClient-Pass-2026');
await sweep(client, 'client', ['/account', '/account/bookings', '/account/profile', '/account/notifications']);

// ---- Admin portal
const admin = await browser.newPage();
await signIn(admin, 'qa-admin@acuvista.test', 'QaAdmin-Pass-2026', true);
await admin.goto(`${BASE}/admin/bookings`);
const bookingPath = new URL(await admin.eval(`document.querySelector('a[href*="/admin/bookings/"]').href`)).pathname;
await admin.goto(`${BASE}/admin/clients`);
const clientPath = new URL(await admin.eval(`document.querySelector('a[href*="/admin/clients/"]')?.href ?? '${BASE}/admin/clients'`)).pathname;
await admin.goto(`${BASE}/admin/gallery`);
const galleryEditPath = new URL(await admin.eval(`document.querySelector('a[href$="/edit"]')?.href ?? '${BASE}/admin/gallery'`)).pathname;
const month = new Date(Date.now() + 14 * 864e5).toISOString().slice(0, 7);
await sweep(admin, 'admin', ['/admin', '/admin/bookings', bookingPath, `/admin/calendar?month=${month}`, '/admin/clients', clientPath, '/admin/organisations', '/admin/organisations/create', '/admin/staff', '/admin/staff/create', '/admin/services', '/admin/services/create', '/admin/reports', '/admin/gallery', galleryEditPath, '/admin/gallery/upload', '/admin/consent-records', '/admin/emails', '/admin/emails/booking.submitted', '/admin/emails/log', '/admin/settings', '/admin/audit-log', '/admin/security']);

// Screenshots of data-heavy screens on the smallest phone
await admin.viewport(320, 800, true);
for (const [name, path] of [['admin-bookings-320', '/admin/bookings'], ['admin-calendar-320', `/admin/calendar?month=${month}`], ['admin-audit-320', '/admin/audit-log'], ['admin-reports-320', '/admin/reports'], ['admin-booking-320', bookingPath]]) {
    await admin.goto(BASE + path);
    await admin.screenshot(`${SHOTS}${name}.png`, true);
}

writeFileSync(out('results-06-viewports.json'), JSON.stringify({ results: report.results, smallTargets }, null, 2));
const failed = report.results.filter((r) => !r.passed).length;
console.log(`\nScenario 5: ${report.results.length - failed} passed, ${failed} failed; pages with small tap targets: ${Object.keys(smallTargets).length}`);
process.exitCode = failed ? 1 : 0;
for (const page of [pub, client, admin]) {
    await page.close();
}
browser.close();
