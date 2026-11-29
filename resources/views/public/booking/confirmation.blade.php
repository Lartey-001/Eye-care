<x-layouts.public title="Request received" :indexable="false">
    <section class="px-4 py-16 sm:px-6 sm:py-24 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">
            <span class="mx-auto flex size-16 items-center justify-center rounded-full bg-emerald-50 text-emerald-700 ring-8 ring-emerald-50/60">
                <x-ui.icon name="check-circle" class="size-8" />
            </span>
            <h1 class="mt-6 text-3xl font-semibold tracking-tight sm:text-4xl">Thank you, your request has been sent</h1>
            <p class="mt-4 text-lg leading-8 text-slate-600">Please keep your booking reference. You will need it to track your request or when you contact us.</p>
            <p class="mt-2 text-sm text-slate-500">This is a request, not yet a confirmed booking. We confirm the arrangements with you after reviewing it.</p>

            @if (session('duplicate_submission'))
                <x-ui.alert type="info" class="mt-6 text-left">
                    You have already sent this request, so we have not created a second one. The details are below.
                </x-ui.alert>
            @endif

            <div class="mx-auto mt-8 max-w-sm rounded-2xl bg-brand-50 px-6 py-5 ring-1 ring-brand-200">
                <p class="text-sm font-medium text-brand-800">Your booking reference</p>
                <p class="mt-1 font-mono text-3xl font-semibold tracking-wider text-ink-950" data-booking-reference>{{ $booking->reference }}</p>
            </div>

            @if (! $booking->isVerified())
                <x-ui.alert type="warning" title="One more step: confirm your email address" class="mt-8 text-left">
                    We have sent an email to <strong>{{ $booking->contact_email }}</strong>. Open the link in it to confirm your address.
                    Your request is sent to our team for review only after you confirm it.
                </x-ui.alert>
            @else
                <x-ui.alert type="info" class="mt-8 text-left">
                    We have sent a confirmation to <strong>{{ $booking->contact_email }}</strong>. Our team will now review your request and contact you to confirm the arrangements or propose an alternative.
                </x-ui.alert>
            @endif

            <dl class="mt-8 divide-y divide-slate-100 rounded-2xl bg-white text-left shadow-card ring-1 ring-slate-200/80">
                @foreach ([
                    'Service' => $booking->service->name,
                    'Request for' => $booking->displayName(),
                    'Preferred date' => $booking->preferred_date->format('l j F Y'),
                    'Location' => $booking->location,
                    'Status' => null,
                ] as $label => $value)
                    <div class="grid grid-cols-3 gap-4 px-5 py-3.5">
                        <dt class="text-sm text-slate-500">{{ $label }}</dt>
                        <dd class="col-span-2 text-sm font-medium text-ink-950">
                            @if ($label === 'Status')
                                <x-ui.status-badge :status="$booking->status" />
                            @else
                                {{ $value }}
                            @endif
                        </dd>
                    </div>
                @endforeach
            </dl>

            <div class="mt-10 flex flex-wrap justify-center gap-3">
                <x-ui.button :href="route('tracking.show')" variant="secondary" icon="clipboard-check">Track your request</x-ui.button>
                @auth
                    <x-ui.button :href="route('dashboard')">Go to my account</x-ui.button>
                @else
                    <x-ui.button :href="route('home')">Back to the home page</x-ui.button>
                @endauth
            </div>
        </div>
    </section>
</x-layouts.public>
