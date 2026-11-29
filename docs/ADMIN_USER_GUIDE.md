# Administrator User Guide

**System:** Insight Eye Services, Booking & Management System
**For:** Insight Eye Services staff who manage screening requests, schedules, the gallery and site settings

---

## 1. Signing in

1. Go to `https://yourdomain/login` (or **Sign in** at the top of the website).
2. Enter your email address and password.
3. **First sign-in only:** you are taken to **Account security** to set up two-factor authentication.
   - Scan the QR code with an authenticator app (Google Authenticator, Microsoft Authenticator, 1Password or similar).
   - Enter the 6-digit code to confirm.
   - **Save the recovery codes** somewhere safe, such as a password manager or a printed copy in a locked drawer. Each code works once if you lose your phone.
4. On later sign-ins, enter the current 6-digit code from the app. If you don't have your phone, choose **Use a recovery code**.

Two-factor authentication is mandatory for administrators and cannot be switched off. After several wrong passwords, sign-in is paused for a minute.

**Lost both your phone and your recovery codes?** Ask the technical administrator; see [INSTALLATION_AND_DEPLOYMENT.md](INSTALLATION_AND_DEPLOYMENT.md) §8.

## 2. The menu

| Menu item | What it is for |
|---|---|
| **Dashboard** | Counts by status, requests waiting for review (oldest first), activities in the next two weeks |
| **Bookings** | Every screening request. Search, filter and open a request to act on it |
| **Calendar** | Confirmed and scheduled activities by month (an agenda list on phones) |
| **Clients** | People with a client account; their bookings; deactivate an account |
| **Organisations** | Schools, companies, churches and groups, with contacts and booking history |
| **Reports** | Totals for a date range, monthly chart, breakdowns, CSV downloads |
| **Staff** | Field staff who carry out screenings (no login); used for scheduling and reminders |
| **Services** | The services shown on the website and in the booking form |
| **Gallery** | Upload, review and publish photographs; consent records |
| **Emails** | The wording of automatic emails; the log of emails sent |
| **Settings** | Company details, booking rules, gallery settings |
| **Audit log** | A permanent record of administrative actions |
| **Account security** | Your password, two-factor authentication and recovery codes |

## 3. Handling a booking request

### 3.1 Where requests come from

- **Guests** fill in the booking form without an account. They must confirm their email address before the request reaches you.
- **Clients** request a screening from their account.

Each request gets a reference such as `EC-2026-0123`. **A request is not a confirmed booking until you confirm it.**

### 3.2 The statuses

| Status | Meaning | What you can do next |
|---|---|---|
| **Pending Review** | New request waiting for you | Confirm · Propose an alternative · Decline · Cancel |
| **Awaiting Client Response** | You proposed another date or arrangement; waiting for the requester | (Requester accepts → Confirmed; declines → back to Pending Review) · Confirm · Cancel |
| **Confirmed** | Date agreed; time, venue or staff not yet set | Schedule (set time, venue, staff) · Propose an alternative · Postpone · Cancel |
| **Scheduled** | Date, time, venue and staff all set | Mark as completed · Mark as Did Not Proceed · Propose an alternative · Postpone · Cancel |
| **Postponed** | Put on hold | Propose a new date · Cancel |
| **Completed** | Activity took place | Record outcome figures; final |
| **Did Not Proceed** | Was scheduled but did not happen | Final |
| **Declined** | You could not accept the request | Final |
| **Cancelled** | Cancelled by you or the client | Final |

**A reason is required** for Declined, Cancelled, Postponed and Did Not Proceed. The reason is shown to the requester and included in their email.

Every status change:
- is recorded in the booking's **Status history** and the **Audit log**;
- **emails the requester** automatically.

### 3.3 Step by step

1. Open **Bookings** (or a request from the Dashboard).
   - Use **Search** (reference, name, email, organisation or location), **Status** and **Submitted by** (guests or clients) to find requests.
2. Open a request to see:
   - the details;
   - the contact person, with email and phone links;
   - the status history and the emails sent.
3. Choose an action in the **Actions** panel. Each action opens a small form.
   - **Confirm:** accept the requested date.
   - **Propose an alternative:** suggest another date and add a message. The requester gets an email with Accept and Decline buttons, and must answer within the number of days set in Settings.
   - **Update time, venue or staff:** schedule the activity.
     - If a staff member is already booked at an overlapping time, saving is stopped with a clash warning.
     - Tick **Assign anyway** only if you are sure; the clash is then recorded on the booking and in the audit log.
   - **Postpone**, **Decline** or **Cancel:** enter the reason.
   - **Mark as completed:** on or after the activity date. Then enter the outcome figures:
     - people screened;
     - people referred, which can't be more than the number screened.

     These feed the Reports. The requester receives a thank-you email with a feedback link.
   - **Mark as Did Not Proceed:** on or after the date, with a reason.
4. **Administrative notes:** use the **Administrative notes** card for internal remarks such as access arrangements or who to call. Click **Save notes**. Notes are visible only to administrators, never to the requester, and are not included in emails or CSV exports. Saving is recorded in the audit log, which notes that a change happened but does not keep the text. Do not record health details.
5. **Organisation record:** link a group request to an existing organisation so that it appears in that organisation's booking history.

**Reminders:** requesters and assigned staff receive a reminder email before a scheduled activity. The default is 48 hours before; change it in Settings.

## 4. Calendar

**Calendar** shows confirmed and scheduled activities for a month. Use the arrows or **Today** to move between months, and click an activity to open its booking. Declined and cancelled requests are not shown.

## 5. Clients and organisations

- **Clients** lists people with an account, with their bookings.
  - **Deactivate account** stops that person signing in. Their booking history is kept.
  - Reactivate it the same way.
- **Organisations** are created by clients or by you (**Add organisation**).
  - Add contacts; one can be marked **Primary**.
  - **Unlinked requests with this name** lists guest requests made under the same organisation name. Click **Link** to attach them.

## 6. Staff and services

- **Staff:**
  - add the people who carry out screenings: name, role, email, phone;
  - they don't sign in;
  - they are assigned when scheduling, and receive reminder emails;
  - deactivate staff who leave; their history is kept.
- **Services:**
  - each has a name, web address, summary, description, typical duration, optional maximum participants and display order;
  - new services appear on the website and in the booking form straight away;
  - **Deactivate** a service to remove it from the website without losing old bookings.
  - The maximum participants figure is **shown but not enforced**. That is a pending business decision.

## 7. Gallery

1. **Gallery → Upload photographs.**
2. **Consent:** every published photo must be covered by a recorded consent.
   - Choose an existing consent record or enter a new one:
     - event name;
     - consent given by;
     - date;
     - form reference;
     - optionally a scan of the signed form (PDF, JPG or PNG; stored privately, never shown on the website).
   - Tick the confirmation box, which includes parent or guardian consent for any children pictured.
3. **About the photographs:** whether children are pictured, the category, the title, the caption (never include names, health details or contact details) and the event date and location. Tick **Show the event date and location on the website** if they should be public.
4. **Choose photographs:** JPEG, PNG or WebP, up to 20 MB each and 40 at a time.
5. Upload. Photos are processed in the background:
   - resized and converted;
   - **location and other hidden data removed**.

   They then appear as **Drafts**, or are published straight away if you ticked that option.
6. To publish: select drafts (or **Select all**), then **Publish selected**. A photo whose consent is incomplete can't be published.
7. **Consent records** (button on the Gallery page) lists all consents. You can download a stored scan from there.

## 8. Emails

- **Emails** lists every automatic email.
  - Open one to change its **subject** and **opening message**.
  - Booking details, links and buttons are always added automatically.
  - Emails sent to administrators and staff use the standard wording.
- **Emails sent** is a log of what was sent, to whom and when. Use it to check whether someone was notified.

## 9. Reports

1. Choose a date range (**From**, **To**) and click **Update**.
2. The page shows:
   - requests received;
   - estimated participants;
   - activities completed;
   - people screened;
   - referrals;
   - average feedback;
   - a monthly chart;
   - breakdowns by status, request type and service.
3. **Download summary (CSV)** and **Download bookings (CSV)** open in Excel or Google Sheets.
   - The bookings CSV deliberately leaves out contact emails and phone numbers.

## 10. Settings

| Section | Fields |
|---|---|
| Organisation details | Organisation name, short name, motto, tagline, public email, phone, address, opening hours, email for website enquiries |
| Booking rules | Hours before an activity until which clients can cancel; days a client has to answer a proposal; hours before an activity to send reminders; days a feedback link stays valid |
| Gallery | Photographs per page on the website |

Changes apply immediately and are recorded in the audit log. Security and server settings are managed by the technical administrator in the server configuration, not here. They cover:
- sign-in protection;
- email confirmation;
- request limits;
- upload limits;
- the booking reference format.

## 11. Audit log

A permanent, read-only record of significant administrative actions:
- status changes;
- scheduling;
- screening figures;
- staff changes;
- settings changes;
- gallery publishing.

Filter by description, action, person and date range. Click **Details** on an entry to see what changed.

## 12. Good practice

- Never share your sign-in or recovery codes. Each administrator should have their own account.
- Sign out on shared computers.
- Do not put personal or health details in photo captions or service descriptions.
- Answer **Pending Review** requests promptly. The dashboard lists the oldest first.
