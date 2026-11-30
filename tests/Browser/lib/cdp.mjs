// Minimal Chrome DevTools Protocol driver for headless Edge or Chrome (no dependencies; Node 22+ global WebSocket).
// Used by the browser regression scenarios in tests/Browser (see README.md).
import { createHmac } from 'node:crypto';
import { setTimeout as sleep } from 'node:timers/promises';

export { sleep };

export class Browser {
    static async connect(port = 9333) {
        const version = await (await fetch(`http://127.0.0.1:${port}/json/version`)).json();
        const browser = new Browser();
        browser.ws = new WebSocket(version.webSocketDebuggerUrl);
        browser.nextId = 1;
        browser.pending = new Map();
        browser.listeners = [];
        await new Promise((resolve, reject) => {
            browser.ws.onopen = resolve;
            browser.ws.onerror = reject;
        });
        // If the browser goes away, fail every waiting command instead of leaving the scenario hanging.
        browser.ws.onclose = () => {
            browser.pending.forEach(({ reject }) => reject(new Error('Browser connection closed')));
            browser.pending.clear();
        };
        browser.ws.onmessage = (event) => {
            const message = JSON.parse(event.data);
            if (message.id && browser.pending.has(message.id)) {
                const { resolve, reject } = browser.pending.get(message.id);
                browser.pending.delete(message.id);
                message.error ? reject(new Error(`${message.error.message} ${message.error.data ?? ''}`)) : resolve(message.result);
            } else if (message.method) {
                browser.listeners.forEach((listener) => listener(message));
            }
        };
        return browser;
    }

    /**
     * Send a DevTools command. A command the browser never answers fails after `timeout` ms instead of hanging the
     * scenario: headless Edge occasionally stops responding in a long-lived tab (scenario 06, Phase 6.3 and rebrand runs).
     */
    send(method, params = {}, sessionId = undefined, timeout = 60000) {
        const id = this.nextId++;
        this.ws.send(JSON.stringify({ id, method, params, sessionId }));
        return new Promise((resolve, reject) => {
            const timer = setTimeout(() => {
                this.pending.delete(id);
                reject(new Error(`DevTools command ${method} got no answer within ${timeout / 1000} s`));
            }, timeout);
            this.pending.set(id, {
                resolve: (value) => { clearTimeout(timer); resolve(value); },
                reject: (error) => { clearTimeout(timer); reject(error); },
            });
        });
    }

    /**
     * Open a tab. By default it gets a fresh browser context (no cookies or storage shared with earlier runs);
     * pass { context: otherPage.browserContextId } to open a new tab that shares an existing page's sign-in.
     */
    async newPage({ context = null } = {}) {
        const browserContextId = context ?? (await this.send('Target.createBrowserContext', { disposeOnDetach: true })).browserContextId;
        const { targetId } = await this.send('Target.createTarget', { url: 'about:blank', browserContextId });
        const { sessionId } = await this.send('Target.attachToTarget', { targetId, flatten: true });
        const page = new Page(this, sessionId, targetId);
        page.browserContextId = browserContextId;
        await page.init();
        return page;
    }

    close() {
        this.ws.close();
    }
}

export class Page {
    constructor(browser, sessionId, targetId) {
        this.browser = browser;
        this.sessionId = sessionId;
        this.targetId = targetId;
        this.problems = [];
        this.loadWaiters = [];
        this.dialogs = [];
    }

    send(method, params = {}) {
        return this.browser.send(method, params, this.sessionId);
    }

    async init() {
        const record = this.problems.push.bind(this.problems);
        // Laravel Boost (development-only, never installed in production) posts browser logs to /_boost/…;
        // its requests and "Failed to send logs" messages are not application errors.
        this.problems.push = (problem) => (/_boost\/|Failed to send logs/.test(`${problem.text}`) ? this.problems.length : record(problem));

        this.browser.listeners.push((message) => {
            if (message.sessionId !== this.sessionId) {
                return;
            }
            const p = message.params;
            switch (message.method) {
                case 'Page.loadEventFired':
                    this.loadWaiters.splice(0).forEach((resolve) => resolve());
                    break;
                case 'Runtime.exceptionThrown':
                    this.problems.push({ type: 'js-exception', url: this.url, text: p.exceptionDetails?.exception?.description ?? p.exceptionDetails?.text });
                    break;
                case 'Runtime.consoleAPICalled':
                    if (['error', 'warning'].includes(p.type)) {
                        this.problems.push({ type: `console-${p.type}`, url: this.url, text: p.args.map((a) => a.value ?? a.description).join(' ') });
                    }
                    break;
                case 'Log.entryAdded':
                    if (p.entry.level === 'error') {
                        this.problems.push({ type: 'browser-log', url: this.url, text: `${p.entry.text} ${p.entry.url ?? ''}` });
                    }
                    break;
                case 'Network.responseReceived':
                    if (p.response.status >= 400 && !p.response.url.includes('challenges.cloudflare.com')) {
                        this.problems.push({ type: `http-${p.response.status}`, url: this.url, text: p.response.url });
                    }
                    break;
                case 'Page.javascriptDialogOpening':
                    this.dialogs.push(p.message);
                    this.send('Page.handleJavaScriptDialog', { accept: true });
                    break;
            }
        });
        await Promise.all(['Page.enable', 'Runtime.enable', 'Log.enable', 'Network.enable', 'DOM.enable'].map((m) => this.send(m)));
        // Behave as a focused window, so :focus styles apply in headless runs (keyboard checks).
        await this.send('Emulation.setFocusEmulationEnabled', { enabled: true });
    }

    async viewport(width, height = 900, mobile = false) {
        await this.send('Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: 1, mobile });
    }

    waitForLoad(timeout = 30000) {
        return Promise.race([
            new Promise((resolve) => this.loadWaiters.push(resolve)),
            sleep(timeout).then(() => {
                throw new Error('Timed out waiting for page load');
            }),
        ]);
    }

    async goto(url) {
        this.url = url;
        const loaded = this.waitForLoad();
        await this.send('Page.navigate', { url });
        await loaded;
        await this.settle();
    }

    /** Wait for module scripts to run after load. */
    async settle(ms = 400) {
        await sleep(ms);
        this.url = await this.eval('location.href');
    }

    async eval(expression) {
        const result = await this.send('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true, userGesture: true });
        if (result.exceptionDetails) {
            throw new Error(`eval failed: ${result.exceptionDetails.exception?.description ?? result.exceptionDetails.text}\n  in: ${expression}`);
        }
        return result.result.value;
    }

    async exists(selector) {
        return this.eval(`!!document.querySelector(${JSON.stringify(selector)})`);
    }

    async visible(selector) {
        return this.eval(`(() => { const el = document.querySelector(${JSON.stringify(selector)}); if (!el) return false; if (typeof el.checkVisibility === 'function' && !el.checkVisibility({contentVisibilityAuto: true, opacityProperty: true, visibilityProperty: true})) return false; const s = getComputedStyle(el); const r = el.getBoundingClientRect(); return s.display !== 'none' && s.visibility !== 'hidden' && !el.closest('[hidden]') && r.width > 0 && r.height > 0; })()`);
    }

    async text(selector = 'body') {
        return this.eval(`document.querySelector(${JSON.stringify(selector)})?.innerText ?? ''`);
    }

    /** Real mouse click at the element's centre (scrolled into view). */
    async click(selector) {
        const box = await this.eval(`(() => { const el = document.querySelector(${JSON.stringify(selector)}); if (!el) return null; el.scrollIntoView({block: 'center', behavior: 'instant'}); const r = el.getBoundingClientRect(); return {x: r.x + r.width / 2, y: r.y + r.height / 2}; })()`);
        if (!box) {
            throw new Error(`click: no element ${selector}`);
        }
        // Wait until any smooth scrolling has finished, so the element stays where we click.
        let previous = null;
        for (let attempt = 0; attempt < 20; attempt++) {
            await sleep(100);
            const now = await this.eval(`(() => { const el = document.querySelector(${JSON.stringify(selector)}); el.scrollIntoView({block: 'center', behavior: 'instant'}); const r = el.getBoundingClientRect(); return {x: r.x + r.width / 2, y: r.y + r.height / 2}; })()`);
            if (previous && Math.abs(now.x - previous.x) < 1 && Math.abs(now.y - previous.y) < 1) {
                box.x = now.x;
                box.y = now.y;
                break;
            }
            previous = now;
        }
        for (const type of ['mousePressed', 'mouseReleased']) {
            await this.send('Input.dispatchMouseEvent', { type, x: box.x, y: box.y, button: 'left', clickCount: 1 });
        }
        await sleep(150);
    }

    async clickAndWait(selector) {
        const loaded = this.waitForLoad();
        await this.click(selector);
        await loaded;
        await this.settle();
    }

    /** Focus and type text with real key input. */
    async type(selector, value, { clear = true } = {}) {
        await this.eval(`(() => { const el = document.querySelector(${JSON.stringify(selector)}); el.scrollIntoView({block: 'center', behavior: 'instant'}); el.focus(); ${clear ? "if ('value' in el) { el.value = ''; }" : ''} })()`);
        await this.send('Input.insertText', { text: String(value) });
        await this.eval(`document.querySelector(${JSON.stringify(selector)}).dispatchEvent(new Event('change', {bubbles: true}))`);
    }

    /** Set a value directly (date inputs, selects) and fire input/change. */
    async setValue(selector, value) {
        await this.eval(`(() => { const el = document.querySelector(${JSON.stringify(selector)}); el.value = ${JSON.stringify(String(value))}; el.dispatchEvent(new Event('input', {bubbles: true})); el.dispatchEvent(new Event('change', {bubbles: true})); })()`);
    }

    async press(key) {
        const codes = { Escape: 27, Enter: 13, Tab: 9, ArrowLeft: 37, ArrowRight: 39 };
        for (const type of ['keyDown', 'keyUp']) {
            await this.send('Input.dispatchKeyEvent', { type, key, code: key, windowsVirtualKeyCode: codes[key] ?? 0 });
        }
        await sleep(150);
    }

    async setFiles(selector, files) {
        const { root } = await this.send('DOM.getDocument', { depth: 0 });
        const { nodeId } = await this.send('DOM.querySelector', { nodeId: root.nodeId, selector });
        await this.send('DOM.setFileInputFiles', { nodeId, files });
        await this.eval(`document.querySelector(${JSON.stringify(selector)}).dispatchEvent(new Event('change', {bubbles: true}))`);
    }

    async waitFor(expression, timeout = 15000) {
        const started = Date.now();
        while (Date.now() - started < timeout) {
            if (await this.eval(expression).catch(() => false)) {
                return true;
            }
            await sleep(250);
        }
        return false;
    }

    async screenshot(path, fullPage = false) {
        const { writeFile } = await import('node:fs/promises');
        let clip;
        if (fullPage) {
            // Width = the viewport: sideways overflow is checked separately and must not stretch screenshots.
            const size = await this.eval('({w: window.innerWidth, h: document.documentElement.scrollHeight})');
            clip = { x: 0, y: 0, width: size.w, height: Math.min(size.h, 8000), scale: 1 };
        }
        const { data } = await this.send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: fullPage, ...(clip ? { clip } : {}) });
        await writeFile(path, Buffer.from(data, 'base64'));
    }

    /** True when the page is wider than the viewport (horizontal scrolling). */
    async overflowsHorizontally() {
        return this.eval('document.documentElement.scrollWidth > window.innerWidth + 1');
    }

    async close() {
        await this.browser.send('Target.closeTarget', { targetId: this.targetId });
    }
}

/** RFC 6238 TOTP (SHA-1, 30 s, 6 digits) from a base32 secret. */
export function totp(secret, offsetSteps = 0) {
    const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    let bits = '';
    for (const char of secret.replace(/=+$/, '').toUpperCase()) {
        bits += alphabet.indexOf(char).toString(2).padStart(5, '0');
    }
    const key = Buffer.from(bits.match(/.{8}/g).map((b) => parseInt(b, 2)));
    const counter = Buffer.alloc(8);
    counter.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 1000 / 30) + offsetSteps));
    const hmac = createHmac('sha1', key).update(counter).digest();
    const offset = hmac[hmac.length - 1] & 0xf;
    const code = (hmac.readUInt32BE(offset) & 0x7fffffff) % 1_000_000;
    return String(code).padStart(6, '0');
}

/** Collects pass/fail results. */
export class Report {
    constructor() {
        this.results = [];
    }

    check(area, name, passed, detail = '') {
        this.results.push({ area, name, passed: Boolean(passed), detail: String(detail ?? '') });
        console.log(`${passed ? 'PASS' : 'FAIL'}  [${area}] ${name}${detail && !passed ? ` — ${detail}` : ''}`);
        return Boolean(passed);
    }
}
