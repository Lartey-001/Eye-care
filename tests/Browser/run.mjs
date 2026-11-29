// Runs the browser regression scenarios end to end. See tests/Browser/README.md.
//
//   node tests/Browser/run.mjs                 all scenarios
//   node tests/Browser/run.mjs 01 04 08        selected scenarios (setup + 01 always run first when 02–04 need its data)
//   node tests/Browser/run.mjs --no-firefox    skip the Firefox scenario
//   node tests/Browser/run.mjs --keep-running  leave the QA server and browsers running afterwards
import { spawn, execFileSync, spawnSync } from 'node:child_process';
import { existsSync, openSync, readdirSync, readFileSync, rmSync } from 'node:fs';
import { join } from 'node:path';
import { setTimeout as sleep } from 'node:timers/promises';
import { BASE, OUTPUT, ROOT, TEST_DATABASE, clearTestCache } from './lib/env.mjs';

const args = process.argv.slice(2);
const flags = new Set(args.filter((a) => a.startsWith('--')));
const wanted = args.filter((a) => !a.startsWith('--'));
const scenarioDir = join(ROOT, 'tests', 'Browser', 'scenarios');
let scenarios = readdirSync(scenarioDir).filter((f) => f.endsWith('.mjs')).sort();
if (wanted.length) {
    // Scenarios 02–04 use the guest request created by 01.
    const needsFirst = wanted.some((w) => ['02', '03', '04'].includes(w)) && !wanted.includes('01');
    scenarios = scenarios.filter((f) => wanted.includes(f.slice(0, 2)) || (needsFirst && f.startsWith('01')));
}
if (flags.has('--no-firefox')) {
    scenarios = scenarios.filter((f) => !f.includes('firefox'));
}

const port = new URL(BASE).port || '80';
const edgePath = process.env.EDGE_PATH ?? process.env.CHROME_PATH ?? [
    'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
    'C:/Program Files/Microsoft/Edge/Application/msedge.exe',
    'C:/Program Files/Google/Chrome/Application/chrome.exe',
    '/usr/bin/microsoft-edge', '/usr/bin/google-chrome', '/usr/bin/chromium',
    '/Applications/Microsoft Edge.app/Contents/MacOS/Microsoft Edge', '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
].find(existsSync);
const firefoxPath = process.env.FIREFOX_PATH ?? ['C:/Program Files/Mozilla Firefox/firefox.exe', '/usr/bin/firefox', '/Applications/Firefox.app/Contents/MacOS/firefox'].find(existsSync);

// ---- Requirements
const fail = (message) => {
    console.error(`\n${message}`);
    process.exit(2);
};
if (Number(process.versions.node.split('.')[0]) < 22) fail('Node.js 22 or newer is required (built-in WebSocket).');
if (!edgePath) fail('Microsoft Edge or Google Chrome not found. Set EDGE_PATH (or CHROME_PATH).');
if (!existsSync(join(ROOT, 'public', 'build', 'manifest.json'))) fail('Built assets missing: run `npm run build` first.');
if (existsSync(join(ROOT, 'public', 'hot'))) {
    // Laravel then loads assets from the Vite dev server. That is fine while it runs; a stale file (Vite stopped
    // abruptly) would leave every page unstyled, so stop with an explanation instead of testing broken pages.
    const devServer = readFileSync(join(ROOT, 'public', 'hot'), 'utf8').trim();
    const viteRunning = await fetch(`${devServer}/@vite/client`).then((r) => r.ok, () => false);
    if (!viteRunning) {
        fail(`public/hot points to ${devServer}, but no Vite dev server is running there (stale file). Delete public/hot (Vite recreates it on its next start), or start \`npm run dev\`.`);
    }
    console.log(`Using the running Vite dev server (${devServer}) for assets.`);
}
if (!firefoxPath && scenarios.some((f) => f.includes('firefox'))) {
    console.warn('Firefox not found (set FIREFOX_PATH): the Firefox scenario is skipped.');
    scenarios = scenarios.filter((f) => !f.includes('firefox'));
}

// ---- Prepare the test database (refuses any other database)
console.log(`Preparing the ${TEST_DATABASE} database…`);
execFileSync('php', [join(ROOT, 'tests', 'Browser', 'setup.php'), OUTPUT], { cwd: ROOT, stdio: 'inherit' });

// ---- Start the isolated QA instance and the browsers
const children = [];
const start = (command, commandArgs, options) => {
    // With --keep-running the processes are detached, so they survive this script exiting.
    const keep = flags.has('--keep-running');
    const child = spawn(command, commandArgs, { stdio: 'ignore', detached: keep, ...options });
    if (keep) {
        child.unref();
    }
    children.push(child);
    return child;
};
const stopAll = () => {
    for (const child of children) {
        if (process.platform === 'win32') {
            spawnSync('taskkill', ['/PID', String(child.pid), '/T', '/F'], { stdio: 'ignore' });
        } else {
            child.kill('SIGTERM');
        }
    }
};
process.on('SIGINT', () => {
    stopAll();
    process.exit(130);
});

const serverLog = openSync(join(OUTPUT, 'server.log'), 'w');
start('php', ['-S', `127.0.0.1:${port}`, join(ROOT, 'vendor', 'laravel', 'framework', 'src', 'Illuminate', 'Foundation', 'resources', 'server.php')], {
    cwd: join(ROOT, 'public'),
    stdio: ['ignore', serverLog, serverLog],
    env: { ...process.env, DB_DATABASE: TEST_DATABASE, APP_URL: BASE, QUEUE_CONNECTION: 'sync', MAIL_MAILER: 'log', MAIL_LOG_CHANNEL: 'mail' },
});
start(edgePath, ['--headless=new', '--disable-gpu', '--remote-debugging-port=9333', `--user-data-dir=${join(OUTPUT, 'edge-profile')}`, '--no-first-run', '--no-default-browser-check', 'about:blank']);
if (firefoxPath && scenarios.some((f) => f.includes('firefox'))) {
    start(firefoxPath, ['--headless', '--remote-debugging-port=9222', '--profile', join(OUTPUT, 'firefox-profile'), '--no-remote', 'about:blank']);
}

const waitFor = async (url, label) => {
    for (let i = 0; i < 60; i++) {
        try {
            await fetch(url);
            return;
        } catch {
            await sleep(500);
        }
    }
    stopAll();
    fail(`${label} did not start (${url}).`);
};
await waitFor(`${BASE}/up`, 'QA server');
await waitFor('http://127.0.0.1:9333/json/version', 'Edge/Chrome');
if (scenarios.some((f) => f.includes('firefox'))) {
    await import('node:fs').then(({ mkdirSync }) => mkdirSync(join(OUTPUT, 'firefox-profile'), { recursive: true }));
    await sleep(3000);
}

// ---- Run the scenarios
const summary = [];
for (const file of scenarios) {
    clearTestCache(); // booking and tracking rate limits
    console.log(`\n=== ${file}`);
    const resultsFile = join(OUTPUT, `results-${file.replace('.mjs', '')}.json`);
    rmSync(resultsFile, { force: true }); // never report a previous run's results for a scenario that crashed
    const started = Date.now();
    const result = spawnSync(process.execPath, [join(scenarioDir, file)], { cwd: ROOT, stdio: 'inherit' });
    const results = existsSync(resultsFile) ? JSON.parse(readFileSync(resultsFile, 'utf8')).results ?? [] : [];
    summary.push({
        scenario: file,
        passed: results.filter((r) => r.passed).length,
        failed: results.filter((r) => !r.passed).length,
        exit: result.status,
        crashed: result.status !== 0 && results.length === 0,
        seconds: Math.round((Date.now() - started) / 1000),
    });
}

if (flags.has('--keep-running')) {
    console.log(`\nStill running: test app ${BASE} and browsers (PIDs ${children.map((child) => child.pid).join(', ')}). Stop them when finished.`);
} else {
    stopAll();
}

console.log('\n=== Summary');
console.table(summary);
const totalFailed = summary.reduce((n, s) => n + s.failed + (s.exit !== 0 && s.failed === 0 ? 1 : 0), 0);
console.log(totalFailed === 0 ? 'All browser scenarios passed.' : `${totalFailed} failure(s). Details: ${OUTPUT}/results-*.json, screenshots in ${OUTPUT}/shots.`);
process.exit(totalFailed === 0 ? 0 : 1);
