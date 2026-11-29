@php($company = config('eyecare.company'))

<x-layouts.public title="Privacy policy" description="How we collect, use and protect personal information when you use our website and request an eye screening.">
    @component('public.partials.legal-page', ['eyebrow' => 'Legal', 'heading' => 'Privacy policy'])
        <div>
            <h2>Who we are</h2>
            <p>{{ $company['name'] }} ("we", "us") provides eye-screening services. This policy explains what personal information we collect through this website, why, and how we look after it. Contact us at <a href="mailto:{{ $company['email'] }}" class="font-medium text-brand-700 underline underline-offset-4">{{ $company['email'] }}</a> with any questions.</p>
        </div>

        <div>
            <h2>Information we collect</h2>
            <ul>
                <li><strong>Screening requests:</strong> the contact person's name, email address and phone number; for group requests, the organisation's name and type; the requested service, preferred dates, location and estimated number of participants; and any notes you add.</li>
                <li><strong>Accounts:</strong> your name, email address and password (stored only in a securely hashed form), and the date of your last sign-in.</li>
                <li><strong>Messages:</strong> the details you enter in the contact form.</li>
                <li><strong>Feedback:</strong> ratings and comments you choose to give after a screening activity.</li>
            </ul>
            <p>We record only <strong>aggregate</strong> figures after a screening activity, such as how many people were screened and how many were referred. We do not store individual screening results, diagnoses or prescriptions through this website.</p>
        </div>

        <div>
            <h2>How we use your information</h2>
            <ul>
                <li>To review, arrange and confirm screening activities, and to keep you informed by email about your request.</li>
                <li>To reply to your messages.</li>
                <li>To manage your account and keep it secure.</li>
                <li>To understand the reach of our work using aggregate, non-identifying figures.</li>
            </ul>
        </div>

        <div>
            <h2>Photographs</h2>
            <p>Our gallery shows photographs from screening activities only where permission to publish has been obtained and recorded. Photographs do not show health information or personal contact details. To ask for a photograph to be removed, contact us.</p>
        </div>

        <div>
            <h2>Sharing your information</h2>
            <p>We do not sell your personal information. We share it only with service providers who help us run this website and send emails, and only as needed for those purposes, or where the law requires it.</p>
        </div>

        <div>
            <h2>How long we keep information</h2>
            <p>We keep personal information only as long as needed for the purposes above. Retention periods, including for declined and cancelled requests, will be set out here once confirmed.</p>
        </div>

        <div>
            <h2>Security</h2>
            <p>We protect information with measures including encrypted connections, hashed passwords, restricted administrator access with two-factor authentication, and regular backups.</p>
        </div>

        <div>
            <h2>Your choices and rights</h2>
            <p>You may ask to see, correct or delete the personal information we hold about you, subject to applicable data-protection law. Contact us at <a href="mailto:{{ $company['email'] }}" class="font-medium text-brand-700 underline underline-offset-4">{{ $company['email'] }}</a>.</p>
        </div>

        <div>
            <h2>Changes to this policy</h2>
            <p>We will update this page if our practices change. The date at the top shows when it was last revised.</p>
        </div>
    @endcomponent
</x-layouts.public>
