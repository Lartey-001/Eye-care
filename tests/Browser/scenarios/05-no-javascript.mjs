// Scenario 4: progressive enhancement — key pages work with JavaScript disabled (§6.1: "pages remain usable if a script fails").
import { writeFileSync } from 'node:fs';
import { Browser, Report } from '../lib/cdp.mjs';
import { ACCOUNTS, BASE, adminSecret, clearTestCache, mailReader, out, readJson, testDb, writeJson } from '../lib/env.mjs';

const report = new Report();
const browser = await Browser.connect();
const page = await browser.newPage();
await page.send('Emulation.setScriptExecutionDisabled', { value: true });
await page.viewport(390, 844, true);

await page.goto(`${BASE}/`);
const navLinks = await page.eval("[...document.querySelectorAll('[data-nav-panel] a')].filter(a => a.getBoundingClientRect().height > 0).length");
report.check('no-js', 'phone navigation links are reachable without JavaScript', navLinks > 0, navLinks);

await page.goto(`${BASE}/book`);
const hiddenSteps = await page.eval("[...document.querySelectorAll('[data-step]')].filter(s => s.hidden).length");
report.check('no-js', 'booking form shows every step without JavaScript', hiddenSteps === 0, hiddenSteps);
report.check('no-js', 'send button is available without JavaScript', await page.eval("(() => { const b = document.querySelector('[data-submit]'); return !!b && !b.hidden && b.getBoundingClientRect().height > 0; })()"));
report.check('no-js', 'review step asks the user to check details above', (await page.text()).includes('Please check your details above'));

await page.goto(`${BASE}/gallery`);
const href = await page.eval("document.querySelector('[data-lightbox-item]')?.href ?? ''");
report.check('no-js', 'gallery photos are plain links to the full image', /\/storage\/gallery\/.+\.webp$/.test(href), href);

await page.goto(`${BASE}/track`);
report.check('no-js', 'tracking form is usable without JavaScript', await page.exists('form[action$="/track"] input[name="reference"]'));

writeFileSync(out('results-05-no-javascript.json'), JSON.stringify({ results: report.results }, null, 2));
const failed = report.results.filter((r) => !r.passed).length;
console.log(`\nScenario 4: ${report.results.length - failed} passed, ${failed} failed`);
process.exitCode = failed ? 1 : 0;
await page.close();
browser.close();
