# Phase 6 Tracker: Testing, Training and Launch

**Rule:** one part at a time. Each part ends with a completion report and waits for the owner's explicit approval before the next part starts.
**Requirement source:** Client Review v1.1, §9 Phase 6: *"Security and permission testing, responsive and accessibility checks, backups, production setup, admin training and user guide. Acceptance: acceptance testing signed off; administrators trained; system live on the client domain."*
**Status key:** Not started · In progress · Awaiting approval · Approved

| Part | Title | Status |
|---|---|---|
| 6.1 | Final System Audit and Documentation | **Approved** (26 Nov 2026) |
| 6.2 | Comprehensive Testing and Quality Assurance | **Approved** (27 Nov 2026) |
| 6.3 | Visual, Responsive and Accessibility Review | **Awaiting approval** (completed 27 Nov 2026) |
| 6.4 | Security and Privacy Review | **Done in the application** (28 Nov 2026): S-01 headers, S-02 neutral reset, secure cookies in production, 7 Symfony advisories patched. **Open:** data retention (D-13), legal texts and a script-source CSP ([SECURITY_AND_PRIVACY_SUMMARY.md](SECURITY_AND_PRIVACY_SUMMARY.md)) |
| 6.5 | Final Content and Company Configuration | **Checked** (28 Nov 2026): branding, palette, error pages and links verified. **Waiting for owner content:** contact details, logo, photographs, approved statements and legal texts |
| 6.6 | External Services and Email Configuration | Not started |
| 6.7 | Hosting and Domain Preparation | Not started |
| 6.8 | Production Deployment | Not started |
| 6.9 | Backups, Monitoring and Live Acceptance | Not started |
| 6.10 | Final Handover and Maintenance Documentation | **Handover package written** (28 Nov 2026, [HANDOVER.md](HANDOVER.md)); training and transfer pending |

---

## 6.1 Final System Audit and Documentation (Approved 26 Nov 2026)

- **Objective:** an accurate picture of the system against the requirements document, and a roadmap to launch.
- **Key activities:** read the requirements document; inspect all modules; run the test suite and dependency audits; classify every requirement; record security, branding, UI and technical-debt findings; list decisions.
- **Dependencies:** none.
- **Deliverables:** [FINAL_SYSTEM_AUDIT.md](FINAL_SYSTEM_AUDIT.md), [PRODUCTION_READINESS_CHECKLIST.md](PRODUCTION_READINESS_CHECKLIST.md), this tracker; corrections to existing docs.
- **History:**
  - A preliminary audit (`SYSTEM_AUDIT.md`, 24 Nov 2026) was superseded.
  - The guest booking workflow was completed on 25 Nov 2026 before this audit.

## 6.2 Comprehensive Testing and Quality Assurance (Approved 27 Nov 2026)

- **Outcome (27 Nov 2026):**
  - About 1,100 scripted browser checks in Edge 158 and Firefox 161 on an isolated test-database copy.
  - 11 defects fixed (3 medium, 8 low; none critical or high).
  - 614 tests passing.
  - Deliverables: [PHASE_6_2_QA_REPORT.md](PHASE_6_2_QA_REPORT.md), [MANUAL_TESTING_CHECKLIST.md](MANUAL_TESTING_CHECKLIST.md), updated readiness checklist.
  - Not covered: Safari, real devices, screen readers, real email delivery.
- **Owner decisions on approval (27 Nov 2026):**
  1. The browser test scripts are kept in `tests/Browser` for regression testing; see [tests/Browser/README.md](../tests/Browser/README.md).
  2. The unused JavaScript (`dropdown.js`) and modal component (`x-ui.modal`, `modal.js`) are **not removed yet**. They will be reassessed in 6.3 and proposed for removal only if confirmed unnecessary.
  3. Booking administrative notes are recorded as an **outstanding functional requirement** (FR-AD-11).
  4. Service capacity enforcement is **pending a business-rule decision** (Q-12). No capacity rule is implemented in the meantime.

- **Objective:** confirm every feature works as intended for each role, beyond the automated tests.
- **Key activities:**
  - Manual end-to-end runs of the guest, client and admin journeys.
  - Browser checks of the JavaScript features (booking steps, review summary, lightbox, upload previews, navigation, modals, calendar).
  - Review of every email via the mail log.
  - Permission spot checks and edge cases.
  - With approval: package updates, removing development test data, booking admin notes (F-09).
- **Dependencies:** 6.1 approved.
- **Deliverables:** test report with defects found and fixed; updated tests.

## 6.3 Visual, Responsive and Accessibility Review (Awaiting approval)

- **Outcome (27 Nov 2026):**
  - Baseline preserved before any change: 1,174 of 1,174 browser checks passed (`tests/Browser/output/baseline-6-3/`).
  - 12 low-severity corrections (C-01–C-12): tap targets, footer landmarks, live announcements on gallery upload, "NGOs" wording, dashboard tiles on phones, tablet bookings list, empty status history, deferred Turnstile loading, unused modal and dropdown code removed, and test-tooling fixes.
  - `/book` load on a throttled mobile connection: 5.6 s → 1.9 s; server-side spam protection unchanged and re-verified.
  - Page-weight discrepancy explained; one measurement method documented.
  - New browser scenarios 11–13 (target size and landmarks, spam protection, 78-screenshot visual review); viewport sweep at 10 widths.
  - Final browser run: 1,824 / 1,824 checks passed across 13 scenarios (`tests/Browser/output/final-6-3/`; scenario 06 from a standalone rerun after a headless-Edge disconnect). PHPUnit 623 tests, 2,372 assertions; Pint clean; build OK.
  - Deliverable: [PHASE_6_3_VISUAL_ACCESSIBILITY_REPORT.md](PHASE_6_3_VISUAL_ACCESSIBILITY_REPORT.md).
  - **Not tested:** physical devices, Safari, Chrome, screen readers, production performance (see the report, §9).
  - **Waiting for:** the owner's visual approval (report §10).


- **Carried over from 6.2:** reassess the unused `dropdown.js` and modal component (decision 2 above); tap-target sizes; when Turnstile loads on `/book`; real devices, Safari and screen readers. Use `tests/Browser` for regression runs.
- **Objective:** meet the device, browser, performance and WCAG 2.1 AA targets (§8).
- **Key activities:**
  - Check public pages, the booking form and both portals at phone, tablet and desktop widths.
  - Check Chrome, Edge, Firefox and Safari, plus Android and iOS (where available).
  - Keyboard and screen-reader checks; colour contrast.
  - Performance measurement.
  - Owner's visual approval.
- **Dependencies:** 6.2 (stable behaviour).
- **Deliverables:** review report, fixes, accessibility notes.

## 6.4 Security and Privacy Review

- **Objective:** a security and privacy sign-off before launch.
- **Key activities:**
  - Security headers (S-01) and the neutral password-reset message (S-02).
  - Production security settings plan.
  - Retention rules once decided (D-13).
  - Privacy-notice content inputs (S-08).
  - Breached-password decision (S-09).
  - Final permission and record-isolation review.
- **Dependencies:** 6.1; retention and legal decisions for the privacy items.
- **Deliverables:** security review report, fixes, updated privacy inputs.

## 6.5 Final Content and Company Configuration

- **Objective:** replace all placeholders with approved company content.
- **Key activities:**
  - Contact details, logo and favicon, photographs (with consent records), and approved statements.
  - Page copy review; final services list; booking rules.
  - Legal pages approved and the draft notice removed.
- **Dependencies:** management supplies the content and approvals; legal review.
- **Deliverables:** configured content; content sign-off.

## 6.6 External Services and Email Configuration

- **Objective:** real email delivery and spam protection.
- **Key activities:**
  - Choose and configure the email provider; set up SPF, DKIM and DMARC.
  - Test every email.
  - Turnstile keys.
  - Switch on account email verification.
  - Decide whether contact enquiries are stored.
- **Dependencies:** owner approval of the provider and any costs; domain (6.7) for email authentication.
- **Deliverables:** working email and spam protection, configuration notes (no credentials in documents).

## 6.7 Hosting and Domain Preparation

- **Objective:** a production-ready environment.
- **Key activities:**
  - Choose hosting and the domain.
  - Prepare the server: PHP 8.5 with GD and EXIF, MySQL 8, upload limits, HTTPS, queue worker, cron.
  - Production database.
  - Git repository (with approval).
- **Dependencies:** owner decisions and payments.
- **Deliverables:** environment ready; access details held by the client.

## 6.8 Production Deployment

- **Objective:** the system live on the client domain.
- **Key activities:**
  - Production `.env`, build, migrate and seed, `storage:link`, caches.
  - Worker and scheduler.
  - Create the administrator accounts.
  - Smoke test.
  - Document the deployment and rollback procedure.
- **Dependencies:** 6.4, 6.5, 6.6, 6.7.
- **Deliverables:** live system; deployment record.

## 6.9 Backups, Monitoring and Live Acceptance

- **Objective:** a safe, observable live system, accepted by the client.
- **Key activities:**
  - Daily off-server backups kept 30 days or more, with a **tested restore**.
  - Error, failed-job and uptime monitoring.
  - Live acceptance tests for every role.
  - Client sign-off.
- **Dependencies:** 6.8.
- **Deliverables:** backup and restore evidence; monitoring set up; signed acceptance.

## 6.10 Final Handover and Maintenance Documentation

- **Objective:** the client can run and maintain the system.
- **Key activities:**
  - Administrator user guide and training session.
  - Maintenance guide: updates, backups, restores, logs, queue, 2FA recovery.
  - Transfer of accounts and code.
  - Credential handover.
  - Support terms.
- **Dependencies:** 6.9.
- **Deliverables:** guides, training record, handover checklist signed.
