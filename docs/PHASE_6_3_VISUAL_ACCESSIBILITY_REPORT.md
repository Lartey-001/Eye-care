# Phase 6.3 Report: Visual, Responsive and Accessibility Review

**System:** AcuVista Eye Care Services, Booking & Management System
**Review date:** 27 Nov 2026
**Inputs:**
- [PHASE_6_2_QA_REPORT.md](PHASE_6_2_QA_REPORT.md), [PRODUCTION_READINESS_CHECKLIST.md](PRODUCTION_READINESS_CHECKLIST.md), [PHASE_6_TRACKER.md](PHASE_6_TRACKER.md);
- the requirements document *Client Review v1.1*, §8: responsive design, browser support, performance (about 3 s on mobile data), WCAG 2.1 AA.

**Result in one line:** every public, client and admin page was reviewed at phone, tablet and desktop widths. 12 issues were fixed, all low severity; none was critical or high. The final browser run passed 1,824 / 1,824 automated checks with no failures, against 1,174 in the baseline. Physical devices, Safari, Chrome and screen readers were **not** tested; see §9.

---

## 1. Executive summary

- **Baseline first.** Before any change, the 6.2 browser suite was run and preserved: 1,174 of 1,174 checks passed. The results are in `tests/Browser/output/baseline-6-3/`.
- **12 corrections, all low severity:**
  - accessibility: tap-target sizes, footer landmarks, screen-reader announcements on the gallery upload;
  - visual and responsive: tablet bookings list, phone dashboard tiles, empty status history, the "NGOS" wording;
  - performance: Turnstile loading on `/book`;
  - code health: unused modal and dropdown code removed.
- **`/book` loads about 3 s faster on a throttled mobile connection.** The median load fell from 5.6 s to 1.9 s because Cloudflare Turnstile now loads when the visitor starts using the form, not with the page. **Spam protection is unchanged:**
  - the server still refuses any request without a valid Turnstile token;
  - this was proved in the browser with Cloudflare blocked, and with a direct POST;
  - nothing was stored in either case.
- **Page-weight discrepancy explained.** The 6.2 figure (34–95 KB) was a *returning-visitor* number: the stylesheet and fonts were already cached, so they counted as zero.
  - A first visit transfers **218–280 KB** from the development server.
  - With the compression a production server applies, that is about **120–127 KB**.
  - One consistent method is now used and documented (§6).
- **New automated checks:**
  - target size and landmarks (WCAG 2.2 SC 2.5.8, 32 pages);
  - Turnstile protection;
  - a 78-screenshot visual review at 390, 768 and 1366 px;
  - the viewport sweep widened from 6 to 10 widths (320–1920 px).
- **Automated suite (final, 29 Nov 2026):** 623 tests, 2,372 assertions, 0 failures. Pint clean; production build succeeds. The count includes the security and admin-notes tests added on 28 Nov 2026.

**Assessment:** the interface meets the device, layout and automated accessibility checks that could be run here. What remains needs physical devices, Safari or assistive technology, or the owner's visual approval (§9, §10).

## 2. Environment and method

| Item | Detail |
|---|---|
| Application | Isolated copy on `http://127.0.0.1:8001` (`php -S`), database **`eye_care_testing`**, synchronous queue, log mailer. `.env` and the development database `eye_care` were not touched. |
| Browsers | Microsoft Edge 158.0.4370.45 (headless, Chrome DevTools Protocol); Firefox 161.0 (headless, WebDriver BiDi) |
| Widths | Emulated: 320, 360, 375, 390, 414, 430, 768, 1024, 1366, 1920 px (phone widths with mobile emulation) |
| Accounts | Test-only QA administrator (with two-factor) and QA client, created in the test database by `tests/Browser/setup.php` |
| Tools | `tests/Browser` scenarios (no new dependencies), PHPUnit, Pint, Vite build |

**Simulated, not physical:** every width above is emulated in a desktop browser with mouse input. No phone, tablet or touch screen was used.

## 3. Baseline and final results

The baseline was run before any change, on 27 Nov 2026 from 12:26 to 12:40. The final run used the final code.

| Scenario | Baseline (before) | Final (after) | Notes |
|---|---:|---:|---|
| 01 Public pages and guest journey | 203 / 203 | 203 / 203 | |
| 02 Admin journey (incl. gallery lightbox) | 99 / 99 | 99 / 99 | Lightbox: open, next photo, counter, Escape, focus return all pass after the modal removal |
| 03 Staff clash | 6 / 6 | 6 / 6 | |
| 04 Client journey | 32 / 32 | 32 / 32 | |
| 05 Without JavaScript | 6 / 6 | 6 / 6 | |
| 06 Viewports | 504 / 504 | 840 / 840 | 42 pages; 6 widths before, **10** widths after |
| 07 Firefox (incl. lightbox) | 114 / 114 | 114 / 114 | Lightbox opens and closes in Firefox |
| 08 Statuses and accounts | 32 / 32 | 32 / 32 | |
| 09 Accessibility | 126 / 126 | 126 / 126 | Contrast, names, labels, headings, skip link, focus |
| 10 Performance | 52 / 52 | 41 / 41 | Method changed (§6), so the number of checks differs |
| 11 Target size and landmarks | not in baseline | 160 / 160 | New in 6.3 |
| 12 Spam protection | not in baseline | 9 / 9 | New in 6.3 |
| 13 Visual review (78 screenshots) | not in baseline | 156 / 156 | New in 6.3 |
| **Total** | **1,174 / 1,174** | **1,824 / 1,824** | |
| PHPUnit | 614 tests / 2,322 assertions | 623 tests / 2,372 assertions | One assertion updated for the deferred Turnstile script (C-06); 9 tests added on 28 Nov 2026 (security headers, neutral reset, admin notes) |

Files:
- baseline: `tests/Browser/output/baseline-6-3/` (results, logs, `baseline-summary.json`, 11 screenshots; left unchanged);
- final: `tests/Browser/output/final-6-3/`:
  - results, `final-summary.json`, logs, screenshots, before/after performance files;
  - a README describing each file;
  - earlier final runs kept in subfolders.

**About the final run:**
- It used the final code, after the Symfony security update, with production-built assets.
- 12 scenarios passed in one complete run (`run-final.log`).
- **Scenario 06 crashed in that run:** headless Edge closed its DevTools connection after 802 s, with 340 checks passed and 0 failed. Scenario 06 is the longest, with 840 page loads in one tab.
- It was rerun on its own on the same code and passed 840/840 (`run-final-06.log`). The same disconnect also happened once before the dependency update.
- No application error was involved: no failed check, no HTTP error. This is a stability limit of the headless test browser over long runs, recorded here rather than hidden.

## 4. Corrections made

| ID | Area | Issue | Fix | Verified by |
|---|---|---|---|---|
| C-01 | Content | "Who we serve" showed **"NGOS"** (automatic plural of "NGO") | Explicit wording: "NGOs", "Other groups" | Screenshot review; scenario 01 |
| C-02 | Accessibility (target size) | Footer links were small, closely packed text links (12–14 px tall) | Footer links and contact links are at least 36 px tall; bottom row text raised from 12 to 14 px | Scenario 11 |
| C-03 | Accessibility (landmarks) | The footer "Explore" list and legal links were not navigation landmarks; landmark names were not unique on some pages | "Explore" is a `<nav>` labelled by its heading; legal links are a `<nav aria-label="Legal">`. Every page has unique, labelled navigation | Scenario 11 |
| C-04 | Accessibility (status messages) | Gallery upload: the selected-photo count and the "too many/too large" warning changed silently | The count is a polite live region; the warning has `role="alert"` (WCAG 4.1.3) | Scenarios 02 and 11 |
| C-05 | Code health | Unused `dropdown.js`, `modal.js` and the `x-ui.modal` component (OUT-01 in 6.2) | Removed. The `dialog.ui-modal::backdrop` style is **kept** and labelled, because the gallery lightbox uses it | Lightbox checks in Edge (scenario 02) and Firefox (scenario 07); build; no references left |
| C-06 | Performance | Cloudflare Turnstile loaded with `/book`, delaying the page load by 2–4 s on mobile data | New `turnstile` module renders the widget explicitly. It loads Cloudflare's script on the visitor's first interaction with the form, or 3 s after the page has loaded, whichever comes first. **Server-side verification unchanged** | Scenarios 10 and 12; `BookingFormTest`; `BookingSubmissionTest` (failed, unreachable and disabled verification) |
| C-07 | Accessibility (target size) | "Back to …" links on 13 admin pages, "Forgot password?", "Back to sign in", and links in the email-template and consent lists were under 24 px tall | Links are at least 36 px tall (back links) or padded to 24 px or more | Scenario 11: no page now relies on a small target except the audit-log "Details" toggles, which pass through spacing (§5) |
| C-08 | Responsive (admin, phone) | Dashboard statistic tiles were one per row on phones (seven tall tiles before any content) | Two per row from 360 px wide; four on large screens | Screenshot review (390 px) |
| C-09 | Visual (admin) | A booking with no status history showed an empty "Status history" card | Shows "No status changes recorded yet." | Screenshot review |
| C-10 | Responsive (admin, tablet and small laptop) | The bookings table appeared from 768 px but needs about 800 px. With the 288 px sidebar from 1024 px it was cut off, and the "Received" column was reachable only by scrolling the table sideways, with no visual hint | The card list (already used on phones) is shown below 1280 px; the full table from 1280 px | Screenshot review; scenario 06 |
| C-11 | Test tooling | Full-page screenshots used the document's scroll width, so one dashboard image was 435 px wide at 390 px (no real overflow: the page measured 390 px) | Screenshots use the viewport width; sideways overflow is checked separately | Scenario 13 |
| C-12 | Test tooling | Robustness of the browser runner | <ul><li>A crashed scenario is reported as **crashed**, not with a previous run's results.</li><li>Run times are shown.</li><li>The test app's log is kept in `output/server.log`.</li><li>`--keep-running` really keeps the test app running.</li><li>A lost browser connection fails immediately instead of hanging.</li><li>Scenario 13 blocks the live Cloudflare challenge. In full runs, headless Edge stopped responding while the challenge iframe loaded during repeated viewport changes. Turnstile itself is tested in scenario 12.</li></ul> | Full runs |

All corrections are **low** severity. No critical, high or medium issues were found.

## 5. Accessibility results (WCAG 2.1 AA, with 2.2 target size)

| Check | Pages | Result |
|---|---|---|
| Language set; one `h1`; heading order; alt text; link and button names; form labels | 14 pages: 9 public (including the booking form, tracking, sign-in and registration) and 5 admin (scenario 09) | Pass |
| Colour contrast (AA: 4.5:1 text, 3:1 large text) | Same pages, computed from rendered colours | Pass |
| Skip link first, moves focus to `main#main-content` | All 32 pages in scenario 11 | Pass |
| Visible keyboard focus | Home, booking form, gallery, admin (scenario 09) | Pass (automated) |
| One `main`; every `nav` labelled; labels unique | 13 public, 4 client, 15 admin pages | Pass |
| Data tables have scoped header cells | Same | Pass |
| Status messages announced (`role="alert"`/`status`, live regions) | Same, plus gallery upload | Pass |
| Target size (SC 2.5.8, AA in WCAG 2.2): 24 × 24 px, or the spacing exception | Same, at 390 px | Pass. **One page** still relies on the spacing exception: the audit log's "Details" toggles (19), which are spaced at least 24 px apart. When scenario 11 was first run in 6.3, six more pages relied on it (sign-in, forgot password, gallery upload, consent records, email templates, email log); their links were enlarged (C-07) |
| Reflow (SC 1.4.10): no sideways scrolling at 320 px | 42 pages at 10 widths (scenario 06) | Pass |
| Page works without JavaScript | Navigation, booking form, gallery, tracking | Pass |

**Smaller-than-comfortable targets.** Scenario 06 records anything under 44 px as a usability note, not a failure. Such entries fell from 71 page/width combinations at 6 widths to 20 at 10 widths. The rest are:
- checkboxes with a full-size clickable label;
- the audit-log "Details" toggles;
- one booking-reference link on a client's admin page;
- the "Remove…" and "Deactivate account…" disclosure toggles.

All meet SC 2.5.8 through size or spacing.

**Not tested** (needs a person or assistive technology):
- a screen reader (NVDA, JAWS, VoiceOver or TalkBack);
- a full human keyboard walk-through of every page;
- 200% browser zoom and text-spacing overrides (SC 1.4.4, 1.4.12);
- the Windows high-contrast mode;
- reduced-motion behaviour on a real device.

## 6. Performance

### 6.1 Why 6.2 and the 6.3 baseline differed

| Measurement | What it measured | Public page weight |
|---|---|---|
| 6.2 (QA-04 fix) | Repeat visit in the same browser: the stylesheet and fonts were served from the browser cache and counted as 0 bytes | 34–95 KB |
| 6.3 baseline | First visit in a fresh browser profile, so nothing cached | 200–260 KB |

**Cause.** The development server (`php -S`) sends no compression and no cache headers. The 6.2 figure was correct for a returning visitor but not for a first visit. The QA-04 font fix stands: each font is still downloaded once.

### 6.2 Method used from now on (scenario 10)

- **Browser cache disabled:** every visit is a first visit.
- **Server warmed:**
  - Blade views precompiled with `php artisan view:cache`;
  - one unmeasured visit per page before measuring.

  Without this, recompiling the views added 2–9 s to the first measured response.
- **Median of 3 visits per page.**
- **Public pages throttled** to 1.6 Mbit/s with 150 ms latency, a typical mobile connection. Admin pages are not throttled.
- **Two weights reported:**
  - what the development server sends (uncompressed);
  - an estimate with gzip level 6, which a production web server applies.

### 6.3 Results (development server; indicators only)

Before and after the Turnstile change (C-06), same method, same session:

| Page | Load before (ms) | Load after (ms) | Requests | Sent (KB) | Gzip estimate (KB) | Third-party requests in initial load |
|---|---:|---:|---:|---:|---:|---|
| `/book` | **5,615** | **1,902** | 11 → 12 | 274 → 275 | 126 → 127 | 2 (Cloudflare) → **0** |
| `/` | 1,826 | 1,795 | 10 | 247 | 124 | 0 |
| `/about` | 1,659 | 1,751 | 10 | 236 | 123 | 0 |
| `/services` | 1,785 | 1,798 | 10 | 246 | 123 | 0 |
| `/gallery` | 1,607 | 1,640 | 10 | 218 | 120 | 0 |
| `/track` | 1,608 | 1,578 | 10 | 221 | 121 | 0 |
| `/contact` | 1,654 | 1,618 | 10 | 227 | 121 | 0 |
| Admin pages (6) | 361–782 | 367–600 | 10 | 224–249 | 121–123 | 0 |

Notes:
- The "before" `/book` figure varied between runs: 3.3 s in one run, and once over 30 s when Cloudflare was slow to answer.
- After the change, `/book` no longer depends on Cloudflare's response time to finish loading.
- The extra request on `/book` is the 0.7 KB `turnstile` module.

**Final run** (scenario 10, final code): public pages 1,279–1,451 ms; `/book` 1,550 ms; admin pages 83–117 ms. All pages are within the targets: 3,000 ms (public, throttled) and 1,500 ms (admin). There are no duplicate downloads, and no image is over 500 KB.

**Not measured:** a production server (compression, HTTP/2, caching headers, CDN) and real mobile networks. Repeat this in 6.8/6.9.

## 7. Visual and responsive review

78 screenshots of 26 pages at 390, 768 and 1366 px were reviewed by eye:
- public: home, about, services, gallery, contact, booking form, tracking, sign-in;
- client: dashboard, bookings, profile, notifications;
- admin: dashboard, bookings list and detail, calendar, clients, organisations, staff, services, gallery, upload, reports, emails, settings, audit log.

There is also a contact sheet at `tests/Browser/output/shots/visual/index.html`.

| Area | Phone (390) | Tablet (768) | Desktop (1366) |
|---|---|---|---|
| Public site | Single column; menu button; booking cards two per row; footer readable | Two-column cards; header with sign-in and request buttons | Full navigation; hero with image panel; four-step "How it works" |
| Client portal | Drawer navigation; empty states clear; forms full width | Same, wider forms; Town/Region side by side | Sidebar visible |
| Admin portal | Lists become cards; calendar becomes an agenda; dashboard tiles two per row (C-08) | Bookings shown as cards (C-10); booking page single column; calendar grid | Sidebar; bookings table; booking page with side column |

**Content placeholders** (expected; to be resolved in 6.5):
- contact details (`info@example.com`, `+233 00 000 0000`, "Office address to be confirmed");
- the hero image area;
- test service names.

**Fixed during the review:** C-01, C-08, C-09, C-10, C-11. No other visual defects were found.

## 8. Spam protection after the Turnstile change

| Check (scenario 12, Edge) | Result |
|---|---|
| Cloudflare script is not part of the initial `/book` load; widget placeholder present | Pass |
| Script loads after the visitor interacts; widget renders and a token is issued before sending | Pass |
| Valid verified request accepted | Pass |
| **Cloudflare blocked:** no token exists; the completed form is **refused** by the server ("We could not confirm that this request was sent by a person…") and **nothing is stored** | Pass |
| **Direct POST without a token** (bypassing the page) is refused; nothing stored | Pass |
| A failed or unreachable verification is refused (PHPUnit `BookingSubmissionTest`, faked Cloudflare responses) | Pass |

**Not testable locally:** a *forged* token. Cloudflare's test keys accept any token, so this needs real keys (6.6). The server-side rule, `TurnstileToken` with `TurnstileVerifier`, fails closed, and it was not changed.

## 9. What was not tested

| Not tested | Why | Where it belongs |
|---|---|---|
| **Physical phones and tablets** (Android, iPhone, iPad); real touch input | No devices in this environment; all widths are emulated in desktop Edge with mouse input | Owner or tester on real devices before launch; 6.9 on the live site |
| **Safari** (macOS, iOS) | No WebKit environment available | Real device test |
| **Google Chrome** | Not run. Edge uses the same Chromium engine, but compatibility is **not claimed** for Chrome | Quick run with `CHROME_PATH`, or by hand |
| **Screen readers** (NVDA, JAWS, VoiceOver, TalkBack) | Needs assistive technology and a person | Before launch; ideally with a screen-reader user |
| Full human keyboard walk-through, 200% zoom, text spacing, high-contrast mode | Automated checks only | Manual checklist MO-05/MO-06 |
| Production performance | No production server yet | 6.8/6.9 |
| Real email appearance in mail clients | Email delivery is configured in 6.6 | 6.6 |

## 10. Visual inspection instructions for the owner

1. **Quickest:** open the contact sheet `tests/Browser/output/shots/visual/index.html` in a browser. It holds every reviewed page at phone, tablet and desktop size, and each image opens full size.
2. **Live, on your development copy:**
   - run `composer run dev`, then open **http://localhost:8000**;
   - use your own existing administrator account, which needs your authenticator app;
   - public pages need no sign-in.
3. **Live, on the disposable test copy** (test accounts only, never real data):
   - run `node tests/Browser/run.mjs 13 --no-firefox --keep-running`;
   - then open **http://127.0.0.1:8001**.

   The test-only accounts and passwords are in `tests/Browser/lib/env.mjs`. They exist only in the `eye_care_testing` database. The administrator's two-factor secret is written to `tests/Browser/output/admin-totp-secret.txt`; add it to an authenticator app. Stop the test copy afterwards using the process IDs the runner prints.
4. **To see phone and tablet sizes** in a desktop browser:
   - press F12;
   - choose the device toolbar (Ctrl+Shift+M);
   - pick a width such as 390 or 768.

   Better still, open the development copy from a phone on the same network.

**Pages changed in 6.3:**
- public: footer on every public page; "Who we serve" (NGOs); booking form (Turnstile loading); sign-in and forgot-password links;
- admin: dashboard tiles; bookings list at tablet width; booking page (status history); back links on 13 admin pages; gallery upload messages; email-template and consent lists.

## 11. Files changed

- **Views:**
  - `components/layouts/public.blade.php` (footer);
  - `public/who-we-serve.blade.php`, `public/booking/create.blade.php`;
  - `admin/dashboard.blade.php`, `admin/bookings/index.blade.php`, `admin/bookings/show.blade.php` (back link);
  - `partials/booking-timeline.blade.php`, `admin/gallery/upload.blade.php`;
  - `auth/login.blade.php`, `auth/forgot-password.blade.php`;
  - `admin/email-templates/index.blade.php`, `admin/consent/index.blade.php`;
  - back links in 13 admin views.
- **JavaScript and CSS:**
  - new `resources/js/modules/turnstile.js`;
  - removed `resources/js/modules/dropdown.js` and `modal.js`;
  - comment on `dialog.ui-modal::backdrop` in `resources/css/app.css`.
- **Removed component:** `resources/views/components/ui/modal.blade.php`.
- **Tests:**
  - `tests/Feature/Booking/BookingFormTest.php` (deferred script);
  - `tests/Browser`: `run.mjs`, `lib/cdp.mjs`, scenarios 06, 10 and 13 changed, 11–13 new, README.
- **Documents:** this report; `MANUAL_TESTING_CHECKLIST.md`, `PRODUCTION_READINESS_CHECKLIST.md`, `PHASE_6_TRACKER.md`, `ARCHITECTURE.md`, `TESTING_GUIDE.md`, `DEVELOPMENT_LOG.md`.

No dependencies, configuration, credentials or data were changed. No Git operations were performed.
