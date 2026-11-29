# Architecture

> **Status (end of Phase 1):** sections marked **Implemented** describe code that exists and is tested. Sections marked **Planned** describe agreed design for later phases.

## 1. Overview — Implemented

One Laravel 13 application (a monolith) serves the public website, the client portal and the administration portal. There is no separate frontend application and no API layer (client document §6).

```
Browser ─▶ routes/web.php ─▶ middleware ─▶ controller ─▶ actions / services / models ─▶ MySQL
                              (session, CSRF,  (thin)      (business rules)
                               auth, role,
                               2FA, active)
   ◀─ HTML ◀────────────── Blade view (components + layouts, Tailwind, vanilla JS modules)
```

Controllers stay thin. Validation and business rules live in Fortify action classes (`app/Actions/Fortify`) today, and in Form Requests and service classes as booking features arrive.

## 2. Application areas

| Area | URL | Layout component | Access (middleware) | State |
|---|---|---|---|---|
| Authentication pages | `/login`, `/register`, … | `x-layouts.auth` | guest / `auth` (Fortify) | Implemented |
| Role redirect | `/dashboard` | — | `auth`, `verified` | Implemented |
| Client portal | `/account` | `x-layouts.client` → `x-layouts.app` | `auth`, `verified`, `role:client` | Shell + dashboard implemented |
| Admin portal | `/admin` | `x-layouts.admin` → `x-layouts.app` | `auth`, `verified`, `role:admin`, `two-factor.enforced` | Shell + dashboard implemented |
| Admin security (2FA setup) | `/admin/security` | `x-layouts.admin` | `auth`, `verified`, `role:admin`, `password.confirm` | Implemented |
| Public website | `/`, `/about`, `/services`, `/who-we-serve`, `/how-it-works`, `/gallery`, `/contact`, `/privacy-policy`, `/terms-of-use`, `/sitemap.xml` | `x-layouts.public` | public (`throttle:contact` on the form) | Implemented (Phase 2) |
| Error pages | 403, 404, 419, 429, 500, 503 | `x-layouts.error` (no DB/session lookups) | — | Implemented |

`EnsureAccountIsActive` is appended to the whole `web` middleware group, so a deactivated account is signed out on its next request anywhere in the application. `SecurityHeaders` (also in the `web` group) adds nosniff, `X-Frame-Options: DENY`, Referrer-Policy, Permissions-Policy, a non-script Content-Security-Policy and, over HTTPS, HSTS. The "forgot password" form always answers with the same neutral message (`AppHttpResponsesNeutralPasswordResetLinkResponse`, bound in `FortifyServiceProvider`).

## 2b. Booking requests — Implemented (Phase 3)

```
/book (form) ──POST──▶ StoreBookingRequest (validation + TurnstileToken rule)
                         └─▶ BookingRequestService::submit()
                               ├─ DB transaction: BookingReferenceGenerator::next() (row lock per year)
                               │                  Booking (status Pending Review, workflow columns via forceFill)
                               │                  first BookingStatusHistory row (actor guest/client)
                               ├─ BookingRequestReceived → requester (on-demand mail, queued after commit)
                               └─ if verified: NewBookingRequestForReview → active users with bookings.view-any
/book/verify/{ref}/{token} ─▶ BookingRequestService::verifyEmail() → verified_at, GuestBookingLinker, admin alert
/track ─POST─▶ reference + email must both match
```

| Concern | Implementation |
|---|---|
| Services | `app/Services/BookingReferenceGenerator`, `TurnstileVerifier` (fails closed), `BookingRequestService`, `GuestBookingLinker`; `app/Rules/TurnstileToken` |
| Guest verification (Q-05) | `config('eyecare.booking.guest_verification.enabled')` / `BOOKING_GUEST_VERIFICATION_ENABLED` (default **on** since 25 Nov 2026). Guests, and clients whose own email is unconfirmed, get a one-time link; the token is stored as a SHA-256 hash and is valid for 7 days from `verification_sent_at`. Requests stay out of the admin queue (`Booking::verified()`) and admins are not alerted until confirmed. A new link can be requested on the tracking page (reference + email; 2-minute cool-down; 5 per hour per IP and 5 per day per reference); it replaces the old token and goes only to the address on the request. When switched off, requests are verified on submission |
| Ownership | Signed-in clients: `user_id` set and `contact_email` forced to the account email (`StoreBookingRequest::prepareForValidation`). Admins submitting the public form are treated as guests |
| Linking (FR-BK-11) | `GuestBookingLinker` links verified, unowned requests with the same email to a **client** account whose email is genuinely confirmed (`hasConfirmedEmail()`, ignoring the account-verification switch); triggered by `Illuminate\Auth\Events\Verified` (`LinkGuestBookingsOnEmailVerified`) and when a guest confirms a request |
| Spam protection | Cloudflare Turnstile (widget + server check), rate limiters `booking`, `booking-verify`, `tracking`; keys in `config/services.php` (`TURNSTILE_*`; Cloudflare test keys outside production when unset; production without keys fails closed) |
| Notifications | `BookingRequestReceived`, `NewBookingRequestForReview` (both `ShouldQueue` + `afterCommit`, markdown mail views in `resources/views/emails/bookings`). They implement `App\Notifications\BookingNotification`; `App\Listeners\RecordNotificationDelivery` writes each sent/failed mail to `notification_logs` |
| Queue | Emails go through the `database` queue; run `composer run dev` (server + queue worker + Vite) or `php artisan queue:work` |
| Authorisation | `App\Policies\BookingPolicy` (auto-discovered): `viewAny` = `bookings.view-any`; `view` = that permission or ownership (`user_id`) |
| Frontend | `resources/js/modules/booking-form.js` (stepper, per-step validation, group fields, review summary, double-submit guard); `x-form.choice-card`, `x-ui.status-badge`, `partials/booking-timeline` |

## 2c. Client portal, feedback, outcomes and audit log — Implemented (Phase 5a)

| Concern | Implementation |
|---|---|
| Client bookings | `Client\BookingController` (list, detail, accept/decline, cancel, feedback). Answers are recorded with actor type **client** and the user id; email-link answers remain **requester** (guest) |
| Cancellation (D-07) | `Booking::clientCanCancel()` / `clientCancellationDeadline()`: any status that may become Cancelled, until `eyecare.booking.client_cancellation_hours` (48) before the agreed start (start of day if no time). `BookingWorkflow::cancelByClient()` re-checks it on the locked row, emails the requester and alerts reviewers (`BookingCancelledByClient`) |
| In-portal messages | `App\Notifications\BookingUpdate` (database channel) posted by the workflow to the booking owner on every status email, proposal and completion; menu badge; read on viewing |
| Profile | Account name/email and password through Fortify (email lowercased in `UpdateUserProfileInformation`); `client_profiles` contact details; organisations (create → primary contact; edit own). Form components take `use-old` so pages with several forms sharing field names only refill the submitted form |
| Feedback (Q-09) | `App\Services\FeedbackRecorder` (one per booking, enforced by a unique key); portal form, and a 30-day signed link in the `ActivityCompleted` email (`Public\FeedbackController`) |
| Screening outcomes (D-12) | `Admin\ScreeningOutcomeController`: people screened and referred (≤ screened) for Completed bookings, correctable; feeds the public impact figures |
| Audit log | `App\Services\AuditLogger` (user, action, subject, old/new values, IP, user agent). Written for: every administrator status change (inside the workflow transaction), proposals, scheduling and schedule updates (flags clashes accepted), outcome recorded/updated, staff created/updated/deactivated/reactivated. Requester/client actions are in the booking history instead. `/admin/audit-log` with filters (`audit.view`) |

## 2d. Gallery, reports and administration — Implemented (Phase 5b)

| Concern | Implementation |
|---|---|
| Gallery upload | `Admin\GalleryUploadController` + `GalleryUploadRequest`: one batch = one consent record (existing complete record, or recorded in the form: obtained, given by, date, form reference; scan optional, stored on the private `local` disk under `consent-forms/`) + shared details + up to `GALLERY_MAX_BATCH` photos (JPEG/PNG/WebP, ≤ `GALLERY_MAX_UPLOAD_KB`, ≥ 300×200). Originals go to the private disk (`gallery-uploads/`); stored files are removed if the transaction fails |
| Image processing | `ProcessGalleryImage` job (after commit, 2 tries) → `GalleryImageProcessor`: Intervention Image v4 with GD, auto-orientation, re-encoded to WebP (re-encoding drops EXIF/GPS and all other metadata), `large` ≤ 2000 px and `thumb` ≤ 640 px in `gallery/{uuid}/` on the public disk; the original is deleted. Failures are recorded on the entry and can be retried |
| Publishing rule | `GalleryPublisher::assertPublishable()`: processed + consent record complete + "children pictured" answered. Used for single, bulk and automatic ("publish straight away") publishing, under a row lock. Editing a photo or its consent so it is no longer publishable unpublishes it. Every publish/unpublish/edit/removal is audited. `GalleryEntry::published()` also requires `processed_at` |
| Reports | `BookingReport` (requests by received date; activities, outcomes and feedback by activity date; unverified guest requests excluded) and `CsvWriter` (UTF-8 BOM; text starting with `= + - @` tab or CR is prefixed with `'`). The bookings export omits contact email and phone. Exports are audited |
| Clients and organisations | `Admin\ClientController` (list/search, profile + organisations + booking history, deactivate/reactivate with `users.manage`: sessions and remember token cleared), `Admin\OrganisationController`, `OrganisationContactController` (one primary contact; scoped bindings), `BookingOrganisationController` (link a booking to an organisation; unlinked requests with the same name are suggested) |
| Services | `Admin\ServiceController`: add/edit (web address generated from the name, unique), deactivate/reactivate; inactive services disappear from the website and booking form only |
| Email wording | `EmailTemplates`: for the 10 requester emails an active `notification_templates` row replaces the subject and opening message (`$intro` in the Markdown view); details, links, buttons and signature always come from the standard view. Placeholders `{{ reference }}` etc.; values are Markdown-escaped and HTML-escaped. Staff/admin emails and "details updated" emails keep the standard wording. `Admin\EmailLogController` lists `notification_logs` |
| Public input in emails | Blade directive `@mdtext($value)` (AppServiceProvider) escapes HTML **and** Markdown for every value typed by the public in email views, so a name such as `[Click here](https://…)` cannot become a link in an email sent from the company |
| Settings | `SiteSettings` (singleton): whitelisted `eyecare.*` keys (organisation details, booking rules, gallery page size) stored in `settings`, cached, applied at boot and before each queued job; saving a default removes the override. Security/server settings stay in `.env` |

## 2a. Public website — Implemented (Phase 2)

- **Controllers** (`app/Http/Controllers/Public`): `HomeController` (services, gallery preview, impact figures), `PageController` (content pages), `ServiceController`, `GalleryController`, `ContactController`; plus `SitemapController`.
- **Content:** page copy is placeholder text in `resources/views/public/*.blade.php`, pending the client's wording (D-01). Company details (email, phone, address, hours, tagline, enquiry inbox) come from `config('eyecare.company')` / `COMPANY_*` in `.env`. No statistics are invented: impact figures appear only once completed activities with recorded outcomes exist.
- **Photographs:** `x-site.photo name="…"` shows `public/images/site/{name}.webp|jpg|jpeg|png` if present, otherwise a branded illustration. Slots in use: `home-hero`, `about`, `who-we-serve`. Replacing a placeholder only needs a file dropped into that folder.
- **Gallery:** queries only `GalleryEntry::published()` (soft-deleted excluded). Categories are offered only if they hold published photographs. Event date/location shown only when `show_event_details` is true. Consent records are never queried for the page. Images use `GalleryEntry::imageUrl($size)` on the `eyecare.gallery.disk` disk (`public` → `/storage`; `php artisan storage:link` is required once uploads start in Phase 5).
- **Contact form:** `ContactEnquiryRequest` validation, rate limiting (`RateLimiter::for('contact')` in `AppServiceProvider`), honeypot field `website`, `ContactEnquiryReceived` mailable (reply-to = sender) sent to `eyecare.company.enquiries_email`; nothing is stored (Q-07). A mail failure is reported and the visitor sees a friendly error with input kept. Turnstile is not used here; it arrives with the booking form (Phase 3).
- **Calls to action:** `x-site.request-button` targets `booking.create` once it exists (Phase 3), otherwise the contact form with "Request a screening" preselected.
- **SEO:** public layout passes `indexable` to the base layout → canonical link, Open Graph title/description/url, unique `<title>` and meta description per page; private pages keep `noindex, nofollow`; `/sitemap.xml`.
- **Legal pages:** privacy policy and terms describe the data the system actually collects. A "draft pending review" notice shows while `LEGAL_PAGES_DRAFT=true`. No claim of legal compliance is made.
- **Site components** (`resources/views/components/site`): `request-button`, `section-heading`, `page-hero`, `photo`, `cta-band`, `gallery-grid`. Partials: `public/partials/{service-card,process-steps,legal-page}`.
- **JavaScript modules:** `site-nav` (mobile menu panel; without JS the menu is always shown on small screens), `lightbox` (accessible `<dialog>` viewer with previous/next, arrow keys, Escape; without JS the links open the image).

## 3. Technology decisions

| Need | Choice | State |
|---|---|---|
| Authentication | Laravel Fortify 1.43, headless, with our own Blade views. Breeze not used (its Blade stack includes Alpine.js) | Implemented |
| Roles / permissions | spatie/laravel-permission 8.5 | Implemented |
| Admin interface | Custom Blade + vanilla JS (approved 20 Nov 2026). No Filament, Livewire or Alpine.js anywhere | Shell implemented |
| Styling | Tailwind CSS 4 with design tokens in `resources/css/app.css` | Implemented |
| Frontend behaviour | Vanilla JS ES modules loaded on demand by `resources/js/app.js` | Implemented |
| Image processing | Intervention Image with GD (PHP `gd` and `exif` enabled) | Planned (Phase 5); package not yet installed |
| Spam protection | Cloudflare Turnstile via `TurnstileVerifier` (no package) | Implemented (Phase 3) |
| Audit log | Own `audit_logs` table + `AuditLogger` service | Table implemented; service planned (Phase 5) |
| Calendar / charts | Decided in Phase 4 / Chart.js | Planned |
| AI dev tooling | Laravel Boost (`require-dev` only; active only when `APP_ENV=local` or debug) | Installed |

## 4. Authentication and account security — Implemented

| Concern | Implementation |
|---|---|
| Credential check | `App\Actions\Fortify\AuthenticateUser`: constant-time response (Timebox), transparent rehashing, refuses deactivated accounts. Inactive status is only revealed when the password is correct |
| Login throttling | 5 attempts/min per email + IP (`FortifyServiceProvider`); 2FA challenge 5/min |
| Registration | `CreateNewUser`: validates, hashes, assigns the `client` role in a transaction. Extra input (role, `is_active`, verification fields) is ignored |
| Email verification | `User implements MustVerifyEmail`; portals require `verified`. **Currently switched off** (`EMAIL_VERIFICATION_ENABLED=false` → `config('eyecare.email_verification.enabled')`): `User::hasVerifiedEmail()` returns true and no verification email is sent. `hasConfirmedEmail()` always reports the real state and is what security-relevant code (e.g. guest-booking linking) must use. Must be switched on before launch |
| Password policy | `Password::defaults()` in `AppServiceProvider`: min 10, letters + numbers (pending Q-10) |
| Administrator creation | `php artisan app:create-admin` only (interactive password prompt; verified email; admin role) |
| Mandatory admin 2FA | Fortify TOTP with confirmation. `EnsureTwoFactorEnabled` (`two-factor.enforced`) sends admins without confirmed 2FA to `/admin/security` |
| 2FA hardening | Fortify's actions are replaced through the container (`FortifyServiceProvider::register`): `App\Actions\Fortify\DisableTwoFactorAuthentication` refuses administrators (403); `App\Actions\Fortify\EnableTwoFactorAuthentication` refuses `force=1` once 2FA is confirmed, so the secret cannot be silently re-bound to another device |
| Deactivation | `users.is_active`; enforced at login and on every request (`EnsureAccountIsActive`) |
| Last sign-in | `Login` event listener sets `users.last_login_at` |
| Sensitive pages | `/admin/security` and all 2FA endpoints require recent password confirmation |

## 5. Authorisation model

Roles are coarse; permissions are fine-grained. Code checks **permissions** (or role middleware for whole areas), never role names inside business logic, so duties can later be split between roles by changing seed data only (pending D-05).

**Implemented:**
- `App\Enums\UserRole`: `admin`, `client`. A staff role is deliberately absent until staff logins are approved (D-06).
- `App\Enums\Permission`: 18 permissions. `bookings.view-any`, `bookings.update`, `bookings.review`, `bookings.schedule`, `bookings.assign-staff`, `bookings.complete`, `outcomes.record`, `clients.manage`, `organisations.manage`, `staff.manage`, `services.manage`, `gallery.manage`, `gallery.publish`, `reports.view`, `audit.view`, `settings.manage`, `templates.manage`, `users.manage`.
- `RolesAndPermissionsSeeder` (idempotent) gives `admin` every permission and `client` none.
- Area separation through the `role:` middleware: clients get 403 on `/admin`, admins get 403 on `/account`.

**Ownership (implemented):** `BookingPolicy` — `view` (staff permission or owner), `respond`, `cancel` (owner + `Booking::clientCanCancel()`), `giveFeedback` (owner, completed, none yet). Owner means `bookings.user_id` is the user and the user has the client role. `OrganisationPolicy::update` — a contact of the organisation (or `organisations.manage`). The workflow re-checks every rule on the locked row, so a bypassed policy still cannot break them.

## 6. Data model — Implemented (schema)

See [DATABASE_DESIGN.md](DATABASE_DESIGN.md). Domain values are PHP backed enums in `app/Enums` (`BookingStatus`, `RequestType`, `OrganisationType`, `ActorType`, `AlternativeStatus`, `DeliveryStatus`, `UserRole`, `Permission`), stored as strings and cast on the models.

Models protect workflow-controlled columns from mass assignment: `bookings.status`, ownership, verification and schedule columns; `gallery_entries` publication columns. Outside production, `Model::shouldBeStrict()` turns lazy loading, missing attributes and silently discarded attributes into exceptions.

## 7. Booking workflow — Implemented (Phase 4)

`BookingStatus` (implemented) defines the nine statuses, `isFinal()` (Completed, Declined, Cancelled and, pending Q-02, Did Not Proceed) and `requiresReason()` (Declined, Cancelled, Postponed, Did Not Proceed). `BookingStatus::allowedTransitions()` holds the table below. Every change goes through `App\Services\BookingWorkflow` (`confirm`, `proposeAlternative`, `acceptAlternative`, `declineAlternative`, `schedule`, `postpone`, `decline`, `cancel`, `markDidNotProceed`, `complete`). Each method locks the booking row (`SELECT … FOR UPDATE`) inside a transaction, re-checks the transition against the locked row (so a stale copy cannot overwrite a newer status), requires a reason where §5 does, writes the `booking_status_histories` row, and sends the email after commit. Rule violations raise `App\Exceptions\InvalidBookingTransition`, whose message is shown to the administrator. Completion and Did Not Proceed are only possible on or after the activity date. Permissions per action: confirm/propose/decline `bookings.review`; schedule `bookings.schedule` + `bookings.assign-staff`; postpone/cancel `bookings.update`; complete/did-not-proceed `bookings.complete`.

**Alternatives:** proposals are `booking_alternatives` rows; a new proposal supersedes an unanswered one. Requesters answer through a signed, expiring link (14 days, `AlternativeResponseController`); opening it only shows the proposal, answering needs a button press (POST), so link scanners cannot answer. The tracking page offers a fresh link while a proposal is pending.

**Scheduling:** time, venue and at least one active staff member; `StaffConflictChecker` warns about overlapping Confirmed/Scheduled activities on the same date (touching times do not conflict); the administrator may tick “Assign anyway”. Editing a Scheduled booking keeps the status and emails updated details; changing the start time resets the reminder.

**Reminders:** `bookings:send-reminders` (hourly via `routes/console.php`) emails the requester and active assigned staff once per schedule, `reminder_hours_before` (48) ahead; `bookings.reminder_sent_at` is claimed atomically to prevent duplicates.

```mermaid
stateDiagram-v2
    [*] --> PendingReview: submitted (+ email verified for guests)
    PendingReview --> Confirmed: admin confirms
    PendingReview --> AwaitingClientResponse: admin proposes alternative
    PendingReview --> Declined: admin (reason)
    PendingReview --> Cancelled: client/admin (reason)
    AwaitingClientResponse --> Confirmed: client accepts
    AwaitingClientResponse --> PendingReview: client declines alternative [Q-01]
    AwaitingClientResponse --> Cancelled: client/admin (reason)
    Confirmed --> Scheduled: admin (time, venue, staff set)
    Confirmed --> AwaitingClientResponse: admin proposes new date [Q-04]
    Confirmed --> Postponed: admin (reason)
    Confirmed --> Cancelled: client/admin (reason)
    Scheduled --> Completed: admin (on/after date)
    Scheduled --> DidNotProceed: admin (reason, on/after date)
    Scheduled --> AwaitingClientResponse: admin proposes new date [Q-04]
    Scheduled --> Postponed: admin (reason)
    Scheduled --> Cancelled: client (within rules) / admin (reason)
    Postponed --> AwaitingClientResponse: admin proposes new date [Q-03]
    Postponed --> Cancelled: client/admin (reason)
    Completed --> [*]
    Declined --> [*]
    Cancelled --> [*]
    DidNotProceed --> [*]: [Q-02]
```

**Guest verification (Q-05):** guest bookings are stored with `verified_at = NULL` and excluded from the admin queue (`Booking::verified()` scope) until the requester verifies their email.

**Repeat submissions:** `BookingRequestController::store()` keeps a fingerprint of the last request in the session. The same details sent again from the same browser within `eyecare.booking.duplicate_window_minutes` (10) show the first request instead of creating another. Other visitors never see an existing request this way; repeated requests from different browsers are limited by the `booking` rate limiter.

## 8. Design system and frontend — Implemented

**Tokens** (`resources/css/app.css`, `@theme`): Palette from the earlier working identity (24 Nov 2026), kept for Insight Eye Services.
- `ink`: Deep Navy, `ink-950` = #102B46. The primary colour, used for headings, dark surfaces, the logo mark and the footer.
- `brand`: Teal, `brand-500` = #159EAD. The secondary colour. Buttons, links and focus rings use `brand-600`/`700` so text keeps at least 4.5:1 contrast.
- `aqua`: Aqua, `aqua-400` = #51D2C1. The accent, used for highlights on dark backgrounds.
- `slate-50`: Soft White #F3F8FA (backgrounds). `slate-600`: Slate Grey #526575 (supporting text).
- `accent` (amber): warnings only.
- Fonts: Inter (`font-sans`, body text) and Manrope (`font-display`, headings), self-hosted from Bunny Fonts by the Laravel Vite plugin.
- `shadow-card`, `shadow-raised`.

Changing the tokens re-themes the whole application.

**Company identity**: `config('eyecare.company')` holds name, short name, motto, positioning, promise, logo paths and contact details. `x-ui.logo` shows the configured logo image, or a temporary text logo (navy eye mark, short name, rest of the name). Page titles and Open Graph use the company name. `SiteSettings::apply()` sets `app.name` to the company name, so email headers and footers and the two-factor app label follow it. `public/favicon.svg` is a temporary icon.

**Blade components** (`resources/views/components`):

| Group | Components |
|---|---|
| `layouts/` | `base` (document shell, skip link, `js` class), `auth`, `app` (sidebar shell), `admin`, `client` |
| `ui/` | `icon` (single inline SVG set), `button` (primary/secondary/ghost/danger; sm/md/lg; link or button), `card`, `badge` (tones), `alert`, `flash`, `page-header`, `stat`, `empty-state`, `logo` |
| `form/` | `input`, `label`, `select`, `textarea`, `checkbox`. All wire `label for`, `aria-invalid` and `aria-describedby` for hints and errors |

**JavaScript** (`resources/js`): `app.js` scans for `data-module="name"` and dynamically imports `modules/name.js` (Vite emits one small chunk per module). Modules: `site-nav` (public phone menu), `sidebar` (mobile drawer, Escape, focus return), `dismissible`, `select-all`, `auto-refresh`, `two-factor-challenge` (code / recovery-code toggle), `booking-form`, `lightbox` (gallery viewer on a native `<dialog class="ui-modal">`), `gallery-upload`, `turnstile` (loads Cloudflare's script on first use of the booking form, or 3 s after page load, then renders the widget; the server-side check is unchanged). The unused `dropdown` and `modal` modules and the `x-ui.modal` component were removed in Phase 6.3.

**Progressive enhancement:** the base layout adds `class="js"` to `<html>`. The `js:` Tailwind variant (`@custom-variant js`) shows JS-only controls only when scripts run; without JavaScript the navigation is a plain list and both 2FA fields are visible. Reduced-motion preferences are respected.

## 9. Folder structure (current, 24 Nov 2026)

```
app/
  Actions/Fortify/        AuthenticateUser, CreateNewUser, Enable/DisableTwoFactorAuthentication, password and profile actions
  Console/Commands/       CreateAdminUser (app:create-admin), SendActivityReminders (bookings:send-reminders)
  Enums/                  UserRole, Permission, BookingStatus, RequestType, OrganisationType, ActorType,
                          AlternativeStatus, DeliveryStatus, ContactSubject, VerificationResult
  Exceptions/             InvalidBookingTransition, StaffConflictException
  Http/Controllers/       Public/ (home, pages, services, gallery, booking, tracking, feedback, alternative responses, contact)
                          Client/ (dashboard, bookings, profile, organisations, notifications)
                          Admin/  (dashboard, bookings and actions, calendar, staff, services, clients,
                                   organisations and contacts, screening outcomes, gallery, consent, reports, email templates and log,
                                   settings, audit log, security)
  Http/Middleware/        EnsureAccountIsActive, EnsureTwoFactorEnabled, SecurityHeaders
  Http/Responses/         NeutralPasswordResetLinkResponse
  Http/Requests/          Public/, Client/, Admin/ form requests
  Jobs/                   ProcessGalleryImage
  Listeners/              RecordNotificationDelivery
  Mail/                   ContactEnquiryReceived
  Models/                 User + 17 domain models
  Notifications/          Booking emails (queued, logged) and BookingUpdate (in-portal)
  Policies/               BookingPolicy, OrganisationPolicy
  Providers/              AppServiceProvider (settings, rate limits, @mdtext), FortifyServiceProvider
  Rules/                  TurnstileToken
  Services/               BookingWorkflow, BookingRequestService, BookingReferenceGenerator, StaffConflictChecker,
                          GuestBookingLinker, TurnstileVerifier, FeedbackRecorder, AuditLogger,
                          GalleryImageProcessor, GalleryPublisher, BookingReport, CsvWriter, EmailTemplates, SiteSettings
config/eyecare.php        Company identity, About statements, booking rules, gallery limits, feature switches
database/                 17 migrations, factories (every model), seeders (roles, services, gallery categories, demo users)
public/favicon.svg        Temporary brand icon
resources/
  css/app.css             Tailwind 4 theme (brand tokens)
  js/app.js + modules/    Progressive-enhancement modules loaded per [data-module]
  views/                  components/{layouts,ui,form,site}, public, auth, client, admin, emails, errors, partials
tests/                    Feature/{Admin,Auth,Booking,DataModel,Gallery,Portal,PublicSite,Workflow}, Unit
docs/                     Architecture, database, routes, testing, troubleshooting, checklist, log, system audit
```

## 10. Testing — Implemented

PHPUnit 12 against the MySQL database `eye_care_testing` only (guard in `tests/TestCase.php`). Roles and permissions are seeded for every test run. See [TESTING_GUIDE.md](TESTING_GUIDE.md).

## 11. Decision record: admin portal — custom Blade (approved 20 Nov 2026)

Filament 5 is Laravel 13 compatible but is built on Livewire and Alpine.js, which conflicts with the no-Alpine rule. The project owner chose a custom Blade admin for full control and one consistent design system, accepting a longer build. Business rules (services, policies) do not depend on this choice.
