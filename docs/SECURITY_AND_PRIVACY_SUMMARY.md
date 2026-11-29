# Security and Privacy Summary

**System:** AcuVista Eye Care Services, Booking & Management System
**Date:** 28 Nov 2026
**For:** the owner, and whoever deploys and operates the system

This is a focused review of the application code. It is **not** a penetration test, and it does not cover the hosting server, which is the owner's responsibility.

---

## 1. Controls in place (verified)

| Area | Control | Verified by |
|---|---|---|
| **Authentication** | Laravel Fortify. Passwords hashed with bcrypt. Minimum 10 characters with letters and numbers. Sign-in rate limit of 5 attempts per minute per email and IP. Deactivated accounts are signed out and refused | `tests/Feature/Auth` (77 tests); browser scenario 08 |
| **Administrator 2FA** | Mandatory time-based one-time codes for every admin route; it can't be disabled. Single-use recovery codes. The security page requires password confirmation | Route check: all 61 admin routes require the admin role, and all except the 2FA setup page require 2FA; tests; browser scenarios 02 and 08 |
| **Authorisation** | Roles (spatie/laravel-permission): `admin` and `client`. Registration always creates a client. Clients reach only their own bookings and organisations (`BookingPolicy`, `OrganisationPolicy`) | Feature tests; browser permission spot checks (client → admin, other client's records, CSV) |
| **Guest privacy** | Tracking needs both the reference and the email address, and is rate-limited. Email-confirmation links use one-time tokens. Proposal and feedback links are signed URLs. A made-up link reveals nothing. Private-link pages are `noindex` | Tests; browser scenario 01; 6.2 fixes QA-02 and QA-03 |
| **Spam protection** | Cloudflare Turnstile, checked on the server, failing closed. Rate limits on booking, verification, tracking, resend and contact. Honeypot field on the contact form | Browser scenario 12 (Cloudflare blocked, direct POST); `BookingSubmissionTest` |
| **CSRF** | Laravel 13 request-forgery protection on every form; cross-site posts are refused | Framework; browser tests |
| **Validation** | Form Request classes on every input. Workflow fields can't be injected through the booking form | Feature tests (16 invalid-input cases on the booking form alone) |
| **File uploads** | Gallery photos limited to JPEG, PNG or WebP, 20 MB, minimum dimensions. They are stored privately, then **re-encoded**, which strips EXIF, GPS and any embedded content, before publishing. Consent scans (PDF, JPG or PNG, 10 MB) are kept on the private disk and downloadable by admins only | `GalleryManagementTest`; browser scenario 02 (no EXIF or GPS in published images) |
| **Consent** | A photo can't be published without a complete consent record | Tests |
| **Audit trail** | Status changes, scheduling, outcomes, staff, settings and publishing are logged with actor, IP and time | Tests |
| **Data minimisation** | The bookings CSV leaves out contact emails and phone numbers. Requests collect no medical data | Tests |
| **HTTP security headers** (new, 28 Nov 2026) | `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` (camera, microphone, location and similar off), `Content-Security-Policy: frame-ancestors 'none'; base-uri 'self'; form-action 'self'; object-src 'none'`; `Strict-Transport-Security` over HTTPS | `SecurityHeadersTest` |
| **Account enumeration** (fixed 28 Nov 2026) | "Forgot password" gives the same answer whether or not the address has an account | `PasswordResetTest` |

## 2. Fixed in this review

| ID | Finding | Severity | Fix |
|---|---|---|---|
| S-01 | No HTTP security headers | High | `App\Http\Middleware\SecurityHeaders`, applied to every web response |
| S-02 | Password reset revealed whether an email address had an account | Medium | `App\Http\Responses\NeutralPasswordResetLinkResponse` bound for both Fortify reset-link responses |
| S-04 (part) | The session cookie could be sent over plain HTTP if `SESSION_SECURE_COOKIE` was forgotten | Medium | `config/session.php`: secure by default when `APP_ENV=production` |

## 3. Must be done at deployment (blocking go-live)

| ID | Item | How |
|---|---|---|
| S-03 | Debug off | `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning` |
| S-04 | HTTPS-only cookies; trust the proxy if HTTPS ends before PHP | Session cookies are secure by default in production (28 Nov 2026). Serve the site over HTTPS; set `trustProxies` (see [INSTALLATION_AND_DEPLOYMENT.md](INSTALLATION_AND_DEPLOYMENT.md) §3.8) |
| S-05 | Real Turnstile keys | `TURNSTILE_SITE_KEY` and `TURNSTILE_SECRET_KEY` for the live domain (free) |
| S-06 | Client email verification on | `EMAIL_VERIFICATION_ENABLED=true` once email delivery works |
| — | Strong unique admin passwords; 2FA set up; recovery codes stored safely | At first sign-in |

## 4. Accepted or outstanding risks (owner decisions)

| ID | Item | Severity | Status |
|---|---|---|---|
| S-07 | **No data-retention rules.** Personal data, unconfirmed requests, logs and deactivated accounts are kept indefinitely | High (compliance) | Needs a retention decision (D-13) and the applicable data-protection law (Ghana's Data Protection Act, 2012, is likely, but this needs confirmation). Not implemented |
| S-08 | Logs hold personal data: audit IPs and user agents, the email log. Locally, `mail.log` holds full emails | Medium | Disclose in the privacy notice. In production, use a mail provider, not the log mailer |
| S-09 | No breached-password check, which would call an external service | Low | Decision pending |
| S-10 | No admin screen to reset another admin's lost 2FA | Medium | Procedure documented ([INSTALLATION_AND_DEPLOYMENT.md](INSTALLATION_AND_DEPLOYMENT.md) §8) |
| S-11 | Contact-form enquiries are only emailed, not stored; a failed delivery loses them | Medium | Decision pending. The visitor sees an error and keeps their text |
| S-12 | Registration reveals an already-registered email (inherent to sign-up forms) | Low | Accepted |
| S-13 | The Content-Security-Policy does not yet restrict script and style sources | Low–Medium | A full policy needs testing with the inline script, Turnstile and the hosting setup. Recommended after deployment |
| S-14 | **`composer audit` (28 Nov 2026): 7 advisories in Symfony components** published 25 Nov 2026: `symfony/mailer` (2, STARTTLS and `require_tls` man-in-the-middle), `symfony/routing` (2, URL generation to another host), `symfony/http-kernel` (1, forwarded headers in inline fragments), `symfony/serializer` (2). `npm audit`: 0 | Medium (mailer); Low (others) | **Resolved 28 Nov 2026** (owner approval). Patch-level update of only the affected packages, pinned to 8.1.x. `composer.json` unchanged; nothing else changed in `composer.lock`. Re-audit: **"No security vulnerability advisories found."** See §6 |
| — | Legal texts (privacy policy, terms) are drafts | Blocking for public launch | The owner and legal review must approve them; then set `LEGAL_PAGES_DRAFT=false` |

## 5. Privacy at a glance

- **Personal data held:**
  - requester name, email, phone and organisation;
  - client account details;
  - organisation contacts;
  - staff contact details;
  - consent-form details and scans;
  - audit IP addresses;
  - an email log.
- **Not held:** medical or screening results for individuals. Only aggregate figures: number screened and referred.
- **Who can see it:** administrators. Clients see only their own records. Guests see only a request whose reference and email they both know.
- **Photographs:** published only with a recorded consent, metadata removed, no names or health details in captions.

## 6. Dependency security update (28 Nov 2026)

Approved by the owner. These are patch-level updates within Symfony 8.1, which Laravel 13.40 requires as `^7.4 || ^8.0`. There were no major or minor upgrades and no other packages changed. The command pinned each package:

```bash
composer update symfony/http-kernel symfony/mailer symfony/routing symfony/serializer symfony/http-foundation \
  --with "symfony/http-kernel:~8.1.12" --with "symfony/mailer:~8.1.12" --with "symfony/routing:~8.1.12" \
  --with "symfony/serializer:~8.1.12" --with "symfony/http-foundation:~8.1.12"
```

| Package | Before | After | Advisories resolved |
|---|---|---|---|
| `symfony/mailer` | 8.1.10 | 8.1.12 | CVE-2026-133751 (`require_tls` bypass by a man in the middle); CVE-2026-133755 (injected replies after STARTTLS) |
| `symfony/routing` | 8.1.11 | 8.1.12 | CVE-2026-133746 and CVE-2026-133754 (URL generator could produce URLs to another host) |
| `symfony/http-kernel` | 8.1.11 | 8.1.13 | CVE-2026-133743 (untrusted forwarded headers in inline fragments) |
| `symfony/serializer` | 8.1.11 | 8.1.13 | CVE-2026-133761 (CSV encoder nesting); CVE-2026-133752 (`#[Ignore]` not enforced with a discriminator map) |
| `symfony/http-foundation` | 8.1.11 | 8.1.13 | None. Required by `http-kernel` 8.1.12+ (same coordinated patch release) |

- `composer audit` afterwards: **no advisories**.
- `npm audit`: 0 vulnerabilities.
- The previous `composer.lock` is kept outside the project for rollback.

Regression results after the update are in [FINAL_QA_REPORT.md](FINAL_QA_REPORT.md).
