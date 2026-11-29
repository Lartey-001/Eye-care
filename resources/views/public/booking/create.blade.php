@php
    $icons = [
        'individual' => 'user', 'school' => 'academic-cap', 'company' => 'building-office', 'organisation' => 'building-library',
        'church' => 'heart', 'ngo' => 'globe', 'community' => 'user-group', 'other' => 'sparkles',
    ];
    $steps = ['Who it is for', 'Service', 'Date and place', 'Contact details', 'Review and send'];
    $tomorrow = now()->addDay()->toDateString();
    $selectedType = old('request_type');
    $isGroup = $selectedType !== null && $selectedType !== 'individual';
@endphp

<x-layouts.public title="Request a screening" description="Request an eye screening for yourself or your organisation. Choose a service, a date and a location, and our team will confirm the details with you.">
    <x-site.page-hero
        eyebrow="Book a screening"
        title="Request an eye screening"
        description="It takes a few minutes. We will review your request and confirm the arrangements with you. A request is not a confirmed booking until we confirm it."
    />

    <section class="px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
        <div class="mx-auto max-w-3xl">
            @if ($services->isEmpty())
                <x-ui.card>
                    <x-ui.empty-state icon="clipboard-check" title="Online requests are not available right now" description="Please contact us and we will arrange your screening with you.">
                        <x-ui.button :href="route('contact')">Contact us</x-ui.button>
                    </x-ui.empty-state>
                </x-ui.card>
            @else
                @if ($errors->any())
                    <x-ui.alert type="error" title="Please check your request" class="mb-6">
                        Some details need your attention. The fields concerned are highlighted below.
                    </x-ui.alert>
                @endif

                @if ($client)
                    <x-ui.alert type="info" class="mb-6">
                        You are signed in as <strong>{{ $client->email }}</strong>. This request will appear in your account.
                    </x-ui.alert>
                @endif

                <form
                    method="POST"
                    action="{{ route('booking.store') }}"
                    data-module="booking-form"
                    class="rounded-2xl bg-white shadow-raised ring-1 ring-slate-200/80"
                    novalidate
                >
                    @csrf

                    {{-- Progress (shown with JavaScript) --}}
                    <div class="hidden border-b border-slate-100 px-5 py-4 js:block sm:px-8">
                        <p class="text-sm font-medium text-brand-700"><span data-step-counter>Step 1 of {{ count($steps) }}</span></p>
                        <ol role="list" class="mt-3 grid grid-cols-5 gap-1.5" aria-hidden="true">
                            @foreach ($steps as $index => $stepLabel)
                                <li data-step-indicator class="h-1.5 rounded-full bg-slate-200 transition-colors data-[state=current]:bg-brand-600 data-[state=done]:bg-brand-300"></li>
                            @endforeach
                        </ol>
                    </div>

                    <div class="divide-y divide-slate-100 js:divide-y-0">
                        {{-- Step 1 --}}
                        <fieldset data-step class="px-5 py-7 sm:px-8">
                            <legend class="sr-only">Step 1: {{ $steps[0] }}</legend>
                            <h2 class="text-xl font-semibold" data-step-heading tabindex="-1">Who is the screening for?</h2>
                            <p class="mt-1 text-sm text-slate-600">Choose the option that best describes you.</p>
                            <div class="mt-6 grid gap-3 sm:grid-cols-2">
                                @foreach ($requestTypes as $type)
                                    <x-form.choice-card
                                        name="request_type"
                                        :value="$type->value"
                                        :label="$type === \App\Enums\RequestType::Individual ? 'An individual' : $type->label()"
                                        :icon="$icons[$type->value]"
                                        :checked="$selectedType === $type->value"
                                        required
                                    />
                                @endforeach
                            </div>
                            @error('request_type')<p class="mt-3 text-sm font-medium text-red-700" data-field-error>{{ $message }}</p>@enderror
                        </fieldset>

                        {{-- Step 2 --}}
                        <fieldset data-step class="px-5 py-7 sm:px-8">
                            <legend class="sr-only">Step 2: {{ $steps[1] }}</legend>
                            <h2 class="text-xl font-semibold" data-step-heading tabindex="-1">Which service would you like?</h2>
                            <p class="mt-1 text-sm text-slate-600">Not sure? Choose the closest option and tell us more in the notes.</p>
                            <div class="mt-6 grid gap-3">
                                @foreach ($services as $service)
                                    <x-form.choice-card
                                        name="service_id"
                                        :value="$service->id"
                                        :label="$service->name"
                                        :description="$service->summary"
                                        icon="eye"
                                        :checked="(string) old('service_id', $selectedService) === (string) $service->id"
                                        required
                                    />
                                @endforeach
                            </div>
                            @error('service_id')<p class="mt-3 text-sm font-medium text-red-700" data-field-error>{{ $message }}</p>@enderror
                        </fieldset>

                        {{-- Step 3 --}}
                        <fieldset data-step class="px-5 py-7 sm:px-8">
                            <legend class="sr-only">Step 3: {{ $steps[2] }}</legend>
                            <h2 class="text-xl font-semibold" data-step-heading tabindex="-1">When and where?</h2>
                            <p class="mt-1 text-sm text-slate-600">Dates are preferences. We will confirm the final date with you.</p>
                            <div class="mt-6 grid gap-5 sm:grid-cols-2">
                                <x-form.input name="preferred_date" type="date" label="Preferred date" :min="$tomorrow" required />
                                <x-form.input name="alternative_date" type="date" label="Alternative date" :min="$tomorrow" hint="Optional, but it helps us find a suitable date." />
                                <div class="sm:col-span-2">
                                    <x-form.input name="location" label="Venue or location" autocomplete="street-address" hint="For example the school's name and town, or an address." required />
                                </div>
                                <x-form.input
                                    name="estimated_participants"
                                    type="number"
                                    label="Estimated number of people"
                                    :value="old('estimated_participants', 1)"
                                    min="1"
                                    :max="config('eyecare.booking.max_participants')"
                                    inputmode="numeric"
                                    hint="Include everyone who will be screened."
                                    required
                                />
                            </div>
                        </fieldset>

                        {{-- Step 4 --}}
                        <fieldset data-step class="px-5 py-7 sm:px-8">
                            <legend class="sr-only">Step 4: {{ $steps[3] }}</legend>
                            <h2 class="text-xl font-semibold" data-step-heading tabindex="-1">Your contact details</h2>
                            <p class="mt-1 text-sm text-slate-600">We will use these to send updates about this request.</p>

                            <div data-group-only class="mt-6 rounded-xl bg-slate-50 p-5 ring-1 ring-slate-200">
                                <p class="text-sm font-medium text-ink-950">About your organisation <span class="font-normal text-slate-500 js:hidden">(group requests only)</span></p>
                                <div class="mt-4">
                                    <x-form.input name="organisation_name" label="Name of the school, company or group" autocomplete="organization" :required="$isGroup" data-group-required />
                                </div>
                            </div>

                            <div class="mt-6 grid gap-5 sm:grid-cols-2">
                                <div class="sm:col-span-2">
                                    <x-form.input name="contact_name" label="Contact person's full name" autocomplete="name" :value="$client?->name" required />
                                </div>
                                @if ($client)
                                    <x-form.input name="contact_email" type="email" label="Email address" :value="$client->email" readonly hint="Your account email address." />
                                @else
                                    <x-form.input name="contact_email" type="email" label="Email address" autocomplete="email" required />
                                @endif
                                <x-form.input name="contact_phone" type="tel" label="Phone number" autocomplete="tel" required />
                                <div class="sm:col-span-2">
                                    <x-form.textarea name="requester_notes" label="Anything else we should know?" rows="4" hint="Optional. For example access arrangements, age groups or timing preferences." />
                                </div>
                            </div>
                        </fieldset>

                        {{-- Step 5 --}}
                        <fieldset data-step class="px-5 py-7 sm:px-8">
                            <legend class="sr-only">Step 5: {{ $steps[4] }}</legend>
                            <h2 class="text-xl font-semibold" data-step-heading tabindex="-1">Review and send</h2>
                            <p class="mt-1 text-sm text-slate-600 js:hidden">Please check your details above before sending.</p>

                            <dl class="mt-6 hidden divide-y divide-slate-100 rounded-xl ring-1 ring-slate-200 js:block">
                                @foreach ([
                                    'request_type' => 'Request for',
                                    'organisation_name' => 'Organisation',
                                    'service_id' => 'Service',
                                    'preferred_date' => 'Preferred date',
                                    'alternative_date' => 'Alternative date',
                                    'location' => 'Location',
                                    'estimated_participants' => 'People',
                                    'contact_name' => 'Contact',
                                    'contact_email' => 'Email',
                                    'contact_phone' => 'Phone',
                                    'requester_notes' => 'Notes',
                                ] as $field => $fieldLabel)
                                    <div class="grid gap-1 px-4 py-3 sm:grid-cols-3 sm:gap-4" data-review-row="{{ $field }}">
                                        <dt class="text-sm text-slate-500">{{ $fieldLabel }}</dt>
                                        <dd class="text-sm font-medium break-words whitespace-pre-line text-ink-950 sm:col-span-2" data-review="{{ $field }}">—</dd>
                                    </div>
                                @endforeach
                            </dl>

                            <div class="mt-6 space-y-5">
                                <x-form.checkbox
                                    name="privacy_accepted"
                                    label="I have read the privacy notice"
                                    description="We use these details only to arrange and follow up this screening request."
                                    required
                                />
                                <p class="-mt-3 pl-7 text-sm"><a href="{{ route('privacy') }}" target="_blank" class="font-medium text-brand-700 underline underline-offset-4">Read the privacy notice</a></p>

                                @if ($turnstileSiteKey)
                                    <div>
                                        {{-- Rendered by resources/js/modules/turnstile.js, which loads Cloudflare's script on first interaction. --}}
                                        <div class="cf-turnstile" data-module="turnstile" data-sitekey="{{ $turnstileSiteKey }}" data-theme="light" data-size="flexible"></div>
                                        @error('cf-turnstile-response')<p class="mt-2 text-sm font-medium text-red-700" data-field-error>{{ $message }}</p>@enderror
                                    </div>
                                @endif
                            </div>
                        </fieldset>
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 bg-slate-50/70 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-8">
                        {{-- Step buttons start hidden (attribute) and are revealed by the booking-form module. --}}
                        <x-ui.button type="button" variant="ghost" data-step-back hidden>Back</x-ui.button>
                        <div class="flex flex-col gap-3 sm:ml-auto sm:flex-row">
                            <x-ui.button type="button" data-step-next icon="arrow-right" hidden>Continue</x-ui.button>
                            <x-ui.button type="submit" data-submit size="lg" icon="envelope">Send request</x-ui.button>
                        </div>
                    </div>
                </form>

                <p class="mt-6 text-center text-sm text-slate-600">
                    Already sent a request? <a href="{{ route('tracking.show') }}" class="font-medium text-brand-700 underline underline-offset-4">Track it here</a>.
                </p>

            @endif
        </div>
    </section>
</x-layouts.public>
