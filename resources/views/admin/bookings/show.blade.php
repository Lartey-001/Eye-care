<x-layouts.admin :title="'Booking '.$booking->reference">
    <a href="{{ route('admin.bookings.index') }}" class="inline-flex min-h-9 items-center gap-1 text-sm font-medium text-slate-600 hover:text-ink-950">
        <x-ui.icon name="chevron-left" class="size-4" /> All bookings
    </a>

    <x-ui.page-header class="mt-4" :eyebrow="'Received '.$booking->created_at->format('j F Y, H:i')" :title="$booking->reference">
        <x-slot:actions>
            <x-ui.status-badge :status="$booking->status" class="px-3 py-1 text-sm" />
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mt-8 grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card title="Request">
                <dl class="grid gap-5 text-sm sm:grid-cols-2">
                    @foreach ([
                        'Request for' => $booking->request_type->label(),
                        'Organisation' => $booking->organisation_name,
                        'Service' => $booking->service->name.($booking->service->trashed() ? ' (no longer offered)' : ''),
                        'Estimated participants' => number_format($booking->estimated_participants),
                        'Preferred date' => $booking->preferred_date->format('l j F Y'),
                        'Alternative date' => $booking->alternative_date?->format('l j F Y'),
                        'Location' => $booking->location,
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
                    <div class="mt-6">
                        <p class="text-sm text-slate-500">Notes from the requester</p>
                        <p class="mt-1.5 rounded-lg bg-slate-50 px-4 py-3 text-sm whitespace-pre-line text-ink-950 ring-1 ring-slate-200">{{ $booking->requester_notes }}</p>
                    </div>
                @endif
            </x-ui.card>

            @if ($booking->scheduled_date)
                <x-ui.card title="Agreed schedule">
                    @if ($existingConflicts->isNotEmpty())
                        <x-ui.alert type="warning" title="Staff clash" class="mb-5">
                            <ul role="list" class="space-y-1">
                                @foreach ($existingConflicts as $conflict)
                                    <li>{{ $conflict['staff']->name }} is also assigned to <a href="{{ route('admin.bookings.show', $conflict['booking']) }}" class="font-medium underline">{{ $conflict['booking']->reference }}</a> ({{ $conflict['booking']->timeRange() }}).</li>
                                @endforeach
                            </ul>
                        </x-ui.alert>
                    @endif
                    <dl class="grid gap-5 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-slate-500">Date</dt>
                            <dd class="mt-0.5 font-medium text-ink-950">{{ $booking->scheduled_date->format('l j F Y') }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Time</dt>
                            <dd class="mt-0.5 font-medium text-ink-950">{{ $booking->timeRange() ?? 'Not set yet' }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Venue</dt>
                            <dd class="mt-0.5 font-medium text-ink-950">{{ $booking->venue ?? 'Not set yet' }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Staff</dt>
                            <dd class="mt-0.5 font-medium text-ink-950">{{ $booking->staff->isEmpty() ? 'Not assigned yet' : $booking->staff->pluck('name')->join(', ') }}</dd>
                        </div>
                        @if ($booking->reminder_sent_at)
                            <div>
                                <dt class="text-slate-500">Reminder sent</dt>
                                <dd class="mt-0.5 font-medium text-ink-950">{{ $booking->reminder_sent_at->format('j M Y, H:i') }}</dd>
                            </div>
                        @endif
                    </dl>
                </x-ui.card>
            @endif

            @include('admin.bookings.partials.actions')

            @if ($booking->status === \App\Enums\BookingStatus::Completed)
                <x-ui.card id="outcome" title="Screening figures" description="Totals only. Never record individual names or results.">
                    @if ($booking->screeningOutcome)
                        <dl class="mb-5 grid gap-4 text-sm sm:grid-cols-3">
                            <div>
                                <dt class="text-slate-500">People screened</dt>
                                <dd class="mt-0.5 text-xl font-semibold text-ink-950 tabular-nums">{{ number_format($booking->screeningOutcome->people_screened) }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Referred for further care</dt>
                                <dd class="mt-0.5 text-xl font-semibold text-ink-950 tabular-nums">{{ number_format($booking->screeningOutcome->referrals_made) }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Recorded</dt>
                                <dd class="mt-0.5 text-ink-950">{{ $booking->screeningOutcome->updated_at->format('j M Y') }}{{ $booking->screeningOutcome->recorder ? ' by '.$booking->screeningOutcome->recorder->name : '' }}</dd>
                            </div>
                        </dl>
                    @endif
                    @if ($canRecordOutcome)
                        <details class="group [&_summary::-webkit-details-marker]:hidden" @if (! $booking->screeningOutcome || $errors->hasAny(['people_screened', 'referrals_made', 'notes'])) open @endif>
                            <summary class="cursor-pointer list-none text-sm font-semibold text-brand-700 hover:underline">{{ $booking->screeningOutcome ? 'Correct the figures' : 'Record the figures' }}</summary>
                            <form method="POST" action="{{ route('admin.bookings.outcome', $booking) }}" class="mt-4 grid gap-4 sm:grid-cols-2">
                                @csrf
                                <x-form.input name="people_screened" type="number" min="0" label="People screened" :value="$booking->screeningOutcome?->people_screened" required />
                                <x-form.input name="referrals_made" type="number" min="0" label="People referred for further care" :value="$booking->screeningOutcome?->referrals_made" required />
                                <div class="sm:col-span-2">
                                    <x-form.textarea name="notes" label="Notes (optional)" rows="2" :value="$booking->screeningOutcome?->notes" hint="General remarks only, e.g. 'Two classes absent'." />
                                </div>
                                <div class="sm:col-span-2">
                                    <x-ui.button icon="chart">Save figures</x-ui.button>
                                </div>
                            </form>
                        </details>
                    @endif
                </x-ui.card>

                <x-ui.card title="Feedback from the requester">
                    @if ($booking->feedback)
                        <p class="text-sm text-ink-950"><strong>{{ $booking->feedback->rating }} / 5</strong> · {{ $booking->feedback->created_at->format('j M Y') }}</p>
                        @if ($booking->feedback->comments)
                            <p class="mt-2 text-sm whitespace-pre-line text-slate-700">“{{ $booking->feedback->comments }}”</p>
                        @endif
                    @else
                        <p class="text-sm text-slate-500">No feedback yet. The requester was invited in the thank-you email.</p>
                    @endif
                </x-ui.card>
            @endif

            @if ($booking->alternatives->isNotEmpty())
                <x-ui.card title="Proposed alternatives">
                    <ul role="list" class="divide-y divide-slate-100 text-sm">
                        @foreach ($booking->alternatives as $alternative)
                            <li class="py-3 first:pt-0 last:pb-0">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="font-medium text-ink-950">{{ $alternative->proposed_date->format('l j F Y').($alternative->timeRange() ? ', '.$alternative->timeRange() : '') }}</p>
                                    <x-ui.badge :tone="match ($alternative->status) { \App\Enums\AlternativeStatus::Accepted => 'success', \App\Enums\AlternativeStatus::Declined => 'danger', \App\Enums\AlternativeStatus::Pending => 'warning', default => 'neutral' }">{{ $alternative->status->label() }}</x-ui.badge>
                                </div>
                                <p class="mt-1 text-slate-600">{{ $alternative->venue ?? $booking->location }} · proposed by {{ $alternative->proposer?->name ?? 'an administrator' }} on {{ $alternative->created_at->format('j M Y') }}</p>
                                @if ($alternative->message)
                                    <p class="mt-1 text-slate-700">“{{ $alternative->message }}”</p>
                                @endif
                                @if ($alternative->response_note)
                                    <p class="mt-1 text-slate-700">Requester's comment: “{{ $alternative->response_note }}”</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endif

            <x-ui.card title="Status history">
                @include('partials.booking-timeline', ['histories' => $booking->statusHistories, 'showActor' => true])
            </x-ui.card>

            @can(\App\Enums\Permission::UpdateBooking->value)
                <x-ui.card title="Administrative notes" description="Internal to the admin team. Never shown to the requester or included in emails or exports.">
                    <form method="POST" action="{{ route('admin.bookings.notes', $booking) }}" class="space-y-4">
                        @csrf
                        <x-form.textarea name="admin_notes" label="Notes" rows="4" :value="$booking->admin_notes" hint="Up to 5,000 characters. Do not record health details." />
                        <x-ui.button size="sm" variant="secondary">Save notes</x-ui.button>
                    </form>
                </x-ui.card>
            @endcan
        </div>

        <div class="space-y-6">
            <x-ui.card title="Contact">
                <dl class="space-y-4 text-sm">
                    <div>
                        <dt class="text-slate-500">Name</dt>
                        <dd class="mt-0.5 font-medium text-ink-950">{{ $booking->contact_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Email</dt>
                        <dd class="mt-0.5 font-medium break-all"><a href="mailto:{{ $booking->contact_email }}" class="text-brand-700 hover:underline">{{ $booking->contact_email }}</a></dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Phone</dt>
                        <dd class="mt-0.5 font-medium"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $booking->contact_phone) }}" class="text-brand-700 hover:underline">{{ $booking->contact_phone }}</a></dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Account</dt>
                        <dd class="mt-0.5 font-medium text-ink-950">
                            @if ($booking->user)
                                @can(\App\Enums\Permission::ManageClients->value)
                                    <a href="{{ route('admin.clients.show', $booking->user) }}" class="text-brand-700 hover:underline">Client account ({{ $booking->user->name }})</a>
                                @else
                                    Client account ({{ $booking->user->name }})
                                @endcan
                            @else
                                Guest request
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Email confirmed</dt>
                        <dd class="mt-0.5 font-medium text-ink-950">{{ $booking->verified_at->format('j M Y, H:i') }}</dd>
                    </div>
                </dl>
            </x-ui.card>

            @if ($organisationOptions !== null)
                <x-ui.card title="Organisation record">
                    @if ($booking->organisation)
                        <p class="text-sm text-slate-600">Linked to <a href="{{ route('admin.organisations.show', $booking->organisation) }}" class="font-medium text-brand-700 hover:underline">{{ $booking->organisation->name }}</a>.</p>
                    @else
                        <p class="text-sm text-slate-600">Not linked. Link it so it appears in the organisation's booking history.</p>
                    @endif
                    <form method="POST" action="{{ route('admin.bookings.organisation', $booking) }}" class="mt-4 space-y-3">
                        @csrf
                        <x-form.select name="organisation_id" id="link_organisation_id" label="Organisation" :options="$organisationOptions" :value="$booking->organisation_id" placeholder="Not linked" />
                        <x-ui.button size="sm" variant="secondary">Save link</x-ui.button>
                    </form>
                    @if ($organisationOptions === [])
                        <p class="mt-3 text-xs text-slate-500">No organisations yet. <a href="{{ route('admin.organisations.create') }}" class="font-medium text-brand-700 hover:underline">Add one</a>.</p>
                    @endif
                </x-ui.card>
            @endif

            <x-ui.card title="Emails sent">
                @if ($booking->notificationLogs->isEmpty())
                    <p class="text-sm text-slate-500">No emails recorded yet.</p>
                @else
                    <ul role="list" class="space-y-3 text-sm">
                        @foreach ($booking->notificationLogs as $log)
                            <li>
                                <div class="flex items-center justify-between gap-2">
                                    <p class="truncate font-medium text-ink-950">{{ $log->subject }}</p>
                                    <x-ui.badge :tone="$log->status === \App\Enums\DeliveryStatus::Failed ? 'danger' : 'success'">{{ $log->status->label() }}</x-ui.badge>
                                </div>
                                <p class="text-xs text-slate-500">To {{ $log->recipient_email }} · {{ $log->created_at->format('j M Y, H:i') }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        </div>
    </div>
</x-layouts.admin>
