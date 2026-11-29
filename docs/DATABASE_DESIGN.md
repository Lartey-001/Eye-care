# Database Design

> **Status (end of Phase 1): implemented.** All tables below exist (migrations run on `eye_care` and, in tests, on `eye_care_testing`). Every migration's `down()` was verified by rolling back and re-applying. Business logic that writes to the booking, gallery and audit tables is built in Phases 3–5.

## 1. Entity-relationship diagram

```mermaid
erDiagram
    users ||--o| client_profiles : "has (clients)"
    users ||--o| staff_profiles : "may have (if staff login approved)"
    users ||--o{ bookings : "owns (null for guests)"
    users ||--o{ organisation_contacts : "is (optional link)"
    organisations ||--o{ organisation_contacts : has
    organisations ||--o{ bookings : requests
    services ||--o{ bookings : "is requested in"
    bookings ||--o{ booking_status_histories : records
    bookings ||--o{ booking_alternatives : receives
    bookings ||--o{ booking_staff : assigns
    staff_profiles ||--o{ booking_staff : "assigned via"
    bookings ||--o| screening_outcomes : "has (after completion)"
    bookings ||--o| feedback : "has (after completion)"
    bookings ||--o{ notification_logs : triggers
    gallery_categories ||--o{ gallery_entries : groups
    consent_records ||--o{ gallery_entries : covers
    users ||--o{ audit_logs : performs
```

Package and framework tables (not drawn): `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` (Spatie); `notifications` (Laravel database channel); `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`.

## 2. Migrations

| File | Creates / changes |
|---|---|
| `0001_01_01_000000…000002` | Laravel defaults: users, password resets, sessions, cache, jobs |
| `2026_11_20_012839_add_two_factor_columns_to_users_table` | `two_factor_secret`, `two_factor_recovery_codes`, `two_factor_confirmed_at` |
| `2026_11_20_013651_create_permission_tables` | Spatie roles/permissions tables |
| `2026_11_20_013716_add_account_status_columns_to_users_table` | `is_active` (indexed, default true), `last_login_at` |
| `2026_11_20_100100_create_client_profiles_table` | `client_profiles` |
| `2026_11_20_100200_create_organisations_table` | `organisations`, `organisation_contacts` |
| `2026_11_20_100300_create_services_table` | `services` |
| `2026_11_20_100400_create_bookings_table` | `booking_reference_sequences`, `bookings`, `booking_status_histories`, `booking_alternatives` |
| `2026_11_20_100500_create_staff_tables` | `staff_profiles`, `booking_staff` |
| `2026_11_20_100600_create_outcome_and_feedback_tables` | `screening_outcomes`, `feedback` |
| `2026_11_20_100700_create_notification_tables` | `notification_templates`, `notification_logs`, `notifications` |
| `2026_11_20_100800_create_gallery_tables` | `gallery_categories`, `consent_records`, `gallery_entries` |
| `2026_11_20_100900_create_audit_logs_and_settings_tables` | `audit_logs`, `settings` |
| `2026_11_20_234654_add_reminder_sent_at_to_bookings_table` | `bookings.reminder_sent_at` (Phase 4: one reminder per booking) |
| `2026_11_24_235612_add_verification_sent_at_to_bookings_table` | `bookings.verification_sent_at` (nullable; guest confirmation links can be re-sent) |
| `2026_11_22_135332_add_processing_columns_to_gallery_tables` | `consent_records.label`; `gallery_entries.image_path` nullable; `source_path`, `processed_at`, `processing_error`, `publish_when_processed` (Phase 5b) |

## 3. Tables

Every table has `id`, `created_at` and `updated_at` unless noted. **FK** = foreign key (indexed). **UQ** = unique. On-delete behaviour is shown in brackets.

### Accounts
| Table | Columns |
|---|---|
| `users` | name, email **UQ**, email_verified_at, password (bcrypt), two_factor_secret / two_factor_recovery_codes (encrypted), two_factor_confirmed_at, is_active, last_login_at, remember_token |
| `client_profiles` | user_id **FK UQ** [cascade], phone, town_city, region |

### Organisations
| Table | Columns |
|---|---|
| `organisations` | name (idx), type (idx; `OrganisationType`), email, phone, address, town_city, region, *soft delete* |
| `organisation_contacts` | organisation_id **FK** [cascade], user_id **FK** nullable [set null], name, email (idx), phone, position, is_primary; **UQ(organisation_id, user_id)** |

### Services and bookings
| Table | Columns |
|---|---|
| `services` | name, slug **UQ**, summary, description, typical_duration_minutes, max_participants, is_active (idx), sort_order, *soft delete* |
| `booking_reference_sequences` | year **PK**, last_number (no `id`; one row per year for `EC-YYYY-NNNN` generation) |
| `bookings` | reference **UQ**; user_id **FK** nullable [set null]; organisation_id **FK** nullable [set null]; service_id **FK** [restrict]; request_type (`RequestType`); status (idx; `BookingStatus`); status_changed_at; contact_name, contact_email (idx), contact_phone; organisation_name, organisation_type (snapshot as submitted); preferred_date, alternative_date, location, estimated_participants, requester_notes, privacy_accepted_at; verified_at (idx), verification_token_hash, verification_sent_at (latest confirmation link; expiry counts from it); scheduled_date (idx), starts_at, ends_at, venue; admin_notes; *soft delete*; index (status, scheduled_date) |
| `booking_status_histories` | booking_id **FK** [cascade], from_status, to_status, changed_by **FK users** nullable [set null], actor_type (`ActorType`), reason, created_at only; index (booking_id, created_at) |
| `booking_alternatives` | booking_id **FK** [cascade], proposed_by **FK users** [set null], proposed_date, starts_at, ends_at, venue, message, status (idx; `AlternativeStatus`, default pending), responded_at, response_note |

### Staff
| Table | Columns |
|---|---|
| `staff_profiles` | user_id **FK UQ** nullable [set null], name, email (idx), phone, job_title, is_active (idx), *soft delete* |
| `booking_staff` | booking_id **FK** [cascade], staff_profile_id **FK** [cascade], assigned_by **FK users** [set null], role_on_activity; **UQ(booking_id, staff_profile_id)** |

### After the activity
| Table | Columns |
|---|---|
| `screening_outcomes` | booking_id **FK UQ** [cascade], people_screened, referrals_made, notes, recorded_by **FK users** [set null]. **Aggregate figures only** |
| `feedback` | booking_id **FK UQ** [cascade], user_id **FK** nullable [set null], rating (1–5, validated in Phase 5), comments |

### Notifications
| Table | Columns |
|---|---|
| `notification_templates` | key **UQ**, name, subject, body (Markdown with placeholders), is_active, updated_by **FK users** [set null] |
| `notification_logs` | booking_id **FK** nullable [set null], template_key (idx), channel, recipient_email, subject, status (idx; `DeliveryStatus`), error, sent_at |
| `notifications` | Laravel standard (UUID, morphs notifiable, data, read_at) |

### Gallery
| Table | Columns |
|---|---|
| `gallery_categories` | name, slug **UQ**, sort_order |
| `consent_records` | label (event name, added in 5b), consent_obtained, given_by, consent_date, form_reference, form_file_path (private disk; hidden from serialisation), notes, recorded_by **FK users** [set null] |
| `gallery_entries` | gallery_category_id **FK** nullable [set null], consent_record_id **FK** nullable **[restrict]**, title, caption, event_date, event_location, show_event_details, minors_pictured (nullable = not yet answered), image_path (nullable until processed), variants (JSON: large, thumb), source_path (private original awaiting processing), processed_at, processing_error, publish_when_processed, width, height, mime_type, file_size, is_published, published_at, published_by / uploaded_by **FK users** [set null], *soft delete*; index (is_published, published_at) |

### Oversight
| Table | Columns |
|---|---|
| `audit_logs` | user_id **FK** nullable [set null], action (idx), auditable_type + auditable_id (nullable morph, idx), description, old_values / new_values (JSON), ip_address, user_agent, created_at only (idx) |
| `settings` | key **UQ**, value (JSON) |

## 4. Design decisions

1. **No separate `schedules` table.** Each booking is one activity (Q-06), so the agreed date, time and venue are columns on `bookings`; the calendar is a query over bookings. Multi-day activities, if confirmed, would add a `booking_sessions` table.
2. **Requester details are a snapshot on the booking** (`contact_*`, `organisation_name`, `organisation_type`). Guests have no account or organisation record when they submit; administrators link `organisation_id` later. The record shows who asked at the time, even if profiles change.
3. **Reference numbers** come from `booking_reference_sequences` via `App\Services\BookingReferenceGenerator` (row lock per year, implemented in Phase 3), not `MAX(id)+1`, so concurrent submissions cannot collide. `bookings.reference` is also unique at database level.
4. **Consent is its own table** because one signed form usually covers an event's photographs. `minors_pictured` stays per photograph. Deleting consent evidence that a photograph relies on is blocked by the database (`restrict`).
5. **Deletion behaviour.** Bookings, organisations, services, staff and gallery entries use soft deletes. Deleting a user keeps their bookings and history (`set null`). A service in use cannot be permanently deleted (`restrict`). History and audit rows are never updated (`created_at` only).
6. **Enums stored as strings** and validated by PHP enums, not MySQL `ENUM`, so value lists can change without schema changes.
7. **Mass-assignment protection.** Workflow-controlled columns are not `$fillable` (booking status, ownership, verification, schedule; gallery publication; user role and status). Tests confirm attempts throw.
8. **Indexes** on every foreign key and every filter column (status, contact email, scheduled date, verification, publication, active flags).

## 5. Reference data (seeders)

| Seeder | Data | Runs |
|---|---|---|
| `RolesAndPermissionsSeeder` | 2 roles, 18 permissions | All environments; idempotent; also seeded in every test run |
| `ServicesSeeder` | The 4 services named in §4.2 (pending D-02) | All environments; idempotent; keeps admin edits |
| `GalleryCategoriesSeeder` | Schools, Corporate, Community, Awareness Programmes (pending D-09) | All environments; idempotent |
| `DemoUsersSeeder` | `admin@eyecare.test`, `client@eyecare.test` | Non-production only, and only if `DEMO_USER_PASSWORD` is set |

On the development database: `RolesAndPermissionsSeeder` (Phase 1) and `ServicesSeeder` (Phase 3, approved by the owner) have been run.
