# Browser regression tests

These are real-browser tests of the main user journeys, written during Phase 6.2 (QA) and extended in Phase 6.3 (visual, responsive and accessibility review).

They complement, not replace, the PHPUnit suite (`php artisan test`).
- PHPUnit proves the server-side rules.
- These scenarios prove that pages, forms and JavaScript work in a browser at phone, tablet and desktop widths.

They use **no extra packages**. The scripts are plain Node.js and drive the browsers through their built-in remote protocols:
- Microsoft Edge or Google Chrome through the Chrome DevTools Protocol;
- Firefox through WebDriver BiDi.

## Requirements

| Requirement | Notes |
|---|---|
| PHP and MySQL as for the application | The **`eye_care_testing`** database must exist and be reachable with the `.env` database credentials (the same database PHPUnit uses) |
| Node.js 22 or newer | Uses the built-in `WebSocket` and `fetch` |
| Microsoft Edge or Google Chrome | Found automatically on Windows, macOS and Linux; otherwise set `EDGE_PATH` (or `CHROME_PATH`) |
| Firefox (optional) | Only for scenario 07; found automatically, or set `FIREFOX_PATH`. Skipped with a warning if missing |
| Built assets | Run `npm run build` first. If `npm run dev` is running, its assets are used. A **stale** `public/hot` file (Vite stopped abruptly) is refused with an explanation |
| Free ports | 8001 (test copy of the app), 9333 (Edge/Chrome), 9222 (Firefox) |
| PHP `gd` extension | Used by `setup.php` to generate test photographs |

## Safety

- The scripts use **only the `eye_care_testing` database**.
  - `setup.php` refuses any other database, and refuses to run in production.
  - The test copy of the app is started with `DB_DATABASE=eye_care_testing` in its own process environment.
  - `.env` is never changed.
- `setup.php` **rebuilds** the test database (`migrate:fresh --seed`). That database is disposable; PHPUnit rebuilds it too.
- **No real email is sent.** The test copy uses the log mailer, so emails go to `storage/logs/mail.log`. All test addresses end in `@example.com` or `@acuvista.test`.
- Test accounts exist only in the test database:
  - QA administrator with two-factor authentication;
  - QA client.

  Their passwords are in `lib/env.mjs`. The administrator's two-factor secret is written to the git-ignored `output/` folder.

## Running

```bash
npm run build                                  # if the build is out of date
node tests/Browser/run.mjs                     # all scenarios, about 25–35 minutes
node tests/Browser/run.mjs 01 08               # selected scenarios
node tests/Browser/run.mjs --no-firefox        # skip the Firefox scenario
node tests/Browser/run.mjs --keep-running      # leave the test app (http://127.0.0.1:8001) and Edge running afterwards (PIDs are printed; stop them with taskkill or kill)
```

`run.mjs` does the following:
1. checks the requirements;
2. runs `setup.php`;
3. starts the test copy of the app (`php -S` on port 8001, synchronous queue, log mailer) and headless browsers;
4. clears the test cache before each scenario, because the booking and tracking rate limits would otherwise stop repeated runs;
5. runs the scenarios in order (deleting each scenario's old results file first, so a crashed scenario is reported as **crashed**, not with stale results), prints a summary with each scenario's duration and stops everything.

The test app's own log is written to `output/server.log`.

The exit code is 0 only if every check passed.

**Output** (`tests/Browser/output/`, git-ignored):
- `results-*.json`: every check, with details for failures;
- `shots/`: screenshots; `shots/visual/index.html` is the contact sheet from scenario 13;
- `baseline-6-3/` and `final-6-3/`: preserved Phase 6.3 results (do not overwrite);
- generated photos and browser profiles.

## Scenarios

| File | What it checks |
|---|---|
| `01-public-and-guest.mjs` | 14 public pages at 1280, 768 and 360 px (title, no sideways scroll, no JS/HTTP errors, unique ids), phone menu, guided booking form (steps, validation, group fields, Back, review summary), guest request, confirmation email in the mail log, tracking, "new link" cool-down, wrong email, confirmation link, made-up link |
| `02-admin.mjs` | Admin sign-in with two-factor (wrong code refused), phone sidebar, guest filter, booking page, confirm, schedule, calendar, reports + CSV, every admin page, gallery upload (previews, consent) → processing → select-all bulk publish → public lightbox, no EXIF/GPS in published images |
| `03-staff-clash.mjs` | Staff clash warning, overlapping assignment stopped, "Assign anyway" |
| `04-client.mjs` | Registration (weak password refused), booking as a client, email confirmation, admin proposal, accept in the portal, notifications, profile, cancellation, permission spot checks, sign-out, review of the emails sent |
| `05-no-javascript.mjs` | The site with JavaScript disabled: navigation, booking form, gallery, tracking |
| `06-viewports.mjs` | 42 public, client and admin pages at 320, 360, 375, 390, 414, 430, 768, 1024, 1366 and 1920 px: sideways scroll (with the element responsible), errors; records small tap targets |
| `07-firefox.mjs` | Firefox: 13 public pages at 375 and 1366 px, phone menu, booking form steps and review, lightbox |
| `08-statuses-and-accounts.mjs` | Declined, Cancelled, Postponed, Completed (+ outcome validation), Did Not Proceed; invalid transition; requester's view; status emails; calendar; audit log; sign-out; recovery code; deactivated account; password reset; session expiry |
| `09-accessibility.mjs` | Language, one h1, heading order, alt text, link/button names, field labels, colour contrast (AA), skip link, visible keyboard focus |
| `10-performance.mjs` | Load time, request count, page weight, duplicate requests and image size. Method (Phase 6.3): browser cache disabled, server warmed (`view:cache` plus one unmeasured visit), **median of 3 visits**; public pages throttled to 1.6 Mbit/s with 150 ms latency. Reports bytes transferred (the development server sends no compression) and an estimated gzip size. Also checks that Cloudflare Turnstile is not part of the initial `/book` load and does load once the form is used. Indicators only |
| `11-targets-and-landmarks.mjs` | 13 public, 4 client and 15 admin pages at 390 px: target size (WCAG 2.2 SC 2.5.8, 24 × 24 px or the spacing exception), one `main#main-content`, every `nav` labelled and unique, table headers scoped, alerts announced |
| `12-spam-protection.mjs` | Turnstile on `/book`: deferred load, token issued, verified request accepted; with Cloudflare blocked the request is refused and nothing is stored; a direct POST without a token is refused |
| `13-visual-review.mjs` | Screenshots of 8 public, 4 client and 14 admin pages at 390, 768 and 1366 px for review by eye, plus a contact sheet; checks only for errors and sideways scrolling |

Scenarios 02–04 continue with the guest request created by 01 (`output/state.json`), so `run.mjs` always runs 01 first when they are selected.

## Writing or changing a scenario

- Use `lib/cdp.mjs`, which provides these methods:
  - `Browser.connect()`, `newPage()` (each page gets its own cookies);
  - `goto`, `click` (real mouse click, waits until smooth scrolling stops), `clickAndWait`, `type`, `setValue`, `press`, `setFiles`;
  - `visible`, `text`, `eval`, `waitFor`, `viewport`, `screenshot`, `overflowsHorizontally`;
  - `Report.check(area, name, passed, detail)`.
- Use `lib/env.mjs` for:
  - `BASE`, `out()`, `readJson()`, `writeJson()`;
  - `adminSecret()` with `totp()` to generate the two-factor code;
  - `mailReader()` for emails sent during the scenario;
  - `testDb()`, which runs PHP against the test database only.
- Click what a person clicks: the card around a hidden radio button (`label:has(input…)`), not the radio button itself.
- Development-only Laravel Boost logging requests are ignored automatically.
- Every DevTools command times out after 60 s (`send(method, params, sessionId, timeout)`), so a browser that stops responding fails the scenario with a clear message instead of hanging it.
- Long sweeps should not drive one tab through hundreds of navigations. Open a fresh tab that keeps the sign-in with `browser.newPage({ context: signedInPage.browserContextId })`, as scenario 06 does per width.

## Limitations

- **Not covered:** Safari (no WebKit driver here), Chrome (only Edge, which shares its engine, was run), real touch input (phone sizes are emulated with mouse events), physical devices, screen readers.
- **Timing figures** come from the local development server and are indicators only.
- **Email** is checked as generated (mail log), not as delivered.
