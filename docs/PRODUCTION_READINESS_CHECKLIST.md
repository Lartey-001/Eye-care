# Production Readiness Checklist

**System:** Insight Eye Services, Booking & Management System
**Baseline:** Phase 6.1 audit, 25 Nov 2026 ([FINAL_SYSTEM_AUDIT.md](FINAL_SYSTEM_AUDIT.md)); updated after Phase 6.2 QA, 27 Nov 2026 ([PHASE_6_2_QA_REPORT.md](PHASE_6_2_QA_REPORT.md)), and Phase 6.3 review, 27 Nov 2026 ([PHASE_6_3_VISUAL_ACCESSIBILITY_REPORT.md](PHASE_6_3_VISUAL_ACCESSIBILITY_REPORT.md))
**Status key:** ☑ Done · ◐ In progress / partly done · ☐ Not started · ⊘ Not applicable or decided against · 🔒 Needs an owner decision or external input

Update this checklist as each Phase 6 part is completed. "Part" is where the item is expected to be resolved.

---

## 1. Functional completeness

| # | Item | Status | Part | Notes |
|---|---|---|---|---|
| 1.1 | Public website pages (§4.1) | ☑ | — | Tested; content items in §5 below |
| 1.2 | Booking request form, reference, rate limits (§4.2) | ☑ | — | Tested |
| 1.3 | Guest email confirmation, re-sendable links, repeat-submission protection | ☑ | — | Tested; needs email delivery (6.6) |
| 1.4 | Guest tracking by reference + email | ☑ | — | Tested |
| 1.5 | Client portal (§4.3) | ☑ | — | Tested |
| 1.6 | Admin portal (§4.4) | ☑ | — | Tested. Booking administrative notes (FR-AD-11) added 28 Nov 2026 |
| 1.7 | Booking statuses and rules (§5) | ☑ | — | Tested; rule confirmations D-08, Q-01–Q-04 |
| 1.8 | Gallery with consent control and metadata removal (§4.5) | ☑ | — | Tested |
| 1.9 | Notifications (§4.6), in code | ☑ | — | Tested with fakes; delivery in 6.6 |
| 1.10 | Reports and CSV export | ☑ | — | Tested; D-14 confirmation |
| 1.11 | Service capacity enforcement | 🔒 | Decision | Displayed, not enforced. **Pending business-rule decision Q-12**; nothing implemented until decided (owner decision 27 Nov 2026) |
| 1.12 | Optional staff logins | ⊘ | — | Not in first release (D-06) |

## 2. Testing and quality assurance

| # | Item | Status | Part | Notes |
|---|---|---|---|---|
| 2.1 | Automated test suite passing | ☑ | 6.2 | 623 tests, 2,372 assertions, 0 failures (29 Nov 2026, after the dependency update). Browser suite 1,824/1,824 |
| 2.2 | End-to-end test of every role's journey in a browser | ☑ | 6.2 | Guest, client, admin, all nine statuses: scripted runs in Edge 158 (and Firefox 161 for public flows); repeatable checklist in [MANUAL_TESTING_CHECKLIST.md](MANUAL_TESTING_CHECKLIST.md) (75 pass, 0 fail, 8 not tested) |
| 2.3 | Browser-side JavaScript behaviour (booking steps, review summary, lightbox, upload previews, navigation, sidebar, 2FA toggle, select-all, dismissible messages) | ☑ | 6.2/6.3 | Verified in Edge (Firefox for booking form, menu, lightbox); no-JS fallback verified. Unused `dropdown.js`, `modal.js` and `x-ui.modal` removed in 6.3; lightbox re-verified in Edge and Firefox |
| 2.4 | Permission and record-isolation testing | ◐ | 6.4 | Browser spot checks passed (client → admin/other records/CSV, admin → client portal, guest → other bookings). Single admin role only; formal review in 6.4 |
| 2.5 | Email content review (every template, as received) | ◐ | 6.6 | Generated emails reviewed in the local mail log (subjects, recipients, links, company name, phone layout). Delivery to real inboxes and the sender address pending (6.6); emails use the default Laravel theme (OUT-02) |
| 2.6 | Dependency updates (minor/patch) and re-test | ◐ | 6.4 | Security patches applied 28 Nov 2026: 5 Symfony packages, 8.1.10/11 → 8.1.12/13. `composer audit` clean; `npm audit` 0 ([SECURITY_AND_PRIVACY_SUMMARY.md](SECURITY_AND_PRIVACY_SUMMARY.md) §6). Other routine updates need approval (F-14) |
| 2.7 | Test data cleaned from the development database (sample service F-23) | ◐ | 6.2 | Sample service **deactivated** (hidden) with owner approval on 29 Nov 2026; not deleted. Development data is never copied to production |

## 3. UI, responsiveness and accessibility

| # | Item | Status | Part | Notes |
|---|---|---|---|---|
| 3.1 | Public pages at phone, tablet and desktop widths | ◐ | 6.3 | No horizontal scroll at 10 widths, 320–1920 px (Edge, emulated); screenshots reviewed at 390, 768, 1366 px (6.3). **Physical devices not tested**; owner's visual approval pending (3.6) |
| 3.2 | Client and admin portals at phone widths | ◐ | 6.3 | No horizontal scroll at 10 widths; screenshots reviewed at phone, tablet and desktop; cards/agenda on phones; bookings list as cards below 1280 px (C-10). **Physical devices not tested** |
| 3.3 | Cross-browser: Chrome, Edge, Safari, Firefox; Android, iOS | ◐ | 6.3 | Edge 158 and Firefox 161 tested (6.2 and 6.3). **Chrome, Safari, Android and iOS not tested**; needs real devices |
| 3.4 | WCAG 2.1 AA audit of public pages and booking form (keyboard, contrast, screen reader) | ◐ | 6.3 | Automated checks pass: labels, names, headings, alt text, contrast, skip link, focus, landmarks, status messages, reflow at 320 px, target size (WCAG 2.2 SC 2.5.8) on 32 pages (6.3). **Screen readers, a human keyboard walk-through, 200% zoom and text spacing not tested** |
| 3.5 | Performance: public pages about 3 s on mobile data | ◐ | 6.3/6.9 | Development server, first visit, throttled 1.6 Mbit/s, median of 3: public pages 1,279–1,451 ms, `/book` 1,550 ms (Turnstile deferred, C-06); 218–280 KB sent, ~120–127 KB with gzip. (The 6.2 figure of 34–95 KB was a cached repeat visit.) **Production measurement pending** |
| 3.6 | Owner's visual approval | ☐ | 6.3 | Screenshots and instructions ready ([PHASE_6_3_VISUAL_ACCESSIBILITY_REPORT.md](PHASE_6_3_VISUAL_ACCESSIBILITY_REPORT.md) §10); awaiting the owner |

## 4. Security and privacy

| # | Item | Status | Part | Notes |
|---|---|---|---|---|
| 4.1 | Admin 2FA, permissions, client isolation | ☑ | 6.4 | Tested. Focused review 28 Nov 2026: all 61 admin routes require the admin role; all but the 2FA setup page require 2FA ([SECURITY_AND_PRIVACY_SUMMARY.md](SECURITY_AND_PRIVACY_SUMMARY.md)) |
| 4.2 | HTTP security headers (CSP, HSTS, frame-ancestors, Referrer-Policy) | ◐ | 6.4 | S-01 fixed 28 Nov 2026 (`SecurityHeaders`, tested). A script-source CSP is still to do (S-13) |
| 4.3 | Neutral password-reset response (no account enumeration) | ☑ | 6.4 | S-02 fixed 28 Nov 2026 (`NeutralPasswordResetLinkResponse`, tested) |
| 4.4 | Production settings: `APP_ENV=production`, `APP_DEBUG=false`, log level | ☐ | 6.8 | S-03 |
| 4.5 | HTTPS, secure cookies, trusted proxies | ☐ | 6.7/6.8 | S-04 |
| 4.6 | Real Turnstile keys | 🔒 | 6.6 | S-05 |
| 4.7 | Account email verification on (`EMAIL_VERIFICATION_ENABLED=true`) | ☐ | 6.6 | S-06; after email works |
| 4.8 | Guest email confirmation on | ☑ | — | Default on since 25 Nov 2026 |
| 4.9 | Data retention and removal rules | 🔒 | 6.4/6.5 | S-07 / D-13 |
| 4.10 | Privacy notice covers all personal data, including audit IPs and email logs | 🔒 | 6.5 | S-08; legal review |
| 4.11 | Breached-password check decision | 🔒 | 6.4 | S-09 |
| 4.12 | Admin 2FA recovery procedure documented | ☑ | 6.10 | [INSTALLATION_AND_DEPLOYMENT.md](INSTALLATION_AND_DEPLOYMENT.md) §8 |
| 4.13 | Applicable data-protection law confirmed | 🔒 | 6.5 | D-13 |

## 5. Company content and configuration

| # | Item | Status | Part | Notes |
|---|---|---|---|---|
| 5.1 | Company name and identity on every page and email | ☑ | — | **Insight Eye Services** (official name from the client, 29 Nov 2026; replaced the working name AcuVista). Logo still a text placeholder (5.4) |
| 5.2 | Formal approval of vision, mission, values, objectives, motto | 🔒 | 6.5 | Owner-supplied working content |
| 5.3 | Real contact details (email, phone, address, hours) | 🔒 | 6.5 | Placeholders now |
| 5.4 | Official logo (+ light version) and favicon | 🔒 | 6.5 | Text logo now |
| 5.5 | Real photographs with consent records | 🔒 | 6.5 | Placeholders now |
| 5.6 | Page copy reviewed (home, services, who we serve, how it works, FAQ) | 🔒 | 6.5 | Developer-written |
| 5.7 | Final services list (D-02) | ☑ | 6.5 | Client catalogue (29 Nov 2026): 5 core screening services and 4 data and reporting services, the client's wording. Live site: run the services seeder once (installation guide) |
| 5.8 | Privacy policy and terms approved; `LEGAL_PAGES_DRAFT=false` | 🔒 | 6.5 | — |
| 5.9 | Booking rules confirmed (cancellation window, reminder timing, feedback window) | 🔒 | 6.5 | Settings page |

## 6. Email and external integrations

| # | Item | Status | Part | Notes |
|---|---|---|---|---|
| 6.1 | Choose a transactional email provider | 🔒 | 6.6 | Possible cost |
| 6.2 | Configure the mailer and sender (`MAIL_*`); no credentials in code | ☐ | 6.6 | — |
| 6.3 | Domain email authentication (SPF, DKIM, DMARC) | ☐ | 6.6 | Needs domain |
| 6.4 | Test every email end to end (inbox, spam folder, links) | ☐ | 6.6 | — |
| 6.5 | Cloudflare Turnstile keys | 🔒 | 6.6 | Free |
| 6.6 | Decide whether contact enquiries are also stored | 🔒 | 6.6 | S-11 |

## 7. Hosting and domain

| # | Item | Status | Part | Notes |
|---|---|---|---|---|
| 7.1 | Choose hosting (PHP 8.5, MySQL 8, queue worker, cron, HTTPS, SSH) | 🔒 | 6.7 | Cost |
| 7.2 | Register or point the domain; DNS | 🔒 | 6.7 | Cost |
| 7.3 | Production database (credentials held by the client) | 🔒 | 6.7 | — |
| 7.4 | PHP limits: `upload_max_filesize=20M`, `post_max_size=200M`, `max_file_uploads=50`, `memory_limit=512M`; GD and EXIF extensions | ☐ | 6.7 | — |
| 7.5 | TLS certificate and HTTPS redirect | ☐ | 6.7 | — |
| 7.6 | Version control (Git) and a private repository | 🔒 | 6.7/6.8 | Owner approval |

## 8. Production deployment

| # | Item | Status | Part | Notes |
|---|---|---|---|---|
| 8.1 | Production `.env` (`APP_KEY`, `APP_URL`, DB, mail, `COMPANY_*`, switches) | ☐ | 6.8 | See audit §5 settings table |
| 8.2 | `composer install --no-dev --optimize-autoloader`; `npm ci && npm run build` | ☐ | 6.8 | — |
| 8.3 | `php artisan migrate --force`; seed roles, services, gallery categories (no demo users) | ☐ | 6.8 | `DatabaseSeeder` skips demo users in production |
| 8.4 | `storage:link`; `config:cache`, `route:cache`, `view:cache` | ☐ | 6.8 | — |
| 8.5 | Supervised queue worker; cron `schedule:run` every minute | ☐ | 6.8 | — |
| 8.6 | Create real administrator accounts (`app:create-admin`); 2FA set up | ☐ | 6.8 | — |
| 8.7 | Deployment and rollback procedure written | ☐ | 6.8 | — |

## 9. Backups and monitoring

| # | Item | Status | Part | Notes |
|---|---|---|---|---|
| 9.1 | Daily database backups, kept ≥ 30 days, stored off the server | ☐ | 6.9 | NFR §8 |
| 9.2 | Backups of uploaded files (gallery, consent scans) | ☐ | 6.9 | — |
| 9.3 | Restore tested | ☐ | 6.9 | §7 requires it |
| 9.4 | Error, failed-job and failed-email monitoring and alerts | ☐ | 6.9 | F-15 |
| 9.5 | Uptime monitoring and agreed target | 🔒 | 6.9 | — |

## 10. Live acceptance testing

| # | Item | Status | Part | Notes |
|---|---|---|---|---|
| 10.1 | Guest journey on the live site with real email | ☐ | 6.9 | — |
| 10.2 | Client registration, verification, portal actions | ☐ | 6.9 | — |
| 10.3 | Admin journey: every status, scheduling, reminders, completion, outcomes, feedback | ☐ | 6.9 | — |
| 10.4 | Gallery upload, consent, publish on the live site | ☐ | 6.9 | — |
| 10.5 | Reports and CSV export | ☐ | 6.9 | — |
| 10.6 | Acceptance signed off by the client | ☐ | 6.9 | §9 Phase 6 criterion |

## 11. Handover and maintenance

| # | Item | Status | Part | Notes |
|---|---|---|---|---|
| 11.1 | Administrator user guide | ☑ | 6.10 | [ADMIN_USER_GUIDE.md](ADMIN_USER_GUIDE.md); client and guest guide in [CLIENT_AND_GUEST_GUIDE.md](CLIENT_AND_GUEST_GUIDE.md) |
| 11.2 | Administrator training session | ☐ | 6.10 | §10 |
| 11.3 | Deployment and maintenance guide (updates, backups, restores, queue, logs) | ☑ | 6.10 | [INSTALLATION_AND_DEPLOYMENT.md](INSTALLATION_AND_DEPLOYMENT.md) |
| 11.4 | Transfer of source code, domain, hosting and email accounts to the client | ☐ | 6.10 | §10 |
| 11.5 | Secure hand-over of administrator credentials | ☐ | 6.10 | §10 |
| 11.6 | Support period and maintenance agreement | 🔒 | 6.10 | §10 "[TBC]" |
