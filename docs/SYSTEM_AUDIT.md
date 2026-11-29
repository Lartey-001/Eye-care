# System Audit: Phase 6.1 (preliminary, superseded)

> **Superseded on 25 Nov 2026 by [FINAL_SYSTEM_AUDIT.md](FINAL_SYSTEM_AUDIT.md)**, which reviews the system against the original requirements document. This file is kept as a record of the preliminary audit of 24 Nov 2026.

**System:** AcuVista Eye Care Services Booking & Management System
**Date:** 24 Nov 2026
**Scope:** the complete application in the development environment, against *Client Review v1.1* and `REQUIREMENTS_CHECKLIST.md`.
**Changes made during the audit:** documentation only. No application code, data or configuration was changed.

---

## 1. Summary

| Area | Verdict |
|---|---|
| Functional requirements (public site, booking, workflow, client portal, admin portal, gallery, notifications) | **Complete.** Every functional requirement in the checklist is implemented and covered by automated tests |
| Automated tests | **610 tests, 2,296 assertions, all passing** (PHPUnit, dedicated MySQL test database; updated 25 Nov 2026 after the guest workflow task) |
| Dependencies | **No known security advisories** (`composer audit`, `npm audit`, 24 Nov 2026) |
| Content and branding | **Partly complete.** Name, motto, statements, colours and fonts approved. Logo, photographs, contact details and some page text are still placeholders |
| Non-functional requirements | **Not yet verified:** cross-browser, performance, accessibility audit, backups, privacy/legal review (Parts 6.2–6.5, 6.9) |
| Production readiness | **Not ready.** Real email delivery, hosting, HTTPS, production settings, launch switches, scheduler and queue worker, and backups are outstanding (Parts 6.5–6.9) |

The application is functionally complete. The work left before launch is verification, content, external services and deployment, as planned for Parts 6.2–6.10.

---

## 2. Inventory

| Item | Count / version |
|---|---|
| Laravel / PHP | 13.40.0 / 8.5.0 |
| Application routes (excluding packages) | 97 |
| Migrations | 18 (all applied in development) |
| Application tables | 19 (plus framework and package tables) |
| Models / controllers / form requests / services | 18 / 37 / 19 / 14 |
| Notifications / jobs / policies | 11 / 1 / 2 |
| Blade views / JavaScript modules | 110 / 11 |
| Test classes / tests | 62 / 610 |
| Production dependencies | laravel/framework, laravel/fortify, laravel/tinker, spatie/laravel-permission, intervention/image |
| Development-only dependencies | Laravel Boost, Pail, Pint, PHPUnit, Faker, Mockery, Collision |

---

## 3. Feature completeness

| Area | Status | Notes |
|---|---|---|
| Accounts and security (Phase 1) | Done | Registration, sign-in, password reset/confirmation, deactivation, roles and 18 permissions, mandatory administrator 2FA (hardened against disabling). Email verification built, **switched off** (O-01) |
| Public website (Phase 2) | Done | 9 public pages, sitemap, SEO tags, error pages, contact form (emailed, not stored: Q-07) |
| Booking requests (Phase 3) | Done | Five-step form, EC-YYYY-NNNN references, Turnstile (test keys), rate limits, tracking. Guest email confirmation built, **switched off** (O-02) |
| Booking management (Phase 4) | Done | 9 statuses with enforced transitions and reasons, proposals with signed links, scheduling with staff clash warnings, calendar, staff, hourly reminder task |
| Client portal, outcomes, audit (Phase 5a) | Done | Own bookings, accept/decline, cancel (48 h), feedback, profile/organisations, in-portal messages, aggregate outcomes, audit log |
| Gallery and administration (Phase 5b) | Done | Consent-controlled gallery with metadata removal, reports with CSV, clients, organisations, services, email wording and log, settings |
| Branding (24 Nov 2026) | Done | AcuVista identity, palette, fonts, About statements. Text logo is a placeholder |

---

## 4. Findings

Severity: **Blocker** = must be resolved before going live · **High** = should be resolved before going live · **Medium** = resolve soon after launch or decide · **Low** = housekeeping.

| # | Finding | Severity | Resolution / part |
|---|---|---|---|
| F-01 | No real email delivery (`MAIL_MAILER=log`). Booking, status and reminder emails, contact enquiries, password resets and verification links are written to the log only | Blocker | 6.6 (mail provider: owner decision and account) |
| F-02 | ~~Guest booking email confirmation is off (O-02)~~. **Resolved 25 Nov 2026:** on by default, with re-sendable links and repeat-submission protection. It depends on real email delivery (F-01) to work for the public | Resolved (needs F-01) | Guest workflow task (25 Nov 2026) |
| F-03 | Account email verification is off (O-01) | Blocker (owner decision O-01) | 6.5/6.6: switch on once email works |
| F-04 | Turnstile uses Cloudflare's test keys (O-03), so the booking form has no real bot protection | Blocker | 6.6: free Cloudflare account and keys |
| F-05 | Development settings: `APP_ENV=local`, `APP_DEBUG=true`, `LOG_LEVEL=debug`, `APP_URL` local; `SESSION_SECURE_COOKIE` unset | Blocker in production | 6.7/6.8: production `.env` |
| F-06 | No HTTPS enforcement or trusted-proxy configuration (needed if the host uses a load balancer or proxy) | Blocker in production | 6.7/6.8: depends on the host |
| F-07 | Queue worker and scheduler are needed for emails, photo processing and reminders (`QUEUE_CONNECTION=database`; hourly `bookings:send-reminders`) | Blocker in production | 6.8: process manager and cron |
| F-08 | Server PHP limits for photo uploads (20 MB / 200 MB / 50 files / 512 MB memory) and `storage:link` | Blocker in production | 6.7/6.8 |
| F-09 | No backups yet (NFR-06: daily, ≥ 30 days, restore tested) | Blocker | 6.9 |
| F-10 | Privacy policy and terms are marked draft (`LEGAL_PAGES_DRAFT=true`); data-protection law and obligations not confirmed (D-13, NFR-08) | Blocker (legal) | 6.5: owner/legal review |
| F-11 | Placeholder content: contact details (`info@example.com`, `+233 00 000 0000`, address), photographs, some page text, text logo | High | 6.5: management to supply |
| F-12 | **No data-retention rules.** Nothing is ever deleted automatically: unverified guest requests (once O-02 is on), audit and email logs, soft-deleted gallery records, client data of deactivated accounts. The checklist wrongly said retention values were in config; corrected | High | Decision D-13, then implement (6.4/6.5) |
| F-13 | No security response headers (Content-Security-Policy, HSTS, X-Frame-Options/frame-ancestors, Referrer-Policy) | High | 6.4 |
| F-14 | Cross-browser and device testing, performance and accessibility (WCAG 2.1 AA) audits not done (NFR-01/02/03). Pages were checked only in Edge screenshots at several widths | High | 6.2 / 6.3 |
| F-15 | The JavaScript modules (gallery upload, auto-refresh, select-all, navigation, booking form helpers) have no automated tests; they are progressive enhancements and every feature works without JavaScript | Medium | 6.2 (manual checks) / 6.3 |
| F-16 | Contact enquiries are only emailed, not stored (Q-07). If email delivery fails, the enquiry is lost (the visitor sees success once the message is queued) | Medium | Decision; 6.6 (email-failure monitoring) |
| F-17 | No error monitoring or alerting (failed jobs, failed emails and exceptions are visible only in the database or logs; the admin email log shows failed emails) | Medium | 6.9 |
| F-18 | Open client decisions with working defaults: D-02 to D-14 and Q-01 to Q-11 (`REQUIREMENTS_CHECKLIST.md` §6) | Medium | Owner/client confirmation; defaults are configurable |
| F-19 | Two-factor apps set up before the rebrand still show the old label "Laravel" until re-added | Low | Note for administrators (6.10) |
| F-20 | **Sample data in the development database:** service "Laudantium ut dignissimos screening" (id 5, no bookings), accidentally created on 22 Nov 2026 by a test-data helper used during development. It shows on the home and services pages in development | Low (development only) | Owner approval to delete or deactivate it; it does not exist in a fresh installation |
| F-21 | Documentation was out of date in places (test counts, folder structure, retention claim, unverified-request "expiry") | Low | **Fixed in 6.1** (see §6) |
| F-22 | No version control yet (owner decision); no administrator user guide or deployment guide | Medium | Git: owner decision; guides: 6.10 |

---

## 5. Launch switches and settings (checklist for Parts 6.5–6.8)

| Setting | Development | Production |
|---|---|---|
| `APP_ENV` / `APP_DEBUG` / `LOG_LEVEL` | local / true / debug | production / **false** / warning or error |
| `APP_URL` | http://localhost:8000 | https://(domain) |
| `SESSION_SECURE_COOKIE` | unset | true |
| `MAIL_MAILER` and provider credentials | log | provider (6.6) |
| `EMAIL_VERIFICATION_ENABLED` | false | **true** (O-01) |
| `BOOKING_GUEST_VERIFICATION_ENABLED` | true (default) | true (default) |
| `MAIL_LOG_CHANNEL` | mail (`storage/logs/mail.log`) | not used once a provider is set |
| `TURNSTILE_SITE_KEY` / `TURNSTILE_SECRET_KEY` | empty (test keys) | real keys (O-03) |
| `LEGAL_PAGES_DRAFT` | true | false, after legal review |
| `COMPANY_*` contact details and logo | placeholders | approved values |
| Queue worker / scheduler | `composer run dev` / `schedule:work` | supervised `queue:work`; cron `schedule:run` every minute |
| `php artisan storage:link`, `config:cache`, `route:cache`, `view:cache` | — | on each deployment |

---

## 6. Documentation status

| Document | Status after 6.1 |
|---|---|
| `README.md` | Current. Status updated to Phase 6 (6.1) |
| `docs/ARCHITECTURE.md` | Current. Folder structure section rewritten (it still described Phase 1) |
| `docs/DATABASE_DESIGN.md` | Current (17 migrations, 19 tables) |
| `docs/API_AND_ROUTES.md` | Current for all phases |
| `docs/TESTING_GUIDE.md` | Current. Test total updated to 610 / 2,296; branding and guest-journey tests added |
| `docs/REQUIREMENTS_CHECKLIST.md` | Current. D-13 and Q-05 corrected to match the code; Phase 6 audit reference added |
| `docs/TROUBLESHOOTING.md` | Current |
| `docs/DEVELOPMENT_LOG.md` | Current. Phase 6 plan and 6.1 entry added |
| `docs/LEARNING_GUIDE.md` | Historical; not maintained since teaching was suspended (Phase 1) |
| Administrator guide, deployment and maintenance guide | Not yet written (6.10) |

---

## 7. Recommended order of remaining work

The ten-part plan already follows the dependencies.
- **Can start without outside input:** 6.2 testing, 6.3 visual/accessibility and 6.4 security.
- **Need management input:**
  - 6.5 needs the logo, contact details, photographs and legal review.
  - 6.6 and 6.7 need accounts and providers, which may involve costs.
- **Depend on earlier parts:** 6.8 deployment depends on 6.6 and 6.7, and 6.9 live acceptance depends on 6.8.
