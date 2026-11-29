// Scenario 2b: staff clash warning and "Assign anyway" in the browser (re-scheduling the QA booking).
import { readFileSync, writeFileSync } from 'node:fs';
import { Browser, Report, totp } from '../lib/cdp.mjs';
import { ACCOUNTS, BASE, adminSecret, clearTestCache, mailReader, out, readJson, testDb, writeJson } from '../lib/env.mjs';

const report = new Report();
const state = readJson('state.json');
const secret = adminSecret();
const browser = await Browser.connect();
const page = await browser.newPage();
await page.viewport(1280, 900);

await page.goto(`${BASE}/login`);
await page.type('input[name="email"]', 'qa-admin@acuvista.test');
await page.type('input[name="password"]', 'QaAdmin-Pass-2026');
await page.clickAndWait('form[action$="/login"] button[type="submit"]');
await page.type('input[name="code"]', totp(secret));
await page.clickAndWait('form[action$="/two-factor-challenge"] button[type="submit"]');

await page.goto(state.bookingUrl);
let text = await page.text();
report.check('admin-clash', 'existing clash is flagged on the booking page', /Staff clash|also assigned/i.test(text), text.slice(0, 300));

const dupIds = await page.eval("(() => { const ids = [...document.querySelectorAll('[id]')].map(e => e.id); return [...new Set(ids.filter((id, i) => ids.indexOf(id) !== i))]; })()");
report.check('admin-ui', 'scheduled booking page: unique element ids', dupIds.length === 0, dupIds.join(', '));

// Re-schedule to overlap again, without "Assign anyway": must be stopped.
await page.click('details:has(form[action$="/schedule"]) > summary');
await page.setValue('form[action$="/schedule"] input[name="starts_at"]', '11:00');
await page.clickAndWait('form[action$="/schedule"] button[type="submit"]');
text = await page.text();
report.check('admin-clash', 'saving an overlapping assignment is stopped with a warning', /clash|also assigned|overlap/i.test(text) && !text.includes('Activity scheduled'), text.slice(0, 400));
const offered = await page.exists('input[name="allow_conflicts"]');
report.check('admin-clash', '"Assign anyway" option offered', offered);
if (offered) {
    if (!(await page.visible('input[name="allow_conflicts"]'))) {
        await page.click('details:has(form[action$="/schedule"]) > summary');
    }
    await page.eval(`(() => { const box = document.querySelector('input[name="allow_conflicts"]'); const label = document.querySelector('label[for="' + box.id + '"]'); if (label) { label.click(); } else { box.click(); } })()`);
    report.check('admin-clash', '"Assign anyway" can be ticked', await page.eval(`document.querySelector('input[name="allow_conflicts"]').checked`));
    await page.clickAndWait('form[action$="/schedule"] button[type="submit"]');
    text = await page.text();
    report.check('admin-clash', 'saved after "Assign anyway"', /Activity scheduled|schedule (has been )?updated|updated/i.test(text), text.slice(0, 300));
}

writeFileSync(out('results-03-staff-clash.json'), JSON.stringify({ results: report.results, problems: page.problems }, null, 2));
const failed = report.results.filter((r) => !r.passed).length;
console.log(`\nScenario 2b: ${report.results.length - failed} passed, ${failed} failed`);
process.exitCode = failed ? 1 : 0;
await page.close();
browser.close();
