# Testing Guide

## Where tests run

| | Development | Tests |
|---|---|---|
| Database | `eye_care` (MySQL) | `eye_care_testing` (MySQL) |
| Configured in | `.env` | `phpunit.xml` → `<env name="DB_DATABASE" value="eye_care_testing"/>` |

**How the switch works:** `phpunit.xml` sets environment variables *before* Laravel starts. Laravel's `.env` loader never overwrites a variable that is already set, so `DB_DATABASE=eye_care_testing` wins over the value in `.env`. Username, password and host still come from `.env`.

**Safety guard:** `tests/TestCase.php` overrides `createApplication()`, which runs before `RefreshDatabase` touches any tables. If the configured database is not `eye_care_testing`, the whole run aborts with:
`Refusing to run tests against database "…" …`
This was verified on 20 Nov 2026 by running the suite with `DB_DATABASE=wrong_database_check`.

## Browser regression tests (`tests/Browser`)

Real-browser scenarios for every main journey, written in Phase 6.2 and extended in Phase 6.3 (target sizes and landmarks, spam protection, visual-review screenshots): Edge or Chrome, plus Firefox, at ten widths from 320 to 1920 px. They complement PHPUnit and use no extra packages.

```bash
npm run build
node tests/Browser/run.mjs            # all scenarios (about 25–35 min); results in tests/Browser/output
```

- They use only the `eye_care_testing` database, which they rebuild.
- No real email is sent; emails go to `storage/logs/mail.log`.
- Requirements, options and the scenario list are in [tests/Browser/README.md](../tests/Browser/README.md).
- Run them before a release and after changes to pages, forms or JavaScript.
- Do **not** run PHPUnit at the same time: both rebuild `eye_care_testing`, and the browser run will fail in confusing ways.

## Commands

| Command | What it does |
|---|---|
| `php artisan test` | Runs every test |
| `php artisan test --compact` | Same, with shorter output |
| `php artisan test tests/Feature/TestDatabaseSafetyTest.php` | Runs one file |
| `php artisan test --filter=test_migrations_have_run` | Runs tests whose name matches |
| `php artisan config:clear` | Run this first if tests behave as though old settings are still in use (cached config ignores `phpunit.xml`) |

## Anatomy of a test

Most tests follow **Arrange → Act → Assert**:
1. **Arrange:** create the data the test needs with factories, e.g. `User::factory()->client()->create()`.
2. **Act:** do one thing, for example `$this->get('/admin')`.
3. **Assert:** check the result, for example `->assertForbidden()`.

`use RefreshDatabase;` rebuilds the schema once per run and wraps each test in a transaction that is rolled back afterwards, so every test starts clean.

## Useful testing tools we use

| Tool | What it does | Example |
|---|---|---|
| Factories | Create realistic model rows | `User::factory()->unverified()->create()` |
| `actingAs($user)` | Pretend a user is logged in | `$this->actingAs($user)->get('/dashboard')` |
| `Notification::fake()` | Capture notifications instead of sending email | `Notification::assertSentTo($user, VerifyEmail::class)` |
| `Event::fake()` | Capture events | `Event::assertDispatched(Verified::class)` |
| `#[DataProvider('method')]` | Run one test with several inputs (PHPUnit 12 requires the attribute, not the old `@dataProvider` docblock) | `RegistrationTest::weakPasswords()` |

## Making sure a test can fail
A test that passes no matter what proves nothing. After writing an important test, briefly break the code it protects and check that the test goes red, then restore the code. Example (20 Nov 2026): changing `Password::min(10)` to `min(8)` made the "nine characters" case of `test_weak_passwords_are_rejected` fail, as it should.

## Seeded reference data and strict models in tests

- `tests/TestCase.php` sets `$seed = true` with `RolesAndPermissionsSeeder`, so roles and permissions exist in every test. Other reference data (services, gallery categories) is created per test with factories, or by seeding explicitly.
- `Model::shouldBeStrict()` is active outside production, including tests. Accessing a relation on a model inside a collection without eager loading throws `LazyLoadingViolationException`, so use `->with('relation')`. Reading an attribute that was never set also throws, which is why `User` declares in-memory defaults.

## Factory states available

| Factory | States |
|---|---|
| `UserFactory` | `unverified()`, `inactive()`, `client()`, `admin()` (no 2FA yet), `withTwoFactor()`, `adminWithTwoFactor()`. Default password is `password` |
| `BookingFactory` | `unverified()` (guest awaiting email verification), `forClient($user)`, `group(RequestType)`, `forOrganisation($org)`, `withStatus(BookingStatus)`, `scheduledOn($date, $start, $end)` |
| `ServiceFactory` / `StaffProfileFactory` | `inactive()` |
| `OrganisationFactory` | `ofType(OrganisationType)` |
| `OrganisationContactFactory` | `primary()` |
| `ConsentRecordFactory` | default complete; `incomplete()`, `notObtained()` |
| `GalleryEntryFactory` | default processed, unpublished, with complete consent; `published()`, `withoutConsent()`, `processing()` (uploaded, not yet processed) |

## Email verification switch in tests

`phpunit.xml` sets `EMAIL_VERIFICATION_ENABLED=true`, so the suite tests the full verification feature even though it is switched off in development. `Feature/Auth/EmailVerificationDisabledTest` (6 tests) sets it to false in `setUp()` and covers that mode: no verification email, portal access for unverified accounts, notice/resend redirect, `hasConfirmedEmail()` still false, re-enabling works, admin 2FA and role rules unaffected.

## Current tests — 618 tests, 2,348 assertions, all passing (28 Nov 2026)

The 28 Nov 2026 security review added `Security/SecurityHeadersTest` (3 tests) and a neutral-response test in `Auth/PasswordResetTest`.

Phase 6.3 added no PHPUnit tests. `BookingFormTest` now checks that the Turnstile widget is rendered by the `turnstile` module and that Cloudflare's script is **not** in the page's HTML (it loads on first use of the form). The deferred loading and the server-side refusal are tested in the browser (scenario 12).


Phase 6.2 added four regression tests:
- `AdminBookingActionsTest`: unique field ids on the booking page; a failed proposal does not refill the schedule form.
- `GuestVerificationTest`: a made-up link for a confirmed request reveals nothing.
- `SitemapAndSeoTest`: private-link pages are `noindex`.

Browser testing (Edge and Firefox) and its results are described in [PHASE_6_2_QA_REPORT.md](PHASE_6_2_QA_REPORT.md); a repeatable manual checklist is in [MANUAL_TESTING_CHECKLIST.md](MANUAL_TESTING_CHECKLIST.md).

### Guest booking workflow totals: 610 tests, 2,296 assertions

`Booking/GuestBookingJourneyTest` (15 tests) covers:
- Verification on by default.
- The full journey: browse → request → confirmation page → email link → tracking → confirm email → admin sees it as a guest request → admin confirms → guest tracks "Confirmed".
- Invalid submissions store nothing.
- Identical resubmissions create no duplicate (email and spacing normalised); different or later requests are accepted.
- A new session never sees another visitor's request.
- Unique sequential references.
- Re-sent links replace the old one and restart the validity period.
- Cool-down and daily limit on new links.
- New links need the matching email and only go to the request's address.
- Confirmed requests get no new links.
- Guests cannot see each other's bookings, use each other's tokens, or reach the portals.
- A guest using a client's email never reaches that client's records.
- Admin guest/account filter and decline workflow.

Updated: `BookingSubmissionTest::test_submissions_are_rate_limited` sends different requests (identical ones are now one request); `BookingNotificationsTest` switches verification off where it checks the admin alert at submission.

### Phase 6.1 totals: 595 tests, 2,179 assertions

Since Phase 5b: `PublicSite/BrandingTest` (5 tests: company identity on public, sign-in, client and admin pages, in emails, configured logo image, Settings changes) and `PublicSite/AboutPageTest` (5 tests: introduction, motto, vision, mission, values and objectives from configuration; escaping; icons).

### Phase 5b totals: 585 tests, 2,114 assertions

### Phase 5b — gallery, reports and administration (91 tests)

Gallery tests use `Storage::fake('local')` and `Storage::fake('public')`. With `QUEUE_CONNECTION=sync` the processing job runs during the upload request; tests that only check the upload use `Queue::fake()`.

| File | Tests | Proves |
|---|---:|---|
| `Gallery/GalleryUploadTest` | 13 | Only complete consent offered; "publish straight away" unticked by default; batch with new consent records it once (audited) and queues every photo; scan optional and private; title numbering; reuse of an existing record; incomplete record refused; consent fields required; children question required; type/size/dimension/batch limits; drafts by default after processing; publish-straight-away publishes once processed; clients/guests refused |
| `Gallery/GalleryImageProcessingTest` | 7 | A real JPEG with EXIF orientation and GPS: metadata removed and photo turned upright; large/thumb sizes and WebP; no upscaling; job skips finished entries; failure recorded and retry; automatic publishing cancelled when consent became incomplete |
| `Gallery/GalleryManagementTest` | 14 | List states and filters, auto-refresh only while processing; publish (audited, appears publicly); refused without complete consent (none, incomplete, not obtained), while processing, or with the children question unanswered; unpublish; bulk publish with skipped list; bulk unpublish and validation; edit audited; moving to incomplete consent unpublishes; removal deletes files (original too) and soft-deletes; public gallery never shows unprocessed photos; clients refused |
| `Gallery/ConsentRecordsTest` | 10 | List with counts; edit page; update audited; withdrawing consent unpublishes only its photos; unticked box stays unticked after an error; scan replaced, admin-only download; missing scan 404; record with photos cannot be deleted; unused record deleted with its scan; clients refused |
| `Admin/ReportsTest` | 8 | Totals and breakdowns for a period (unverified requests excluded, two date bases); default 12 months; period validation; summary CSV (BOM, rows, audited); bookings CSV (one row per request, no contact details, formula neutralised); empty export has headings; `CsvWriter::cell` rules; unknown types 404, clients refused |
| `Admin/ClientManagementTest` | 6 | List/search/filter (no admins); profile, organisations and full history (verified only); deactivate (remember token cleared, signed out next request) and reactivate, audited; admins 404; clients refused |
| `Admin/OrganisationManagementTest` | 7 | List/search/type filter; add and edit (validated, audited); page with contacts, history and unlinked same-name requests; contacts with a single primary contact; scoped contact routes; link/unlink a booking (audited); clients refused |
| `Admin/ServiceManagementTest` | 6 | List with counts; add with generated web address (shown on the website and booking form); unique web address; edit audited; deactivated services hidden publicly but kept on bookings; clients refused |
| `Admin/EmailTemplatesTest` | 13 | Active template replaces subject and opening message while standard parts remain; inactive template ignored; public values cannot inject links or HTML (with and without templates); staff reminders unaffected; subjects one line; list, save, preview, reset (audited); drafts; unknown placeholders and multi-line subjects refused; internal emails not editable; email log filters; clients refused |
| `Admin/SettingsTest` | 7 | Current values shown; saved settings apply immediately (contact page) and are audited; stored settings applied at start, only whitelisted keys; saving a default removes the override (also in a running process); no-change save not audited; validation; clients refused |

Phase 5a totals: 494 tests, 1,579 assertions.

### Phase 5a — client portal, feedback, outcomes, audit (`tests/Feature/Portal`, 47 tests)

| File | Tests | Proves |
|---|---:|---|
| `ClientBookingsTest` | 13 | Own bookings only (list/detail, 403 otherwise); arrangements and timeline; accept/decline in the portal recorded as the client; no answering others or when nothing pending; cancel with reason alerts admins; reason required; window closes exactly 48 h before; configurable; undated/final cases; no cancelling others or guest bookings; workflow re-checks the window; admins cannot use the portal |
| `ClientProfileTest` | 8 | Profile renders; contact details; name/email change (lowercased); password change with current password; add organisation (primary contact); edit own only; failed organisation form does not refill the account form; admins 403 |
| `ClientNotificationsTest` | 4 | Status change posts a portal message; none for guest bookings; unread badge and read-on-view; own messages only |
| `FeedbackTest` | 8 | Once per completed booking from the owner; not before completion or for others; rating 1–5; email link works; guest feedback via signed link; unsigned/expired/forged refused; not-completed message; admins see feedback |
| `ScreeningOutcomeTest` | 6 | Record (audited); correct (old/new audited); validation incl. referrals ≤ screened; only completed; permission; feeds the public impact figures |
| `AuditLogTest` | 8 | Status change entry (who, what, IP, description); proposals and scheduling; client actions not logged as admin actions; staff changes with old/new values; unchanged saves not logged; page filters; permission; no secrets stored |

Phase 4 totals: 447 tests, 1,386 assertions.

### Phase 4 — booking management (175 tests)

| File | Tests | Proves |
|---|---:|---|
| `Unit/BookingStatusTransitionsTest` | 84 | Every from→to pair (81) allowed or refused exactly as §5 + Q-01…Q-04; final statuses; where proposals are allowed; requester wording |
| `Workflow/BookingWorkflowTest` | 30 | Confirm (date rules, history, email); propose/supersede; accept/decline (arrangements, admin alert, no double answers); 5 reasoned changes record trimmed reasons and email; blank reasons refused; final statuses locked; no skipping steps; completion/DNP only on or after the date; stale copies cannot overwrite; staff rules; postponed resumes by proposal |
| `Workflow/AdminBookingActionsTest` | 15 | Only allowed actions shown; each HTTP action; validation; failed form re-opens; friendly invalid-transition message; unknown action 404; unverified 404; clients 403; per-action permission (D-05 split simulated) |
| `Workflow/AlternativeResponseTest` | 9 | Link in email works; viewing does not answer; accept/decline; no second answer; replaced proposals; unsigned/tampered/expired/forged links 403; buttons expire with the opened link; tracking page link |
| `Workflow/SchedulingAndConflictsTest` | 17 | Schedule sets time/venue/staff and emails; updates keep status; validation; pending cannot be scheduled; clash warning saves nothing; assign anyway; 9 overlap edge cases; other days/staff/closed bookings ignored |
| `Workflow/StaffManagementTest` | 7 | List order and upcoming counts; add (email lowercased, no login); validation and unique email; edit; deactivate/reactivate keeps assignments; inactive not offered; clients 403 |
| `Workflow/CalendarAndDashboardTest` | 4 | Calendar shows only confirmed/scheduled verified activities of the month; navigation and bad input; dashboard counts per stage and next two weeks; clients 403 |
| `Workflow/ActivityRemindersTest` | 6 | Requester + active staff once; window and status filters; configurable window; reschedule resets; staff vs requester wording; hourly schedule |
| `Workflow/BookingLifecycleTest` | 3 | **Acceptance:** one request through submission, alternative, confirmation, scheduling, reminder and completion with all 9 emails checked in order; the other paths (declined alternative, decline, postpone, cancel, did not proceed); email content |

### Earlier phases

Phase 3 totals: 272 tests, 956 assertions (20 Nov 2026).

### Phase 3 — booking requests (`tests/Feature/Booking`, 81 tests)

Shared helper: `InteractsWithBookingForm` (`bookingData()`, `groupBookingData()`, `fakeTurnstile(true|false|'unreachable')`).

| File | Tests | Proves |
|---|---:|---|
| `BookingReferenceGeneratorTest` | 5 | Format `EC-YYYY-NNNN`; sequence per year; current year by default; grows past 9999; 200 allocations never repeat |
| `BookingFormTest` | 6 | Five steps and active services; Turnstile widget on/off; service preselection; client details pre-filled with locked email; no-services message; site buttons open the form |
| `BookingSubmissionTest` | 31 | Stored as Pending Review with reference; one-time confirmation; first history entry; requester + active admins notified (not clients/inactive); group vs individual fields; 16 invalid-input cases store nothing; inactive service; failed / unreachable / disabled Turnstile; rate limit; workflow fields ignored; client ownership and forced email; own requests on dashboard only; admins treated as guests |
| `GuestVerificationTest` | 12 | With verification on: request waits, token hashed, no admin alert; email contains link; hidden from admin list/detail; link verifies and alerts admins; already-verified, wrong token, unknown reference, expired, malformed; confirmed clients skip; unconfirmed clients must verify; links to existing confirmed client |
| `GuestBookingLinkingTest` | 4 | Account verification links verified guest requests only; unconfirmed accounts never claim; owned requests not moved; admin accounts never linked |
| `TrackingTest` | 8 | Status and timeline; case/space-insensitive; wrong email = unknown reference; no internal notes or staff; awaiting-confirmation notice; validation; rate limit |
| `AdminBookingsTest` | 9 | Verified only, newest first; status filter; search; literal wildcards; detail page with history and emails; dashboard counts; clients 403; admins without 2FA redirected; policy rules |
| `BookingNotificationsTest` | 6 | Queued after commit; acknowledgement content; admin alert links to the request; sent emails logged; failures logged with error; other notifications not logged |

### Phase 2 — public website (`tests/Feature/PublicSite`, 56 tests)

| File | Tests | Proves |
|---|---:|---|
| `PublicPagesTest` | 22 | All 9 public pages render for guests and signed-in users with heading, meta description, canonical link and no `noindex`; navigation links and current-page marking; "Request a screening" targets the contact form until booking exists; legal draft notice follows config; company details come from config |
| `HomePageTest` | 6 | Max 4 active services; empty state; gallery preview published-only and hidden when empty; impact figures hidden until completed activities exist and summed from completed activities only |
| `ServicesPageTest` | 3 | Active services in order with duration/capacity; inactive and deleted hidden; "not a diagnosis" statement |
| `GalleryPageTest` | 9 | Published only (drafts and deleted hidden); empty state; category filter; unknown category; categories without published photos hidden; event details only when approved; consent data never shown; image URLs from the gallery disk and display sizes; pagination |
| `ContactFormTest` | 10 | Topic preselection; valid enquiry emailed to the configured inbox with reply-to and nothing stored; email content; required and invalid fields; input kept on error; honeypot discards silently; rate limit (6th → 429); mail failure handled; HTML escaped |
| `SitemapAndSeoTest` | 4 | Well-formed XML sitemap with all public pages; excludes private areas; unique titles; private pages `noindex` |
| `ErrorPagesTest` | 2 | Branded 404; friendly 403 without internal messages |

### Phase 1 (135 tests)

The table below lists the Phase 1 tests (`EmailVerificationDisabledTest` adds 6; Laravel's `ExampleTest` was removed in Phase 2).

| File | Tests | Proves |
|---|---:|---|
| `Feature/TestDatabaseSafetyTest` | 2 | Tests use MySQL `eye_care_testing`; migrations ran there |
| `Feature/Auth/AuthenticationTest` | 8 | Login; wrong password fails; case-insensitive email; 6th attempt → 429; logout; guests redirected; passwords never echoed back |
| `Feature/Auth/RegistrationTest` | 9 | Registration + verification email; hashing; lowercase emails; weak/mismatched/duplicate rejected |
| `Feature/Auth/EmailVerificationTest` | 6 | Unverified users held; valid signed link verifies; wrong hash / tampered signature → 403; resend |
| `Feature/Auth/PasswordResetTest` | 5 | Reset link emailed; reset page; valid token resets; invalid token refused |
| `Feature/Auth/PasswordConfirmationTest` | 3 | Confirm page; correct/incorrect password |
| `Feature/Auth/AccessControlTest` | 10 | Role-based redirect after login; clients 403 on admin pages; admins 403 on client portal; guests redirected; unverified held; admins without 2FA sent to setup; admin dashboard counts |
| `Feature/Auth/TwoFactorAuthenticationTest` | 9 | Challenge required at login; valid/invalid codes; one-time recovery codes; security page needs password confirmation; full setup and confirmation flow; wrong confirmation code; regenerated codes shown once |
| `Feature/Auth/AccountStatusTest` | 4 | Deactivated accounts cannot sign in; status not revealed for wrong password; mid-session deactivation signs out; last sign-in recorded |
| `Feature/Auth/SecurityHardeningTest` | 13 | Admins cannot disable 2FA (403); confirmed secret cannot be force-replaced (403); non-force re-enable is a no-op; unconfirmed setup can restart; clients can still disable optional 2FA; unconfirmed admins held at setup; deactivated admins blocked at login, challenge, portal and Fortify endpoints; registration ignores privileged fields; client portal shows only own data; clients cannot open admin security |
| `Feature/RolesAndPermissionsTest` | 5 | Roles/permissions match enums; admin has all, client none; seeder idempotent; registration always creates a client |
| `Feature/CreateAdminUserCommandTest` | 3 | Creates verified admin without 2FA; rejects weak password and duplicate email |
| `Feature/DataModel/ModelFactoriesTest` | 17 | Every model factory persists a valid row and reloads with all casts |
| `Feature/DataModel/RelationshipsTest` | 8 | Ownership, organisations/contacts, chronological history, staff pivot, alternatives/outcome/feedback, soft-deleted service still resolves, gallery consent links |
| `Feature/DataModel/DataIntegrityTest` | 14 | Unique references; one outcome per booking; no duplicate staff assignment; user deletion keeps bookings; soft delete keeps history; force delete cascades; service and consent deletion restricted; mass-assignment protection; verified / published / bookable scopes; publication readiness rules |
| `Feature/DataModel/ReferenceDataSeedersTest` | 5 | Services and gallery categories seeded idempotently; demo users only with a configured password |
| `Unit/BookingStatusTest` | 4 | Exactly the nine statuses; final statuses; reason-required statuses; badge tones |
| `Unit/RequestTypeTest` | 4 | Eight request types; group vs individual; organisation-type mapping; select options |

### Mutation checks performed
| Change made temporarily | Tests that correctly failed |
|---|---|
| Password minimum 10 → 8 | `test_weak_passwords_are_rejected` (nine-character case) |
| Removed the 2FA action overrides in `FortifyServiceProvider::register()` | `test_administrators_cannot_disable_two_factor_authentication`, `test_administrators_cannot_force_replace_a_confirmed_two_factor_secret` |
| Replaced `GalleryEntry::published()` with `GalleryEntry::query()` in `GalleryController` | `test_only_published_photographs_are_shown` |
| Removed the email condition from `TrackingController::lookup()` | `test_a_wrong_email_gives_the_same_answer_as_an_unknown_reference` |
| Removed the forced account email in `StoreBookingRequest::prepareForValidation()` | `test_a_signed_in_client_owns_the_request_and_their_account_email_is_used` |
| Passed the raw integer `expires` to `temporarySignedRoute()` in `AlternativeResponseController::show()` | `test_the_accept_and_decline_buttons_expire_with_the_link_that_was_opened` |
| Removed the `clientCanCancel()` check in `BookingWorkflow::cancelByClient()` | `test_the_workflow_re_checks_the_window_even_if_the_policy_is_bypassed` |
| Removed `use-old` scoping from the profile page forms | `test_a_failed_organisation_form_does_not_refill_the_account_form` |
| Disabled the consent check in `GalleryPublisher::assertPublishable()` | `GalleryManagementTest` |
| Removed the apostrophe prefix in `CsvWriter::cell()` | `ReportsTest` |
| Made `EmailTemplates::escapeMarkdown()` return its input unchanged | `EmailTemplatesTest` |
| Removed the "clients only" guard in `ClientController::toggle()` | `ClientManagementTest` |
| Removed the whitelist filter in `SiteSettings::overrides()` | `SettingsTest` |
| Disabled unpublishing when consent becomes incomplete (`ConsentRecordController::update()`) | `ConsentRecordsTest` |
| Kept the private original after processing (`GalleryImageProcessor`) | `GalleryImageProcessingTest` |
| Restored the always-on `accepted` rule for `consent_obtained` | `GalleryUploadTest` |

### Not covered by automated tests
Visual appearance, responsive layout and JavaScript behaviour in a real browser. See the manual checklist in `DEVELOPMENT_LOG.md` (Phase 1 acceptance).
