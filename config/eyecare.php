<?php

/*
|--------------------------------------------------------------------------
| Eye Care application settings
|--------------------------------------------------------------------------
|
| Business configuration for the Eye Care Booking & Management System.
| Values marked "pending" are development defaults awaiting client
| confirmation; see docs/REQUIREMENTS_CHECKLIST.md (section 6).
|
*/

return [

    /*
     * Company identity and public contact details, used on every page and in every email.
     * Change them here (or in .env / the admin Settings page) rather than in the Blade views.
     * Blank values in .env fall back to these defaults (`?:`), so an empty key never blanks the website.
     */
    'company' => [
        // Official name supplied by the client (29 Nov 2026), replacing the earlier working name.
        'name' => env('COMPANY_NAME') ?: 'Insight Eye Services',
        'short_name' => env('COMPANY_SHORT_NAME') ?: 'Insight',
        // Motto carried over from the earlier working identity; the client has not supplied a new one (to confirm).
        'motto' => env('COMPANY_MOTTO') ?: 'Clearer Vision, Healthier Lives.',
        // Draft tagline derived from the client's mission and vision (29 Nov 2026); to confirm.
        'tagline' => env('COMPANY_TAGLINE') ?: 'School vision screening, referrals and reporting, so every student can see clearly and learn fully.',
        'positioning' => 'A professional, accessible and community-oriented eye-care service provider.',
        'promise' => 'To make quality eye-care services more accessible while promoting awareness, early attention to eye-health concerns and better vision health.',

        // Logo image in public/ (e.g. "images/brand/logo.svg"). Leave empty to use the temporary text logo.
        // A light version for dark backgrounds (footer) is optional; without it the text logo is used there.
        'logo' => env('COMPANY_LOGO') ?: null,
        'logo_light' => env('COMPANY_LOGO_LIGHT') ?: null,

        'email' => env('COMPANY_EMAIL') ?: 'info@example.com',
        'phone' => env('COMPANY_PHONE') ?: '+233 00 000 0000',
        'address' => env('COMPANY_ADDRESS') ?: 'Office address to be confirmed',
        'hours' => env('COMPANY_HOURS') ?: 'Monday to Friday, 8:00 to 17:00',
        // Where contact-form enquiries are delivered (defaults to the public email).
        'enquiries_email' => env('COMPANY_ENQUIRIES_EMAIL') ?: (env('COMPANY_EMAIL') ?: 'info@example.com'),
    ],

    /*
    | About-us statements. Vision and mission: the client's wording (29 Nov 2026). Introduction, values and objectives:
    | earlier working content (24 Nov 2026), kept until the client supplies replacements; review for the school focus.
    | ":company" in the introduction is replaced with the company name. The motto is company.motto.
    | Value icons must be names from resources/views/components/ui/icon.blade.php.
    */
    'about' => [
        'introduction' => [
            ':company is a professional, accessible and community-oriented eye-care service provider. We bring eye screening and eye-health awareness to individuals, schools, workplaces, churches and communities.',
            'Our promise is to make quality eye-care services more accessible while promoting awareness, early attention to eye-health concerns and better vision health.',
            'Each activity is planned with the organisation or person who requests it, and anyone who needs further care is referred for a full examination.',
        ],

        // Vision and mission: the client's exact wording (29 Nov 2026).
        'vision' => 'A world where every schoolchild can see clearly and learn fully, with vision screening as a standard first step in every school\'s commitment to student health and academic success.',

        'mission' => 'Insight Eye Services exists to ensure every student\'s vision is checked early and accurately, empowering schools to identify children who need eye care and connect them with timely support—so no child\'s learning is limited by an undetected vision problem.',

        'values' => [
            ['icon' => 'heart', 'title' => 'Compassion', 'text' => 'Treating every individual with care, dignity and respect.'],
            ['icon' => 'sparkles', 'title' => 'Excellence', 'text' => 'Striving for quality and professionalism in service delivery.'],
            ['icon' => 'shield-check', 'title' => 'Integrity', 'text' => 'Acting honestly, responsibly and transparently.'],
            ['icon' => 'map-pin', 'title' => 'Accessibility', 'text' => 'Making eye-care services more reachable to different communities.'],
            ['icon' => 'chart', 'title' => 'Innovation', 'text' => 'Embracing appropriate technology and better approaches to service delivery.'],
            ['icon' => 'user-group', 'title' => 'Community Impact', 'text' => 'Contributing positively to eye-health awareness and community wellbeing.'],
        ],

        'objectives' => [
            'Promote awareness and education about eye health.',
            'Provide accessible eye-screening services to schools, workplaces and communities.',
            'Encourage early identification of potential vision problems and appropriate referrals.',
            'Support organisations in incorporating eye-health initiatives into their wellbeing programmes.',
            'Build lasting relationships with clients, institutions and communities.',
            'Continuously improve the quality, reach and effectiveness of our services.',
        ],
    ],

    'legal' => [
        // While true, the privacy policy and terms show a "draft pending review" notice.
        'draft' => (bool) env('LEGAL_PAGES_DRAFT', true),
        'last_updated' => env('LEGAL_PAGES_LAST_UPDATED', '2026-11-20'),
    ],

    'booking' => [
        'reference_prefix' => 'EC',

        // Guest requests must confirm their email address before entering the admin review queue (§4.2).
        // Switched off by the project owner until email delivery is configured; must be on before launch.
        'guest_verification' => [
            // On by default: a request reaches the review queue only after its email address is confirmed.
            'enabled' => (bool) env('BOOKING_GUEST_VERIFICATION_ENABLED', true),
            // Each confirmation link is valid for this many days from when it was sent.
            'expires_after_days' => 7,
            // A new link can be requested from the tracking page at most once in this many minutes.
            'resend_cooldown_minutes' => 2,
        ],

        // The same request sent again from the same browser within this many minutes (double click, refresh,
        // back button) shows the first request instead of creating a duplicate.
        'duplicate_window_minutes' => 10,

        // Requests per visitor (IP address); development defaults.
        'rate_limit' => [
            'per_ten_minutes' => 5,
            'per_day' => 20,
        ],

        'max_participants' => 100000,

        // How long the requester's accept/decline link for a proposed alternative stays valid.
        'alternative_response_days' => 14,

        // Reminder to the requester and assigned staff before a scheduled activity (§4.6: 24–48 hours).
        'reminder_hours_before' => (int) env('BOOKING_REMINDER_HOURS_BEFORE', 48),

        // Clients may cancel online until this many hours before the agreed activity (decision D-07, pending).
        'client_cancellation_hours' => (int) env('BOOKING_CLIENT_CANCELLATION_HOURS', 48),

        // How long the feedback link in the "activity completed" email stays valid (Q-09).
        'feedback_link_days' => 30,
    ],

    /*
     * Icon shown on each service card, by service web address (slug). Services not listed use 'default'.
     * Names come from the inline icon set in resources/views/components/ui/icon.blade.php.
     */
    'service_icons' => [
        'default' => 'eye',
        'visual-acuity-assessment' => 'eye',
        'colour-vision-testing' => 'swatch',
        'depth-perception-binocular-vision' => 'cube',
        'refraction-assessment' => 'adjustments',
        'anterior-posterior-eye-examination' => 'magnifying-glass',
    ],

    /*
     * "Data and Reporting Services" on the Services page: the client's service offerings (29 Nov 2026), shown as
     * information with an enquiry link, not as bookable services.
     *
     * The booking system itself does NOT provide a school results dashboard, referral letters or per-student progress
     * tracking. Its Reports module covers booking and aggregate screening figures only (see docs/HANDOVER.md).
     * Icons must be names from resources/views/components/ui/icon.blade.php.
     */
    'data_services' => [
        [
            'icon' => 'squares',
            'title' => 'Instant Results Dashboard',
            'text' => 'Provides an organised digital view of screening outcomes, allowing authorised school representatives and programme administrators to access available results and screening summaries efficiently.',
        ],
        [
            'icon' => 'document-text',
            'title' => 'Referral Letters',
            'text' => 'Provides formal documentation for students whose screening findings indicate the need for further professional eye examination. Referral letters help parents and guardians understand the recommended next steps and seek appropriate eye-care services.',
        ],
        [
            'icon' => 'trending-up',
            'title' => 'Progress Tracking',
            'text' => 'Supports the monitoring of students\' referral and follow-up progress, helping authorised stakeholders understand whether recommended eye-care assessments and interventions have been pursued.',
        ],
        [
            'icon' => 'chart',
            'title' => 'Analytics and Insights',
            'text' => 'Transforms screening information into meaningful reports and statistical summaries. Schools and programme organisers can use these insights to understand screening coverage, identify common vision concerns and support informed planning.',
        ],
    ],

    'gallery' => [
        // Storage disk holding published gallery images (Laravel "public" disk → /storage).
        'disk' => env('GALLERY_DISK', 'public'),
        'per_page' => 12,

        // Upload limits per photograph and per batch. PHP's upload_max_filesize / post_max_size
        // must allow these (see docs/TROUBLESHOOTING.md).
        'max_upload_kb' => (int) env('GALLERY_MAX_UPLOAD_KB', 20480),
        'max_batch' => (int) env('GALLERY_MAX_BATCH', 40),
    ],

    'email_verification' => [
        // When false, accounts are treated as verified and no verification email is sent.
        // Temporarily disabled by the project owner (20 Nov 2026) until email delivery is configured.
        // Must be enabled before launch: linking guest bookings to accounts relies on verified emails (FR-BK-11).
        'enabled' => (bool) env('EMAIL_VERIFICATION_ENABLED', false),
    ],

    'demo' => [
        // Password for the local demonstration accounts created by DemoUsersSeeder (never used in production).
        'user_password' => env('DEMO_USER_PASSWORD'),
    ],

];
