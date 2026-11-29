// Shared settings for the browser regression scenarios. See tests/Browser/README.md.
import { execFileSync } from 'node:child_process';
import { existsSync, mkdirSync, readFileSync, statSync, writeFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

/** Project root (two levels above tests/Browser/lib). */
export const ROOT = resolve(dirname(fileURLToPath(import.meta.url)), '..', '..', '..');

/** Where results, screenshots and generated files go (git-ignored). */
export const OUTPUT = process.env.QA_OUTPUT_DIR ?? join(ROOT, 'tests', 'Browser', 'output');

/** The isolated QA instance started by run.mjs. */
export const BASE = process.env.QA_BASE_URL ?? 'http://127.0.0.1:8001';

/** The only database the scenarios may touch. */
export const TEST_DATABASE = 'eye_care_testing';

/** Emails are written here by the log mailer (MAIL_LOG_CHANNEL=mail). */
export const MAIL_LOG = join(ROOT, 'storage', 'logs', 'mail.log');

/** Test-only accounts created by setup.php in the test database. */
export const ACCOUNTS = {
    admin: { email: 'qa-admin@acuvista.test', password: 'QaAdmin-Pass-2026' },
    client: { email: 'qa-client@acuvista.test', password: 'QaClient-Pass-2026' },
};

mkdirSync(join(OUTPUT, 'shots'), { recursive: true });

/** Absolute path inside the output directory. */
export const out = (name = '') => join(OUTPUT, name).replace(/\\/g, '/') + (name.endsWith('/') ? '/' : '');

export const readJson = (name) => JSON.parse(readFileSync(join(OUTPUT, name), 'utf8'));
export const writeJson = (name, data) => writeFileSync(join(OUTPUT, name), JSON.stringify(data, null, 2));

/** The QA administrator's TOTP secret, written by setup.php. */
export const adminSecret = () => readFileSync(join(OUTPUT, 'admin-totp-secret.txt'), 'utf8').trim();

/** Byte offset of the mail log now, and a reader for everything written after it. */
export function mailReader() {
    const offset = existsSync(MAIL_LOG) ? statSync(MAIL_LOG).size : 0;
    return () => (existsSync(MAIL_LOG) ? readFileSync(MAIL_LOG).subarray(offset).toString('utf8') : '');
}

/** Run PHP (tinker) against the TEST database only. */
export function testDb(php) {
    return execFileSync('php', ['artisan', 'tinker', '--execute', php], { cwd: ROOT, env: { ...process.env, DB_DATABASE: TEST_DATABASE } }).toString().trim();
}

/** Clear the test instance's cache (rate limits) between scenarios. */
export function clearTestCache() {
    execFileSync('php', ['artisan', 'cache:clear'], { cwd: ROOT, env: { ...process.env, DB_DATABASE: TEST_DATABASE }, stdio: 'ignore' });
}

/** Finish a scenario: save results and set the exit code. */
export function finish(name, report, extra = {}) {
    writeJson(`results-${name}.json`, { results: report.results, ...extra });
    const failed = report.results.filter((r) => !r.passed).length;
    console.log(`\n${name}: ${report.results.length - failed} passed, ${failed} failed`);
    process.exitCode = failed ? 1 : 0;
}
