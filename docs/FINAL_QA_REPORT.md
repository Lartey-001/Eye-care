# Final Testing and Quality Assurance Report

**System:** AcuVista Eye Care Services, Booking & Management System
**Date:** 28 Nov 2026
**For:** the owner, as part of the handover package ([HANDOVER.md](HANDOVER.md))

Detailed reports: [PHASE_6_2_QA_REPORT.md](PHASE_6_2_QA_REPORT.md) (functional QA) and [PHASE_6_3_VISUAL_ACCESSIBILITY_REPORT.md](PHASE_6_3_VISUAL_ACCESSIBILITY_REPORT.md) (visual, responsive, accessibility, performance).

---

## 1. Summary

| Check | Result |
|---|---|
| Automated tests (PHPUnit, MySQL test database) | **618 tests, 2,348 assertions, 0 failures** |
| Browser regression suite (13 scenarios, Edge 158 and Firefox 161, production-built assets) | **1,824 of 1,824 checks passed, 0 failed** (all 13 scenarios; scenario 06 from a standalone rerun after a headless-Edge disconnect, see §1 note) |
| Code style (Laravel Pint) | Clean |
| Production build (`npm run build`) | Succeeds, no warnings |
| Dependency audit | `composer audit`: **no advisories**, after the approved Symfony patch update of 28 Nov 2026 (7 advisories resolved). `npm audit`: 0 |
| Critical or high defects open | **None in the application.** One high-severity *compliance* item (data retention, S-07) needs an owner decision |

**Browser-run note:** the final complete run used the final code and production assets. Scenario 06 (840 page loads) crashed in it when headless Edge closed its DevTools connection after 802 s (340 passed, 0 failed). It was rerun alone on the same code and passed 840/840. All 12 other scenarios passed in the complete run. Evidence: `tests/Browser/output/final-6-3/` (see its README).

## 2. What was tested

| Workflow | How | Result |
|---|---|---|
| Public website (14 pages, navigation, footer, 404, legal) | PHPUnit; browser scenarios 01, 07, 13 | Pass |
| Guest booking (5 steps, validation, review, reference, email confirmation, tracking, re-send, bad links) | PHPUnit; scenario 01 | Pass |
| Spam protection (deferred Turnstile; refused without server verification) | PHPUnit; scenario 12 | Pass |
| Client registration, sign-in, password reset (neutral response), deactivation | PHPUnit (`Feature/Auth`, 77 tests); scenarios 04, 08 | Pass |
| Client portal (bookings, accept proposal, cancel, feedback, notifications, profile, organisations, permission isolation) | PHPUnit; scenario 04 | Pass |
| Admin sign-in with mandatory 2FA, wrong code, recovery code | PHPUnit; scenarios 02, 08 | Pass |
| Booking management, all nine statuses, reasons, invalid transitions, outcome validation | PHPUnit; scenarios 02, 08 | Pass |
| Calendar, staff management, staff-clash warning and override | PHPUnit; scenarios 02, 03 | Pass |
| Gallery (consent, upload, processing, metadata removal, bulk publish, viewer) | PHPUnit; scenario 02 (Edge), 07 (Firefox viewer) | Pass |
| Reports and both CSV exports | PHPUnit; scenario 02 | Pass |
| Notifications and emails (content, recipients, links) | PHPUnit with fakes; local mail log in scenarios 01, 04, 08 | Pass. **Delivery to real inboxes not tested** (no provider) |
| Without JavaScript | Scenario 05 | Pass |
| Responsive layout: 42 pages at 10 widths (320–1920 px) | Scenario 06 | Pass |
| Accessibility: names, labels, headings, contrast, focus, landmarks, target size, status messages | Scenarios 09, 11 | Pass |
| Performance (throttled mobile connection, first visit) | Scenario 10 | Pass: public pages 1.3–1.5 s, `/book` 1.6 s (target about 3 s), admin under 0.2 s; no third-party requests in the initial load |
| Security headers, neutral password reset | PHPUnit (`SecurityHeadersTest`, `PasswordResetTest`) | Pass |
| Booking administrative notes (admin-only, audited, hidden from clients, guests and tracking) | PHPUnit (`AdminBookingNotesTest`); admin booking page in scenarios 02, 06, 13 | Pass |

## 3. Defects

- **Phase 6.2:** 11 defects found and fixed (3 medium, 8 low).
- **Phase 6.3:** 12 low-severity corrections.
- **28 Nov 2026 security review:** fixed and tested:
  - S-01 security headers (high);
  - S-02 account enumeration (medium);
  - session cookies secure by default in production (medium);
  - 7 Symfony advisories resolved by patch updates.
- **28 Nov 2026, requirement completed:** FR-AD-11 booking administrative notes (`AdminBookingNotesTest`, 5 tests).

No known application defect is open.

**Open requirements and decisions, not defects:**
- Q-12 capacity enforcement (decision);
- S-07 data retention (decision);
- F-14 other routine dependency updates (approval).

## 4. Not tested

- Physical phones and tablets, and real touch input. All phone and tablet widths were emulated in desktop Edge.
- Safari (macOS and iOS) and Google Chrome. Compatibility is **not claimed** for browsers that were not run.
- Screen readers; a full human keyboard walk-through; 200% zoom and text spacing.
- Real email delivery, spam-folder placement, and how emails look in mail clients.
- Production server performance, load and concurrency; backups and restore.
- A penetration test.

## 5. How to repeat the tests

```bash
php artisan test --compact                 # PHPUnit (uses only the eye_care_testing database)
npm run build && node tests/Browser/run.mjs  # browser suite, about 30 minutes; not at the same time as PHPUnit
vendor/bin/pint                            # code style
```

Results: `tests/Browser/output/`. Preserved evidence:
- `baseline-6-3/`: before Phase 6.3;
- `final-6-3/`: final.

A repeatable human checklist is in [MANUAL_TESTING_CHECKLIST.md](MANUAL_TESTING_CHECKLIST.md).
