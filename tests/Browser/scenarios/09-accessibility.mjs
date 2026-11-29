// Scenario 8: practical accessibility checks (initial; the full audit is Part 6.3).
import { readFileSync, writeFileSync } from 'node:fs';
import { Browser, Report, totp } from '../lib/cdp.mjs';
import { ACCOUNTS, BASE, adminSecret, clearTestCache, mailReader, out, readJson, testDb, writeJson } from '../lib/env.mjs';

const report = new Report();
const secret = adminSecret();
const browser = await Browser.connect();
const findings = {};

const audit = `(() => {
    const out = {};
    const visible = (el) => el.checkVisibility ? el.checkVisibility({visibilityProperty: true}) : el.offsetParent !== null;
    out.lang = document.documentElement.lang;
    out.h1 = [...document.querySelectorAll('h1')].filter(visible).length;
    const levels = [...document.querySelectorAll('h1,h2,h3,h4,h5,h6')].filter(visible).map(h => +h.tagName[1]);
    out.skips = levels.filter((l, i) => i > 0 && l > levels[i - 1] + 1).length;
    out.imgNoAlt = [...document.querySelectorAll('img')].filter(i => !i.hasAttribute('alt')).map(i => i.src.slice(-40));
    const name = (el) => (el.getAttribute('aria-label') || el.getAttribute('aria-labelledby') && document.getElementById(el.getAttribute('aria-labelledby'))?.innerText || el.innerText || el.value || el.title || el.querySelector('img[alt]')?.alt || el.querySelector('svg title')?.textContent || '').trim();
    out.unnamedControls = [...document.querySelectorAll('a[href], button')].filter(visible).filter(el => !name(el)).map(el => el.outerHTML.slice(0, 120));
    out.unlabelledFields = [...document.querySelectorAll('input:not([type=hidden]):not([type=submit]), select, textarea')].filter(f => !(f.labels && f.labels.length) && !f.getAttribute('aria-label') && !f.getAttribute('aria-labelledby')).map(f => f.name || f.id);
    // Contrast of visible text against the nearest opaque background.
    // Normalise any CSS colour (hex, rgb, oklch…) through a canvas pixel.
    const ctx = Object.assign(document.createElement('canvas'), {width: 1, height: 1}).getContext('2d', {willReadFrequently: true});
    const rgb = (c) => { ctx.clearRect(0, 0, 1, 1); ctx.fillStyle = '#000'; ctx.fillStyle = c; ctx.fillRect(0, 0, 1, 1); const d = ctx.getImageData(0, 0, 1, 1).data; if (d[3] === 0) return [0, 0, 0, 0]; return d[3] < 242 ? [d[0], d[1], d[2], d[3] / 255] : [d[0], d[1], d[2]]; };
    const lum = ([r, g, b]) => [r, g, b].map(v => { v /= 255; return v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4; }).reduce((a, v, i) => a + v * [0.2126, 0.7152, 0.0722][i], 0);
    const bg = (el) => { for (let e = el; e; e = e.parentElement) { const c = rgb(getComputedStyle(e).backgroundColor); if (c.length === 3 || (c.length === 4 && c[3] >= 0.95)) return c.slice(0, 3); if (getComputedStyle(e).backgroundImage !== 'none') return null; } return [255, 255, 255]; };
    const low = [];
    const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
    const seen = new Set();
    while (walker.nextNode()) {
        const el = walker.currentNode.parentElement;
        if (!walker.currentNode.textContent.trim() || seen.has(el) || !visible(el) || el.closest('.sr-only, [aria-hidden=true]')) continue;
        seen.add(el);
        const s = getComputedStyle(el);
        const b = bg(el);
        if (!b) continue;
        const fg = rgb(s.color);
        if (fg.length === 4) continue;
        const [l1, l2] = [lum(fg), lum(b)].sort((a, c) => c - a);
        const ratio = (l1 + 0.05) / (l2 + 0.05);
        const large = parseFloat(s.fontSize) >= 24 || (parseFloat(s.fontSize) >= 18.66 && +s.fontWeight >= 700);
        if (ratio < (large ? 3 : 4.5)) low.push(ratio.toFixed(2) + ' "' + el.innerText.trim().slice(0, 30) + '"');
    }
    out.lowContrast = low;
    return out;
})()`;

async function check(page, area, path) {
    await page.goto(BASE + path);
    const r = await page.eval(audit);
    report.check(area, `${path}: page language set`, r.lang === 'en');
    report.check(area, `${path}: exactly one h1`, r.h1 === 1, r.h1);
    report.check(area, `${path}: no skipped heading levels`, r.skips === 0, r.skips);
    report.check(area, `${path}: every image has alt text`, r.imgNoAlt.length === 0, r.imgNoAlt.join(', '));
    report.check(area, `${path}: every link and button has a name`, r.unnamedControls.length === 0, r.unnamedControls.join(' || '));
    report.check(area, `${path}: every form field has a label`, r.unlabelledFields.length === 0, r.unlabelledFields.join(', '));
    report.check(area, `${path}: text contrast meets AA`, r.lowContrast.length === 0, r.lowContrast.slice(0, 6).join('; '));

    // Keyboard: the first Tab lands on the skip link, then focus is always visible.
    // The first focusable element is the skip link and it becomes visible when focused.
    await new Promise((r) => setTimeout(r, 800)); // let autofocus settle first
    const first = await page.eval("(() => { const el = document.querySelector('a[href], button, input:not([type=hidden]), select, textarea'); el.focus(); return {text: el.innerText?.trim(), visible: el.getBoundingClientRect().width > 1}; })()");
    report.check(area, `${path}: the first focusable element is a visible "Skip to main content" link`, first.text === 'Skip to main content' && first.visible, JSON.stringify(first));
    const invisibleFocus = [];
    for (let i = 0; i < 12; i++) {
        await page.press('Tab');
        const f = await page.eval("(() => { const el = document.activeElement; if (!el || el === document.body) return null; const s = getComputedStyle(el); const ring = s.outlineStyle !== 'none' && parseFloat(s.outlineWidth) > 0 || (s.boxShadow && s.boxShadow !== 'none'); return {ring, html: el.outerHTML.slice(0, 80)}; })()");
        if (f && !f.ring) invisibleFocus.push(f.html);
    }
    report.check(area, `${path}: keyboard focus is visible on the first 12 stops`, invisibleFocus.length === 0, invisibleFocus.slice(0, 3).join(' || '));
}

const pub = await browser.newPage();
await pub.viewport(1366, 900);
for (const path of ['/', '/about', '/services', '/gallery', '/contact', '/book', '/track', '/login', '/register']) {
    await check(pub, 'a11y-public', path);
}

const admin = await browser.newPage();
await admin.viewport(1366, 900);
await admin.goto(`${BASE}/login`);
await admin.type('input[name="email"]', 'qa-admin@acuvista.test');
await admin.type('input[name="password"]', 'QaAdmin-Pass-2026');
await admin.clickAndWait('form[action$="/login"] button[type="submit"]');
await admin.type('input[name="code"]', totp(secret));
await admin.clickAndWait('form[action$="/two-factor-challenge"] button[type="submit"]');
for (const path of ['/admin', '/admin/bookings', '/admin/calendar', '/admin/reports', '/admin/gallery/upload']) {
    await check(admin, 'a11y-admin', path);
}

writeFileSync(out('results-09-accessibility.json'), JSON.stringify({ results: report.results }, null, 2));
const failed = report.results.filter((r) => !r.passed).length;
console.log(`\nScenario 8: ${report.results.length - failed} passed, ${failed} failed`);
process.exitCode = failed ? 1 : 0;
await pub.close();
await admin.close();
browser.close();
