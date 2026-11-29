# Modules and Features

**System:** Insight Eye Services, Booking & Management System
**Status key:** ✅ complete and tested · ⚠️ complete, needs external configuration · ❌ not implemented

The code location for each module is given so that a developer can find it quickly. Architecture details are in [ARCHITECTURE.md](ARCHITECTURE.md); routes are in [API_AND_ROUTES.md](API_AND_ROUTES.md); tables are in [DATABASE_DESIGN.md](DATABASE_DESIGN.md).

---

## 1. Public website (§4.1)

| Feature | Status | Notes / code |
|---|---|---|
| Home, About (vision, mission, values, objectives, motto), Services, Who we serve, How it works, Gallery, Contact | ✅ | `resources/views/public/*`, `Public\PageController` |
| Services catalogue (client, 29 Nov 2026): **Core Screening Services** (5 bookable services with icons and "Enquire about this service", which opens the booking form with the service selected) and **Data and Reporting Services** (4 information cards with a "Discuss reporting for your school" contact link). Home shows up to six core services; a professional fallback if none are active | ✅ | Content in Admin → Services (core) and `config/eyecare.php` → `data_services` (reporting). **The software does not implement** a school results dashboard, referral letters, per-student progress tracking or student-level analytics: see HANDOVER §3.3 |
| Contact form (validation, rate limit, honeypot; emailed to the enquiries address) | ⚠️ | Needs email delivery. Enquiries are not stored (S-11) |
| Privacy policy and terms | ⚠️ | Draft texts with a "Draft" notice until approved (`LEGAL_PAGES_DRAFT`) |
| Company details from Settings or `.env` (name, contact, hours, logo) | ⚠️ | Contact details are **placeholders** until set |
| SEO: titles, descriptions, sitemap, `robots.txt`, `noindex` on private pages | ✅ | `SitemapAndSeoTest` |
| Responsive (320–1920 px), works without JavaScript, WCAG 2.1 AA automated checks | ✅ | Phase 6.3 report |

## 2. Booking request form (§4.2)

| Feature | Status | Notes / code |
|---|---|---|
| Five-step guided form (request type, service, date and place, contact, review) | ✅ | `public/booking/create.blade.php`, `resources/js/modules/booking-form.js` |
| Guests (no account) and clients | ✅ | `BookingRequestController`, `BookingRequestService` |
| Reference `EC-YYYY-NNNN` | ✅ | `BookingReferenceGenerator` |
| Guest email confirmation (one-time link; re-send with a 2-minute cool-down) | ⚠️ | Needs email delivery |
| Repeat-submission protection; rate limits | ✅ | |
| Spam protection (Cloudflare Turnstile, server-side, fails closed) | ⚠️ | Needs real keys (free) |
| Guest tracking by reference and email | ✅ | `TrackingController` |

## 3. Client portal (§4.3)

| Feature | Status | Notes / code |
|---|---|---|
| Registration, sign-in, password reset (neutral response) | ✅ | Fortify, `app/Actions/Fortify` |
| Email verification of client accounts | ⚠️ | Built; off until email works (`EMAIL_VERIFICATION_ENABLED`) |
| Dashboard, My bookings with status timeline | ✅ | `Client\*` controllers |
| Accept or decline a proposed alternative (portal or signed email link) | ✅ | |
| Cancel within the allowed window (default 48 h before) | ✅ | `BookingPolicy` |
| Feedback after completion (portal or signed email link) | ✅ | `FeedbackRecorder` |
| Notifications page | ✅ | Database notifications |
| Profile: details, contact, password, organisations | ✅ | |
| Guest requests linked to a new account with the same verified email | ✅ | `GuestBookingLinker` |

## 4. Admin portal (§4.4)

| Feature | Status | Notes / code |
|---|---|---|
| Mandatory 2FA, recovery codes | ✅ | `EnsureTwoFactorEnabled` |
| Dashboard (status counts, waiting list, next two weeks) | ✅ | |
| Bookings: search, filters, detail, all nine statuses with rules and reasons | ✅ | `BookingWorkflow`, `BookingStatus` |
| Propose an alternative (signed Accept/Decline links, response deadline) | ✅ | |
| Scheduling: time, venue, staff; staff-clash warning and "Assign anyway" | ✅ | `StaffConflictChecker` |
| Outcome figures (screened, referred) | ✅ | |
| Administrative notes on a booking (FR-AD-11) | ✅ | Added 28 Nov 2026: "Administrative notes" card on the admin booking page (`BookingNotesController`). Admin-only, audited (without copying the text), never shown to requesters or in emails or exports. `AdminBookingNotesTest` |
| Calendar (month grid; agenda on phones) | ✅ | |
| Clients (view, deactivate), Organisations (contacts, link requests) | ✅ | |
| Staff (no login; assignment; reminders) | ✅ | |
| Services (create, edit, order, deactivate) | ✅ | |
| **Service capacity enforcement** | ❌ | Displayed, **not enforced**. Pending business-rule decision Q-12 |
| Reports with date range, chart, breakdowns; summary and bookings CSV | ✅ | `BookingReport`, `CsvWriter` |
| Email templates (subject and opening editable); email log | ✅ | `EmailTemplates` |
| Settings (company details, booking rules, gallery) | ✅ | `SiteSettings` |
| Audit log with filters | ✅ | `AuditLogger` |
| Admin account management screen | ❌ | Not in scope. Admins are created with `php artisan app:create-admin` |
| Staff logins | ❌ | Not in first release (decision D-06) |

## 5. Gallery (§4.5)

| Feature | Status | Notes / code |
|---|---|---|
| Upload of up to 40 photos at once, with previews | ✅ | `GalleryUploadController`, `gallery-upload.js` |
| Consent records (event, given by, date, reference, private scan); children question | ✅ | `ConsentRecordController` |
| Background processing: resize, WebP, metadata (EXIF and GPS) removed | ⚠️ | Needs a running queue worker |
| Draft and publish (bulk); publishing blocked without complete consent | ✅ | `GalleryPublisher` |
| Public gallery with categories and an accessible viewer | ✅ | `lightbox.js` |

## 6. Notifications (§4.6)

| Email | Recipient | Status |
|---|---|---|
| Request received, with the email-confirmation link for guests (`BookingRequestReceived`) | Requester | ⚠️ needs email delivery (all rows) |
| New request for review (`NewBookingRequestForReview`) | Active admins | ⚠️ |
| Status changed (Confirmed, Scheduled, Postponed, Declined, Cancelled, Did Not Proceed) | Requester | ⚠️ |
| Alternative proposed (Accept/Decline) | Requester | ⚠️ |
| Client accepted or declined a proposal (`AlternativeResponseReceived`) | Admins | ⚠️ |
| Client cancelled a booking (`BookingCancelledByClient`) | Admins | ⚠️ |
| Activity reminder (hourly schedule; default 48 h before) | Requester; assigned staff | ⚠️ needs cron as well |
| Activity completed, with feedback link | Requester | ⚠️ |
| Contact enquiry | Enquiries address (reply-to = sender) | ⚠️ |
| Password reset; email verification | Account holder | ⚠️ |

All emails are built and tested with fakes, and reviewed in the local mail log. Delivery to real inboxes has **not** been tested; no provider is configured yet.

## 7. Business rules (§5)

| Rule | Status |
|---|---|
| A request is not a booking until an admin confirms it | ✅ |
| Allowed status transitions only; final statuses can't change | ✅ |
| Reason required for Declined, Cancelled, Postponed, Did Not Proceed | ✅ |
| Completion and Did Not Proceed only on or after the activity date | ✅ |
| Referred ≤ screened | ✅ |
| Client cancellation window; proposal response window; feedback link validity | ✅ (editable in Settings) |
| Staff double-booking warning | ✅ |
| Capacity per service | ❌ (Q-12) |
