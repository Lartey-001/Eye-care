# Final System Audit: Phase 6.1

**System:** AcuVista Eye Care Services, Booking & Management System
**Audit date:** 25 Nov 2026 (development environment)
**Primary reference:** *Eye_Care_Booking_and_Management_System_Client_Review_v1.1.docx* (Version 1.1, 20 Nov 2026), found at `Documents/Development/Project Requirement/` and read in full (sections 1–13).
**Supersedes:** the preliminary audit `docs/SYSTEM_AUDIT.md` (24 Nov 2026).
**Changes made during this audit:** documentation only. No application code, data, database or configuration was changed.

### How to read the evidence

| Evidence type | Meaning |
|---|---|
| **Tested** | Covered by automated feature or unit tests that pass (PHPUnit, dedicated MySQL test database `eye_care_testing`) |
| **Inspected** | Code read during this audit; behaviour inferred from the code |
| **Observed** | Seen working in a browser (headless Microsoft Edge screenshots) |
| **Not verified** | Not tested and not observed; needs checking in a later part |

### Classification key

| Status | Meaning |
|---|---|
| **Complete** | Implemented and supported by tests or other evidence |
| **Partially Complete** | Some functionality exists; important parts are outstanding |
| **Not Implemented** | Missing |
| **Needs Verification** | Implementation exists but its behaviour is not adequately tested (mostly browser-side JavaScript and visual behaviour) |
| **External Configuration Required** | Implementation exists but needs an external service, credential, domain or server setup |

---

## 1. Executive summary

- **Functional build:** complete for the first release. Every module in §4 of the requirements document is built: public website, booking requests, client portal, administration portal, gallery, notifications, and the booking status workflow (§5). The server-side behaviour is covered by **610 automated tests (2,296 assertions), all passing** on 25 Nov 2026.
- **The system is not production-ready.** The main gaps are:
  1. **Email is not delivered.** `MAIL_MAILER=log`: every notification is written to a local file. Several features (guest confirmation, account verification, password reset, all status emails) only work for real users once a provider is configured.
  2. **External services are not set up:** spam check (Cloudflare Turnstile test keys), hosting, domain, HTTPS, queue worker and scheduler, backups.
  3. **Content is incomplete:** contact details, logo and photographs are placeholders; the privacy policy and terms are drafts; the AcuVista statements are working content supplied by the owner and still need formal management approval.
  4. **Several non-functional requirements have not been verified:** cross-browser and device testing, performance, WCAG 2.1 AA accessibility, and browser-side JavaScript behaviour.
  5. **Undecided policies:** data retention and deletion (§7, D-13) and applicable data-protection law.
- **Two small functional gaps** were found against the requirements:
  - booking **administrative notes** have a database column but no screen;
  - a service's capacity is displayed but not enforced.
- **Security:** the foundations are solid (2FA, permissions, record isolation, validation, upload handling, audit log). Two findings are recorded for Part 6.4: there are **no HTTP security headers**, and **the password-reset form reveals whether an email address has an account**.

**Overall assessment:** of the **104 requirement lines** in §3:
- **73 are complete**.
- **25** are implemented but need external setup (11), browser verification (8), or finishing work (6).
- **5 are not implemented**: 2 of them by decision, plus retention rules, the data-protection review and the handover guide.
- **1** is an administrator procedure.

Nothing that depends on email or external services works for real users yet. **Production readiness: not ready.** The remaining work is in Parts 6.2–6.10.

---

## 2. System overview

| Item | Value |
|---|---|
| Application | One Laravel monolith serving the public website, client portal (`/account`) and administration portal (`/admin`), as recommended in §6 |
| Users | Public visitors and guests; clients (role `client`); administrators (role `admin`, 18 permissions, mandatory 2FA). No staff logins (D-06 default) |
| Size | 97 application routes · 18 migrations · 19 application tables · 18 models · 37 controllers · 19 form requests · 14 services · 11 notifications · 1 job · 2 policies · 110 Blade views · 11 JavaScript modules · 62 test classes / 610 tests |
| Environment audited | Windows development machine, PHP 8.5.0, MySQL 8.0.46, Node 24.20, `APP_ENV=local` |

---

## 3. Original requirements assessment

Each line of the requirements document is listed with its status and evidence. "R-" numbers are assigned here for reference.

### 3.1 Users and access (§3)

| # | Requirement | Status | Evidence / files | Outstanding |
|---|---|---|---|---|
| R-01 | Public visitors: view information, services, contact, published gallery; submit a request; track by reference; reach login/registration | Complete | Tested: `PublicSite/*`, `Booking/*`, `Auth/*` | — |
| R-02 | Clients: own bookings, statuses, details, respond to alternatives, profile, manage eligible requests | Complete | Tested: `Portal/ClientBookingsTest`, `ClientProfileTest`; `Client\*Controller`, `BookingPolicy` | — |
| R-03 | Administrators: protected portal with 2FA; manage bookings, clients, organisations, staff, schedules, reports, notifications, settings, gallery | Complete | Tested: `Auth/TwoFactorAuthenticationTest`, `Workflow/*`, `Admin/*`, `Gallery/*`; middleware `EnsureTwoFactorEnabled` | — |
| R-04 | Assigned staff (optional role): view assigned activities | Not Implemented | By decision D-06 (default: no staff logins). Staff are records that receive reminder emails | Client decision D-06 |
| R-05 | Clients access only their own records | Complete | Tested: `ClientBookingsTest`, `ClientNotificationsTest`, `FeedbackTest`, `GuestBookingJourneyTest`; `BookingPolicy`, `OrganisationPolicy` | — |

### 3.2 Public website (§4.1)

| # | Requirement | Status | Evidence / files | Outstanding |
|---|---|---|---|---|
| R-06 | Home: introduction, key messages, calls to action | Complete | Tested: `HomePageTest`, `BrandingTest`; observed (Edge, 320–1280 px) | Copy is developer-written; impact figures use real data only |
| R-07 | About: background, mission, vision, experience | Partially Complete | Tested: `AboutPageTest`. Statements in `config/eyecare.php` | Statements are owner-supplied working content, **management approval pending**; "experience" content not supplied |
| R-08 | Services | Complete | Tested: `ServicesPageTest`; driven by the `services` table | Final service list (D-02); development database contains a sample service (F-23) |
| R-09 | Who we serve | Complete | Tested: `PublicPagesTest` | Developer-written copy |
| R-10 | How it works | Complete | Tested: `PublicPagesTest` | Developer-written copy |
| R-11 | Gallery: approved photographs | Complete | Tested: `GalleryPageTest`, `GalleryManagementTest` | No real photographs yet |
| R-12 | Contact: contact information and enquiry channel | Partially Complete / External Configuration Required | Tested: `ContactFormTest` (enquiry emailed, not stored, Q-07) | **Contact details are placeholders**; enquiries are only delivered once email is configured |
| R-13 | Book a screening entry point | Complete | Tested: `BookingFormTest` | — |
| R-14 | Track a request by reference + email, without login | Complete | Tested: `TrackingTest` (8), `GuestBookingJourneyTest` | — |
| R-15 | Login and registration | Complete | Tested: `AuthenticationTest`, `RegistrationTest` | — |
| R-16 | Privacy policy and terms of use | Partially Complete | Tested: pages render (`PublicPagesTest`) | Draft text (`LEGAL_PAGES_DRAFT=true`); **legal review and applicable law (D-13)** |

### 3.3 Booking request module (§4.2)

| # | Requirement | Status | Evidence / files | Outstanding |
|---|---|---|---|---|
| R-17 | Guided five-stage form (type, service, date/location, contact, review) | Complete (server) / Needs Verification (browser) | Tested: `BookingFormTest`, `BookingSubmissionTest`. Step-by-step navigation is `resources/js/modules/booking-form.js` (no automated JS tests) | Browser check of step navigation (6.2/6.3) |
| R-18 | Only relevant fields shown; individual requests not burdened with organisation fields | Complete (server) / Needs Verification (browser) | Tested: organisation fields ignored server-side for individuals. Field hiding is JavaScript | Browser check |
| R-19 | Group requests capture organisation name, type, contact, location, participants | Complete | Tested. The organisation type is derived from the request type (`RequestType::organisationType()`) | — |
| R-20 | Review summary before submit | Needs Verification | Summary filled by JavaScript (`data-review`); without JavaScript the form shows all steps and asks the user to check them | Browser check |
| R-21 | Unique booking reference (EC-YYYY-NNNN), shown on screen and in the email | Complete | Tested: `BookingReferenceGeneratorTest` (row-locked sequence), `GuestBookingJourneyTest` | — |
| R-22 | Rate limiting on submissions | Complete | Tested: `BookingSubmissionTest::test_submissions_are_rate_limited` (5 per 10 min, 20 per day per IP) | — |
| R-23 | Spam check (Turnstile or similar) | External Configuration Required | Tested with faked responses (`TurnstileVerifier`, fails closed). Uses **Cloudflare test keys** | Real keys (free Cloudflare account) |
| R-24 | Email verification for guest requests before the review queue | Complete (code) / External Configuration Required (delivery) | Tested: `GuestVerificationTest` (12), `GuestBookingJourneyTest` (15). On by default since 25 Nov 2026; links can be re-sent | Real email delivery |
| R-25 | Guest requests linked automatically to an account later created with the same **verified** email | External Configuration Required | Tested: `GuestBookingLinkingTest`. Only runs once an account email is confirmed, and **account email verification is off** (O-01) | Email delivery + `EMAIL_VERIFICATION_ENABLED=true` |

### 3.4 Client portal (§4.3)

| # | Requirement | Status | Evidence / files | Outstanding |
|---|---|---|---|---|
| R-26 | Dashboard with booking summary | Complete | Tested: `AccessControlTest`, `ClientBookingsTest`; `client/dashboard.blade.php` | — |
| R-27 | New booking request | Complete | "New request" opens `/book` with the account email enforced (tested) | — |
| R-28 | My bookings with status, reference, date | Complete | Tested | — |
| R-29 | Booking details with status timeline | Complete | Tested | — |
| R-30 | Accept/decline an alternative | Complete | Tested (portal and signed email link) | — |
| R-31 | Cancel within agreed rules | Complete | Tested: 48 h window (D-07 default), re-checked on the locked row | Rule confirmation (D-07) |
| R-32 | Profile and organisation management | Complete | Tested: `ClientProfileTest` | — |
| R-33 | Feedback on completed activity | Complete | Tested: `FeedbackTest` | — |
| R-34 | Notifications/messages about progress | Complete | Tested: `ClientNotificationsTest` (in-portal messages, unread badge) | — |

### 3.5 Administration portal (§4.4)

| # | Requirement | Status | Evidence / files | Outstanding |
|---|---|---|---|---|
| R-35 | Dashboard: totals, pending, awaiting response, confirmed, completed, clients | Complete | Tested: `CalendarAndDashboardTest` | — |
| R-36 | Booking management: review, approve, decline, propose, reschedule, postpone, update, reason for each change | Complete | Tested: `AdminBookingActionsTest`, `BookingWorkflowTest`, `BookingLifecycleTest` | — |
| R-37 | Client and organisation management with contacts and full booking history | Complete | Tested: `ClientManagementTest`, `OrganisationManagementTest` | — |
| R-38 | Scheduling calendar with overlapping-staff warning | Complete | Tested: `SchedulingAndConflictsTest`, `CalendarAndDashboardTest` | Visual check of the calendar |
| R-39 | Staff management | Complete | Tested: `StaffManagementTest` | — |
| R-40 | Screening outcomes (aggregate only) | Complete | Tested: `ScreeningOutcomeTest` | Figures to record (D-12) |
| R-41 | Reports with export | Complete | Tested: `ReportsTest` (CSV, formula-injection protection) | Requirements and format confirmation (D-14) |
| R-42 | Notification templates and log of what was sent | Complete | Tested: `EmailTemplatesTest` (requester emails editable; staff/admin emails standard) | — |
| R-43 | Audit log of significant actions (status changes, deletions, gallery publication) | Complete | Tested: `AuditLogTest` and audit assertions in the Phase 5b tests | — |
| R-44 | Settings | Complete | Tested: `SettingsTest` | — |

### 3.6 Gallery (§4.5)

| # | Requirement | Status | Evidence / files | Outstanding |
|---|---|---|---|---|
| R-45 | Responsive image grid | Complete / Needs Verification (devices) | Tested markup; observed in screenshots | Device testing |
| R-46 | Optional categories/filters | Complete | Tested: `GalleryPageTest` | Categories (D-09) |
| R-47 | Captions and optional event date/location | Complete | Tested (per-photo "show event details" switch) | — |
| R-48 | Lightbox viewing | Needs Verification | `resources/js/modules/lightbox.js`; no automated JS tests | Browser check |
| R-49 | Only published images appear publicly | Complete | Tested (also requires processing to be finished) | — |
| R-50 | Upload one or more photographs | Complete | Tested: `GalleryUploadTest` (up to 40 per batch) | Server PHP upload limits in production |
| R-51 | Title, caption, category, event details | Complete | Tested | — |
| R-52 | Consent record (obtained, by whom, date, minors pictured, signed-form reference) | Complete | Tested: `ConsentRecordsTest` | Consent procedure approval (D-10) |
| R-53 | No publication until consent is complete | Complete | Tested; enforced server-side in `GalleryPublisher` (single, bulk, automatic) | — |
| R-54 | Hidden metadata including GPS removed on upload | Complete | Tested with a real GPS-tagged JPEG (`GalleryImageProcessingTest`) | — |
| R-55 | Preview before publishing | Complete | Tested (edit page shows the processed image; drafts are not public) | — |
| R-56 | Publish, unpublish, edit, remove | Complete | Tested | — |
| R-57 | Suitable formats, size limits, generated display sizes | Complete | Tested (JPEG/PNG/WebP, 20 MB, 300×200 minimum; WebP 2000 px and 640 px) | — |
| R-58 | Images must not reveal health or contact information | Not enforceable in software | Administrator procedure; consent and review screens remind them | Procedure in the admin guide (6.10) |

### 3.7 Notifications (§4.6)

| # | Requirement | Status | Evidence / files | Outstanding |
|---|---|---|---|---|
| R-59 | Request submitted → requester | Complete (code) / External Configuration Required | Tested (fakes); logged in `notification_logs` | Mail provider |
| R-60 | New request → administrators | Complete (code) / External Configuration Required | Tested (after email confirmation) | Mail provider |
| R-61 | Alternative proposed → requester (accept/decline) | Complete (code) / External Configuration Required | Tested (signed links) | Mail provider |
| R-62 | Status changed → requester, with reason | Complete (code) / External Configuration Required | Tested | Mail provider |
| R-63 | Reminder 24–48 h before → requester and staff | Complete (code) / External Configuration Required | Tested: `ActivityRemindersTest` (48 h, hourly command) | Mail provider + production scheduler (cron) |
| R-64 | Activity completed → requester, invite feedback | Complete (code) / External Configuration Required | Tested (30-day signed feedback link) | Mail provider |
| R-65 | Email channel; SMS/WhatsApp optional | Complete (email) | SMS/WhatsApp out of scope (D-11) | — |

### 3.8 Statuses and workflow (§5)

| # | Requirement | Status | Evidence / files | Outstanding |
|---|---|---|---|---|
| R-66 | Exactly nine statuses with the stated meanings | Complete | Tested: `Unit/BookingStatusTest` | Rule confirmation (D-08) |
| R-67 | Only administrators confirm, schedule, decline, postpone, complete | Complete | Tested: permissions and `BookingWorkflow` | — |
| R-68 | Clients accept/decline alternatives and cancel within rules | Complete | Tested | — |
| R-69 | Reason required for Declined, Cancelled, Postponed, Did Not Proceed | Complete | Tested | — |
| R-70 | Completed, Declined, Cancelled final | Complete | Tested (81 transition pairs); Did Not Proceed also final (Q-02 default) | Q-02 confirmation |
| R-71 | Every change recorded with date, person and reason | Complete | Tested: `BookingWorkflowTest` | — |
| R-72 | Typical workflow (submit → review → confirm/propose → schedule → remind → complete → figures → feedback → gallery) | Complete | Tested end to end: `BookingLifecycleTest`, `GuestBookingJourneyTest` | — |

### 3.9 Technical architecture (§6)

| # | Requirement | Status | Evidence / notes |
|---|---|---|---|
| R-73 | Laravel monolith; Blade; Tailwind; vanilla JS ES modules with Vite; usable if a script fails | Complete | Inspected; progressive enhancement via `data-module` and the `js:` variant |
| R-74 | Admin portal with Filament "subject to agreement" | Complete (approved deviation) | Custom Blade admin approved 20 Nov 2026 (ARCHITECTURE §11) |
| R-75 | Breeze or Fortify; spatie/laravel-permission | Complete | Fortify 1.43, spatie 8.5 |
| R-76 | MySQL | Complete | MySQL 8.0.46 |
| R-77 | Laravel Storage for images; MySQL stores metadata only | Complete | Public disk for display images; private local disk for originals and consent scans |
| R-78 | Intervention Image for resizing and metadata removal | Complete | Intervention Image 4.4 (GD) |
| R-79 | Queues and Mail with a transactional provider | Partially Complete / External Configuration Required | Queues (database driver) and Mail are implemented; **no provider** |
| R-80 | Vite build tooling | Complete | Vite 8.3 |
| R-81 | Charts (Filament charts or Chart.js) | Complete (alternative) | Reports use dependency-free CSS bar charts; the dashboard uses figures, not charts |

### 3.10 Data areas (§6.3)

| # | Data area | Status | Notes |
|---|---|---|---|
| R-82 | Users and roles (login, account status, 2FA, role) | Complete | — |
| R-83 | Client profiles, organisations (several contacts, booking history) | Complete | — |
| R-84 | Services: name, description, duration, capacity, availability | Partially Complete | Capacity (`max_participants`) is stored and displayed but **not enforced** on requests (only a global maximum); "availability" is an active/inactive switch, with no availability calendar |
| R-85 | Bookings: reference, requester, organisation, service, dates, venue, participants, status, **administrative notes** | Partially Complete | **`bookings.admin_notes` exists but no screen shows or edits it** (F-09) |
| R-86 | Booking history; staff and assignments; schedules; outcomes; feedback; notifications (delivery/read); gallery entries; audit log | Complete | — |

### 3.11 Security, privacy and operations (§7)

| # | Requirement | Status | Evidence / notes |
|---|---|---|---|
| R-87 | Authentication protects client and admin areas; admin 2FA | Complete | Tested |
| R-88 | Role-based authorisation; no access to others' records | Complete | Tested |
| R-89 | Server-side validation on important forms | Complete | Form requests everywhere; tested |
| R-90 | Passwords hashed; inactive sessions time out | Complete | bcrypt (12 rounds); `SESSION_LIFETIME=120` minutes (Q-11) |
| R-91 | Public forms rate-limited and spam-checked | Complete / External Configuration Required | Rate limits tested; Turnstile needs real keys |
| R-92 | Uploads: type and size checks, metadata removed, authorised users only | Complete | Tested |
| R-93 | Publication separate from upload; needs consent | Complete | Tested |
| R-94 | Audit log of significant admin actions | Complete | Tested |
| R-95 | Comply with applicable data-protection law; privacy notice | Not Implemented (decision) | Law not confirmed (D-13); privacy notice is a draft |
| R-96 | Consent, retention and removal procedures, including how long declined and cancelled requests are kept | Not Implemented | **No retention rules; nothing is deleted automatically** (F-07) |
| R-97 | HTTPS, secure configuration, access controls, daily backups, restore tested | External Configuration Required | Hosting not chosen (D-15) |

### 3.12 Non-functional requirements (§8) and launch (§9 Phase 6, §10)

| # | Requirement | Status | Notes |
|---|---|---|---|
| R-98 | Browsers and devices: Chrome, Edge, Safari, Firefox; desktop, tablet, Android, iOS | Needs Verification | Only Edge screenshots at 320–1280 px so far |
| R-99 | Performance about 3 s on mobile data; compressed, sized images | Needs Verification | Gallery images are WebP at fixed sizes; CSS and JS are small; not measured |
| R-100 | Accessibility WCAG 2.1 AA | Needs Verification | Labels, error descriptions, skip link, focus styles, reduced motion, contrast-checked palette. No audit yet |
| R-101 | Search visibility: titles, descriptions, sitemap, clean URLs | Complete | Tested: `SitemapAndSeoTest` |
| R-102 | Privacy-friendly analytics, if required | Not Implemented (decision) | Only if requested |
| R-103 | Agreed uptime; daily backups ≥ 30 days | External Configuration Required | — |
| R-104 | Admin training and user guide; handover of code, domain, hosting, email, credentials | Not Implemented | Part 6.10 |

**Count (R-01 to R-104, 104 requirement lines):**

| Status | Count | Lines |
|---|---:|---|
| Complete | 73 | All lines not listed below (includes approved alternatives R-74 and R-81, and R-91, whose spam check needs keys) |
| Complete in code; External Configuration Required to work for real users | 7 | R-24, R-59 to R-64 |
| Complete on the server; Needs Verification in the browser | 3 | R-17, R-18, R-45 |
| Partially Complete | 6 | R-07, R-12, R-16, R-79, R-84, R-85 |
| Needs Verification | 5 | R-20, R-48, R-98, R-99, R-100 |
| External Configuration Required | 4 | R-23, R-25, R-97, R-103 |
| Not Implemented | 5 | R-04 and R-102 (by decision), R-95, R-96, R-104 |
| Procedure, not software | 1 | R-58 |
| **Total** | **104** | |

---

## 4. Module-by-module audit

| Module | Main files | What was inspected | What was tested | Verdict |
|---|---|---|---|---|
| Accounts and authentication | `app/Actions/Fortify/*`, `FortifyServiceProvider`, `EnsureAccountIsActive`, `EnsureTwoFactorEnabled`, `resources/views/auth/*` | Registration (always client role), login with deactivation check, password reset and confirmation, 2FA enable/confirm/challenge/recovery codes, admins blocked from disabling 2FA | 71 tests in `Feature/Auth` | Complete. Email verification is off (O-01). Password reset reveals unknown emails (S-02) |
| Roles and permissions | `App\Enums\Permission` (18), `UserRole`, `RolesAndPermissionsSeeder`, policies | Code checks permissions, not role names | `RolesAndPermissionsTest`, `AccessControlTest`, permission cases in every admin test | Complete. Finer admin roles possible later (D-05) |
| Public website | `Public\*Controller`, `resources/views/public/*`, `components/site/*` | Pages, SEO tags, sitemap, error pages, contact form | 50 tests in `Feature/PublicSite` | Complete (functional). Content partly placeholder |
| Booking requests | `BookingRequestController`, `StoreBookingRequest`, `BookingRequestService`, `BookingReferenceGenerator`, `TurnstileVerifier`, `booking-form.js` | Validation, reference generation under a row lock, verification flow, repeat-submission guard | 81 tests in `Feature/Booking` | Complete (server); browser steps need verification |
| Booking workflow | `BookingWorkflow`, `BookingStatus`, `BookingActionController`, `AlternativeResponseController`, `StaffConflictChecker` | Every change goes through the workflow under a row lock; reasons; history; emails after commit | 72 tests in `Feature/Workflow` + 12 unit tests | Complete |
| Client portal | `Client\*Controller`, `BookingPolicy`, `OrganisationPolicy` | Ownership checks; cancellation window | 47 tests in `Feature/Portal` (with outcomes and audit) | Complete |
| Administration | `Admin\*Controller` (20) | Permission checks per action; audit entries | 47 tests in `Feature/Admin` + the workflow and gallery tests | Complete; admin notes missing (F-09) |
| Gallery | `GalleryUploadController`, `GalleryController`, `ConsentRecordController`, `GalleryImageProcessor`, `GalleryPublisher`, `ProcessGalleryImage` | Private originals, WebP re-encoding, consent rule, file deletion | 44 tests in `Feature/Gallery` | Complete; JavaScript upload previews not verified |
| Notifications | `app/Notifications/*`, `RecordNotificationDelivery`, `EmailTemplates`, `emails/*` | Queued after commit; logged; Markdown/HTML escaping of public input (`@mdtext`) | Notification tests across Booking, Workflow and Admin | Complete (code); delivery needs a provider |
| Reports | `BookingReport`, `CsvWriter`, `ReportController` | Two date bases; no contact details in the export; formula neutralisation | 8 tests | Complete |
| Settings and branding | `SiteSettings`, `config/eyecare.php`, `x-ui.logo` | Whitelisted overrides; cached; applied at boot and before jobs | `SettingsTest`, `BrandingTest`, `AboutPageTest` | Complete; content placeholders |
| Audit log | `AuditLogger`, `AuditLogController` | Who, what, old/new values, IP, user agent | `AuditLogTest` + per-module assertions | Complete |
| Scheduling and background work | `routes/console.php` (hourly `bookings:send-reminders`), database queue | Scheduler entry exists; jobs use `afterCommit` | Reminder command tested | Production cron and worker needed |

---

## 5. Guest booking assessment (verified, not assumed)

Checked against §4.1, §4.2 and §5. Evidence: code inspected (`BookingRequestController`, `BookingRequestService`, `TrackingController`, `GuestBookingLinker`, the views and routes) and the 15-test `GuestBookingJourneyTest` plus `GuestVerificationTest`, `TrackingTest` and `BookingSubmissionTest`, all run and passing on 25 Nov 2026.

| Step | Status | Evidence |
|---|---|---|
| Visit, browse services, start a request without an account | Complete | Tested |
| Submit with validation; nothing stored on invalid input | Complete | Tested |
| Success page with reference; states it is a request, not a booking | Complete | Tested |
| Status stays Pending Review; never auto-confirmed | Complete | Tested |
| Email confirmation before the admin queue (on by default) | Complete (code) / External Configuration Required | Tested; real delivery needs a provider |
| New confirmation link (tracking page): replaces the old one, restarts the 7 days, goes only to the request's address, 2-minute cool-down, 5 per hour per IP, 5 per day per reference | Complete | Tested |
| Repeat submission from the same browser within 10 minutes shows the first request; other visitors never see it | Complete | Tested |
| Tracking needs reference **and** email; same answer for any mismatch; rate-limited | Complete | Tested |
| One guest cannot see another's booking or use another's token; no portal access | Complete | Tested |
| A guest using a registered client's email never reaches that client's records | Complete | Tested |
| Admins see guest requests (with a guest filter), contact details, and process them through the normal workflow and emails | Complete | Tested |
| Linking to an account created later with the same verified email | External Configuration Required | Needs account email verification on (O-01) and email delivery |

**Limitations:**
- The guest journey has not been walked through in a real browser with real email delivery. It can be tested locally using `storage/logs/mail.log`.
- Unconfirmed requests are never deleted (F-07).
- The development database contains requests and data created during development.

---

## 6. Technical architecture

### 6.1 Stack

| Layer | Technology (installed version) |
|---|---|
| Language / framework | PHP 8.5.0 · Laravel 13.40.0 |
| Authentication | Laravel Fortify 1.43 (headless; own Blade views); TOTP 2FA with recovery codes |
| Authorisation | spatie/laravel-permission 8.5 (roles `admin`, `client`; 18 permissions) + policies |
| Database | MySQL 8.0.46. Separate test database `eye_care_testing`, enforced by a guard in `tests/TestCase.php` |
| Frontend | Blade components (`x-layouts.*`, `x-ui.*`, `x-form.*`, `x-site.*`), Tailwind CSS 4.3, vanilla JavaScript ES modules (11, loaded per `[data-module]`), no Alpine/Livewire |
| Fonts | Inter and Manrope, self-hosted at build time through the Laravel Vite plugin (Bunny Fonts) |
| Build | Vite 8.3, laravel-vite-plugin 3.2, @tailwindcss/vite 4.3 |
| Images | Intervention Image 4.4 with GD |
| Background work | Database queue; jobs and notifications dispatched after commit; scheduler (hourly reminders) |
| Email | Laravel Mail/Notifications, Markdown templates; `log` mailer locally (`storage/logs/mail.log`); provider to be chosen |
| Storage | `public` disk (processed gallery images, via `storage:link`); `local` private disk (originals awaiting processing, consent scans) |
| Testing | PHPUnit 12.5; feature tests with factories; MySQL test database |
| Development tools (not deployed) | Laravel Boost, Pail, Pint, Faker, Mockery, Collision |

### 6.2 How the components interact

1. **Requests** go through route groups:
   - public;
   - `auth` + `verified` + `role:client` for `/account`;
   - `role:admin` + `two-factor.enforced` for `/admin`.

   `EnsureAccountIsActive` signs out deactivated users.
2. **Controllers** stay thin. Validation is in form requests, and business rules are in services. `BookingWorkflow` is the only path for status changes: it locks the row, checks the transition, writes the history and audit entry, and queues emails after commit.
3. **Notifications** are queued. `RecordNotificationDelivery` writes each email to `notification_logs`, and `BookingUpdate` posts in-portal messages. `EmailTemplates` applies the administrators' wording.
4. **Gallery uploads** store the originals privately. `ProcessGalleryImage` creates the WebP versions and deletes the original. `GalleryPublisher` enforces the consent rule.
5. **Configuration** lives in `config/eyecare.php`. `SiteSettings` applies the database overrides at boot and before each job.

### 6.3 Dependencies

- **Production:** laravel/framework, laravel/fortify, laravel/tinker, spatie/laravel-permission, intervention/image. All used; no unnecessary production dependency.
- **Security advisories:** `composer audit` and `npm audit` found none (24 Nov 2026).
- **Outdated:** minor and patch releases are available:
  - PHP packages: framework 13.44.1, fortify 1.44.0, tinker 3.2.0, pint, pail, collision, pao;
  - JavaScript packages: vite 8.3.8, tailwindcss 4.3.5, laravel-vite-plugin 3.2.1, concurrently 10.0.7.

  PHPUnit 13 is a major release. Updating is a dependency change and needs approval; recommended in 6.2 or 6.4.
- **`@laravel/multiplex`** is listed as an optional dependency from the Laravel starter files and is not installed or used. Harmless.

### 6.4 Approved deviations from the document

| Document | Implemented | Status |
|---|---|---|
| Filament admin (subject to agreement) | Custom Blade admin | Approved 20 Nov 2026 |
| Filament charts or Chart.js | CSS bar charts in reports (no new dependency) | Developer choice, documented |
| Optional staff role | Staff records without logins | D-06 default |

---

## 7. Security and privacy findings (initial; for Part 6.4)

**Positive findings:**
- Mandatory admin 2FA that admins cannot disable or replace.
- Permission checks on every admin action, and ownership policies for clients.
- Row locks on status changes.
- Hashed one-time tokens; signed, expiring links.
- Rate limits on login, 2FA, booking, tracking, verification, re-sent links and contact.
- Server-side validation everywhere.
- CSRF protection on all forms.
- Upload type, size and dimension checks, with re-encoding that removes metadata.
- Private storage for consent scans and originals.
- HTML **and** Markdown escaping of public input in emails.
- CSV formula-injection protection.
- Audit log.
- Strict Eloquent models outside production.
- A test-database guard.

| # | Finding | Severity | Evidence | Recommendation (part) |
|---|---|---|---|---|
| S-01 | No HTTP security headers (Content-Security-Policy, Strict-Transport-Security, X-Frame-Options / frame-ancestors, Referrer-Policy, Permissions-Policy) | High | Inspected `bootstrap/app.php`: none set | Add middleware or server configuration (6.4) |
| S-02 | **Password reset reveals whether an email has an account** ("We can't find a user with that email address.") | Medium | Verified: the password broker returns `passwords.user` for an unknown address, and Fortify shows it as a validation error | Use the same neutral message for both cases (6.4) |
| S-03 | Development settings: `APP_DEBUG=true`, `APP_ENV=local`, `LOG_LEVEL=debug` | Blocker in production | `.env` | Production `.env` (6.8) |
| S-04 | Secure cookies not set (`SESSION_SECURE_COOKIE`); no HTTPS enforcement or trusted proxies | Blocker in production | `config/session.php`, `bootstrap/app.php` | Host-dependent (6.7/6.8) |
| S-05 | Turnstile test keys; spam protection is not effective | Blocker | `config/services.php` | Real keys (6.6) |
| S-06 | Account email verification off (O-01) | Blocker | `EMAIL_VERIFICATION_ENABLED=false` | Turn on after email works (6.6) |
| S-07 | No data retention or removal rules (personal data, unconfirmed requests, logs, deactivated accounts) | High | No pruning in code | Decision D-13, then implement (6.4/6.5) |
| S-08 | Logs contain personal data: audit IPs and user agents, the email log; locally, `mail.log` holds full emails including live tokens | Medium | `AuditLogger`, `config/logging.php` | Disclose in the privacy notice; production uses a provider, not the mail log; log retention (6.4) |
| S-09 | No breached-password check (Q-10: it calls an external service) | Low | `AppServiceProvider` | Decide in 6.4 |
| S-10 | No admin screen to reset another admin's lost 2FA; only database access or the `app:create-admin` command | Medium | `TROUBLESHOOTING.md` | Document the recovery procedure (6.10) |
| S-11 | Contact enquiries are only emailed; lost if delivery fails | Medium | Q-07 | Decide whether to store them |
| S-12 | Registration reveals that an email is already registered (inherent to sign-up forms) | Low | Laravel default | Accept, or revise in 6.4 |

---

## 8. Company configuration and branding

| Item | State | Source / location | Approval |
|---|---|---|---|
| Company name, short name | AcuVista Eye Care Services / AcuVista, shown everywhere (tested) | `config/eyecare.php` · Settings | Working company name chosen by the owner (24 Nov 2026) |
| Motto, vision, mission, 6 values, 6 objectives, brand promise, positioning | Implemented | `config/eyecare.php` (`company`, `about`) | **Proposed statements supplied by the owner as working content; formal management approval not yet recorded** |
| Contact email, phone, address, hours | **Placeholders**: info@example.com, +233 00 000 0000, "Office address to be confirmed", "Monday to Friday, 8:00 to 17:00" | `.env` `COMPANY_*` · Settings | Real details needed |
| Logo and favicon | **Temporary text logo** and favicon (navy eye mark); not an official logo | `x-ui.logo`, `public/favicon.svg` | Official logo needed |
| Photographs | **Placeholders** (gradient panels) | `x-site.photo` | Real photographs with consent needed |
| Colours and fonts | Navy, teal, aqua, soft white, slate; Inter and Manrope | `resources/css/app.css` | Provided by the owner |
| Page copy (home, services intro, who we serve, how it works, FAQ, "Who we are") | Developer-written | `resources/views/public/*` | Review by management |
| Services list | 4 seeded services + 1 sample service in the development database only | `ServicesSeeder` | D-02 |
| Privacy policy and terms | Draft, with a "draft" notice | `LEGAL_PAGES_DRAFT=true` | Legal review (D-13) |
| Page titles and metadata | Company name in titles and Open Graph (tested) | `x-layouts.base` | — |
| Client and admin interfaces | Same logo and identity (tested); email header, footer and sender name use the company name | — | — |
| Two-factor app label | Follows the company name for new setups; existing setups still show "Laravel" | `app.name` | Inform administrators |

---

## 9. UI and responsive design observations

- **Observed in headless Edge (24–25 Nov 2026):**
  - home, About, contact and sign-in pages at 320, 360, 390, 700 and 1280 px;
  - no horizontal scrolling;
  - header fixed on 24 Nov (the hidden button was overriding `hidden`).
- **Not observed in a browser:**
  - the client and admin portals at phone widths (rendering is covered by tests);
  - the booking form's step-by-step behaviour;
  - the gallery lightbox and upload previews;
  - the calendar, modals and dropdowns;
  - Safari, Firefox and real mobile devices.
- **Accessibility:**
  - groundwork is in place: labels, `aria-describedby`/`aria-invalid`, skip link, focus outlines, reduced motion, colour contrast checked for the brand tokens;
  - no audit with assistive technology yet.

---

## 10. Technical debt and known issues

| # | Item | Severity | Recommendation |
|---|---|---|---|
| F-01 | No real email delivery | Blocker | 6.6 |
| F-02 | Guest email confirmation depends on F-01 | Blocker (via F-01) | 6.6 |
| F-03 | Account email verification off (O-01) | Blocker | 6.6 |
| F-04 | Turnstile test keys | Blocker | 6.6 |
| F-05 | Production settings, HTTPS, proxies, secure cookies | Blocker | 6.7/6.8 |
| F-06 | Queue worker, scheduler, PHP upload limits, `storage:link` on the server | Blocker | 6.8 |
| F-07 | No retention rules (S-07) | High | D-13 → 6.4/6.5 |
| F-08 | No security headers (S-01) | High | 6.4 |
| F-09 | **Booking administrative notes**: column `bookings.admin_notes` exists but is never shown or editable (§6.3 lists "administrative notes") | Medium | **Recorded as outstanding functional requirement FR-AD-11** (owner, 27 Nov 2026) |
| F-10 | Service capacity stored and displayed but not enforced on requests | Low | **Pending business-rule decision Q-12**; not implemented until decided (owner, 27 Nov 2026) |
| F-11 | Password-reset account enumeration (S-02) | Medium | 6.4 |
| F-12 | JavaScript modules have no automated tests (booking steps, review summary, lightbox, upload previews, navigation, auto-refresh, select-all) | Medium | **Addressed in 6.2:** browser regression scenarios kept in `tests/Browser` (owner approval 27 Nov 2026) |
| F-13 | No static analysis tool (e.g. Larastan) | Low | Optional; a dependency change needing approval |
| F-14 | Outdated minor/patch packages; PHPUnit major available | Low | Update with approval (6.2/6.4) |
| F-15 | No error monitoring or alerting | Medium | 6.9 |
| F-16 | No backups | Blocker | 6.9 |
| F-17 | No version control (Git) | Medium | Owner decision; recommended before 6.8 |
| F-18 | No administrator user guide or deployment/maintenance guide | Blocker for handover | 6.10 |
| F-19 | `docs/LEARNING_GUIDE.md` is historical (not maintained since Phase 1); `docs/SYSTEM_AUDIT.md` superseded by this report | Low | Keep as history or remove with approval |
| F-20 | Optional `@laravel/multiplex` listed but not installed | Low | Harmless |
| F-21 | Two-factor label "Laravel" on existing setups | Low | Inform administrators |
| F-22 | Contact enquiries not stored (S-11) | Medium | Decision |
| F-23 | Sample service "Laudantium ut dignissimos screening" (id 5) in the development database, created accidentally on 22 Nov 2026 by a factory call during development | Low (development only) | Delete or deactivate with approval |

---

## 11. Missing functionality (against the requirements document)

1. Booking **administrative notes** screen (F-09).
2. **Data retention and removal** rules (R-96).
3. Admin **user guide and training** (R-104).
4. Optional **staff logins** (R-04): not built by decision D-06.
5. **Analytics** (R-102): only if requested.
6. **Service capacity enforcement** (R-84): the requirement only asks for the data; enforcement would be new behaviour.

---

## 12. External dependencies

| Dependency | Needed for | Cost | Status |
|---|---|---|---|
| Transactional email provider (with domain authentication: SPF, DKIM, DMARC) | All emails, verification, password reset | Usually free tier or low cost | Not chosen |
| Cloudflare account (Turnstile) | Booking-form spam check | Free | Not created |
| Hosting (PHP 8.5, MySQL 8, queue worker, cron, HTTPS, PHP upload limits) | Going live | Paid | Not chosen |
| Domain name and DNS | Website address, email authentication | Paid (yearly) | Not chosen |
| Backup storage (off-server) | Daily backups, 30-day retention | Usually low cost | Not chosen |
| Error monitoring (optional) | Alerts | Free tier or paid | Not chosen |

---

## 13. Outstanding decisions

### 13.1 Blocking (needed before the related part can finish)

| Decision | Blocks | Owner |
|---|---|---|
| Email provider (and sender address) | 6.6, then email verification, guest confirmation, password reset | Owner (possible cost) |
| Domain name | 6.6 email authentication, 6.7, 6.8 | Owner (cost) |
| Hosting provider and production database arrangement | 6.7, 6.8 | Owner (cost) |
| Official contact details (email, phone, address, hours) | 6.5 | Management |
| Formal approval of vision, mission, values, objectives, motto | 6.5 | Management |
| Privacy policy and terms approval; applicable data-protection law (D-13) | 6.5, launch | Management / legal adviser |
| Data retention periods (D-13) | 6.4/6.5 | Management |
| Backup storage location | 6.9 | Owner |
| Git: version control before deployment | 6.8 | Owner |

### 13.2 Can be handled later or confirm the defaults

- Official logo and real photographs (the text logo works meanwhile).
- Final services list (D-02).
- Client decisions D-03 to D-12 and D-14; Q-01 to Q-11 (working defaults are in place and configurable).
- Whether to add booking administrative notes (F-09) and enforce service capacity (F-10).
- Whether to store contact enquiries (Q-07).
- Package updates; static analysis; browser test tooling.
- Analytics.
- Deleting the sample service in the development database (F-23).

---

## 14. Overall completion assessment

| Dimension | Assessment |
|---|---|
| Functional requirements (§3–§5) | **Built.** 2 small data-level gaps (admin notes, capacity enforcement) |
| Server-side quality | **Strong.** 610 tests passing; mutation checks performed for key safeguards in Phases 4–6 |
| Browser-side behaviour and accessibility | **Not yet verified** (6.2, 6.3) |
| Security | **Good foundation**; 2 code findings (headers, reset enumeration) and configuration items (6.4) |
| Content and branding | **Partial.** Identity in place; contact details, logo, photographs, legal text and approvals outstanding (6.5) |
| Integrations | **Not configured** (email, Turnstile) (6.6) |
| Hosting, deployment, backups, monitoring | **Not started** (6.7–6.9) |
| Handover documentation and training | **Not started** (6.10) |

**Production readiness: Not ready.** The application is a complete, well-tested build, but it cannot safely go live until Parts 6.4–6.9 are done.
