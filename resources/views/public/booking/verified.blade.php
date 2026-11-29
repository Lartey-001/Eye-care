@php
    $states = [
        'verified' => ['check-circle', 'emerald', 'Thank you, your email address is confirmed', 'Your request has been sent to our team for review. We will email you once we have checked availability.'],
        'already_verified' => ['check-circle', 'emerald', 'This request is already confirmed', 'There is nothing more you need to do. You can track your request at any time.'],
        'expired' => ['exclamation-triangle', 'amber', 'This link has expired', 'For your security, confirmation links expire. You can ask for a new link on the tracking page with your booking reference and email address.'],
        'invalid' => ['exclamation-triangle', 'amber', 'This link is not valid', 'The confirmation link may be incomplete. Please copy the full link from the email, or contact us for help.'],
    ];

    [$icon, $tone, $title, $message] = $states[$result->value];
@endphp

<x-layouts.public :title="$title" :indexable="false">
    <section class="px-4 py-16 sm:px-6 sm:py-24 lg:px-8">
        <div class="mx-auto max-w-xl text-center">
            <span @class([
                'mx-auto flex size-16 items-center justify-center rounded-full ring-8',
                'bg-emerald-50 text-emerald-700 ring-emerald-50/60' => $tone === 'emerald',
                'bg-accent-50 text-accent-700 ring-accent-50/60' => $tone === 'amber',
            ])>
                <x-ui.icon :name="$icon" class="size-8" />
            </span>
            <h1 class="mt-6 text-3xl font-semibold tracking-tight">{{ $title }}</h1>
            <p class="mt-4 text-lg leading-8 text-slate-600">{{ $message }}</p>

            @if ($booking)
                <p class="mt-6 text-sm text-slate-600">Booking reference <span class="font-mono font-semibold text-ink-950">{{ $booking->reference }}</span></p>
            @endif

            <div class="mt-10 flex flex-wrap justify-center gap-3">
                <x-ui.button :href="route('tracking.show')" :variant="$result->value === 'expired' ? 'primary' : 'secondary'">{{ $result->value === 'expired' ? 'Get a new link' : 'Track a request' }}</x-ui.button>
                @if ($result->value === 'invalid')
                    <x-ui.button :href="route('booking.create')">Send a new request</x-ui.button>
                @else
                    <x-ui.button :href="route('home')">Back to the home page</x-ui.button>
                @endif
            </div>
        </div>
    </section>
</x-layouts.public>
