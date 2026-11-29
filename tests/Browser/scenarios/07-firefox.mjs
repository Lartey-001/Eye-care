// Scenario 6: Firefox (WebDriver BiDi, no dependencies) — public pages at phone and laptop widths,
// mobile menu, guided booking form, gallery lightbox, JavaScript errors.
import { writeFileSync } from 'node:fs';
import { setTimeout as sleep } from 'node:timers/promises';
import { Report } from '../lib/cdp.mjs';
import { ACCOUNTS, BASE, adminSecret, clearTestCache, mailReader, out, readJson, testDb, writeJson } from '../lib/env.mjs';

const SHOTS = out('shots/');
const report = new Report();

const ws = new WebSocket('ws://127.0.0.1:9222/session');
await new Promise((resolve, reject) => { ws.onopen = resolve; ws.onerror = reject; });
let nextId = 1;
const pending = new Map();
const logs = [];
ws.onmessage = (event) => {
    const message = JSON.parse(event.data);
    if (message.id && pending.has(message.id)) {
        const { resolve, reject } = pending.get(message.id);
        pending.delete(message.id);
        message.type === 'error' ? reject(new Error(`${message.error}: ${message.message}`)) : resolve(message.result);
    } else if (message.method === 'log.entryAdded' && ['error', 'warn'].includes(message.params.level) && !/Failed to send logs|_boost\//.test(message.params.text)) {
        // (Laravel Boost's development-only logger is ignored above.)
        logs.push({ level: message.params.level, text: message.params.text, url: currentUrl });
    }
};
const send = (method, params = {}) => {
    const id = nextId++;
    ws.send(JSON.stringify({ id, method, params }));
    return new Promise((resolve, reject) => pending.set(id, { resolve, reject }));
};

const session = await send('session.new', { capabilities: {} });
console.log('Firefox', session.capabilities.browserVersion);
await send('session.subscribe', { events: ['log.entryAdded'] });
const { contexts } = await send('browsingContext.getTree', {});
const context = contexts[0].context;
let currentUrl = '';

const viewport = (width, height = 900) => send('browsingContext.setViewport', { context, viewport: { width, height } });
const goto = async (url) => {
    currentUrl = url;
    await send('browsingContext.navigate', { context, url, wait: 'complete' });
    await sleep(400);
};
const js = async (expression) => {
    const result = await send('script.evaluate', { expression, target: { context }, awaitPromise: true, resultOwnership: 'none' });
    if (result.type === 'exception') {
        throw new Error(`eval failed: ${result.exceptionDetails.text}`);
    }
    return result.result.value;
};
const click = (selector) => js(`(() => { const el = document.querySelector(${JSON.stringify(selector)}); el.scrollIntoView({block: 'center', behavior: 'instant'}); el.click(); return true; })()`).then(() => sleep(250));
const overflow = () => js('document.documentElement.scrollWidth > window.innerWidth + 1');

// ---- Public pages at phone and laptop widths
const pages = ['/', '/about', '/services', '/who-we-serve', '/how-it-works', '/gallery', '/contact', '/privacy-policy', '/terms-of-use', '/track', '/book', '/login', '/register'];
for (const width of [375, 1366]) {
    await viewport(width);
    for (const path of pages) {
        const mark = logs.length;
        await goto(BASE + path);
        report.check(`firefox-${width}`, `${path} loads with the brand title`, (await js('document.title')).includes('Insight Eye Services'));
        report.check(`firefox-${width}`, `${path} no horizontal scroll`, !(await overflow()), await js('document.documentElement.scrollWidth'));
        report.check(`firefox-${width}`, `${path} no console errors`, logs.length === mark, JSON.stringify(logs.slice(mark)));
        report.check(`firefox-${width}`, `${path} styles and fonts applied`, (await js("getComputedStyle(document.body).fontFamily")).includes('Inter'));
    }
}
await viewport(375, 812);
await goto(`${BASE}/`);
const shot = await send('browsingContext.captureScreenshot', { context });
writeFileSync(`${SHOTS}firefox-home-375.png`, Buffer.from(shot.data, 'base64'));

// ---- Mobile menu
await click('[data-nav-toggle]');
report.check('firefox-js', 'mobile menu opens', await js("document.querySelector('[data-nav-panel]').hasAttribute('data-open')"));
await click('[data-nav-toggle]');
report.check('firefox-js', 'mobile menu closes', !(await js("document.querySelector('[data-nav-panel]').hasAttribute('data-open')")));

// ---- Guided booking form
await goto(`${BASE}/book`);
const step = () => js("[...document.querySelectorAll('[data-step]')].findIndex(s => !s.hidden)");
report.check('firefox-js', 'booking form starts on step 1', (await step()) === 0);
await click('label:has(input[name="request_type"][value="company"])');
await click('[data-step-next]');
report.check('firefox-js', 'continues to step 2', (await step()) === 1);
await click('label:has(input[name="service_id"])');
await click('[data-step-next]');
await js(`(() => { const d = document.querySelector('input[name="preferred_date"]'); d.value = '${new Date(Date.now() + 21 * 864e5).toISOString().slice(0, 10)}'; d.dispatchEvent(new Event('change', {bubbles: true})); document.querySelector('input[name="location"]').value = 'Airport City, Accra'; document.querySelector('input[name="estimated_participants"]').value = '40'; return true; })()`);
await click('[data-step-next]');
report.check('firefox-js', 'continues to step 4 and shows organisation fields for a company', (await step()) === 3 && (await js("!document.querySelector('[data-group-only]').hidden")));
await js(`(() => { for (const [n, v] of [['organisation_name', 'Acme Ltd'], ['contact_name', 'Yaw Firefox'], ['contact_email', 'yaw.ff@example.com'], ['contact_phone', '+233 24 222 3333']]) { document.querySelector('[name=' + n + ']').value = v; } return true; })()`);
await click('[data-step-next]');
report.check('firefox-js', 'reaches the review step', (await step()) === 4);
const review = await js("document.querySelectorAll('[data-step]')[4].innerText");
report.check('firefox-js', 'review summary filled in', ['Company', 'Acme Ltd', 'Yaw Firefox', 'Airport City, Accra'].every((v) => review.includes(v)), review.slice(0, 300));
await click('[data-step-back]');
report.check('firefox-js', 'Back returns to step 4', (await step()) === 3);

// ---- Gallery lightbox
await viewport(1366);
await goto(`${BASE}/gallery`);
const items = await js("document.querySelectorAll('[data-lightbox-item]').length");
if (items > 0) {
    await click('[data-lightbox-item]');
    report.check('firefox-js', 'lightbox opens', await js("!!document.querySelector('dialog[open]')"));
    await js("document.querySelector('dialog[open] [data-close]').click(); true");
    await sleep(200);
    report.check('firefox-js', 'lightbox closes', !(await js("!!document.querySelector('dialog[open]')")));
} else {
    report.check('firefox-js', 'lightbox (no published photographs in the test data)', true, 'not tested');
}

writeFileSync(out('results-07-firefox.json'), JSON.stringify({ browser: `Firefox ${session.capabilities.browserVersion}`, results: report.results, logs }, null, 2));
const failed = report.results.filter((r) => !r.passed).length;
console.log(`\nScenario 6 (Firefox ${session.capabilities.browserVersion}): ${report.results.length - failed} passed, ${failed} failed`);
process.exitCode = failed ? 1 : 0;
await send('session.end', {});
ws.close();
