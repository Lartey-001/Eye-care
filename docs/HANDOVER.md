# Handover Package: Insight Eye Services Booking & Management System

**Date:** 28 Nov 2026
**For:** the owner of Insight Eye Services, and whoever installs, operates or maintains the system
**Requirement source:** *Eye_Care_Booking_and_Management_System_Client_Review_v1.1*

---

## 1. System overview

A web application for requesting, managing and reporting on community eye-screening activities.

- **Public website:** company information, services, gallery and contact, plus a guided **booking request form** that needs no account. Guests confirm their email and can track their request.
- **Client portal:** people and organisations with an account follow their requests, answer proposed alternatives, cancel and give feedback.
- **Admin portal:** staff with mandatory two-factor sign-in review requests through nine statuses. They also handle:
  - scheduling with staff and clash warnings;
  - the calendar;
  - clients and organisations;
  - services;
  - the consent-controlled photo gallery;
  - email wording;
  - reports with CSV export;
  - settings;
  - the audit log.

**Technology:** Laravel 13 on PHP 8.5, MySQL, Blade templates, Tailwind CSS 4 and small vanilla JavaScript modules, built with Vite. Supporting packages:
- Laravel Fortify (authentication and 2FA);
- spatie/laravel-permission (roles);
- Intervention Image (photo processing).

There are no paid services. The only external services needed are an **email provider** and **Cloudflare Turnstile** (free).

**How it fits together:** the server renders the pages, and JavaScript only enhances them; every page works without it. Emails and photo processing run on a **queue worker**. Activity reminders run from the **scheduler** (cron). Details are in [ARCHITECTURE.md](ARCHITECTURE.md).

## 2. Documents in this package

| # | Document | Contents |
|---|---|---|
| 1 | This file, plus [ARCHITECTURE.md](ARCHITECTURE.md), [DATABASE_DESIGN.md](DATABASE_DESIGN.md), [API_AND_ROUTES.md](API_AND_ROUTES.md) | System overview and architecture |
| 2 | [MODULES_AND_FEATURES.md](MODULES_AND_FEATURES.md) | Every module and feature, with status |
| 3 | [ADMIN_USER_GUIDE.md](ADMIN_USER_GUIDE.md) | Administrator user guide |
| 4 | [CLIENT_AND_GUEST_GUIDE.md](CLIENT_AND_GUEST_GUIDE.md) | Client and guest user guide |
| 5–6 | [INSTALLATION_AND_DEPLOYMENT.md](INSTALLATION_AND_DEPLOYMENT.md) | Installation, deployment, updates, backups, background processes, environment configuration |
| 7 | [SECURITY_AND_PRIVACY_SUMMARY.md](SECURITY_AND_PRIVACY_SUMMARY.md) | Security and privacy summary |
| 8 | §4 below, plus [PRODUCTION_READINESS_CHECKLIST.md](PRODUCTION_READINESS_CHECKLIST.md) | Known limitations and outstanding external dependencies |
| 9 | [FINAL_QA_REPORT.md](FINAL_QA_REPORT.md), with [PHASE_6_2_QA_REPORT.md](PHASE_6_2_QA_REPORT.md) and [PHASE_6_3_VISUAL_ACCESSIBILITY_REPORT.md](PHASE_6_3_VISUAL_ACCESSIBILITY_REPORT.md) | Final testing and quality assurance |
| — | [TESTING_GUIDE.md](TESTING_GUIDE.md), [MANUAL_TESTING_CHECKLIST.md](MANUAL_TESTING_CHECKLIST.md), [tests/Browser/README.md](../tests/Browser/README.md), [TROUBLESHOOTING.md](TROUBLESHOOTING.md) | For developers and testers |

## 3. Readiness assessment

### 3.1 Completed and verified

- All public pages, the five-step booking form, guest confirmation and tracking.
- Client registration, sign-in, password reset, portal (bookings, proposals, cancellation, feedback, notifications, profile, organisations).
- Admin sign-in with mandatory 2FA and recovery codes.
- Booking management through all nine statuses, with rules, reasons, emails, status history and audit; administrative notes (FR-AD-11, added 28 Nov 2026).
- Scheduling with staff-clash protection; calendar; clients; organisations; staff; services.
- Gallery: consent records, upload, metadata removal, draft and publish, public viewer.
- Reports and both CSV exports; email templates and email log; settings; audit log.
- Responsive layout at 10 widths (320–1920 px); automated WCAG 2.1 AA checks; works without JavaScript.
- Security headers and a neutral password-reset response (added 28 Nov 2026).
- Test status: PHPUnit 623 tests, 2,372 assertions, 0 failures; browser suite 1,824 of 1,824 checks passed across 13 scenarios (Edge 158, Firefox 161, emulated widths); Pint clean; build clean; `composer audit` clean (29 Nov 2026).

### 3.2 Completed, awaiting external configuration

| Item | Needs |
|---|---|
| All emails (confirmation links, status updates, reminders, password reset, contact form) | An email provider and `MAIL_*` settings; domain SPF and DKIM |
| Client email verification | `EMAIL_VERIFICATION_ENABLED=true` after email works |
| Spam protection | Real Cloudflare Turnstile keys for the live domain |
| Photo processing, emails, reminders | A queue worker and a cron entry on the server |
| Company contact details, logo, photographs | Real details in Admin → Settings or `.env`; logo files; consented photos |
| Production security settings | `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, HTTPS |

### 3.3 Outstanding (known, not blocking a demonstration)

| Item | Type |
|---|---|
| **Service capacity enforcement** (Q-12): maximum participants shown but not enforced | Pending business decision |
| Data-retention rules (S-07) and confirmation of the applicable data-protection law | Owner and legal decision; then implementation |
| Contact-form enquiries are not stored (S-11); breached-password check (S-09) | Owner decisions |
| Full script-source Content-Security-Policy (S-13) | Hardening after deployment |
| Other minor and patch dependency updates (F-14). The Symfony security patches (S-14) **were applied on 28 Nov 2026**, and `composer audit` is clean | Routine maintenance; needs approval |
| **Data and Reporting Services are advertised, but the software does not implement them:** a results dashboard for schools, referral letters, per-student referral and follow-up tracking, and student-level analytics. The system has no student records. Its Reports module covers bookings and aggregate figures (people screened, referrals made) for administrators only | **Gap.** The services page presents these as the organisation's offerings, delivered under each school's agreed reporting arrangement, with a contact link. Building them would be a new, significant scope (student data, consent, school logins) needing client requirements and a privacy assessment |
| Who we serve, How it works and home page copy still describe individuals, workplaces, churches and communities alongside schools. The booking system supports all these request types | Client to confirm whether to keep the broader audience or narrow the copy to schools |
| Testing on physical phones and tablets, Safari, Chrome, screen readers | Needs devices or assistive technology |
| Email delivery to real inboxes | Needs the email provider |
| Owner's visual approval; acceptance sign-off; admin training | Owner |
| **Business rules built on development defaults awaiting client confirmation** ([REQUIREMENTS_CHECKLIST.md](REQUIREMENTS_CHECKLIST.md) §6): services catalogue supplied by the client on 29 Nov 2026 (D-02, done); booking fields (D-03), approval and assignment roles (D-05), cancellation window of 48 h (D-07), status rules (D-08, Q-01–Q-04), gallery categories (D-09), consent procedure (D-10), report figures (D-12), exports (D-14), one-day activities (Q-06), session timeout of 120 min (Q-11), password policy (Q-10) | Client confirmation. Most are configurable in Settings or `.env` |
| **Branding (29 Nov 2026):** official name **Insight Eye Services**, mission and vision from the client (exact wording). Still to confirm: the **motto** "Clearer Vision, Healthier Lives." (carried over from the earlier working identity), the draft **tagline**, the About-page introduction, the six values and six objectives (earlier working content), and the colour palette (kept from the earlier identity). The **logo** is a text placeholder; supply a logo file and set `COMPANY_LOGO` | Client confirmation / logo file |

### 3.4 Blocking handover or public launch

| Item | Blocks | Owner action |
|---|---|---|
| Privacy policy and terms are **drafts** | Public launch | Approve the texts (legal review), then `LEGAL_PAGES_DRAFT=false` |
| Placeholder contact details | Public launch | Enter the real email, phone and address |
| Email provider not configured | Live use: guests can't confirm requests without email | Choose a provider; set `MAIL_*` |
| Turnstile test keys | Live use: spam protection is not effective with test keys | Create free keys |
| Production `.env` and HTTPS | Live use | See the installation guide |

**For a demonstration** on a local or staging copy, none of these blocks anything. Emails can be read in `storage/logs/mail.log` with the log mailer. **For live use,** the five items in §3.4 must be done first.

## 4. Known limitations

- **Single admin role.** Every administrator can do everything. There is no admin-account management screen; create admins with `php artisan app:create-admin`.
- **Staff have no logins.** They receive emails only.
- **No online payments** and **no individual medical records**, by design.
- **Lost 2FA** for an admin needs server or database access ([INSTALLATION_AND_DEPLOYMENT.md](INSTALLATION_AND_DEPLOYMENT.md) §8).
- **Capacity** is not enforced (§3.3).
- **Emails** use the standard Laravel email layout with the company name. They have no custom branded design.
- **Not tested:** physical devices, Safari, Chrome (only Edge, which uses the same engine), screen readers, real email delivery, production performance and load.

## 5. Credentials and access

- No credentials are included in this package or in the code.
- The development `.env` holds local settings only. Production secrets are created on the server ([INSTALLATION_AND_DEPLOYMENT.md](INSTALLATION_AND_DEPLOYMENT.md) §3).
- The browser-test accounts in `tests/Browser/lib/env.mjs` exist only in the disposable `eye_care_testing` database. **Never create them on a live system.**
- The source code is not yet under version control (Git). Setting this up needs owner approval.
