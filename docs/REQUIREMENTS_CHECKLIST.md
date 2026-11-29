# Requirements Checklist

> **Source of truth:** *Eye Care Booking & Management System – Client Review v1.1* (20 Nov 2026).
> Section numbers in brackets, e.g. **[§4.2]**, point to that document.
> **Status key:** ☐ not started · ◐ in progress · ☑ done (acceptance criteria passed and tested)

---

## 1. User roles [§3]

| Role | Access | Status in v1.1 |
|---|---|---|
| Public visitor | Public website, booking form, request tracking | Confirmed |
| Client | Authenticated client portal; own records only | Confirmed |
| Administrator | Admin portal, **two-factor authentication required** | Confirmed |
| Staff | Restricted view of assigned activities | **Optional – pending client approval** (D-06) |

---

## 2. Functional requirements

### 2.0 Foundation [§9 Phase 1] — complete, awaiting acceptance
| Acceptance criterion (§9) | Status | Evidence |
|---|---|---|
| Application runs; database connection works | ☑ | MySQL `eye_care` migrated; `/up` returns 200 |
| Data model reviewed | ☑ implemented, ◐ awaiting review | 19 application tables, models, factories (`DATABASE_DESIGN.md`) |
| Test users can log in with the correct access | ☑ | `AccessControlTest`, `TwoFactorAuthenticationTest`, `SecurityHardeningTest` |
| Client and administrator access separated | ☑ | `role:` middleware; 403 tests both ways |
| Administrator two-factor authentication [§3, §7] | ☑ | Mandatory; cannot be disabled or force-replaced by crafted requests |
| Shared layouts functional; look and navigation approved | ☑ functional, ◐ **visual approval pending** | Auth, client and admin layouts render in tests; manual browser check outstanding |

### 2.0b Public website [§9 Phase 2] — complete, awaiting acceptance
| Acceptance criterion (§9) | Status | Evidence |
|---|---|---|
| All pages show approved content | ◐ Pages built; **content is placeholder copy awaiting the client's text and photographs (D-01)** | `resources/views/public/*` |
| Pages display correctly on phone, tablet and desktop | ☑ responsive layouts built, ◐ **manual visual check pending** | — |
| Navigation works | ☑ | `PublicPagesTest` (links, current page) |
| Only published gallery images appear | ☑ | `GalleryPageTest`, mutation-checked |

### 2.0c Booking requests [§9 Phase 3] — complete, awaiting acceptance
| Acceptance criterion (§9) | Status | Evidence |
|---|---|---|
| A guest request is saved | ☑ | `BookingSubmissionTest` |
| It receives a reference | ☑ | `BookingReferenceGeneratorTest` (format, sequence, per-year, no repeats) |
| It receives an email | ☑ queued acknowledgement, logged in `notification_logs`; **real delivery needs a mail provider (D-15)** | `BookingNotificationsTest` |
| It appears in the admin portal | ☑ | `AdminBookingsTest`, `GuestVerificationTest` |

### 2.0d Booking management [§9 Phase 4] — complete, awaiting acceptance
| Acceptance criterion (§9) | Status | Evidence |
|---|---|---|
| A test request can be taken through every status | ☑ all nine statuses reached | `BookingLifecycleTest` (HTTP end-to-end), `BookingStatusTransitionsTest` (81 allowed/refused pairs) |
| The correct emails are sent at each step | ☑ checked against the notification log in order | `BookingLifecycleTest`, `BookingWorkflowTest` |
| Invalid status transitions are rejected | ☑ | `BookingWorkflowTest`, `AdminBookingActionsTest` |
| Status history is recorded | ☑ date, person, actor type, reason | `BookingWorkflowTest` |
| Staff scheduling conflicts are detected | ☑ | `SchedulingAndConflictsTest` |

### 2.0e Client portal, gallery, reports, audit [§9 Phase 5] — complete, awaiting acceptance
| Acceptance criterion (§9) | Status | Evidence |
|---|---|---|
| Clients see only their own bookings | ☑ list, detail, actions, notifications | `ClientBookingsTest`, `ClientNotificationsTest`, `FeedbackTest` |
| Aggregate outcomes are stored | ☑ | `ScreeningOutcomeTest` |
| Significant administrative actions are audited | ☑ incl. gallery, consent, clients, organisations, services, email wording, settings, report exports | `AuditLogTest` and the Phase 5b tests |
| Images cannot be published without consent | ☑ enforced in `GalleryPublisher` for single, bulk and automatic publishing; withdrawing consent unpublishes | `GalleryManagementTest`, `ConsentRecordsTest`, `GalleryUploadTest` |
| Reports export correctly | ☑ summary and bookings CSV, protected against formula injection | `ReportsTest` |

### 2.1 Public website [§4.1] — Phase 2
- ☑ FR-PUB-01 Home (introduction, key messages, calls to action) — services, groups, process, gallery preview, impact figures from real data only
- ☑ FR-PUB-02 About (background, mission, vision, experience) — *AcuVista introduction, motto, vision, mission, core values and objectives (working content supplied by the owner, formal management approval pending; editable in `config/eyecare.php`)*
- ☑ FR-PUB-03 Services (driven by the `services` table)
- ☑ FR-PUB-04 Who We Serve
- ☑ FR-PUB-05 How It Works — process, status meanings, FAQ
- ☑ FR-PUB-06 Gallery (published entries only)
- ☑ FR-PUB-07 Contact (contact information + enquiry channel) — emailed, not stored (Q-07); rate-limited + honeypot
- ☑ FR-PUB-08 Book a Screening (entry to booking form) — `/book`
- ☑ FR-PUB-09 Track a Request (reference **+ email**, no login) — `/track`
- ☑ FR-PUB-10 Login and registration — sign-in, registration (client role), email verification, password reset, role-based landing (`/account`, `/admin`). *Links from the public navigation come with Phase 2.*
- ☑ FR-PUB-11 Privacy policy and terms of use — *draft wording, shown with a draft notice until legal review (D-13)*

### 2.2 Booking request [§4.2] — Phase 3
- ☑ FR-BK-01 Guided 5-step form: request type → service → date & location → contact → review & submit
- ☑ FR-BK-02 Request types: individual, school, company, organisation, church, NGO, community, other
- ☑ FR-BK-03 Organisation-only fields hidden for individual requests (and ignored server-side)
- ☑ FR-BK-04 Group requests capture organisation name, type, contact person, location, participant estimate
- ☑ FR-BK-05 Preferred date, alternative date, venue/location, estimated participants
- ☑ FR-BK-06 Review summary + privacy-notice agreement
- ☑ FR-BK-07 Unique booking reference, format `EC-YYYY-NNNN`, shown on screen and in email
- ☑ FR-BK-08 Rate limiting on submissions
- ☑ FR-BK-09 Spam check (Cloudflare Turnstile or similar)
- ☑ FR-BK-10 Email verification for guest requests **before** they enter the admin review queue — *built and tested; switched off for now at the owner's request (`BOOKING_GUEST_VERIFICATION_ENABLED`), must be on before launch*
- ☑ FR-BK-11 Guest requests auto-linked to a client account registered later with the same **verified** email — *requires a genuinely confirmed account email; inactive while account verification is switched off (O-01)*

### 2.3 Client portal [§4.3] — Phase 5
- ☑ FR-CL-01 Dashboard summary
- ☑ FR-CL-02 New booking request (pre-filled from profile) — *“New request” opens the booking form with details pre-filled*
- ☑ FR-CL-03 My bookings (status, reference, dates)
- ☑ FR-CL-04 Booking details with status timeline
- ☑ FR-CL-05 Accept / decline a proposed alternative — in the portal and through the signed email link
- ☑ FR-CL-06 Cancel within agreed rules (D-07) — *until 48 h before (D-07 default, configurable)*
- ☑ FR-CL-07 Profile and organisation details management
- ☑ FR-CL-08 Feedback on a completed activity — *portal and signed link (Q-09)*
- ☑ FR-CL-09 In-portal booking notifications/messages — *in-portal messages with unread count*

### 2.4 Administration portal [§4.4] — Phases 3–5
- ☑ FR-AD-01 Dashboard: totals, pending, awaiting client response, confirmed, completed, clients — *pending, awaiting response, confirmed, scheduled, completed, totals, clients, review queue, next two weeks*
- ☑ FR-AD-02 Booking management: review, approve, decline, propose alternative, reschedule, postpone, update — reason recorded for each change
- ☑ FR-AD-03 Clients & organisations: profiles, contacts, full booking history — *client accounts (deactivate/reactivate), organisations with contacts and a primary contact, link bookings to organisations*
- ☑ FR-AD-04 Scheduling calendar + warning on overlapping staff assignments — *month calendar + clash warning with “assign anyway”*
- ☑ FR-AD-05 Staff profiles and assignments
- ☑ FR-AD-06 Screening outcomes — **aggregate figures only** (people screened, referrals)
- ☑ FR-AD-07 Reports with export (D-14) — *requests by status, type, service and month; activities, people screened, referrals, feedback; CSV summary and bookings export (no contact details)*
- ☑ FR-AD-08 Notification templates + log of what was sent — *subject and opening message of the 10 requester emails; details, links and buttons always automatic; email log with failures*
- ☑ FR-AD-09 Audit log of significant admin actions — *bookings, scheduling, outcomes, staff, gallery and consent, clients, organisations, services, email wording, settings, report exports*
- ☑ FR-AD-11 Booking administrative notes (§6.3 "Bookings … administrative notes"). Added 28 Nov 2026: admin-only card on the booking page, audited, never shown to requesters (`AdminBookingNotesTest`)
- ☑ FR-AD-10 Settings (agreed configuration) — *organisation details, booking rules, gallery page size; security and server settings stay in `.env`*

### 2.5 Gallery [§4.5] — Phase 2 (display) and Phase 5 (management)
- ☑ FR-GA-01 Responsive grid, optional category filters, captions, optional event date/location, lightbox (public display, Phase 2)
- ☑ FR-GA-02 Only published images appear publicly
- ☑ FR-GA-03 Multi-image upload; title, caption, category, optional event details — *up to 40 per batch, details entered once*
- ☑ FR-GA-04 Consent record: obtained?, given by, date, minors pictured?, signed-form reference — *recorded once per batch; scan optional and private; "children pictured" per batch, editable per photo*
- ☑ FR-GA-05 **Cannot publish until consent is complete (enforced on the server)**
- ☑ FR-GA-06 Strip hidden metadata (incl. GPS) on upload — *re-encoded to WebP; tested with a GPS-tagged photo*
- ☑ FR-GA-07 Preview; publish / unpublish / edit / remove — *one by one or in bulk; optional "publish straight away"*
- ☑ FR-GA-08 File-type and size limits; generated display sizes — *JPEG/PNG/WebP, 20 MB, min 300×200; large 2000 px and thumbnail 640 px*

### 2.6 Notifications (email, first release) [§4.6] — Phases 3–4
| ID | Event | Recipient | Status |
|---|---|---|---|
| FR-NT-01 | Request submitted | Requester | ☑ (queued; logged) |
| FR-NT-02 | New request received | Administrators | ☑ (on verification; logged) |
| FR-NT-03 | Alternative proposed | Requester | ☑ (signed accept/decline link) |
| FR-NT-04 | Status changed (confirm, schedule, postpone, decline, cancel + reason) | Requester | ☑ (also did not proceed, and updated schedule details) |
| FR-NT-05 | Reminder 24–48 h before | Requester + assigned staff | ☑ (48 h, configurable; needs the scheduler running) |
| FR-NT-06 | Activity completed (thanks + feedback invite) | Requester | ☑ (signed 30-day feedback link) |

---

## 3. Business rules [§5]

- BR-01 A submitted booking is a **request**, never an automatic confirmation.
- BR-02 Nine statuses exactly: Pending Review, Awaiting Client Response, Confirmed, Scheduled, Postponed, Completed, Did Not Proceed, Declined, Cancelled.
- BR-03 Only administrators can confirm, schedule, decline, postpone or complete.
- BR-04 Clients can accept/decline a proposed alternative and cancel within agreed rules.
- BR-05 Reason **required** for Declined, Cancelled, Postponed, Did Not Proceed.
- BR-06 Completed, Declined, Cancelled are **final**; repeating an activity needs a new request.
- BR-07 Every status change recorded with date, who, and reason.
- BR-08 Clients can only access their own records.
- BR-09 Only aggregate screening figures; no individual results, diagnoses or prescriptions [§12].
- BR-10 Gallery images must not reveal health information, results, contact details or confidential records.

---

## 4. Non-functional requirements [§7, §8]

| ID | Area | Target | Status |
|---|---|---|---|
| NFR-01 | Browsers/devices | Current Chrome, Edge, Safari, Firefox; desktop, tablet, Android, iOS | ☐ Responsive layouts built; cross-browser testing in Phase 6 |
| NFR-02 | Performance | Public pages ≈3 s on typical mobile data; compressed, sized images | ☐ Phase 2/6 (JS split per module; CSS 14.5 kB gzip) |
| NFR-03 | Accessibility | WCAG 2.1 AA for public pages + booking form | ◐ Foundations in place: labels, `aria-describedby`/`aria-invalid`, skip link, focus styles, reduced motion. Audit in Phase 6 |
| NFR-04 | SEO | Titles, meta descriptions, sitemap, clean URLs | ☑ Unique titles + meta descriptions, canonical/Open Graph tags, `/sitemap.xml`, clean URLs, private pages `noindex` |
| NFR-05 | Analytics | Privacy-friendly, **only if requested** | ☐ |
| NFR-06 | Backups | Daily, retained ≥ 30 days, **restores tested** | ☐ Phase 6 |
| NFR-07 | Security | Hashed passwords, session timeout, server-side validation, RBAC, admin 2FA, rate limiting, upload checks, audit log, HTTPS | ◐ Done: hashing, session lifetime (Q-11), server-side validation, RBAC, mandatory + hardened admin 2FA, login/2FA rate limiting, account deactivation, CSRF, upload checks (type, size, dimensions, re-encoding), audit log, Markdown/HTML escaping of public input in emails, CSV formula-injection protection. Pending: HTTPS (deployment) |
| NFR-08 | Privacy | Privacy notice; comply with applicable data-protection law (Ghana: Data Protection Act 2012, Act 843, if applicable — D-13); no legal-compliance claim without review | ☐ |

---

## 5. Out of scope for the first release [§12, master prompt Part 14]
Online payments · EMR · individual results · diagnosis · prescriptions · SMS/WhatsApp · unapproved staff roles · unrequested integrations.

---

## 6. Pending decisions

**D-xx** items come from §11 of the client document. **Q-xx** items are ambiguities found during analysis. Each has a *temporary development default*, which is configurable wherever possible and can be changed.

> **20 Nov 2026:** the project owner approved building with these defaults **for development only**. Every item below is still **awaiting client confirmation**. Rules for using them:
> - Each default is documented here and, where practical, lives in `config/` or the database, not hard-coded.
> - No irreversible step (data deletion, schema that can't be migrated back) relies on an unconfirmed default.
> - When the client answers, update the row, the code and the tests, and note it in `DEVELOPMENT_LOG.md`.

| ID | Decision needed | Temporary default | Owner |
|---|---|---|---|
| D-01 | Company name, logo, colours, content + supply dates | ◐ **29 Nov 2026: the client supplied the official name Insight Eye Services, mission and vision, and the service catalogue (5 core screening + 4 data and reporting services).** Logo, contact details, photographs and remaining copy are still outstanding. Earlier: Working name, motto, statements, palette and fonts supplied by the owner (AcuVista, 24 Nov 2026), formal management approval pending; **logo, photographs, contact details and remaining page text still to come** | Client |
| D-02 | Final services list | Seeded: the 4 services named in §4.2 | Client |
| D-03 | Individual vs organisation booking fields | Fields as listed in §4.2 | Client |
| D-04 | Account at submission, or guest + account later | Guest allowed (doc already describes guest flow) | Client |
| D-05 | Who approves bookings / who assigns staff | Granular permissions, all granted to `admin` role | Client |
| D-06 | Staff logins in first release? | **No** — staff are records with an email for reminders | Client |
| D-07 | Client edit/cancel rules and time limits | Cancel allowed until 48 h before a scheduled activity (config); no editing | Client |
| D-08 | Status list and rules (§5) | As written + transition table in ARCHITECTURE.md | Client |
| D-09 | Gallery categories; show event dates/locations? | Schools, Corporate, Community, Awareness Programmes; per-entry toggle | Client |
| D-10 | Photo-consent procedure | Fields from §4.5; signed form stored privately | Client |
| D-11 | SMS/WhatsApp | Not in scope | Client |
| D-12 | Which aggregate figures to record | People screened, referrals made | Client |
| D-13 | Applicable data-protection law; retention periods | **No retention rules implemented yet**: nothing is deleted automatically until periods are agreed (audit finding F-12) | Client |
| D-14 | Reporting requirements and export formats | CSV export | Client |
| D-15 | Hosting, domain, backups, support | — | Client |
| Q-01 | Requester **declines** an alternative: what status follows? (§5 is silent) | Back to **Pending Review** so an admin can propose again or decline | Client |
| Q-02 | Is **Did Not Proceed** final? (not listed as final in §5) | Treated as final | Client |
| Q-03 | How does a **Postponed** booking resume? | Admin proposes a new date → Awaiting Client Response | Client |
| Q-04 | "Reschedule": does the admin change the date directly, or propose it to the client? | Propose to the client (Awaiting Client Response) | Client |
| Q-05 | Guest verification needs a state *before* the review queue, but there are exactly 9 statuses | Kept out of the status list: a `verified_at` timestamp on the booking; unverified requests are hidden from the admin queue; their confirmation link expires after 7 days (config), but the records are kept until a retention rule is agreed (F-12) | Developer → Client |
| Q-06 | Can activities span several days? | One date + start/end time per booking | Client |
| Q-07 | Contact "enquiry channel": email only, or stored in the system? | Email to the company inbox, not stored | Client |
| Q-08 | Master prompt asks for testimonials; the document does not mention publishing feedback | Section omitted until the client supplies approved testimonials | Client |
| Q-09 | How do guests (no account) give feedback after completion? | Signed, expiring link in the "activity completed" email | Client |
| Q-10 | Password policy (the document only says "securely hashed") | Minimum 10 characters, letters + numbers. Defined once in `AppServiceProvider::configurePasswordPolicy()`. Breached-password checking (`uncompromised()`) not enabled because it calls an external service | Client |
| Q-11 | Session timeout for inactivity (§7 says sessions "will time out", no duration) | Laravel default `SESSION_LIFETIME=120` minutes (in `.env`) | Client |
| Q-12 | Service capacity (§6.3 "capacity"): should requests above a service's maximum participants be refused, flagged for review, or allowed? | **Pending business-rule decision** (owner, 27 Nov 2026). Capacity is stored and shown on the website; **no enforcement is implemented and none will be assumed** (audit F-10) | Client |

| O-01 | **Owner decision (20 Nov 2026):** account email verification temporarily switched off until email delivery is set up; to be re-enabled at the end of the project | `EMAIL_VERIFICATION_ENABLED=false` (default). Feature code and tests retained. **Launch blocker:** must be `true` in production, and FR-BK-11 linking must use `hasConfirmedEmail()` | Owner |
| O-02 | **Owner decision (20 Nov 2026):** guest booking email verification built but switched off until email delivery is configured. **Superseded 25 Nov 2026:** the owner required the complete guest workflow with verification | `BOOKING_GUEST_VERIFICATION_ENABLED` now defaults to **true**; links can be re-sent from the tracking page. Locally, emails (with the links) are written to `storage/logs/mail.log`. Real delivery still needs a mail provider (6.6) | Owner |
| O-03 | Turnstile keys | Cloudflare test keys during development (approved 20 Nov 2026); real keys from a free Cloudflare account before launch | Owner |

### Where the defaults currently live in code (end of Phase 1)

| Item | Location | How to change |
|---|---|---|
| D-01 brand | Colour tokens in `resources/css/app.css` (`@theme`); company identity in `config/eyecare.php` (`company`, `about`); text logo in `components/ui/logo.blade.php` until an image is set | `COMPANY_*` in `.env`, the admin Settings page, or the config file |
| D-02 services | `database/seeders/ServicesSeeder.php` | Admin service management (Phase 4/5); seeder never overwrites edits |
| D-05 permissions | `app/Enums/Permission.php`, `UserRole::permissions()` | Change role → permission mapping and re-run `RolesAndPermissionsSeeder` |
| D-06 staff logins | No `staff` role; `staff_profiles.user_id` nullable | Add role + mapping if approved |
| D-09 gallery categories | `database/seeders/GalleryCategoriesSeeder.php`; `gallery_entries.show_event_details` | Seeder / admin gallery (Phase 5) |
| Q-02 Did Not Proceed final | `BookingStatus::isFinal()` | One line |
| Q-05 guest verification | `bookings.verified_at`, `Booking::verified()` scope | — |
| Q-06 single-day activities | Schedule columns on `bookings` | New table if multi-day confirmed |
| Q-10 password policy | `AppServiceProvider::configurePasswordPolicy()` | One line |
| Q-11 session lifetime | `SESSION_LIFETIME` in `.env` | Environment setting |

Other defaults (D-07 cancellation window, Q-01/Q-03/Q-04 transitions, Q-09 feedback links) will be placed in `config/eyecare.php` or the workflow service when those features are built.
