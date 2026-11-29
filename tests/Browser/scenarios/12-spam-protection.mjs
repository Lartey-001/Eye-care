// Scenario 12 (Phase 6.3): the deferred Cloudflare Turnstile check still protects the booking form.
// - The script is not part of the initial load, loads on first interaction and renders the widget.
// - With Cloudflare unreachable (blocked), a fully completed form is REFUSED by the server and nothing is stored.
// - A request posted straight to the server without a token is refused.
// Note: Cloudflare's test keys accept any token, so a forged token cannot be tested locally; PHPUnit covers a
// failed verification (BookingSubmissionTest, fakeTurnstile(false)).
import { Browser, Report } from '../lib/cdp.mjs';
import { BASE, testDb, writeJson } from '../lib/env.mjs';

const report = new Report();
const browser = await Browser.connect();
const bookingCount = () => Number(testDb('echo App\\Models\\Booking::count();'));

async function fillForm(page, email) {
    await page.click('label:has(input[name="request_type"][value="individual"])');
    await page.click('[data-step-next]');
    await page.click('label:has(input[name="service_id"])');
    await page.click('[data-step-next]');
    await page.setValue('input[name="preferred_date"]', new Date(Date.now() + 21 * 864e5).toISOString().slice(0, 10));
    await page.type('input[name="location"]', 'Spam check venue');
    await page.type('input[name="estimated_participants"]', '1');
    await page.click('[data-step-next]');
    await page.type('input[name="contact_name"]', 'Spam Check');
    await page.type('input[name="contact_email"]', email);
    await page.type('input[name="contact_phone"]', '+233 20 000 0000');
    await page.click('[data-step-next]');
    await page.click('label[for="privacy_accepted"]');
}

// ---- 1. Normal visitor: deferred loading, widget rendered, token issued
const visitor = await browser.newPage();
await visitor.viewport(390, 844, true);
await visitor.goto(`${BASE}/book`);
report.check('turnstile', 'Cloudflare script is not loaded with the page', !(await visitor.eval("!!document.querySelector('script[src*=\"challenges.cloudflare.com\"]')")));
report.check('turnstile', 'widget placeholder present', await visitor.exists('.cf-turnstile[data-module~="turnstile"]'));
await fillForm(visitor, 'spam.check.ok@example.com');
report.check('turnstile', 'script loaded after the visitor interacted', await visitor.waitFor("!!document.querySelector('script[src*=\"challenges.cloudflare.com\"]')", 10000));
report.check('turnstile', 'widget rendered and a token issued before sending', await visitor.waitFor("(document.querySelector('[name=\"cf-turnstile-response\"]')?.value ?? '').length > 0", 20000));
const before = bookingCount();
await visitor.clickAndWait('[data-submit]');
report.check('turnstile', 'verified request is accepted', visitor.url.endsWith('/book/received') && bookingCount() === before + 1, visitor.url);

// ---- 2. Cloudflare unreachable: the request must be refused, nothing stored
const blocked = await browser.newPage();
await blocked.viewport(390, 844, true);
await blocked.send('Network.setBlockedURLs', { urls: ['*challenges.cloudflare.com*'] });
await blocked.goto(`${BASE}/book`);
await fillForm(blocked, 'spam.check.blocked@example.com');
await blocked.eval('new Promise((r) => setTimeout(r, 4000))'); // past the 3-second fallback
report.check('turnstile', 'no token exists when Cloudflare is unreachable', (await blocked.eval("document.querySelector('[name=\"cf-turnstile-response\"]')?.value ?? ''")) === '');
const beforeBlocked = bookingCount();
await blocked.clickAndWait('[data-submit]');
const text = await blocked.text();
report.check('turnstile', 'submission without verification is refused by the server', !blocked.url.endsWith('/book/received') && /could not confirm|spam|verif|person/i.test(text), `${blocked.url} ${text.slice(0, 200)}`);
report.check('turnstile', 'nothing was stored', bookingCount() === beforeBlocked);

// ---- 3. Direct POST without a token (bypassing the page entirely)
const token = await blocked.eval("document.querySelector('meta[name=csrf-token]').content");
const status = await blocked.eval(`fetch('${BASE}/book', {method: 'POST', redirect: 'manual', headers: {'Content-Type': 'application/x-www-form-urlencoded', 'Accept': 'text/html'}, body: new URLSearchParams({_token: '${token}', request_type: 'individual', service_id: '1', preferred_date: '${new Date(Date.now() + 21 * 864e5).toISOString().slice(0, 10)}', location: 'Direct post', estimated_participants: '1', contact_name: 'Direct Post', contact_email: 'direct.post@example.com', contact_phone: '+233 20 000 0000', privacy_accepted: '1'}).toString()}).then(r => r.type === 'opaqueredirect' ? 'redirect' : r.status)`);
report.check('turnstile', 'a direct POST without a token is refused (redirected back with an error), nothing stored', status !== 200 && bookingCount() === beforeBlocked, String(status));

writeJson('results-12-spam-protection.json', { results: report.results });
const failed = report.results.filter((r) => !r.passed).length;
console.log(`\n12-spam-protection: ${report.results.length - failed} passed, ${failed} failed`);
process.exitCode = failed ? 1 : 0;
await visitor.close();
await blocked.close();
browser.close();
