@php
    $alternative = $booking->pendingAlternative;
    $canCancel = auth()->user()->can('cancel', $booking);
    $deadline = $booking->clientCancellationDeadline();
@endphp

<x-layouts.client :title="'Request '.$booking->reference">
    <a href="{{ route('client.bookings.index') }}" class="inline-flex min-h-9 items-center gap-1 text-sm font-medium text-slate-600 hover:text-ink-950">
        <x-ui.icon name="chevron-left" class="size-4" /> My bookings
    </a>

    <x-ui.page-header class="mt-4" :eyebrow="'Requested '.$booking->created_at->format('j F Y')" :title="$booking->service->name">
        <x-slot:actions>
            <span class="font-mono text-sm text-slate-600">{{ $booking->reference }}</span>
            @if ($booking->isVerified())
                <x-ui.status-badge :status="$booking->status" class="px-3 py-1 text-sm" />
            @else
                <x-ui.badge tone="warning">Awaiting email confirmation</x-ui.badge>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if ($alternative && $booking->status === \App\Enums\BookingStatus::AwaitingClientResponse)
        <section class="mt-8 rounded-2xl bg-accent-50 p-5 ring-1 ring-accent-100 sm:p-6" aria-labelledby="proposal-heading">
            <h2 id="proposal-heading" class="text-lg font-semibold">We have proposed an alternative</h2>
            <p class="mt-1 text-sm text-slate-700">
                <strong>{{ $alternative->proposed_date->format('l j F Y') }}</strong>{{ $alternative->timeRange() ? ', '.$alternative->timeRange() : '' }}
                at {{ $alternative->venue ?? $booking->location }}.
            </p>
            @if ($alternative->message)
                <p class="mt-2 text-sm text-slate-700">“{{ $alternative->message }}”</p>
            @endif
            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <form method="POST" action="{{ route('client.bookings.accept', $booking) }}" class="rounded-xl bg-white p-4 ring-1 ring-slate-200">
                    @csrf
                    <p class="text-sm text-slate-600">Your booking will be confirmed for the proposed date.</p>
                    <x-ui.button block class="mt-3" icon="check-circle">Accept proposal</x-ui.button>
                </form>
                <form method="POST" action="{{ route('client.bookings.decline', $booking) }}" class="rounded-xl bg-white p-4 ring-1 ring-slate-200">
                    @csrf
                    <x-form.textarea name="note" label="What would suit you? (optional)" rows="2" />
                    <x-ui.button variant="secondary" block class="mt-3">Decline proposal</x-ui.button>
                </form>
            </div>
        </section>
    @endif

    <div class="mt-8 grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @if ($booking->scheduled_date && in_array($booking->status, \App\Enums\BookingStatus::onCalendar(), true))
                <x-ui.card title="Agreed arrangements">
                    <dl class="grid gap-5 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-slate-500">Date</dt>
                            <dd class="mt-0.5 font-medium text-ink-950">{{ $booking->scheduled_date->format('l j F Y') }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Time</dt>
                            <dd class="mt-0.5 font-medium text-ink-950">{{ $booking->timeRange() ?? 'We will confirm the time' }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Venue</dt>
                            <dd class="mt-0.5 font-medium text-ink-950">{{ $booking->venue ?? $booking->location }}</dd>
                        </div>
                        @if ($booking->status === \App\Enums\BookingStatus::Scheduled && $booking->staff->isNotEmpty())
                            <div>
                                <dt class="text-slate-500">Our team</dt>
                                <dd class="mt-0.5 font-medium text-ink-950">{{ $booking->staff->pluck('name')->join(', ') }}</dd>
                            </div>
                        @endif
                    </dl>
                </x-ui.card>
            @endif

            <x-ui.card title="Your request">
                <dl class="grid gap-5 text-sm sm:grid-cols-2">
                    @foreach ([
                        'Request for' => $booking->displayName(),
                        'Preferred date' => $booking->preferred_date->format('l j F Y'),
                        'Alternative date' => $booking->alternative_date?->format('l j F Y'),
                        'Location' => $booking->location,
                        'People (estimate)' => number_format($booking->estimated_participants),
                        'Contact' => $booking->contact_name.', '.$booking->contact_phone,
                    ] as $label => $value)
                        @if (filled($value))
                            <div>
                                <dt class="text-slate-500">{{ $label }}</dt>
                                <dd class="mt-0.5 font-medium text-ink-950">{{ $value }}</dd>
                            </div>
                        @endif
                    @endforeach
                </dl>
                @if ($booking->requester_notes)
                    <p class="mt-5 rounded-lg bg-slate-50 px-4 py-3 text-sm whitespace-pre-line text-ink-950 ring-1 ring-slate-200">{{ $booking->requester_notes }}</p>
                @endif
            </x-ui.card>

            <x-ui.card title="Progress">
                @include('partials.booking-timeline', ['histories' => $booking->statusHistories])
            </x-ui.card>
        </div>

        <div class="space-y-6">
            @if ($booking->status === \App\Enums\BookingStatus::Completed)
                <x-ui.card title="Your feedback">
                    @if ($booking->feedback)
                        <p class="text-sm text-slate-700">Thank you. You rated this activity <strong>{{ $booking->feedback->rating }} out of 5</strong>.</p>
                        @if ($booking->feedback->comments)
                            <p class="mt-2 text-sm whitespace-pre-line text-slate-600">“{{ $booking->feedback->comments }}”</p>
                        @endif
                    @else
                        @include('partials.feedback-form', ['action' => route('client.bookings.feedback', $booking)])
                    @endif
                </x-ui.card>
            @endif

            @if ($canCancel)
                <x-ui.card title="Cancel this booking">
                    <p class="text-sm text-slate-600">
                        @if ($deadline)
                            You can cancel online until {{ $deadline->format('l j F Y, H:i') }}.
                        @else
                            You can cancel this request online.
                        @endif
                    </p>
                    <details class="group mt-4 [&_summary::-webkit-details-marker]:hidden" @if ($errors->has('reason')) open @endif>
                        <summary class="inline-flex cursor-pointer list-none items-center gap-1 text-sm font-semibold text-red-700 hover:underline">Cancel booking</summary>
                        <form method="POST" action="{{ route('client.bookings.cancel', $booking) }}" class="mt-4 space-y-4">
                            @csrf
                            <x-form.textarea name="reason" label="Why are you cancelling?" rows="3" required />
                            <x-ui.button variant="danger" block>Confirm cancellation</x-ui.button>
                        </form>
                    </details>
                </x-ui.card>
            @elseif (! $booking->status->isFinal() && $booking->isVerified())
                <x-ui.card title="Need to make a change?">
                    <p class="text-sm text-slate-600">This booking can no longer be cancelled online because the activity is less than {{ config('eyecare.booking.client_cancellation_hours') }} hours away. Please <a href="{{ route('contact') }}" class="font-medium text-brand-700 underline">contact us</a>, quoting {{ $booking->reference }}.</p>
                </x-ui.card>
            @endif
        </div>
    </div>
</x-layouts.client>
