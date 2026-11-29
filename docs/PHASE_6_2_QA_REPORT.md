# Phase 6.2 QA Report: Comprehensive Testing and Quality Assurance

**System:** AcuVista Eye Care Services, Booking & Management System
**Testing period:** 26–27 Nov 2026
**Inputs:**
- `FINAL_SYSTEM_AUDIT.md`, `PRODUCTION_READINESS_CHECKLIST.md`, `PHASE_6_TRACKER.md`, `REQUIREMENTS_CHECKLIST.md`;
- the requirements document *Client Review v1.1*.

**Result in one line:** every user journey works in real browsers (Edge and Firefox) at every required width. 11 defects were found and fixed (none critical, none high), and the automated suite grew from 610 to **614 tests, all passing**. Outstanding items are configuration, content, decisions or later Phase 6 parts.

---

## 1. Executive summary

- **Browser testing:** about 1,100 browser checks, scripted and run in **Microsoft Edge 158** (Chromium) and **Firefox 161**, against an isolated copy of the application. They covered:
  - all public pages;
  - the full guest, client and administrator journeys;
  - all nine booking statuses;
  - authentication edge cases;
  - JavaScript behaviour, and the site with JavaScript turned off;
  - six screen widths (320–1920 px);
  - practical accessibility checks;
  - performance indicators.
- **No critical or high-severity defects.** The 11 defects found were medium or low, all fixed and retested, with regression tests where code changed:
  - 3 medium: duplicate form IDs and old-input leakage on the admin booking page; private-link pages being indexable; fonts downloaded twice;
  - 1 low security-related information disclosure;
  - 6 low accessibility and usability items;
  - 1 development-environment problem.
- **Page weight fell by about 75–85%** (330–410 KB down to 34–95 KB per public page) after a font-loading defect was fixed.
- **No horizontal scrolling** on any of 42 pages at 320, 375, 390, 768, 1366 or 1920 px. Data-heavy admin screens switch to cards or agenda layouts on phones.
- **Automated suite:** 614 tests, 2,322 assertions, 0 failures (baseline 610 / 2,296). Pint clean; production build succeeds.
- **Not covered:**
  - Safari (no macOS or iOS environment);
  - real phones and tablets (viewport emulation only);
  - screen readers;
  - real email delivery (local mail log only);
  - load testing.

**Assessment:** ready to move to Part 6.3. Nothing found in 6.2 blocks it.

---

## 2. Testing environment

| Item | Detail |
|---|---|
| Machine | Windows 11 development machine; PHP 8.5.0, MySQL 8.0.46, Node 24.20 |
| Application under test | Separate instance on `http://127.0.0.1:8001` (PHP built-in server) using the **test database `eye_care_testing`**, `QUEUE_CONNECTION=sync`, `MAIL_MAILER=log` (emails written to `storage/logs/mail.log`). Set through process environment variables only; **`.env` was not changed** |
| Development database | `eye_care` was **not used and not changed**: 3 users, 4 bookings before and after |
| Test data | Created in `eye_care_testing` only: QA administrator (2FA), QA client, two staff, bookings per status, uploaded test photos (generated images) |
| Browsers | Microsoft Edge 158 (headless, driven through the Chrome DevTools Protocol); Firefox 161 (headless, driven through WebDriver BiDi). Drivers written for this phase as Node scripts with no dependencies, kept outside the project |
| Email | Local mail log only. **No real email was sent**; all addresses were `@example.com` or `@acuvista.test` |
| Not available | Safari/WebKit, real devices, screen readers, a mail provider |

**Credentials:** test accounts exist only in the test database. Their passwords and 2FA secrets are not recorded in this report.

---

## 3. Scope and test plan

The plan followed the 6.1 audit, prioritising:
- items marked Needs Verification (R-17, R-18, R-20, R-45, R-48, R-98–R-100);
- guest booking;
- JavaScript-dependent interactions;
- validation;
- responsive behaviour.

| # | Scenario | Browser | Checks | Result |
|---|---|---|---:|---|
| S1 | Public pages (14) at 3 widths; mobile menu; guided booking form; guest journey to email confirmation; tracking; resend; tampered links | Edge | 203 | 203 passed |
| S2 | Administrator: password + 2FA (wrong code refused), sidebar on phones, bookings and guest filter, confirm, schedule, calendar, reports + CSV, 12 admin pages, gallery upload → processing → bulk publish → public lightbox, EXIF check | Edge | 99 | 99 passed |
| S2b | Staff clash warning, blocked overlap, "Assign anyway" | Edge | 6 | 6 passed |
| S3 | Client: registration (weak password refused), booking as client, email confirmation, admin proposal, portal accept, notifications, profile, cancellation, permission checks, sign-out, email review | Edge | 32 | 32 passed |
| S4 | JavaScript disabled: navigation, booking form, gallery, tracking | Edge | 6 | 6 passed |
| S5 | 42 pages (public, client, admin) at 320, 375, 390, 768, 1366, 1920 px: overflow, errors, tap targets | Edge | 504 | 498 passed; 6 "failures" were the intentional 404 page reporting its own 404 status (expected) |
| S6 | Firefox: 13 public pages at 375 and 1366 px, mobile menu, booking form steps and review, lightbox | Firefox | 114 | 113 passed; 1 was a development-only Laravel Boost logging request cancelled by navigation (not an application error) |
| S7 | Declined, Cancelled, Postponed, Completed + outcome validation, Did Not Proceed; invalid direct transition; requester tracking view; status emails; calendar consistency; audit; sign-out; recovery code; deactivated account; password reset; session expiry | Edge | 32 | 32 passed |
| S8 | Accessibility (14 pages): language, one h1, heading order, alt text, link/button names, field labels, contrast (AA), skip link, visible focus | Edge | 126 | 125 passed; 1 was a test artefact (skip link on /register, re-verified directly: works) |
| S9 | Performance indicators on 13 pages under throttled mobile network | Edge | 52 | 46 passed; 5 were Laravel Boost (development-only) logging requests; 1 was `/book` at 3.0 s, caused by the external Cloudflare Turnstile script |

Earlier runs in this phase found the defects in §7. The results above are from the final runs, after the fixes.

---

## 4. Results by module

| Module | Tested | Result |
|---|---|---|
| Public website | All pages, navigation, footer links, titles, error page (404), empty states (gallery and services with no data in earlier runs), contact details display | Pass. Content placeholders remain (contact details, photographs): 6.5 |
| Guest booking | Full journey; validation; repeated submissions; invalid, tampered, re-used and expired links (expiry also by automated tests); wrong email or reference; another guest's booking; mobile (390 px) end to end; no-JS fallback | Pass. "Submitted ≠ confirmed" wording shown on the confirmation page and kept in Pending Review until an admin acts |
| Client portal | Registration, password rules, sign in/out, booking history and details, accept proposal, notifications badge, profile, cancellation (48 h rule), deactivated account, password reset (mail log), session expiry, access to other clients' and admin records (403/404) | Pass |
| Admin portal | Login + mandatory 2FA, wrong code, recovery code (one-time), sign-out, dashboard, bookings, client/organisation lists, staff, calendar, outcomes, reports + CSV (no contact details), email templates + log, audit log, settings, gallery and consent | Pass. Only one permission level (`admin`) exists, so finer permission levels could not be tested (D-05) |
| Booking statuses | All nine reached through the browser; reasons required; final statuses offer no actions; invalid direct transition refused; requester sees status and reason; emails generated; declined/cancelled not on the calendar | Pass |
| Scheduling | Clash detection, warning, "Assign anyway", calendar and agenda views | Pass |
| Gallery | Multi-file upload with previews, consent recording, processing, select-all bulk publish, public grid and lightbox (keyboard: arrows, Escape, focus return), no EXIF/GPS in published images | Pass |
| Services | Listing, capacity display; capacity **not enforced** (documented F-10, decision pending) | Pass (as documented) |
| Outcomes | Validation (referrals ≤ screened), saving | Pass |
| Notifications | 6+ email types generated per journey with correct subjects, recipients, links (all to the app URL), company name, Markdown-safe public input | Pass (generation). Real delivery not tested (6.6) |
| Audit log | Status changes, scheduling, gallery, consent, exports recorded | Pass |
| Settings | Page renders; behaviour covered by automated tests | Pass |

---

## 5. Browser and responsive results

| Browser | Version | Coverage | Result |
|---|---|---|---|
| Microsoft Edge (Chromium) | 158 | Everything in S1–S5 and S7–S9 | Pass |
| Firefox | 161 | Public pages at 375 and 1366 px, menu, booking form, lightbox (S6) | Pass |
| Safari (macOS/iOS) | — | **Not tested** (no environment) | Not tested |
| Chrome | — | Not run separately; Edge uses the same Chromium engine, but this is **not claimed as Chrome testing** | Not tested |

| Width | Pages | Horizontal scroll | Notes |
|---|---:|---|---|
| 320 | 42 | None | Tables become cards or agendas (bookings, audit log, calendar); reports stack. Month labels fixed (QA-10) |
| 375 / 390 | 42 | None | Header shows the full logo + menu (fixed 24 Nov) |
| 768 | 42 | None | — |
| 1366 / 1920 | 42 | None | — |

Touch was emulated (mobile viewport with mouse events), not tested on real touchscreens.

---

## 6. Accessibility observations (initial; full review in 6.3)

Checked on 14 pages, and passing after fixes:
- page language;
- a single h1 with no skipped heading levels;
- alt text on every image;
- a name on every link and button;
- a label on every field;
- a skip link;
- visible keyboard focus on the first 12 tab stops;
- text contrast ≥ 4.5:1 (3:1 for large text).

Also verified:
- the lightbox and mobile menu close with Escape and return focus;
- the two-factor challenge toggles fields correctly.

Fixed during the phase: QA-05 to QA-09.

Recorded for 6.3:
- some controls are smaller than 24×24 px on phones: footer and back links (about 20 px high) and 16 px checkboxes. The checkboxes have clickable labels and the links are spaced, so WCAG 2.5.8 exceptions probably apply; confirm in 6.3;
- screen-reader testing not done;
- automated contrast checks don't cover text over images or gradients.

---

## 7. Defects found and fixed

| ID | Severity | Defect | Root cause | Fix | Retest |
|---|---|---|---|---|---|
| QA-01 | Medium | Admin booking page: the propose and schedule forms both had fields with ids `starts_at`, `ends_at` and `venue` (labels pointed to the wrong field); a failed proposal also refilled the schedule form | Shared field names without per-form ids or old-input scoping | Per-form ids (`propose-*`, `schedule-*`) and `use-old` scoped by the submitted `_action` (`admin/bookings/partials/actions.blade.php`) | Browser (S2b) + 2 new tests in `AdminBookingActionsTest` |
| QA-02 | Low (information disclosure) | A made-up confirmation link for an already confirmed request answered "This request is already confirmed" and showed the reference, so references could be probed | `verifyEmail()` checked "already verified" before checking the token; the token hash was cleared after use | Token checked first; hash of the used token kept (cannot confirm anything again) (`BookingRequestService`) | Browser (S1) + new test in `GuestVerificationTest` |
| QA-03 | Medium | Pages reached through private links (email confirmation, proposal response, feedback, post-submission confirmation) were indexable; their canonical/Open Graph URLs repeated the secret token or signature | Public layout always set `indexable` | `indexable` option on the public layout; `false` on those four pages (`noindex`, no canonical) | New test in `SitemapAndSeoTest` |
| QA-04 | Medium (performance) | Every font was downloaded twice (WOFF2 preload + WOFF); about 130 KB extra per page; the WOFF was used for rendering | Bug in `laravel-vite-plugin` 3.2.0 remote font providers: separate @font-face rules per format for the same range (also present in 3.2.1) | Self-hosted WOFF2 files (`resources/fonts`, SIL OFL) through the plugin's `local()` provider (`vite.config.js`); no dependency change | S9: public pages 34–95 KB (was 330–410 KB); S5/S6 re-run |
| QA-05 | Low (accessibility) | Secondary text (`slate-500`) at 4.45:1 on the Soft White background, below AA | Regression from the 24 Nov rebrand (slate-50 changed to #F3F8FA) | `--color-slate-500: #5f6f82` (4.81:1 on Soft White, 5.14:1 on white) | S8 |
| QA-06 | Low (accessibility) | "Our vision" label 4.43:1 | aqua-200 on teal | aqua-100 (5.13:1) | S8 |
| QA-07 | Low (accessibility) | Amber badges (e.g. Postponed) 4.40:1 | accent-700 too light | `--color-accent-700: #955a12` (5.30:1) | S8 |
| QA-08 | Low (accessibility) | Calendar days of neighbouring months 2.63:1 | slate-400 | slate-500 | S8 |
| QA-09 | Low (accessibility) | Services page skipped from h1 to h3 | Shared service card always used h3 | `headingLevel` option; h2 on the services page | S8 |
| QA-10 | Low (usability) | Report chart month labels truncated to "D… J…" on phones | Three-letter labels in 12 narrow columns | One letter on phones, three from the `sm` breakpoint | Screenshot at 320 px |
| QA-11 | Low (development only) | Pages on the local dev server were unstyled | Stale `public/hot` file left after Vite stopped; Laravel requested assets from a dead dev server | File removed (recreated automatically by `npm run dev`) | Pages load built assets |

No defect required changing business rules.

---

## 8. Outstanding issues and limitations

| # | Item | Severity | Owner / part |
|---|---|---|---|
| OUT-01 | Unused front-end code: `resources/js/modules/dropdown.js`, `components/ui/modal.blade.php` + `modal.js` | Low | **Kept for now** (owner, 27 Nov 2026); reassess in 6.3 and propose removal only if confirmed unnecessary |
| OUT-02 | Emails use Laravel's default mail theme (black buttons), not AcuVista colours | Low | 6.5 (branding) |
| OUT-03 | Small tap targets on phones (see §6) | Low | 6.3 |
| OUT-04 | A deactivated client whose session is ended sees the sign-in page without an explanation until they try to sign in (the message then appears) | Low | Accept, or adjust in 6.4 |
| OUT-05 | Password-reset form reveals whether an email has an account (S-02); no security headers (S-01) | Medium / High | 6.4 (not changed here) |
| OUT-06 | Booking admin notes not shown (F-09); service capacity not enforced (F-10) | Medium / Low | **Decided 27 Nov 2026:** admin notes = outstanding requirement FR-AD-11; capacity = pending business-rule decision Q-12 |
| OUT-07 | Sender address is `hello@example.com` | Blocker for launch | 6.6 |
| OUT-08 | `/book` loads in about 3 s on a throttled mobile connection because of the external Turnstile script | Low | Review in 6.3 (e.g. load Turnstile on the last step) |
| OUT-09 | Development tool noise: Laravel Boost's browser-log script (development only; not installed in production) | Info | — |

**Limitations:**
- Safari, real devices, screen readers and real email delivery were not tested.
- Firefox coverage is narrower than Edge.
- Touch was emulated.
- Performance was measured on a single-threaded development server without compression or caching, with the network throttled in the browser.
- Database query counts per page were not measured. Strict models (`preventLazyLoading`) would fail on N+1 lazy loading outside production, and none occurred.
- The browser scripts were moved into the project on approval (27 Nov 2026): `tests/Browser` (see its README).

---

## 9. Automated tests and code quality

| Run | Tests | Assertions | Failures |
|---|---:|---:|---:|
| Baseline (end of 6.1) | 610 | 2,296 | 0 |
| End of 6.2 (27 Nov 2026) | **614** | **2,322** | **0** |

- **New tests (4):**
  - `AdminBookingActionsTest`: unique ids; failed proposal does not refill the schedule form.
  - `GuestVerificationTest`: a made-up link for a confirmed request reveals nothing.
  - `SitemapAndSeoTest`: private-link pages are `noindex` without a canonical URL.
- **Updated (1):** `GuestVerificationTest`, which now expects the used token's hash to be kept.
- **Checks:** Pint clean; `npm run build` succeeds; all Blade templates compile.

---

## 10. Overall QA assessment

The application **works reliably for every role in the tested browsers and widths**. The defects found were medium or low and are fixed and covered by tests. Nothing found in 6.2 blocks Part 6.3.

Production readiness still depends on:
- the 6.4 security items;
- 6.5 content;
- 6.6 email and spam keys;
- 6.7–6.9 hosting, deployment and backups.

**Recommendation for Part 6.3:**
- test on real phones and tablets, including iOS Safari, and with a screen reader (NVDA or VoiceOver);
- confirm the target-size exceptions;
- assess when Turnstile loads on `/book`;
- get the owner's visual approval.
