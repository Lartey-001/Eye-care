# Development Log

## Session 1 — 20 Nov 2026

### Part A: inspection, analysis and design (no application code changed)
- Inspected the project: Laravel 13.40.0, PHP 8.5.0, Composer 2.10.3, Node 24.20 / npm 11.19, Vite 8, Tailwind CSS 4, MySQL 8.0.46.
- Confirmed by dry run that Fortify 1.43, spatie/laravel-permission 8.5, Intervention Image 4.4 and Laravel Boost 2.10 install on this project.
- Wrote `REQUIREMENTS_CHECKLIST.md`, `ARCHITECTURE.md` and `DATABASE_DESIGN.md`.

### Decisions approved by the project owner
| Decision | Outcome |
|---|---|
| Admin portal | **Custom Blade** + vanilla JS. No Filament, Livewire or Alpine.js |
| Authentication | Fortify, with our own Blade views (Breeze rejected: it uses Alpine) |
| Test database | Separate MySQL database `eye_care_testing`; SQLite **not** enabled |
| Git | **Not yet.** No `git init`, commits or pushes without explicit approval; revisit after foundation, database and auth are tested |
| Laravel Boost | Approved, dev-only |
| Q-01 … Q-09 | Proposed defaults may be used for development; all remain pending client confirmation |

### Part B: Task 1.0 (environment) and Task 1.1 (test database) ☑
| Change | Where | Verified by |
|---|---|---|
| Enabled `gd` and `exif` (backup taken first) | `C:\tools\php85\php.ini` (outside project) | `php -m`; `gd_info()` shows JPEG/PNG/WebP support |
| Symfony security update (8.1.10 → 8.1.11 and related contracts) | `composer.lock` | `composer audit`: no advisories |
| Installed Laravel Boost 2.10 (dev) | `composer.json` (`require-dev`), `composer.lock`, `boost.json`, `.mcp.json`, regenerated `CLAUDE.md` and `AGENTS.md` | `php artisan list boost` |
| Created MySQL database `eye_care_testing` (utf8mb4) | MySQL server | `SHOW DATABASES` |
| Tests now use MySQL test DB | `phpunit.xml` | `TestDatabaseSafetyTest` passes |
| Safety guard against wrong DB | `tests/TestCase.php` | Ran with `DB_DATABASE=wrong_database_check` → aborted before any DB access |
| New docs | `TESTING_GUIDE.md`, `TROUBLESHOOTING.md`, `LEARNING_GUIDE.md` | — |

**Test result:** `php artisan test` → 4 passed, 5 assertions.

### Part C: Task 1.2 — authentication with Fortify ☑
| Change | Files |
|---|---|
| Installed `laravel/fortify` ^1.43 (runtime dependency) | `composer.json`, `composer.lock` |
| Ran `fortify:install` | `config/fortify.php`, `app/Providers/FortifyServiceProvider.php` (registered in `bootstrap/providers.php`), `app/Actions/Fortify/*` |
| Features: registration, password reset, **email verification**, profile/password update. 2FA deferred to Task 1.4. **Passkeys removed** (not in scope; their unpublished-to-DB migration deleted) | `config/fortify.php` |
| Home path `/dashboard` | `config/fortify.php` |
| Views registered; passkeys limiter removed | `FortifyServiceProvider.php` |
| Password policy: min 10, letters + numbers (Q-10) | `AppServiceProvider.php` |
| `User` implements `MustVerifyEmail` | `app/Models/User.php` |
| Migration: 2FA columns on `users` (unused until Task 1.4) | `database/migrations/2026_11_20_012839_add_two_factor_columns_to_users_table.php` (run on dev DB) |
| Blade components: auth layout, input, button, alert | `resources/views/components/…` |
| Pages: login, register, forgot/reset password, verify email, confirm password, temporary dashboard | `resources/views/auth/*`, `resources/views/dashboard.blade.php` |
| Route `/dashboard` (`auth`, `verified`) | `routes/web.php` |
| Built frontend assets | `npm run build` → `public/build` |
| 33 new tests in 5 files | `tests/Feature/Auth/*` |

**Test result:** 35 passed, 92 assertions. Mutation check on the password rule confirmed the test can fail.

**Notes:** Mail uses `MAIL_MAILER=log`, so emails (verification, reset) are written to `storage/logs/laravel.log` instead of being sent. A real provider is chosen at deployment (D-15). Auth page styling is interim; it moves onto the design system in Task 1.5.

### Change of working mode
The project owner suspended teaching sessions. From Task 1.3 onward, work proceeds as a professional delivery with milestone reporting. `LEARNING_GUIDE.md` is retained but no longer maintained.

### Part D: Task 1.3 — roles, permissions and account status ☑
| Change | Files |
|---|---|
| Installed `spatie/laravel-permission` ^8.5; published config and migration | `composer.json/.lock`, `config/permission.php`, `…_create_permission_tables.php` |
| Role and permission enums (2 roles, 18 permissions); idempotent seeder | `app/Enums/UserRole.php`, `app/Enums/Permission.php`, `database/seeders/RolesAndPermissionsSeeder.php` |
| `users.is_active`, `users.last_login_at` | `…_add_account_status_columns_to_users_table.php` |
| Credential check with deactivated-account refusal (keeps Fortify's timebox and rehashing) | `app/Actions/Fortify/AuthenticateUser.php` |
| Registration always assigns `client` (transaction) | `app/Actions/Fortify/CreateNewUser.php` |
| Sign-out of deactivated users on any request | `app/Http/Middleware/EnsureAccountIsActive.php` (web group) |
| Last sign-in recorded; strict models outside production | `app/Providers/AppServiceProvider.php` |
| Role-based landing `/dashboard` → `/account` or `/admin` | `DashboardRedirectController`, `routes/web.php` |
| `php artisan app:create-admin` (only way to create admins) | `app/Console/Commands/CreateAdminUser.php` |
| Demo accounts seeder (non-production, password from `DEMO_USER_PASSWORD`) | `DemoUsersSeeder.php`, `config/eyecare.php`, `.env.example` |

### Part E: Task 1.4 — mandatory administrator 2FA ☑
| Change | Files |
|---|---|
| Fortify two-factor (with confirmation and password confirmation) enabled | `config/fortify.php` |
| `User` uses `TwoFactorAuthenticatable`; 2FA fields hidden | `app/Models/User.php` |
| Admins without confirmed 2FA sent to setup | `app/Http/Middleware/EnsureTwoFactorEnabled.php` (`two-factor.enforced`) |
| Security page: enable → QR + setup key → confirm → one-time recovery codes; regenerate codes | `Admin/SecurityController`, `admin/security.blade.php`, `admin/partials/recovery-codes.blade.php` (requires password confirmation) |
| Sign-in challenge page (code / recovery code) | `auth/two-factor-challenge.blade.php`, `resources/js/modules/two-factor-challenge.js` |

### Part F: Task 1.5 — design system ☑ (visual approval pending)
- Tailwind tokens (`brand`, `ink`, `accent`, shadows), base styles, `.form-control`, `js:` variant, sidebar drawer and modal styles: `resources/css/app.css`.
- Components: layouts `base`, `auth`, `app`, `admin`, `client`; `ui/` icon, button, card, badge, alert, flash, page-header, stat, empty-state, modal, logo; `form/` input, label, select, textarea, checkbox. The interim `form/button`, `alert` and temporary `dashboard.blade.php` were replaced.
- JavaScript loader and modules: `resources/js/app.js`, `modules/{sidebar,dropdown,modal,dismissible,two-factor-challenge}.js`.
- Pages: client overview (`client/dashboard`), admin dashboard (`admin/dashboard`), all auth pages moved to the new components.

### Part G: Task 1.6 — data model ☑
- Enums: `BookingStatus`, `RequestType`, `OrganisationType`, `ActorType`, `AlternativeStatus`, `DeliveryStatus`.
- 9 migrations (`2026_11_20_100100` … `100900`) creating 19 application tables plus Laravel `notifications`. Verified with migrate → rollback → migrate on the development database.
- 17 models with relationships, casts, scopes and mass-assignment protection; a factory for every model with scenario states.
- Reference seeders: `ServicesSeeder` (4 services, D-02), `GalleryCategoriesSeeder` (4 categories, D-09); `DatabaseSeeder` calls them.
- **Deviation from the original design:** `bookings` also stores `organisation_name`/`organisation_type` as submitted, and `status_changed_at`; `notification_templates` has a `name`. Reasons are in `DATABASE_DESIGN.md` §4.

### Part H: Phase 1 finalisation ☑
| Item | Outcome |
|---|---|
| Leftover PHP processes | Both were the owner's own `php artisan serve` (VS Code terminal, port 8000). Left running. The interrupted test run had already ended |
| Test failures after interruption | 2 tests accessed relations without eager loading, which strict mode correctly refused. Fixed in the tests (`RelationshipsTest`) |
| **Security fix 1** | Admins could disable mandatory 2FA via `DELETE /user/two-factor-authentication`. Now 403 (`App\Actions\Fortify\DisableTwoFactorAuthentication`, bound in `FortifyServiceProvider::register`) |
| **Security fix 2** | `POST /user/two-factor-authentication` with `force=1` replaced a *confirmed* secret while keeping the account marked confirmed, allowing silent re-binding of 2FA to another device. Now 403 once confirmed (`App\Actions\Fortify\EnableTwoFactorAuthentication`) |
| Security tests | `SecurityHardeningTest` (13 tests). Mutation check: both fix tests fail with the fix removed |
| Formatting | Pint on `app`, `config`, `routes`, `tests`, `database`, `bootstrap/app.php`, `bootstrap/providers.php`: clean. Generated `bootstrap/cache` files excluded |
| Build | `npm run build` succeeds; one JS chunk per module; CSS 73.6 kB (14.5 kB gzip) |
| Documentation | README, ARCHITECTURE, DATABASE_DESIGN, API_AND_ROUTES, TESTING_GUIDE, REQUIREMENTS_CHECKLIST, this log |

**Final test result:** 130 tests, 410 assertions, all passing (MySQL `eye_care_testing`).

### Phase 1 manual visual checklist (to be done by the project owner)
Not yet performed; no browser inspection tools were available to the developer. The checklist is in the Phase 1 completion report and reproduced here:
1. `/login`, `/register`, `/forgot-password`: layout centred, logo, labels, error messages under fields after an empty submit, keyboard focus outline visible.
2. Client: register → verification link from `storage/logs/laravel.log` → `/account` overview, sidebar, sign out.
3. Admin (`php artisan app:create-admin`): sign in → confirm password → `/admin/security` → scan QR → confirm code → recovery codes shown once → `/admin` dashboard.
4. Sign out and back in as admin → 2FA challenge; "use a recovery code" toggle.
5. Narrow the window below 1024 px: top bar with menu button; drawer opens, closes with ×, backdrop click and Escape.
6. Disable JavaScript: navigation visible as a list; both 2FA challenge fields visible; forms still submit.

### Part I: account email verification switched off (owner request) ☑
- Reason: `MAIL_MAILER=log` delivers no real email, so new accounts could not be verified. The owner asked to remove verification for now and implement it at the end.
- Implemented as a switch, not a deletion: `config/eyecare.php` → `email_verification.enabled` (`EMAIL_VERIFICATION_ENABLED`, default `false`). `User::hasVerifiedEmail()` returns true and `sendEmailVerificationNotification()` sends nothing while off; `User::hasConfirmedEmail()` reports the real state. The client dashboard shows "Verified" only for confirmed addresses.
- Tests: `phpunit.xml` sets `EMAIL_VERIFICATION_ENABLED=true` so the full feature stays tested; `EmailVerificationDisabledTest` (6 tests) covers the switched-off mode. Suite: **136 tests, 433 assertions, all passing.**
- To re-enable: set `EMAIL_VERIFICATION_ENABLED=true` in `.env` once a mail provider is configured (D-15). Existing unverified accounts will then be asked to verify.

### Status at end of Phase 1
Phase 1 was approved by the owner, who then asked to proceed with Phase 2.

---

## Phase 2 — Public website ☑ (awaiting acceptance)

| Area | Implementation |
|---|---|
| Pages | Home, About, Services, Who We Serve, How It Works, Gallery, Contact, Privacy Policy, Terms of Use (`resources/views/public`) with `x-layouts.public` (sticky header, mobile menu, footer with contact details) |
| Controllers | `Public\{Home,Page,Service,Gallery,Contact}Controller`, `SitemapController` |
| Home | Up to 4 active services; groups served; 4-step process; impact figures **only** when completed activities with outcomes exist (no invented statistics); latest 6 published photographs (section hidden when none) |
| Gallery | Published entries only; category filter via `?category=` (works without JS); categories offered only when they hold published photos; event details only when approved; pagination (12); lightbox module; consent data never queried |
| Contact | `ContactEnquiryRequest` validation; `throttle:contact` (5/10 min, 30/day per IP); honeypot; `ContactEnquiryReceived` markdown email to `COMPANY_ENQUIRIES_EMAIL` with reply-to sender; not stored (Q-07); mail failure → friendly error, input kept |
| "Request a screening" | `x-site.request-button` → contact form with topic preselected until `booking.create` exists (Phase 3) |
| Company details | `config('eyecare.company')` / `COMPANY_*` env keys (blank values fall back to defaults) |
| Legal | Privacy policy and terms reflect actual data handling; draft notice while `LEGAL_PAGES_DRAFT=true` |
| SEO | Unique titles and meta descriptions, canonical + Open Graph tags on public pages, `noindex` elsewhere, `/sitemap.xml` |
| Errors | Branded 403/404/419/429/500/503 pages (`x-layouts.error`, no DB/session dependency); 403 never shows internal messages |
| Photos | `x-site.photo` slots (`home-hero`, `about`, `who-we-serve`) show a branded illustration until files are added to `public/images/site/` |
| Model | `GalleryEntry::imageUrl()`, `altText()`, `publicEventDetails()` |
| Frontend | New modules `site-nav.js`, `lightbox.js`; 21 new icons; `.site-nav-panel` styles |
| Removed | Laravel's `welcome.blade.php` and `tests/Feature/ExampleTest.php` (replaced) |

**Issue found and fixed during development:** the contact mailable declared a typed `$subject` property, which conflicts with `Mailable::$subject` and crashed PHP at class load. Renamed to `$topic`.

**Tests:** 7 new test classes in `tests/Feature/PublicSite` (56 tests). Mutation check: removing `published()` from the gallery query makes `test_only_published_photographs_are_shown` fail. Full suite: **191 tests, 642 assertions, all passing.** Pint clean; `npm run build` succeeds. All public pages returned the expected status codes on a temporary local server (port 8001, since stopped).

**Not done / notes:**
- Content and photographs are placeholders pending the client (D-01).
- The development database has no services or gallery categories yet (seeders not run without approval), so the services page shows its empty state.
- `php artisan storage:link` will be needed once gallery uploads exist (Phase 5).
- Visual check in a browser is outstanding (owner).

---

## Phase 3 — Booking requests ☑ (awaiting acceptance)

**Owner approvals (20 Nov 2026):** seed the services on the development database (done); build with Cloudflare Turnstile test keys; build guest email verification behind a switch that starts **off**; keep `MAIL_MAILER=log` for now.

| Area | Implementation |
|---|---|
| Form | `/book`: five steps (who → service → date & place → contact → review). `booking-form.js` stepper with per-step browser validation, organisation fields only for group requests, review summary and double-submit guard; without JS all steps show and the form still works |
| Validation | `StoreBookingRequest`: enum request type, active service, future dates (`Y-m-d`), alternative ≠ preferred, participants 1–100 000, organisation name required for groups only, phone format, privacy accepted, Turnstile token |
| Spam / abuse | Turnstile (`TurnstileVerifier`, fails closed), `throttle:booking` (5/10 min, 20/day per IP), `throttle:booking-verify`, `throttle:tracking` |
| Storage | `BookingRequestService::submit()` in one transaction: reference from `BookingReferenceGenerator` (row-locked per year, `EC-YYYY-NNNN`), booking in Pending Review with workflow columns set only via `forceFill`, first history row (actor guest or client) |
| Ownership | Signed-in clients own their requests; their account email is always used. Admins using the public form are treated as guests |
| Guest verification | Behind `BOOKING_GUEST_VERIFICATION_ENABLED` (default off). When on: hashed 48-character token, 7-day link, request hidden from admins and no admin alert until confirmed |
| Linking (FR-BK-11) | `GuestBookingLinker` + `LinkGuestBookingsOnEmailVerified` listener; client accounts only, genuinely confirmed emails only |
| Emails | `BookingRequestReceived` (requester) and `NewBookingRequestForReview` (active users with `bookings.view-any`), queued after commit; every sent/failed booking email recorded by `RecordNotificationDelivery` in `notification_logs` |
| Tracking | `/track`: reference + email must both match (same message otherwise); status, timeline, agreed date when scheduled; no internal notes or staff names |
| Admin | `/admin/bookings` (verified only, status filter with counts, search with escaped wildcards, responsive table/cards) and `/admin/bookings/{id}` (details, history with actor, contact, emails sent); `BookingPolicy`; dashboard shows pending / awaiting / total / clients and the oldest pending requests |
| Client | Dashboard lists the client's own requests with status; "New request" button |
| Site | "Request a screening" buttons now open `/book`; "Track a request" in the footer and mobile menu; both pages in the sitemap |

**Issues found and fixed during development:** an inline `@php use …` in a Blade view (invalid in compiled views); a `sed` edit that mangled class names (file rewritten); a test helper whose second `Http::fake()` did not override the first (helper now registers a single fake with a switchable outcome).

**Tests:** 8 new test classes in `tests/Feature/Booking` (81 tests). Mutation checks: removing the email condition from tracking, or the forced account email for clients, makes the corresponding tests fail. Full suite: **272 tests, 956 assertions, all passing.** Pint clean; build succeeds; pages verified on a temporary server (port 8001, since stopped).

**Notes / outstanding:**
- Real email delivery still needs a mail provider (D-15); until then emails go to `storage/logs/laravel.log` **when the queue worker runs** (`composer run dev`).
- Guest verification and account verification must both be switched on before launch (O-01, O-02); real Turnstile keys needed (O-03).
- Unverified guest requests that are never confirmed remain stored; a clean-up rule belongs to the retention decision (D-13).
- Review actions (confirm, decline, propose alternative, schedule) are Phase 4.

---

## Phase 4 — Booking management ☑ (awaiting acceptance)

**Owner approvals (20–22 Nov 2026):**
- guests answer proposals through secure email links (also from the tracking page);
- reminders 48 hours before, adjustable;
- custom month calendar (no package);
- template-editing screen moved to Phase 5;
- `php.ini` certificate fix (see below).

| Area | Implementation |
|---|---|
| Status rules | `BookingStatus::allowedTransitions()` / `canTransitionTo()` / `acceptsProposals()` / `requesterMessage()` (Q-01…Q-04 defaults) |
| Workflow | `App\Services\BookingWorkflow`: every change locks the booking row, re-validates on the locked row, enforces reasons and activity-date rules, writes history, emails after commit. `InvalidBookingTransition` messages shown to admins |
| Alternatives | Supersede unanswered proposals; requester accepts/declines via signed link (`AlternativeResponseController`, GET shows, POST answers); admins alerted of the answer |
| Scheduling | Time, venue, active staff (pivot records who assigned); `StaffConflictChecker` with "assign anyway"; editing a Scheduled booking emails updated details; start-time change resets the reminder |
| Staff | `/admin/staff`: add, edit, deactivate/reactivate (unique email, no deletion); `StaffProfile` is notifiable for reminders |
| Calendar / dashboard | `/admin/calendar` month grid + phone agenda; dashboard adds confirmed, scheduled, completed and the next two weeks |
| Emails | `AlternativeProposed`, `BookingStatusChanged`, `ActivityReminder` (requester and staff versions), `ActivityCompleted`, `AlternativeResponseReceived` (all queued after commit, logged) |
| Reminders | `bookings:send-reminders`, hourly; `bookings.reminder_sent_at` (new migration `2026_11_20_234654`) claimed atomically |
| Admin UI | Booking page: agreed schedule (with clash warnings), action panel (`<details>` per action, only allowed + permitted actions, failed form re-opens), proposals history; nav adds Calendar and Staff |

**System check before continuing (22 Nov 2026):**
- 272/272 tests passed;
- audits clean;
- production caching OK;
- all pages responding.

Two findings:
1. **Slow test runs were outside load.** The 2–3 minute runs were caused by load on the machine, not by the code; the tests themselves take about 25 s.
2. **PHP had no CA certificate bundle.** Every HTTPS/TLS call failed, so the booking form rejected all submissions locally (Turnstile `cURL error 60`), and SMTP would have failed later. Fixed with owner approval:
   - Mozilla bundle (checksum verified) at `C:\tools\php85\extras\ssl\cacert.pem`;
   - `curl.cainfo` / `openssl.cafile` set;
   - backup `php.ini.backup-2026-11-22`;
   - live Turnstile and Gmail TLS checks pass.

**Bugs found by the Phase 4 tests and fixed:**
- Wrong class `Illuminate\Support\CarbonImmutable` (should be `Carbon\CarbonImmutable`) broke the calendar and reminders.
- **Security:** the Accept/Decline buttons were signed with an integer timestamp, which `temporarySignedRoute()` reads as *seconds from now*, so they would effectively never expire. They now use a date and expire with the link that was opened. A regression test and a mutation check were added.

**Tests:**
- 9 new test classes, 175 tests:
  - 84-case transition matrix;
  - workflow service;
  - admin actions and permissions;
  - signed links (tampered/expired/forged);
  - scheduling and overlap edge cases;
  - staff management;
  - calendar and dashboard;
  - reminders;
  - end-to-end lifecycle through all nine statuses with the emails checked in order.
- Full suite: **447 tests, 1,386 assertions, all passing.**
- Pint clean; build succeeds; all templates compile.

**Notes / outstanding:**
- Reminders need the scheduler running: `php artisan schedule:work` locally, one cron entry in production.
- Screening outcome figures on completion, the feedback link in the thank-you email, client in-portal responses and cancellation (D-07), and template editing are Phase 5.

---

## Phase 5a — Client portal, feedback, screening outcomes, audit log ☑ (approved 24 Nov 2026)

**Owner approvals (22 Nov 2026):** split Phase 5 into 5a and 5b. Defaults accepted:
- clients cancel online until 48 h before (D-07);
- screening figures are people screened and people referred (D-12);
- reports export as CSV in 5b (D-14);
- Intervention Image and `storage:link` in 5b;
- guest feedback through a signed link (Q-09).

| Area | Implementation |
|---|---|
| Client portal | `/account/bookings` (list, detail with arrangements and timeline), accept/decline proposals in the portal (recorded as the client), cancel with a reason within the window, feedback once after completion |
| Cancellation rule | `Booking::clientCanCancel()` / `clientCancellationDeadline()`; `BookingPolicy::cancel`; `BookingWorkflow::cancelByClient()` re-checks on the locked row; reviewers alerted (`BookingCancelledByClient`) |
| Profile | Account name/email and password via Fortify (email lowercased), contact details (`client_profiles`), organisations (create → primary contact; edit own via `OrganisationPolicy`) |
| Notifications | `BookingUpdate` database notifications to the booking owner for every status email, proposal and completion; unread badge; read on viewing |
| Feedback | `FeedbackRecorder` (one per booking); portal form; 30-day signed link added to the thank-you email; shown to admins |
| Outcomes | Admin card on completed bookings: people screened and referred (≤ screened), correctable; feeds the home-page impact figures |
| Audit log | `AuditLogger`; entries for admin status changes, proposals, scheduling/updates (clash override flagged), outcomes, staff changes; `/admin/audit-log` with filters (`audit.view`) |

**Issue found and fixed during development:** on the profile page several forms share field names. After a failed organisation submission, Laravel's old input would have refilled the account form with the organisation's name, so saving it would rename the client. Form components now take a `use-old` option, and only the submitted form is refilled.

**Tests:**
- 6 new test classes in `tests/Feature/Portal` (47 tests).
- Mutation checks:
  - removing the workflow's own cancellation-window check;
  - removing the form scoping on the profile page.

  The corresponding tests fail in both cases.
- Full suite: **494 tests, 1,579 assertions, all passing.** Pint clean; build succeeds; all templates compile.

**Next (Phase 5b):** gallery management with consent (Intervention Image, `storage:link`), reports with CSV export, client/organisation/service management, editable email templates, settings.

## Phase 5b — Gallery, reports and administration ☑ (approved 24 Nov 2026)

**Owner approvals (22 Nov 2026):**
- The signed-form scan is optional; the form reference is required.
- "Children pictured" is answered once per batch and can be changed per photo.
- "Publish straight away" is offered at upload, unticked by default.
- PHP upload limits raised on the development machine (`upload_max_filesize=20M`, `post_max_size=200M`, `max_file_uploads=50`, `memory_limit=512M`; backup `php.ini.backup-2026-11-22-limits`).
- `intervention/image` ^4.4 installed; `storage:link` created.

| Area | Implementation |
|---|---|
| Gallery | Batch upload with consent once per batch; background processing (orientation, metadata removed, WebP large/thumb); server-side publishing rule; bulk publish/unpublish; edit/retry/remove; consent records (private scans, withdrawal unpublishes); everything audited |
| Reports | Period figures and monthly chart (CSS only, no new dependency); summary and bookings CSV exports with formula-injection protection and no contact details; exports audited |
| Clients and organisations | Client list, profile, organisations and booking history; deactivate/reactivate (`users.manage`); organisations with contacts and one primary contact; link bookings to organisations, with same-name suggestions |
| Services | Add, edit, deactivate/reactivate; audited |
| Email wording | Subject and opening message of the 10 requester emails; drafts, preview, reset; email log with failures |
| Settings | Organisation details, booking rules, gallery page size; cached, applied at boot and before queued jobs |

**Issues found and fixed during development:**
- **Security, existing since Phase 3:** values typed by the public (for example the contact name) were inserted into Markdown emails. HTML was escaped, but Markdown was not, so a request with the name `[Click here](https://…)` produced a genuine company email containing that link, sent to any address the requester entered (a phishing risk while guest verification is off). All email views now use `@mdtext()`, which escapes both; regression tests added.
- Reusing an existing consent record at upload was always refused ("Confirm that consent…"), because Laravel's `accepted` rule runs even when the field is absent. Fixed; covered by tests.
- Saving a photograph's details failed (mass assignment of `consent_record_id` under strict models). Fixed.
- The report's service breakdown failed with an ambiguous column after the join. Fixed.
- Removing a setting override did not restore the default in a long-running process (queue worker). `SiteSettings::apply()` now resets to defaults first.
- Process incident: a one-line shell edit that added imports emptied five notification classes (a failed regular expression returned null, which was then written back to each file). They were rebuilt from the session record, and all 219 booking, workflow and portal tests passed before work continued. Bulk edits are now done by scripts that check every match and write nothing on failure.

**Tests:**
- 10 new test classes (91 tests).
- 8 mutation checks, each caught by the tests.
- Full suite: **585 tests, 2,114 assertions, all passing.** Pint clean; build succeeds; all templates compile.

**Production notes:**
- The PHP upload limits above are needed on the server.
- Run `php artisan storage:link`.
- Run a queue worker for photo processing and emails.
- Restart the worker after each deployment (`php artisan queue:restart`).

## About page: vision, mission, core values, objectives, motto ☑ (24 Nov 2026)

- **Content:** no approved statements exist (D-01 still open), so the page uses clearly labelled **draft** wording kept in `config/eyecare.php` under `about`. Edit the text there.
- **Draft notice:** removed from the page at the owner's request (24 Nov 2026). The wording is still a draft awaiting management approval; the comment in `config/eyecare.php` records this.
- **Layout:** the "What you can expect" cards were folded into Core Values to avoid repeating the same points.
- **Tests:** `AboutPageTest` (4 tests).
- **Mobile check:** looked at screenshots at 320 px, 390 px and 1280 px wide; no horizontal scrolling.

## Branding: AcuVista Eye Care Services ☑ (24 Nov 2026)

**Owner approval:** working company name *AcuVista Eye Care Services*, motto, vision, mission, core values, objectives, colour palette and typography.

- **Identity:** set in one place, `config('eyecare.company')`: name, short name, motto, positioning, promise, logo paths and contact details.
  - `.env` keys: `COMPANY_NAME`, `COMPANY_SHORT_NAME`, `COMPANY_MOTTO`, `COMPANY_LOGO`, `COMPANY_LOGO_LIGHT`.
  - The Settings page can now also change the short name and motto.
  - `app.name` follows the company name, so email headers and the two-factor app label do too.
  - `APP_NAME` updated in `.env` and `.env.example`, so the email sender name follows.
- **Logo:** a text logo (navy eye mark, "AcuVista", "Eye Care Services") and a matching `public/favicon.svg`.
  - These are temporary placeholders, not an approved logo.
  - A logo image replaces the text logo once `COMPANY_LOGO` is set.
- **Theme:**
  - Navy, teal, aqua, soft white and slate grey tokens.
  - Contrast checked: teal-700 is 5.9:1 on white; aqua on navy is 7.8:1.
  - Inter for body text and Manrope for headings, through the existing Bunny Fonts integration (no new dependency).
- **Home page:** the hero introduces AcuVista with the motto and the accessible-care promise.
- **About page:** introduction, motto, vision, mission, six core values and six objectives, all from `config/eyecare.php`.
- **Fixed during checks:** below tablet width, the header's "Request a screening" button was meant to be hidden, but its own display class overrode `hidden`. It always showed on phones; with the longer name it pushed the menu button off a 320 px screen. It is now wrapped so it hides properly.
- **Tests:**
  - New `BrandingTest` (5 tests): public, sign-in, client and admin pages; emails; logo image; Settings changes.
  - `AboutPageTest` rewritten (5 tests).
  - Full suite: 595 tests, 2,179 assertions, all passing.
- **Visual check:** looked at screenshots at 320, 360, 390, 700 and 1280 px wide.

## Phase 6 — Launch (ten parts, one at a time, each approved before the next)

6.1 audit and documentation · 6.2 testing and QA · 6.3 visual, responsive and accessibility review · 6.4 security and privacy · 6.5 content and company configuration · 6.6 external services and email · 6.7 hosting and domain preparation · 6.8 production deployment · 6.9 backups, monitoring and live acceptance · 6.10 handover and maintenance documentation.

### Part 6.1 — Final system audit and documentation ☑ (24 Nov 2026, awaiting review)

- **Audit report:** [SYSTEM_AUDIT.md](SYSTEM_AUDIT.md), with 22 findings: 10 launch blockers, 4 high, 5 medium, 3 low.
- **Verdict:** functionally complete. Remaining work is verification, content, external services and deployment.
- **Checks:**
  - Full test suite: 595 tests, 2,179 assertions, all passing.
  - `composer audit` and `npm audit`: no advisories.
  - All 17 migrations applied; scheduler lists the hourly reminder task.
- **Documentation corrected:**
  - ARCHITECTURE folder structure (it still described Phase 1).
  - TESTING_GUIDE totals.
  - Checklist D-13: there are no retention rules in config.
  - Checklist Q-05: only the confirmation link expires, not the record.
  - README status.
- **Disclosed:** the development-database service "Laudantium ut dignissimos screening" (id 5) was created on 22 Nov 2026 by a factory `make()` call used during a check (factories create parent records even with `make()`). It has no bookings and is left as it is pending owner approval.

## Guest booking workflow completed ☑ (25 Nov 2026, before Part 6.1 review)

**Owner request:** the complete guest journey, including email verification, tested end to end.

**Already in place (Phase 3):**
- Booking form for guests, Turnstile and rate limits.
- EC-YYYY-NNNN references and the confirmation page.
- Hashed one-time confirmation links.
- Tracking by reference **and** email.
- Admin review through `BookingWorkflow`, with emails to the requester.

**Added or corrected:**
- **Guest verification on by default.** `BOOKING_GUEST_VERIFICATION_ENABLED` now defaults to true, superseding O-02.
- **Re-send confirmation link** from the tracking page. A new token replaces the old one and is valid for 7 days from `verification_sent_at` (new column). It is sent only to the address on the request, with a 2-minute cool-down, 5 per hour per IP and 5 per day per reference. Without this, a guest whose link expired had no way to confirm.
- **Repeat-submission protection.** The same details from the same browser within 10 minutes show the first request; this works per session, so another visitor never sees someone else's request.
- **Confirmation page** now says the request is not yet a confirmed booking.
- **Expired-link page** points to "Get a new link".
- **Admin booking list:** "Submitted by" filter (guests or client accounts) and a Guest/Client account label. Outdated description text corrected.
- **Local email testing:** `mail` log channel (`storage/logs/mail.log`, `MAIL_LOG_CHANNEL=mail` in `.env`). No credentials and no external service.

**Database:** migration `2026_11_24_235612_add_verification_sent_at_to_bookings_table` (nullable column; rollback tested). Existing rows are unchanged; their expiry falls back to `created_at`.

**Tests:**
- `GuestBookingJourneyTest` (15 tests); two existing tests adjusted to the new behaviour.
- 7 mutation checks, each caught.
- Full suite: **610 tests, 2,296 assertions, all passing**. Pint clean; build OK.

### Part 6.1 — Final system audit (25 Nov 2026, awaiting review)

- **Requirements document:** read in full (`Project Requirement/Eye_Care_Booking_and_Management_System_Client_Review_v1.1.docx`, sections 1–13). It was the primary reference.
- **Documents created:**
  - `FINAL_SYSTEM_AUDIT.md`: 104 requirement lines classified (73 complete; 25 implemented but needing external setup, browser verification or finishing; 5 not implemented, 2 by decision; 1 procedure), plus a module audit, guest-booking assessment, architecture, security, branding, UI, technical debt, dependencies and decisions.
  - `PRODUCTION_READINESS_CHECKLIST.md`.
  - `PHASE_6_TRACKER.md`.
- **Verified during the audit:**
  - Full suite: 610 tests, 2,296 assertions, all passing.
  - `composer outdated` / `npm outdated`: minor and patch updates only, plus PHPUnit 13.
  - The password broker returns "We can't find a user with that email address" for unknown emails (account enumeration, S-02).
  - `bookings.admin_notes` is never shown or edited (F-09).
  - Service capacity is not enforced (F-10).
- **Corrections (documentation and one config comment only):**
  - The checklist and the `config/eyecare.php` comment described the AcuVista statements as "approved". They now say: working content supplied by the owner, formal management approval pending.
  - The README points to the new documents.
  - `SYSTEM_AUDIT.md` is marked as superseded.
- **No code, data, database or configuration values were changed.**

### Part 6.1 approved (26 Nov 2026)

### Part 6.2 — Comprehensive testing and QA ☑ (27 Nov 2026, awaiting approval)

- **Method:**
  - Isolated instance (`php -S` on port 8001, `DB_DATABASE=eye_care_testing`, sync queue, mail log) set through process environment variables; `.env` and the development database were untouched.
  - Scripted browser runs in Edge 158 (Chrome DevTools Protocol) and Firefox 161 (WebDriver BiDi), using dependency-free Node scripts kept in the session scratchpad.
- **Results:** about 1,100 checks; every journey and all nine statuses pass. Full results are in [PHASE_6_2_QA_REPORT.md](PHASE_6_2_QA_REPORT.md).
- **Fixed:**
  - QA-01: duplicate ids and old input on the admin booking page.
  - QA-02: confirmation-link probing.
  - QA-03: private-link pages indexable with tokens in canonical URLs.
  - QA-04: fonts downloaded twice, caused by a `laravel-vite-plugin` remote-font bug, still present in 3.2.1. Fixed by self-hosting WOFF2 in `resources/fonts` through `local()`; public page weight fell from 330–410 KB to 34–95 KB.
  - QA-05–QA-09: contrast and heading fixes. QA-05 was a regression from the rebrand: `slate-500` is now `#5f6f82`.
  - QA-10: report month labels on phones.
  - QA-11: stale `public/hot` removed.
- **Tests:** 614 tests, 2,322 assertions, 0 failures (+4 regression tests). Pint clean; build OK.
- **New documents:** `PHASE_6_2_QA_REPORT.md`, `MANUAL_TESTING_CHECKLIST.md`. Readiness checklist and tracker updated.

### Part 6.2 approved, with decisions (27 Nov 2026)

1. **Browser tests kept** in `tests/Browser`:
   - `run.mjs` (one command), `setup.php` (test database only), `lib/` (Edge/Chrome driver, shared settings), ten numbered scenarios and a README.
   - Machine-specific paths removed.
   - Known artefacts fixed: focus emulation for keyboard checks; the deliberate 404 page and Laravel Boost's development logger are no longer reported as failures.
   - Output is git-ignored (`/tests/Browser/output`).
   - The runner refuses a stale `public/hot` instead of testing unstyled pages.
2. **Unused `dropdown.js` and modal component kept;** to be reassessed in 6.3.
3. **Booking administrative notes:** outstanding functional requirement **FR-AD-11**.
4. **Service capacity enforcement:** pending business-rule decision **Q-12**; nothing implemented.

### Part 6.2 approved; Part 6.3 started (27 Nov 2026)

### Part 6.3 — Visual, responsive and accessibility review ☑ (27 Nov 2026, awaiting approval)

- **Baseline first:** the full browser suite was run before any change and preserved in `tests/Browser/output/baseline-6-3/`: 1,174 of 1,174 checks passed.
- **Corrections (all low severity; details in [PHASE_6_3_VISUAL_ACCESSIBILITY_REPORT.md](PHASE_6_3_VISUAL_ACCESSIBILITY_REPORT.md)):**
  - C-01: "NGOS" → "NGOs" on Who we serve.
  - C-02, C-03, C-07: tap targets of at least 24 px on footer, back, sign-in and list links; footer navigation landmarks.
  - C-04: gallery upload count and warning announced to screen readers.
  - C-05: unused `dropdown.js`, `modal.js` and `x-ui.modal` removed. The `ui-modal` backdrop style is kept for the lightbox, which was re-verified in Edge and Firefox.
  - C-06: Cloudflare Turnstile loads on first use of the booking form (new `turnstile` module). `/book` load fell from 5.6 s to 1.9 s (throttled). Server-side verification unchanged and re-verified (Cloudflare blocked, direct POST).
  - C-08–C-10: dashboard tiles two per row on phones; empty status-history message; bookings list as cards below 1280 px.
  - C-11, C-12: browser-runner robustness. Screenshot width; crashed scenarios reported; server log kept; `--keep-running` fixed; a lost browser connection fails fast; scenario 13 blocks the live Cloudflare challenge, which had left headless Edge unresponsive in full runs.
- **Page weight:** the 6.2 figure (34–95 KB) was a cached repeat visit. A first visit is 218–280 KB uncompressed, about 120–127 KB with gzip. Scenario 10 now uses a cold browser cache, a warmed server and the median of 3 visits.
- **New browser scenarios:** 11 (target size and landmarks), 12 (spam protection), 13 (visual-review screenshots and contact sheet). Scenario 06 now covers 10 widths.
- **Tests:** 614 tests, 2,322 assertions, 0 failures (one assertion updated for the deferred script). Pint clean; build OK.
- **Lesson:** do not run PHPUnit while the browser suite is running. Both rebuild `eye_care_testing`; one browser rerun was disrupted this way and discarded.
- **Not tested:** physical devices, Safari, Chrome, screen readers, production performance.

### Final readiness work and handover package (28 Nov 2026)

Scope set by the owner: finish the application, security, content check, regression testing and handover documents. Hosting and deployment are the owner's.

- **Security:**
  - S-01: `SecurityHeaders` middleware.
  - S-02: `NeutralPasswordResetLinkResponse`.
  - Session cookies secure by default in production.
  - 7 Symfony advisories fixed by a pinned patch update of 5 packages (approved); `composer audit` clean.
  - Route review: all admin routes require the admin role, and all except the 2FA setup page require 2FA.
- **Requirement completed:** FR-AD-11 booking administrative notes (`BookingNotesController`, admin booking page card, `AdminBookingNotesTest`). It uses the existing `bookings.admin_notes` column; no migration.
- **Content:** branding, palette and error pages checked. Placeholders are only the known company contact defaults (owner to supply).
- **Test tooling:**
  - Scenario 06 also blocks the live Cloudflare challenge, as scenario 13 does. A full run hung in headless Edge after repeated Turnstile loads.
  - One interrupted 06 rerun was discarded: a configuration edit briefly broke `config/session.php` (fixed within seconds), causing 18 HTTP 500s.
- **New documents:** `HANDOVER.md`, `MODULES_AND_FEATURES.md`, `ADMIN_USER_GUIDE.md`, `CLIENT_AND_GUEST_GUIDE.md`, `INSTALLATION_AND_DEPLOYMENT.md`, `SECURITY_AND_PRIVACY_SUMMARY.md`, `FINAL_QA_REPORT.md`.
- **Open decisions:** Q-12 capacity, D-13 retention, legal texts, company content, and confirmation of the development defaults (REQUIREMENTS_CHECKLIST §6).

### Services catalogue (29 Nov 2026)

- The "Our services will be listed here soon" empty state appeared on an installation with no active services. It is replaced, on both the home and Services pages, by "Tell us what your group needs" with request and contact buttons.
- **Six draft services** supplied by the owner were added to `ServicesSeeder`. They carry no durations, prices or clinical claims. Existing services keep administrator edits; the two still showing the earlier default wording are updated, including their order.
- Each card has an icon (`config/eyecare.php` → `service_icons`) and an "Enquire about this service" link that opens the booking form with the service selected. The Services page shows three columns on wide screens; home shows up to six.
- **Development database:** the seeder was run (additive). With the owner's approval, the three older services (General eye screening, Comprehensive screening, test record F-23) were **deactivated, not deleted**. Their bookings are kept.
- Tests: `HomePageTest`, `ServicesPageTest`, `ReferenceDataSeedersTest` updated or extended.

### Rebrand to Insight Eye Services and new service catalogue (29 Nov 2026)

The client supplied the official name, mission, vision and service catalogue. Historical entries above keep the name used at the time (AcuVista).

- **Name:**
  - `config/eyecare.php` defaults: "Insight Eye Services", short name "Insight". The text logo reads "Insight" over "EYE SERVICES".
  - `.env.example` and the local `.env` `APP_NAME`, which also sets the email sender name.
  - Settings hint, favicon comment, CSS comments.
  - The Turnstile callback was renamed to the neutral `appTurnstileReady`.
  - No view hard-coded the old name. No stored content or saved settings contained it.
- **About:** the client's exact mission and vision. Introduction, values, objectives and motto are carried over, pending confirmation. Tagline and home hero copy redrafted from the client's mission (draft).
- **Services:**
  - 5 **Core Screening Services** in `ServicesSeeder` (bookable; client wording split into summary and description).
  - 4 **Data and Reporting Services** in `config/eyecare.php` → `data_services` (information cards plus a contact link).
  - The Services page is in two sections, with an updated non-diagnosis note.
  - New inline icons: adjustments, cube, magnifying-glass, squares, swatch, trending-up.
  - The seeder deactivates (never deletes) untouched earlier drafts. Applied to the development database.
- **Gap documented:** the software has no school results dashboard, referral letters, per-student tracking or student-level analytics (HANDOVER §3.3).
- **Tests:**
  - Updated: BrandingTest, AboutPageTest, PublicPagesTest, ServicesPageTest, ReferenceDataSeedersTest.
  - Browser scenarios now assert the new name. The internal `@acuvista.test` addresses of the test-only accounts are unchanged.

### Landing image and rebrand verification (30 Nov 2026)

- **Home hero photograph:** `public/images/landing/hero.jpeg` (1080×720, used as supplied) replaces the illustration in the hero box. `x-site.photo` gained optional `src` (a path under `public/`) and `position` (focal point) props. The home page uses `object-[60%_center]`, loads eagerly with `fetchpriority="high"`, and has descriptive alt text. Box proportions are unchanged (4:3, 5:4 from `lg`).
- **Browser-harness fix:**
  - Scenario 06 crashed in three full runs. The server log showed the test app idle while headless Edge stopped answering in a single tab driven through hundreds of navigations.
  - `lib/cdp.mjs`: every DevTools command now times out after 60 s with a clear error instead of hanging; `newPage({ context })` opens a tab that shares an existing sign-in.
  - Scenario 06 now uses a fresh tab per width.
- Rebrand run 1 (before the fix) is kept in `tests/Browser/output/rebrand-insight/run-1-06-crashed/`.
