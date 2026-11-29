// Scenario 10: performance indicators with one consistent method (Phase 6.3).
//
// Method
// - Every page is loaded COLD: browser cache disabled, so each load downloads everything (a first visit).
//   The server is warm: compiled views (php artisan view:cache) and one unmeasured request per page first.
// - Public pages on a throttled mobile connection (1.6 Mbit/s down, 750 kbit/s up, 150 ms latency);
//   admin pages unthrottled.
// - Reported per page: time to first byte, DOMContentLoaded, load event, requests, and two sizes:
//     transferKB — bytes the development server actually sent (it does NOT compress or send cache headers);
//     gzipKB     — the same files gzip-compressed (level 6), an estimate of what a production server sends.
// - Third-party requests (Cloudflare Turnstile) are listed separately and are not part of gzipKB.
// These are indicators from a single-threaded development server, not production measurements.
import { gzipSync } from 'node:zlib';
import { Browser, Report, totp } from '../lib/cdp.mjs';
import { ACCOUNTS, BASE, adminSecret, writeJson } from '../lib/env.mjs';

const report = new Report();
const browser = await Browser.connect();
const rows = [];
const gzipCache = new Map();

async function gzipKB(page, entries) {
    let total = gzipSync(Buffer.from(await page.eval('document.documentElement.outerHTML')), { level: 6 }).length;
    for (const url of entries) {
        if (!gzipCache.has(url)) {
            const body = Buffer.from(await (await fetch(url)).arrayBuffer());
            gzipCache.set(url, /\.(woff2|png|jpe?g|webp)$/.test(url) ? body.length : gzipSync(body, { level: 6 }).length);
        }
        total += gzipCache.get(url);
    }
    return Math.round(total / 1024);
}

const measure = `(() => {
    const nav = performance.getEntriesByType('navigation')[0];
    const res = performance.getEntriesByType('resource').filter(r => !r.name.includes('/_boost/'));
    const own = res.filter(r => r.name.startsWith(location.origin));
    const urls = own.map(r => r.name.split('#')[0]);
    return {
        ttfb: Math.round(nav.responseStart - nav.requestStart),
        dcl: Math.round(nav.domContentLoadedEventEnd),
        load: Math.round(nav.loadEventEnd),
        requests: own.length + 1,
        transferKB: Math.round((nav.transferSize + own.reduce((a, r) => a + (r.transferSize || 0), 0)) / 1024),
        thirdParty: res.filter(r => !r.name.startsWith(location.origin)).map(r => new URL(r.name).host),
        dupes: [...new Set(urls.filter((u, i) => urls.indexOf(u) !== i))],
        ownUrls: [...new Set(urls)],
        largestImageKB: Math.round(Math.max(0, ...own.filter(r => /\\.(webp|jpe?g|png|svg)/.test(r.name)).map(r => r.decodedBodySize || 0)) / 1024),
    };
})()`;

async function run(page, path, { budgetMs }) {
    // Warm the server (compiled views, PHP files) with one unmeasured visit; the browser cache stays disabled,
    // so every measured visit is still a cold first visit. Timings are the median of three measured visits,
    // because a single visit on the development machine varies a lot.
    await page.goto(BASE + path);
    const samples = [];
    for (let i = 0; i < 3; i++) {
        await page.goto(BASE + path);
        samples.push(await page.eval(measure));
    }
    const median = (key) => samples.map((s) => s[key]).sort((a, b) => a - b)[1];
    const m = { ...samples[2], ttfb: median('ttfb'), dcl: median('dcl'), load: median('load') };
    const gz = await gzipKB(page, m.ownUrls);
    const { ownUrls, ...row } = m;
    rows.push({ path, ...row, gzipKB: gz });
    report.check('performance', `${path}: page loaded within ${budgetMs} ms (cold)`, m.load < budgetMs, `${m.load} ms`);
    report.check('performance', `${path}: no resource requested twice`, m.dupes.length === 0, m.dupes.join(', '));
    report.check('performance', `${path}: no image larger than 500 KB`, m.largestImageKB <= 500, `${m.largestImageKB} KB`);
}

const pub = await browser.newPage();
await pub.viewport(390, 844, true);
await pub.send('Network.setCacheDisabled', { cacheDisabled: true });
await pub.send('Network.emulateNetworkConditions', { offline: false, latency: 150, downloadThroughput: (1.6 * 1024 * 1024) / 8, uploadThroughput: (750 * 1024) / 8 });
for (const path of ['/', '/about', '/services', '/gallery', '/book', '/track', '/contact']) {
    await run(pub, path, { budgetMs: 3000 });
}

// /book: is the Cloudflare script still loaded (later), so the spam check is ready by the last step?
await pub.goto(`${BASE}/book`);
const loadedBeforeInteraction = await pub.eval("performance.getEntriesByType('resource').some(r => r.name.includes('challenges.cloudflare.com'))");
report.check('turnstile', '/book: Cloudflare script not part of the initial page load', !loadedBeforeInteraction);
await pub.click('label:has(input[name="request_type"][value="individual"])');
const loadedAfterInteraction = await pub.waitFor("performance.getEntriesByType('resource').some(r => r.name.includes('challenges.cloudflare.com'))", 15000);
report.check('turnstile', '/book: Cloudflare script loads on first interaction', loadedAfterInteraction);
await pub.send('Network.emulateNetworkConditions', { offline: false, latency: 0, downloadThroughput: -1, uploadThroughput: -1 });

const admin = await browser.newPage();
await admin.viewport(1366, 900);
await admin.goto(`${BASE}/login`);
await admin.type('input[name="email"]', ACCOUNTS.admin.email);
await admin.type('input[name="password"]', ACCOUNTS.admin.password);
await admin.clickAndWait('form[action$="/login"] button[type="submit"]');
await admin.type('input[name="code"]', totp(adminSecret()));
await admin.clickAndWait('form[action$="/two-factor-challenge"] button[type="submit"]');
await admin.send('Network.setCacheDisabled', { cacheDisabled: true });
for (const path of ['/admin', '/admin/bookings', '/admin/calendar', '/admin/reports', '/admin/gallery', '/admin/audit-log']) {
    await run(admin, path, { budgetMs: 1500 });
}

console.table(rows.map(({ dupes, thirdParty, ...r }) => ({ ...r, thirdParty: thirdParty.length })));
writeJson('results-10-performance.json', {
    method: 'Cold browser cache (disabled), warm server (view:cache + one unmeasured request). Public pages throttled 1.6 Mbit/s / 150 ms; admin unthrottled. transferKB = sent by the development server (no compression); gzipKB = same files gzip level 6 (production estimate).',
    results: report.results,
    rows,
});
const failed = report.results.filter((r) => !r.passed).length;
console.log(`\n10-performance: ${report.results.length - failed} passed, ${failed} failed`);
process.exitCode = failed ? 1 : 0;
await pub.close();
await admin.close();
browser.close();
