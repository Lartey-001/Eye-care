# Routes

There is no public API in the first release; every route returns HTML or a redirect. Live list: `php artisan route:list` (all) or `php artisan route:list --except-vendor` (application routes only).

## Public website (`routes/web.php`) — Phase 2

| Method | URL | Name | Controller | Purpose |
|---|---|---|---|---|
| GET | `/` | `home` | `Public\HomeController` | Home: hero, up to 4 active services, who we serve, process, impact figures (only once completed activities exist), latest 6 published photographs, call to action |
| GET | `/about` | `about` | `Public\PageController@about` | About: who we are, motto, vision, mission, core values, objectives (draft statements from `config('eyecare.about')`, D-01) |
| GET | `/services` | `services` | `Public\ServiceController@index` | Active services in display order |
| GET | `/who-we-serve` | `who-we-serve` | `Public\PageController@whoWeServe` | One card per request type |
| GET | `/how-it-works` | `how-it-works` | `Public\PageController@howItWorks` | Process, status meanings, FAQ |
| GET | `/gallery` | `gallery` | `Public\GalleryController@index` | Published photographs only; `?category={slug}`; paginated (12) |
| GET | `/contact` | `contact` | `Public\ContactController@show` | Contact details + form; `?subject=screening_request` preselects the topic |
| POST | `/contact` | `contact.store` | `Public\ContactController@store` | Validated (`ContactEnquiryRequest`), `throttle:contact` (5 per 10 min, 30 per day per IP), honeypot; emails `COMPANY_ENQUIRIES_EMAIL`; nothing stored |
| GET | `/privacy-policy` | `privacy` | `Public\PageController@privacy` | Privacy policy (draft notice while `LEGAL_PAGES_DRAFT=true`) |
| GET | `/terms-of-use` | `terms` | `Public\PageController@terms` | Terms of use (same draft notice) |
| GET | `/sitemap.xml` | `sitemap` | `SitemapController` | XML sitemap of the public pages above |

"Request a screening" buttons (`x-site.request-button`) link to the booking form (`booking.create`).

## Booking requests and tracking — Phase 3

| Method | URL | Name | Controller | Purpose |
|---|---|---|---|---|
| GET | `/book` | `booking.create` | `Public\BookingRequestController@create` | Five-step request form; `?service={slug}` preselects a service; signed-in clients get their name and (locked) email pre-filled |
| POST | `/book` | `booking.store` | `…@store` | `StoreBookingRequest` validation + Turnstile; `throttle:booking` (5 per 10 min, 20 per day per IP); creates the booking via `BookingRequestService::submit()` |
| GET | `/book/received` | `booking.confirmation` | `…@confirmation` | One-time confirmation with the reference (booking id held in the flashed session, not the URL); otherwise redirects to `/book` |
| GET | `/book/verify/{reference}/{token}` | `booking.verify` | `…@verify` | Guest email confirmation link (48-character token, stored hashed, valid 7 days); `throttle:booking-verify` (10/min) |
| GET | `/track` | `tracking.show` | `Public\TrackingController@show` | Reference + email lookup form |
| POST | `/track` | `tracking.lookup` | `…@lookup` | Shows status and timeline only when reference **and** email match; same message otherwise; `throttle:tracking` (10/min, 100/day per IP) |
| POST | `/track/resend-confirmation` | `tracking.resend` | `…@resendConfirmation` | `reference` + `email`. For an unconfirmed request, sends a new confirmation link to the address on the request (old link stops working; 2-minute cool-down). `throttle:tracking` + `throttle:booking-resend` (5/hour per IP, 5/day per reference) |

## Admin booking pages — Phase 3 (read-only)

| Method | URL | Name | Middleware | Purpose |
|---|---|---|---|---|
| GET | `/admin/bookings` | `admin.bookings.index` | admin group + `two-factor.enforced`; `BookingPolicy::viewAny` | Verified requests; `?status=`, `?q=` (reference, name, email, organisation, location); 20 per page |
| GET | `/admin/bookings/{booking}` | `admin.bookings.show` | same; `BookingPolicy::view` | Details, status history (with actor), contact, emails sent. Unverified requests → 404 |

Error pages (`resources/views/errors`): 403, 404, 419, 429, 500, 503 use the branded `x-layouts.error` layout.

## Authenticated application routes (`routes/web.php`)

| Method | URL | Name | Middleware | Purpose |
|---|---|---|---|---|
| GET | `/dashboard` | `dashboard` | `auth`, `verified` | Fortify's post-login home. Redirects clients to `/account`, admins to `/admin`; 403 for users without a role |
| GET | `/account` | `client.dashboard` | `auth`, `verified`, `role:client` | Client portal overview |
| GET | `/admin` | `admin.dashboard` | `auth`, `verified`, `role:admin`, `two-factor.enforced` | Admin dashboard |
| GET | `/admin/security` | `admin.security.show` | `auth`, `verified`, `role:admin`, `password.confirm` | Two-factor setup, confirmation and recovery codes (reachable before 2FA is set up) |

All `web` routes, including Fortify's, also pass through `EnsureAccountIsActive`.

### Middleware aliases (`bootstrap/app.php`)

| Alias | Class |
|---|---|
| `role`, `permission`, `role_or_permission` | Spatie permission middleware |
| `two-factor.enforced` | `App\Http\Middleware\EnsureTwoFactorEnabled` |

## Authentication routes (Laravel Fortify)

Registered by Fortify. GET views are set in `FortifyServiceProvider::configureViews()`.

| Method | URL | Name | Behaviour |
|---|---|---|---|
| GET / POST | `/login` | `login` / `login.store` | `auth/login`; credentials via `AuthenticateUser`; 5/min per email + IP |
| POST | `/logout` | `logout` | Ends the session |
| GET / POST | `/register` | `register` / `register.store` | `auth/register`; `CreateNewUser` (always a client); sends verification email |
| GET / POST | `/forgot-password` | `password.request` / `password.email` | Request a reset link |
| GET | `/reset-password/{token}` | `password.reset` | `auth/reset-password` |
| POST | `/reset-password` | `password.update` | `ResetUserPassword` |
| GET | `/email/verify` | `verification.notice` | `auth/verify-email` |
| GET | `/email/verify/{id}/{hash}` | `verification.verify` | Signed, expiring link |
| POST | `/email/verification-notification` | `verification.send` | Resend (throttled) |
| GET / POST | `/user/confirm-password` | `password.confirm` / `password.confirm.store` | `auth/confirm-password` |
| GET | `/user/confirmed-password-status` | `password.confirmation` | JSON status (Fortify) |
| GET / POST | `/two-factor-challenge` | `two-factor.login` / `two-factor.login.store` | `auth/two-factor-challenge`; code or recovery code; 5/min |
| POST | `/user/two-factor-authentication` | `two-factor.enable` | Starts setup (password confirmation). `force=1` is refused once 2FA is confirmed |
| POST | `/user/confirmed-two-factor-authentication` | `two-factor.confirm` | Confirms setup with a code |
| DELETE | `/user/two-factor-authentication` | `two-factor.disable` | Disables 2FA. **Refused (403) for administrators** |
| GET | `/user/two-factor-qr-code`, `/user/two-factor-secret-key` | `two-factor.qr-code`, `two-factor.secret-key` | JSON (Fortify); password confirmation required |
| GET / POST | `/user/two-factor-recovery-codes` | `two-factor.recovery-codes` / `two-factor.regenerate-recovery-codes` | List / regenerate recovery codes |
| PUT | `/user/password` | `user-password.update` | Change password (no screen yet; Phase 5) |
| PUT | `/user/profile-information` | `user-profile-information.update` | Update name/email (no screen yet; Phase 5) |

## Console commands

| Command | Purpose |
|---|---|
| `php artisan app:create-admin {--name=} {--email=}` | Create a verified administrator (password prompted interactively) |
| `php artisan db:seed` | Reference data (+ demo users outside production when `DEMO_USER_PASSWORD` is set) |

## Other

| URL | Purpose |
|---|---|
| `/up` | Laravel health check |
| `POST /_boost/browser-logs` | Laravel Boost dev tool; only active with `APP_ENV=local` or debug on; not installed in production (`--no-dev`) |

## Booking management — Phase 4

Admin routes below are inside the admin group (`auth`, `verified`, `role:admin`, `two-factor.enforced`); each action also checks its own permission and refuses unverified requests (404).

| Method | URL | Name | Permission | Purpose |
|---|---|---|---|---|
| POST | `/admin/bookings/{booking}/confirm` | `admin.bookings.confirm` | `bookings.review` | Pending Review → Confirmed; `agreed_date` (today or later), optional `note` |
| POST | `/admin/bookings/{booking}/propose` | `admin.bookings.propose` | `bookings.review` | Propose an alternative (`proposed_date`, optional `starts_at`/`ends_at`/`venue`, required `message`); → Awaiting Client Response, or replaces an unanswered proposal |
| POST | `/admin/bookings/{booking}/schedule` | `admin.bookings.schedule` | `bookings.schedule` + `bookings.assign-staff` | Confirmed → Scheduled, or update a Scheduled booking (`starts_at`, `ends_at`, `venue`, `staff_ids[]`, optional `allow_conflicts`) |
| POST | `/admin/bookings/{booking}/complete` | `admin.bookings.complete` | `bookings.complete` | Scheduled → Completed (on/after the activity date) |
| POST | `/admin/bookings/{booking}/{action}` | `admin.bookings.change` | decline: `bookings.review`; postpone, cancel: `bookings.update`; did-not-proceed: `bookings.complete` | `action` ∈ `decline`, `postpone`, `cancel`, `did-not-proceed`; `reason` required |
| GET | `/admin/calendar` | `admin.calendar` | `bookings.view-any` | Month view of Confirmed/Scheduled activities; `?month=YYYY-MM` |
| GET | `/admin/staff` | `admin.staff.index` | `staff.manage` | Staff list with upcoming assignment counts |
| GET / POST | `/admin/staff/create`, `/admin/staff` | `admin.staff.create` / `.store` | `staff.manage` | Add staff (name, unique email, phone, role) |
| GET / PUT | `/admin/staff/{staff}/edit`, `/admin/staff/{staff}` | `admin.staff.edit` / `.update` | `staff.manage` | Edit staff; shows upcoming assignments |
| PATCH | `/admin/staff/{staff}/status` | `admin.staff.toggle` | `staff.manage` | Deactivate / reactivate (no deletion) |

### Requester's answer to a proposal (public, `signed` + `throttle:booking-verify`)

| Method | URL | Name | Purpose |
|---|---|---|---|
| GET | `/book/alternatives/{alternative}` | `booking.alternative.show` | Shows the proposal with Accept / Decline buttons (signed with the same expiry) |
| POST | `/book/alternatives/{alternative}/accept` | `booking.alternative.accept` | → Confirmed with the proposed date/time/venue; admins alerted |
| POST | `/book/alternatives/{alternative}/decline` | `booking.alternative.decline` | Optional `note`; → Pending Review; admins alerted |

### Scheduled task

| Command | Schedule | Purpose |
|---|---|---|
| `php artisan bookings:send-reminders` | Hourly (`routes/console.php`) | Reminder to requester and active assigned staff for Scheduled activities starting within `BOOKING_REMINDER_HOURS_BEFORE` (48) hours; once per schedule |

## Client portal, feedback, outcomes and audit log — Phase 5a

### Client portal (`/account`, middleware `auth`, `verified`, `role:client`; ownership via `BookingPolicy`)

| Method | URL | Name | Purpose |
|---|---|---|---|
| GET | `/account/bookings` | `client.bookings.index` | The client's own bookings (10 per page) |
| GET | `/account/bookings/{booking}` | `client.bookings.show` | Details, agreed arrangements, progress timeline, proposal, cancellation, feedback (`view`) |
| POST | `/account/bookings/{booking}/accept` | `client.bookings.accept` | Accept the pending proposal (`respond`); recorded as the client |
| POST | `/account/bookings/{booking}/decline` | `client.bookings.decline` | Decline it with optional `note` (`respond`) |
| POST | `/account/bookings/{booking}/cancel` | `client.bookings.cancel` | `reason` required; only until `BOOKING_CLIENT_CANCELLATION_HOURS` (48) before the activity (`cancel`, re-checked on the locked row) |
| POST | `/account/bookings/{booking}/feedback` | `client.bookings.feedback` | `rating` 1–5, optional `comments`; once, after completion (`giveFeedback`) |
| GET | `/account/profile` | `client.profile.edit` | Account (Fortify `PUT /user/profile-information`), contact details, password (Fortify `PUT /user/password`), organisations |
| PUT | `/account/profile/contact` | `client.profile.contact` | Phone, town/city, region (`client_profiles`) |
| POST | `/account/organisations` | `client.organisations.store` | Create an organisation; the client becomes its primary contact |
| PUT | `/account/organisations/{organisation}` | `client.organisations.update` | Edit an organisation the client is a contact for (`OrganisationPolicy`) |
| GET | `/account/notifications` | `client.notifications.index` | In-portal messages; opening the page marks them read; unread count shown in the menu |

### Feedback by signed link (public, `signed` + `throttle:booking-verify`)

| Method | URL | Name | Purpose |
|---|---|---|---|
| GET / POST | `/feedback/{reference}` | `feedback.show` / `feedback.store` | Link in the "activity completed" email, valid 30 days; once per booking |

### Admin

| Method | URL | Name | Permission | Purpose |
|---|---|---|---|---|
| POST | `/admin/bookings/{booking}/outcome` | `admin.bookings.outcome` | `outcomes.record` | Record or correct `people_screened` and `referrals_made` (≤ screened) for a Completed booking |
| GET | `/admin/audit-log` | `admin.audit.index` | `audit.view` | Audit entries, newest first; filters `action`, `user`, `from`, `to`, `q` |

## Gallery, reports and administration — Phase 5b

All under `/admin` with `auth`, `verified`, `role:admin` and `two-factor.enforced`. Permissions are checked in each controller or form request.

### Gallery and consent

| Method | URL | Name | Permission | Purpose |
|---|---|---|---|---|
| GET | `/admin/gallery` | `admin.gallery.index` | `gallery.manage` | Photographs with state badges; filters `state` (draft, published, processing, failed), `category`, `consent`; refreshes while photos are processing |
| GET / POST | `/admin/gallery/upload` | `admin.gallery.upload` / `.upload.store` | `gallery.manage` | Batch upload: `consent_mode` existing\|new, consent fields, shared details, `minors_pictured`, `publish_now`, `photos[]` |
| POST | `/admin/gallery/bulk` | `admin.gallery.bulk` | `gallery.publish` | `action` publish\|unpublish, `entries[]`; reports photos that could not be published |
| GET | `/admin/gallery/{entry}/edit` | `admin.gallery.edit` | `gallery.manage` | Preview, consent, details form, actions |
| PUT | `/admin/gallery/{entry}` | `admin.gallery.update` | `gallery.manage` | Title, caption, category, consent record, event details, children pictured |
| DELETE | `/admin/gallery/{entry}` | `admin.gallery.destroy` | `gallery.manage` | Delete the files; soft-delete the record |
| POST | `/admin/gallery/{entry}/publish` · `/unpublish` · `/retry` | `admin.gallery.publish` · `.unpublish` · `.retry` | `gallery.publish` (retry: `gallery.manage`) | Publishing is refused unless processed with complete consent |
| GET | `/admin/consent-records` | `admin.consent.index` | `gallery.manage` | Consent records with photo counts |
| GET / PUT / DELETE | `/admin/consent-records/{consent}` (`/edit` for GET) | `admin.consent.edit` / `.update` / `.destroy` | `gallery.manage` | Edit (no longer complete → its photos are unpublished); delete only when it covers no photos |
| GET | `/admin/consent-records/{consent}/form` | `admin.consent.download` | `gallery.manage` | Download the private signed-form scan |

### Reports

| Method | URL | Name | Permission | Purpose |
|---|---|---|---|---|
| GET | `/admin/reports` | `admin.reports.index` | `reports.view` | Figures for `from`–`to` (default: last 12 months; at most 5 years) |
| GET | `/admin/reports/export/{type}` | `admin.reports.export` | `reports.view` | `type` summary\|bookings; CSV download; audited |

### Clients, organisations and services

| Method | URL | Name | Permission | Purpose |
|---|---|---|---|---|
| GET | `/admin/clients` | `admin.clients.index` | `clients.manage` | Client accounts; `q`, `status` active\|inactive |
| GET | `/admin/clients/{client}` | `admin.clients.show` | `clients.manage` | Profile, organisations, booking history (404 for non-clients) |
| PATCH | `/admin/clients/{client}/status` | `admin.clients.toggle` | `users.manage` | Deactivate / reactivate |
| GET/POST/PUT | `/admin/organisations` (resource without destroy) | `admin.organisations.*` | `organisations.manage` | List (`q`, `type`), add, view (contacts, history, unlinked requests), edit |
| POST / PUT / DELETE | `/admin/organisations/{organisation}/contacts[/{contact}]` | `admin.organisations.contacts.store` / `.update` / `.destroy` | `organisations.manage` | Contacts (email or phone required; one primary) |
| POST | `/admin/bookings/{booking}/organisation` | `admin.bookings.organisation` | `organisations.manage` | Link (`organisation_id`) or unlink (empty) |
| POST | `/admin/bookings/{booking}/notes` | `admin.bookings.notes` | `bookings.update` | Save administrative notes (`admin_notes`, up to 5,000 characters; empty clears them) |
| GET/POST/PUT | `/admin/services` (resource without show/destroy) | `admin.services.*` | `services.manage` | List, add, edit |
| PATCH | `/admin/services/{service}/status` | `admin.services.toggle` | `services.manage` | Deactivate / reactivate |

### Emails and settings

| Method | URL | Name | Permission | Purpose |
|---|---|---|---|---|
| GET | `/admin/emails` | `admin.email-templates.index` | `templates.manage` | The editable emails and whether custom wording is in use |
| GET / PUT / DELETE | `/admin/emails/{key}` | `admin.email-templates.edit` / `.update` / `.destroy` | `templates.manage` | Edit subject and opening message (`is_active` false = draft), preview, reset to standard |
| GET | `/admin/emails/log` | `admin.email-log.index` | `templates.manage` | Emails sent or failed; `status`, `q` |
| GET / PUT | `/admin/settings` | `admin.settings.edit` / `.update` | `settings.manage` | Organisation details, booking rules, gallery page size (fields named with `__` for `.`) |
