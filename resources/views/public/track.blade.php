@php
    $booking = $booking ?? null;
    $searched = $searched ?? false;
    $resent = $resent ?? null;
@endphp

<x-layouts.public title="Track a request" description="Check the status of your eye-screening request using your booking reference and email address.">
    <x-site.page-hero
        eyebrow="Track a request"
        title="Check the status of your request"
        description="Enter the booking reference from your confirmation email and the email address you used. You do not need to sign in."
    />

    <section class="px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
        <div class="mx-auto grid max-w-5xl gap-8 lg:grid-cols-5">
            <x-ui.card class="h-fit lg:col-span-2" title="Find your request">
                <form method="POST" action="{{ route('tracking.lookup') }}" class="space-y-5" novalidate>
                    @csrf
                    <x-form.input name="reference" label="Booking reference" placeholder="EC-2026-0001" autocomplete="off" autocapitalize="characters" spellcheck="false" required />
                    <x-form.input name="email" type="email" label="Email address" autocomplete="email" required />
                    <x-ui.button block icon="clipboard-check">Check status</x-ui.button>
                </form>
            </x-ui.card>

            <div class="lg:col-span-3">
                @if ($searched && $booking === null)
                    <x-ui.alert type="error" title="We could not find that request">
                        Check that the booking reference and email address match your confirmation email exactly. If you still cannot find it, please <a href="{{ route('contact') }}" class="font-medium underline underline-offset-4">contact us</a>.
                    </x-ui.alert>
                @elseif ($booking)
                    <x-ui.card :title="'Request '.$booking->reference">
                        <x-slot:actions>
                            @if ($booking->isVerified())
                                <x-ui.status-badge :status="$booking->status" />
                            @else
                                <x-ui.badge tone="warning">Awaiting email confirmation</x-ui.badge>
                            @endif
                        </x-slot:actions>

                        @if ($booking->status === \App\Enums\BookingStatus::AwaitingClientResponse && $booking->pendingAlternative)
                            <x-ui.alert type="warning" title="We are waiting for your answer" class="mb-6">
                                We have proposed {{ $booking->pendingAlternative->proposed_date->format('l j F Y') }}{{ $booking->pendingAlternative->timeRange() ? ', '.$booking->pendingAlternative->timeRange() : '' }} instead.
                                <div class="mt-3">
                                    <x-ui.button :href="$booking->pendingAlternative->responseUrl()" size="sm">Respond to the proposal</x-ui.button>
                                </div>
                            </x-ui.alert>
                        @endif

                        @unless ($booking->isVerified())
                            @if ($resent === true)
                                <x-ui.alert type="success" class="mb-4">
                                    We have sent a new confirmation link to {{ $booking->contact_email }}. Earlier links no longer work.
                                </x-ui.alert>
                            @elseif ($resent === false)
                                <x-ui.alert type="info" class="mb-4">
                                    A confirmation link was sent a moment ago. Please check your inbox and spam folder, and try again in a few minutes if it has not arrived.
                                </x-ui.alert>
                            @endif
                            <x-ui.alert type="warning" class="mb-6">
                                Please open the confirmation link we emailed to {{ $booking->contact_email }}. Your request reaches our team only after you confirm your email address.
                                <form method="POST" action="{{ route('tracking.resend') }}" class="mt-3">
                                    @csrf
                                    <input type="hidden" name="reference" value="{{ $booking->reference }}">
                                    <input type="hidden" name="email" value="{{ $booking->contact_email }}">
                                    <x-ui.button size="sm" variant="secondary">Send a new confirmation link</x-ui.button>
                                </form>
                            </x-ui.alert>
                        @endunless

                        <dl class="grid gap-4 text-sm sm:grid-cols-2">
                            <div>
                                <dt class="text-slate-500">Service</dt>
                                <dd class="mt-0.5 font-medium text-ink-950">{{ $booking->service->name }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Request for</dt>
                                <dd class="mt-0.5 font-medium text-ink-950">{{ $booking->displayName() }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">{{ $booking->scheduled_date ? 'Agreed date' : 'Preferred date' }}</dt>
                                <dd class="mt-0.5 font-medium text-ink-950">
                                    {{ ($booking->scheduled_date ?? $booking->preferred_date)->format('l j F Y') }}
                                    @if ($booking->scheduled_date && $booking->starts_at)
                                        , {{ \Illuminate\Support\Str::substr($booking->starts_at, 0, 5) }}
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Location</dt>
                                <dd class="mt-0.5 font-medium text-ink-950">{{ $booking->venue ?? $booking->location }}</dd>
                            </div>
                        </dl>

                        <h3 class="mt-8 text-sm font-semibold text-ink-950">Progress</h3>
                        <div class="mt-4">
                            @include('partials.booking-timeline', ['histories' => $booking->statusHistories])
                        </div>
                    </x-ui.card>
                @else
                    <div class="rounded-2xl border-2 border-dashed border-slate-200 p-8 text-center">
                        <x-ui.icon name="clipboard-check" class="mx-auto size-8 text-slate-400" />
                        <p class="mt-3 text-sm text-slate-600">Your request details will appear here.</p>
                        <p class="mt-4 text-sm text-slate-600">Haven't sent a request yet? <a href="{{ route('booking.create') }}" class="font-medium text-brand-700 underline underline-offset-4">Request a screening</a>.</p>
                    </div>
                @endif
            </div>
        </div>
    </section>
</x-layouts.public>
