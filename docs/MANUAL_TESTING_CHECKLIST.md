# Manual Testing Checklist

A repeatable checklist of the main user journeys for a human tester. Run it before each release and after every deployment (Part 6.9 repeats it on the live site).

**How to use**
- Test against a development or staging copy, **never with real client data**. Use addresses such as `name@example.com`.
- Locally, emails are written to `storage/logs/mail.log` (open the newest entry to find links). A queue worker must be running (`composer run dev`).
- An administrator account needs two-factor authentication. Use a test administrator created with `php artisan app:create-admin` on a test database.
- Fill in **Actual result** and set **Status** to Pass / Fail / Not Tested. Record the browser, device and screen width at the top of each run.

**Recorded run:** 26–27 Nov 2026, Phase 6.2, using scripted browser runs.
- Microsoft Edge 158 for all cases; Firefox 161 for the cases marked "FF".
- Test database `eye_care_testing`; emails read from the local mail log.
- The "Actual result" column below is from that run.

| Tester / date | Browser | Device / width |
|---|---|---|
| Phase 6.2 QA, 27 Nov 2026 | Edge 158, Firefox 161 | Emulated: 320, 375, 390, 768, 1366, 1920 px |
| Phase 6.3 review, 27 Nov 2026 (section 10; MO-01 re-run) | Edge 158, Firefox 161 | Emulated: 320, 360, 375, 390, 414, 430, 768, 1024, 1366, 1920 px. **No physical devices** |
| | | |

---

## 1. Public website

| ID | Description | Steps | Expected result | Actual result | Status |
|---|---|---|---|---|---|
| PUB-01 | Home page | Open `/` | Insight Eye Services text logo, motto heading, request and "How it works" buttons; no errors | As expected (Edge + FF) | Pass |
| PUB-02 | Main navigation | Click each menu link (Services, Who we serve, How it works, Gallery, About, Contact) | Each page opens with a title "… · Insight Eye Services" | As expected | Pass |
| PUB-03 | Phone menu | At 390 px tap the menu button, then Escape, then a link | Menu opens; Escape closes it and focus returns to the button; link navigates | As expected (Edge + FF) | Pass |
| PUB-04 | About page | Open `/about` | Introduction, motto, vision, mission, 6 values, 6 objectives | As expected | Pass |
| PUB-05 | Services | Open `/services` | Active services with duration/capacity; "Request a screening" buttons | As expected | Pass |
| PUB-06 | Gallery | Open `/gallery`; click a photo; press → and Escape | Only published photos; viewer opens, moves to the next photo, closes, focus returns | As expected (Edge + FF) | Pass |
| PUB-07 | Contact page | Open `/contact` | Contact details and enquiry form | Details shown are **placeholders** (6.5) | Pass |
| PUB-08 | Footer links | Click each footer link | Each opens the right page; © year and company name | As expected | Pass |
| PUB-09 | Unknown page | Open `/does-not-exist` | Branded "page not found" with a way back | As expected | Pass |
| PUB-10 | Legal pages | Open privacy policy and terms | Pages open with a "draft" notice | As expected (draft until 6.5) | Pass |
| PUB-11 | Without JavaScript | Disable JavaScript; open `/`, `/book`, `/gallery`, `/track` | Menu links visible; all booking steps shown and the form submits; gallery opens images directly | As expected | Pass |

## 2. Guest booking

| ID | Description | Steps | Expected result | Actual result | Status |
|---|---|---|---|---|---|
| GB-01 | Start without an account | From a service card click "Request a screening" | Booking form, step 1 of 5; no sign-in required | As expected | Pass |
| GB-02 | Step validation | Click Continue without choosing a request type | Stays on step 1 with a browser message | As expected | Pass |
| GB-03 | Group vs individual fields | Choose School, go to step 4; go back and choose Individual | Organisation name shown for School; hidden for Individual | As expected (Edge + FF) | Pass |
| GB-04 | Review summary | Complete steps 1–4 and reach step 5 | All entered details listed; empty optional rows hidden | As expected (Edge + FF) | Pass |
| GB-05 | Back keeps values | Click Back from step 4 | Step 3 with values kept | As expected (Edge + FF) | Pass |
| GB-06 | Privacy notice required | Send without ticking the privacy box | Not sent; stays on step 5 | As expected | Pass |
| GB-07 | Server-side validation | Submit with JavaScript off and invalid email/phone/past date | Form returns with messages next to each field; nothing saved | Covered by automated tests (`GuestBookingJourneyTest`); not re-done by hand | Not Tested (manual) |
| GB-08 | Successful request | Fill everything validly and send | "Thank you, your request has been sent", reference `EC-YYYY-NNNN`, "not yet a confirmed booking", "confirm your email address" | As expected | Pass |
| GB-09 | Repeat submission | Press Back and send the identical form again | "You have already sent this request"; no second request | Covered by automated tests; not re-done in the browser | Not Tested (manual) |
| GB-10 | Confirmation email | Open the newest email in the mail log | Subject "We have received your screening request EC-…"; link `/book/verify/EC-…/…` | As expected | Pass |
| GB-11 | Track before confirming | Open `/track`; enter reference (any case) and email (any case) | "Awaiting email confirmation" and a "Send a new confirmation link" button | As expected | Pass |
| GB-12 | New link straight away | Click "Send a new confirmation link" immediately | "A confirmation link was sent a moment ago…" (2-minute wait) | As expected | Pass |
| GB-13 | Confirm email | Open the link | "Thank you, your email address is confirmed" | As expected | Pass |
| GB-14 | Link opened again | Open the same link again | "This request is already confirmed" | As expected | Pass |
| GB-15 | Made-up link | Change the token in the link | "This link is not valid"; no reference shown | As expected (after fix QA-02) | Pass |
| GB-16 | Wrong email | Track with the right reference and another email | "We could not find that request"; no details | As expected | Pass |
| GB-17 | Admin sees the request | Admin → Bookings → Submitted by: Guests | Request listed with "Guest"; details, notes and contact links shown | As expected | Pass |
| GB-18 | Guest sees the update | Admin confirms; guest tracks again | Status "Confirmed" | As expected | Pass |
| GB-19 | Phone journey | Repeat GB-01 to GB-13 at 390 px | Usable without horizontal scrolling | As expected | Pass |

## 3. Client registration and portal

| ID | Description | Steps | Expected result | Actual result | Status |
|---|---|---|---|---|---|
| CL-01 | Weak password | Register with password "short" | Refused with a message | As expected | Pass |
| CL-02 | Register | Register with a valid password | Signed in to "My account" | As expected | Pass |
| CL-03 | Book as a client | New request from the portal | Email field fixed to the account email; reference shown | As expected | Pass |
| CL-04 | Client email confirmation | Account email unconfirmed (verification off) | Request also needs email confirmation via the mail-log link | As expected | Pass |
| CL-05 | My bookings | Open My bookings and a booking | Status, timeline, details | As expected | Pass |
| CL-06 | Respond to a proposal | Admin proposes a date; client opens the booking | Notification badge; Accept → "Confirmed" | As expected | Pass |
| CL-07 | Profile | Update phone and town | Saved | As expected | Pass |
| CL-08 | Cancel | Booking more than 48 h away → Cancel booking → reason | "Cancelled"; reason required | As expected | Pass |
| CL-09 | Other people's records | As a client open another booking id, `/admin`, admin CSV | Refused (403/404) | As expected | Pass |
| CL-10 | Sign out | Sign out | Back to the public site; portal requires sign-in | As expected | Pass |
| CL-11 | Password reset | Forgot password → mail-log link → new password → sign in | Signed in with the new password | As expected (local mail log) | Pass |
| CL-12 | Deactivated account | Admin deactivates the client; client reloads; tries to sign in | Signed out; sign-in refused with "deactivated" message | As expected (see OUT-04) | Pass |
| CL-13 | Session expiry | Remove the session (or wait past `SESSION_LIFETIME`) and reload | Back to sign-in | As expected (session removed in the test database) | Pass |
| CL-14 | Feedback after completion | Complete a booking; client gives feedback | Rating saved once | Covered by automated tests (`FeedbackTest`) | Not Tested (manual) |
| CL-15 | Email verification switched on | Set `EMAIL_VERIFICATION_ENABLED=true`, register | Verification required before the portal | Switched off in this environment (O-01); covered by automated tests | Not Tested (manual) |

## 4. Administrator sign-in and portal

| ID | Description | Steps | Expected result | Actual result | Status |
|---|---|---|---|---|---|
| AD-01 | Sign in with 2FA | Email + password, then authenticator code | Admin dashboard | As expected | Pass |
| AD-02 | Wrong 2FA code | Enter 000000 | Refused | As expected | Pass |
| AD-03 | Recovery code | Use "recovery code" instead | Signed in; that code no longer usable | As expected | Pass |
| AD-04 | Sign out | Sign out | Admin area requires sign-in | As expected | Pass |
| AD-05 | Admin pages | Open dashboard, bookings, calendar, clients, organisations, staff, services, gallery, consent, reports, emails, email log, settings, audit log, security | Each renders without errors | As expected | Pass |
| AD-06 | Phone layout | At 390 px open the menu button; Escape | Sidebar opens and closes | As expected | Pass |
| AD-07 | Admin → client portal | As admin open `/account` | Refused (403) | As expected | Pass |
| AD-08 | Limited-permission admin | Sign in as an admin with fewer permissions | Only permitted pages and actions | Only one admin role exists (D-05) | Not Tested |

## 5. Booking management and statuses

| ID | Description | Steps | Expected result | Actual result | Status |
|---|---|---|---|---|---|
| BK-01 | Confirm | Pending request → Confirm | Confirmed; email to requester | As expected | Pass |
| BK-02 | Propose alternative | Propose date + message | Awaiting Client Response; email with Accept/Decline | As expected | Pass |
| BK-03 | Schedule with staff | Confirmed → time, venue, staff | Scheduled; email | As expected | Pass |
| BK-04 | Decline needs a reason | Decline with an empty reason, then with a reason | Blocked; then Declined with the reason; no further actions | As expected | Pass |
| BK-05 | Cancel | Cancel with a reason | Cancelled; email | As expected | Pass |
| BK-06 | Postpone | Confirmed → Postpone with a reason | Postponed; "Propose" available to set a new date | As expected | Pass |
| BK-07 | Complete | Scheduled booking on/after its date → Mark as completed | Completed; thank-you email | As expected | Pass |
| BK-08 | Outcome figures | Enter screened 85, referred 90; then 85/7 | 90 refused (more than screened); 85/7 saved | As expected | Pass |
| BK-09 | Did Not Proceed | Scheduled booking on/after its date → Did Not Proceed with reason | Did Not Proceed; email | As expected | Pass |
| BK-10 | Invalid transition | Try to complete a future booking | Refused; status unchanged | As expected | Pass |
| BK-11 | Requester sees the result | Track a declined request | "Declined" and the reason | As expected | Pass |
| BK-12 | Audit log | Open Audit log | Each admin status change listed | As expected | Pass |

## 6. Calendar and scheduling

| ID | Description | Steps | Expected result | Actual result | Status |
|---|---|---|---|---|---|
| CA-01 | Calendar shows activities | Open Calendar for the activity's month | Scheduled activities shown; declined/cancelled not shown | As expected | Pass |
| CA-02 | Phone agenda | Calendar at 320 px | Agenda list, no horizontal scroll | As expected | Pass |
| CA-03 | Staff clash | Schedule a staff member at an overlapping time | Saving stopped with a clash warning | As expected | Pass |
| CA-04 | Assign anyway | Tick "Assign anyway" and save | Saved; clash noted on the booking and in the audit log | As expected | Pass |

## 7. Gallery

| ID | Description | Steps | Expected result | Actual result | Status |
|---|---|---|---|---|---|
| GA-01 | Upload with previews | Gallery → Upload; choose 2 photos | Previews and a count appear | As expected | Pass |
| GA-02 | Consent required | Record consent (event, given by, date, reference); children question | Upload accepted | As expected | Pass |
| GA-03 | Processing | After upload | Photos become Drafts (processed) | As expected (sync queue) | Pass |
| GA-04 | Bulk publish | Select all → Publish selected | "2 photographs published" | As expected | Pass |
| GA-05 | Metadata removed | Download a published image | No EXIF/GPS data | As expected | Pass |
| GA-06 | Publishing without consent | Draft with incomplete consent → Publish | Refused | Covered by automated tests (`GalleryManagementTest`) | Not Tested (manual) |

## 8. Reports

| ID | Description | Steps | Expected result | Actual result | Status |
|---|---|---|---|---|---|
| RE-01 | Reports page | Open Reports | Totals, monthly chart, breakdowns | As expected | Pass |
| RE-02 | Bookings CSV | Download bookings (CSV) | CSV with headings; no contact emails/phones | As expected | Pass |
| RE-03 | Phone layout | Reports at 320 px | Readable; month labels single letters | As expected (after fix QA-10) | Pass |

## 9. Mobile and cross-browser

| ID | Description | Steps | Expected result | Actual result | Status |
|---|---|---|---|---|---|
| MO-01 | No horizontal scroll | Every public, client and admin page at 320, 360, 375, 390, 414, 430, 768, 1024, 1366, 1920 px | No sideways scrolling | 42 pages × 10 widths: none (6.3) | Pass |
| MO-02 | Firefox | Public pages, menu, booking form, lightbox in Firefox | Same behaviour as Edge | As expected (Firefox 161) | Pass |
| MO-03 | Safari / iPhone | Repeat sections 1–3 on iOS Safari | Same behaviour | No Safari environment available | Not Tested |
| MO-04 | Real Android phone | Repeat sections 1–3 on a real phone | Same behaviour | Emulated only | Not Tested |
| MO-05 | Keyboard only | Use Tab/Shift+Tab/Enter/Escape on home, booking form, gallery | Skip link first; focus always visible; all reachable | Automated checks passed (6.2, 6.3); a full walk-through by a person has not been done | Pass (partial) |
| MO-06 | Zoom and text size | Browser zoom 200%; then a text-spacing bookmarklet | Nothing cut off or overlapping; no sideways scroll except tables | Not done; reflow at 320 px passes (equivalent to 400% zoom at 1280 px) | Not Tested |
| MO-07 | Screen reader | NVDA (Windows) or VoiceOver (iPhone): home, booking form start to finish, tracking | Headings, landmarks, labels, errors and the booking-step changes are announced | No screen reader available | Not Tested |

## 10. Visual, responsive and accessibility review (Phase 6.3)

| ID | Description | Steps | Expected result | Actual result | Status |
|---|---|---|---|---|---|
| VA-01 | Visual review | Open `tests/Browser/output/shots/visual/index.html` (or the pages live) at phone, tablet and desktop | Layout tidy; nothing cut off; text readable | 26 pages × 3 widths reviewed; 5 issues fixed (C-01, C-08–C-11) | Pass (owner approval pending) |
| VA-02 | Footer | At 390 px tap each footer link; check with a screen reader's landmark list | Links easy to tap; "Explore" and "Legal" navigation listed | Links ≥ 36 px tall; navigation landmarks labelled (automated) | Pass |
| VA-03 | Who we serve | Open `/who-we-serve` | Group headings read "NGOs" and "Other groups" | As expected | Pass |
| VA-04 | Admin dashboard on a phone | Open `/admin` at 390 px | Statistic tiles two per row | As expected | Pass |
| VA-05 | Bookings list on a tablet | Open `/admin/bookings` at 768 and 1024 px | Card list, nothing cut off; full table from 1280 px | As expected | Pass |
| VA-06 | Booking with no history | Open a booking with no status history | "No status changes recorded yet." | As expected | Pass |
| VA-07 | Gallery upload messages | Choose photos; then choose more than 40 or a file over 20 MB | Count announced politely; the warning is announced at once | Live region and `role="alert"` present (automated); not heard with a screen reader | Pass (partial) |
| VA-08 | Gallery viewer after code clean-up | Open a gallery photo; → ; Escape | Viewer opens with dimmed backdrop; next photo; closes; focus returns | As expected (Edge + FF) | Pass |
| VA-09 | Turnstile loads on use | Open `/book` (DevTools Network tab); start filling the form | No Cloudflare request until you interact (or 3 s after load); widget then appears | As expected | Pass |
| VA-10 | Spam protection still enforced | Block `challenges.cloudflare.com` (DevTools → Network request blocking), complete and send the form | Refused with "We could not confirm that this request was sent by a person…"; nothing saved | As expected; a direct POST without a token is also refused | Pass |
| VA-11 | Tap targets | Admin and public pages at 390 px | Links and buttons at least 24 × 24 px or spaced apart | 32 pages pass (automated) | Pass |

---

## Summary of the recorded run (27 Nov 2026)

| Status | Count |
|---|---:|
| Pass | 86 (including MO-05, VA-01 and VA-07, passed in part) |
| Fail | 0 |
| Not Tested | 10 (GB-07, GB-09, CL-14, CL-15, AD-08, GA-06, MO-03, MO-04, MO-06, MO-07) |
| **Total** | **96** |

Four of the eight not-tested cases (GB-07, GB-09, CL-14, GA-06) are covered by automated tests. The other four need an environment or decision not available in 6.2: email verification switched on, a limited-permission admin role, Safari, and real devices. MO-06 and MO-07 (Phase 6.3) need a person with zoom settings and a screen reader.
