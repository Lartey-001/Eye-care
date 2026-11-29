@php($company = config('eyecare.company'))

<x-layouts.public title="Terms of use" description="The terms that apply when you use our website and request an eye-screening activity.">
    @component('public.partials.legal-page', ['eyebrow' => 'Legal', 'heading' => 'Terms of use'])
        <div>
            <h2>About these terms</h2>
            <p>These terms apply to your use of the {{ $company['name'] }} website, including requesting screening activities and using a client account. By using the website you agree to them.</p>
        </div>

        <div>
            <h2>Screening requests</h2>
            <ul>
                <li>Submitting a request does not confirm a booking. We review each request and either confirm it, propose an alternative, or let you know that we cannot accept it.</li>
                <li>Please give accurate details so we can plan the activity properly.</li>
                <li>We may need to postpone or cancel an activity in some circumstances. If we do, we will tell you why.</li>
                <li>If you need to cancel, please let us know as early as possible.</li>
            </ul>
        </div>

        <div>
            <h2>Nature of the service</h2>
            <p>A screening helps identify people who may need further eye care. It is not a full eye examination or a diagnosis, and it does not include prescriptions or treatment. Where needed, we refer people for further care.</p>
        </div>

        <div>
            <h2>Accounts</h2>
            <ul>
                <li>Keep your password secure, and do not share your account.</li>
                <li>You may only view and act on your own requests.</li>
                <li>We may suspend accounts that are misused.</li>
            </ul>
        </div>

        <div>
            <h2>Acceptable use</h2>
            <p>Do not misuse the website, for example by submitting false or automated requests, trying to access other people's information, or interfering with its security or operation.</p>
        </div>

        <div>
            <h2>Website content</h2>
            <p>The content and photographs on this website belong to {{ $company['name'] }} or are used with permission. Please do not reuse them without our consent.</p>
        </div>

        <div>
            <h2>Changes and contact</h2>
            <p>We may update these terms from time to time. Questions? Contact us at <a href="mailto:{{ $company['email'] }}" class="font-medium text-brand-700 underline underline-offset-4">{{ $company['email'] }}</a>.</p>
        </div>
    @endcomponent
</x-layouts.public>
