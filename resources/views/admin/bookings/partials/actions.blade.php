{{--
    Workflow actions for one booking. Each action is a <details> panel (works without JavaScript);
    the panel that was submitted re-opens after a validation error (hidden _action field).
    Only actions allowed from the current status and permitted for this administrator are shown.
--}}
@php
    $openAction = old('_action');
    $available = collect($actions)->filter()->keys();
    $panel = 'group rounded-xl ring-1 ring-slate-200 open:ring-brand-300 [&_summary::-webkit-details-marker]:hidden';
    $summary = 'flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-sm font-semibold text-ink-950';
@endphp

<x-ui.card id="actions" title="Actions" :description="$available->isEmpty() ? null : 'Each change is recorded in the history and the requester is emailed.'">
    @if (session('staff_conflicts'))
        <x-ui.alert type="warning" title="Staff already assigned at that time" class="mb-5">
            <ul role="list" class="space-y-1">
                @foreach (session('staff_conflicts') as $conflict)
                    <li>{{ $conflict['staff'] }} is assigned to <a href="{{ $conflict['url'] }}" class="font-medium underline">{{ $conflict['reference'] }}</a> ({{ $conflict['time'] }}).</li>
                @endforeach
            </ul>
            <p class="mt-2">Change the staff or times, or tick “Assign anyway” in the schedule form below.</p>
        </x-ui.alert>
    @endif

    @if ($available->isEmpty())
        <p class="text-sm text-slate-600">
            @if ($booking->status->isFinal())
                This booking is {{ $booking->status->label() }}, which is final. If the activity is to be repeated, a new request is needed.
            @elseif ($booking->status === \App\Enums\BookingStatus::AwaitingClientResponse)
                Waiting for the requester to accept or decline the proposed alternative.
            @else
                No actions are available to you for this booking.
            @endif
        </p>
    @else
        <div class="space-y-3">
            @if ($actions['confirm'])
                <details id="action-confirm" class="{{ $panel }}" @if ($openAction === 'confirm') open @endif>
                    <summary class="{{ $summary }}">Confirm the request <x-ui.icon name="chevron-down" class="size-4 text-slate-400 transition group-open:rotate-180" /></summary>
                    <form method="POST" action="{{ route('admin.bookings.confirm', $booking) }}" class="space-y-4 border-t border-slate-100 px-4 py-4">
                        @csrf
                        <input type="hidden" name="_action" value="confirm">
                        <x-form.input name="agreed_date" type="date" label="Agreed date" :value="$booking->preferred_date->isPast() ? null : $booking->preferred_date->toDateString()" :min="today()->toDateString()" hint="Defaults to the requester's preferred date." required />
                        <x-form.textarea name="note" label="Note for the history (optional)" rows="2" />
                        <x-ui.button icon="check-circle">Confirm request</x-ui.button>
                    </form>
                </details>
            @endif

            @if ($actions['propose'])
                <details id="action-propose" class="{{ $panel }}" @if ($openAction === 'propose') open @endif>
                    <summary class="{{ $summary }}">
                        {{ $booking->status === \App\Enums\BookingStatus::AwaitingClientResponse ? 'Replace the proposed alternative' : 'Propose an alternative' }}
                        <x-ui.icon name="chevron-down" class="size-4 text-slate-400 transition group-open:rotate-180" />
                    </summary>
                    <form method="POST" action="{{ route('admin.bookings.propose', $booking) }}" class="grid gap-4 border-t border-slate-100 px-4 py-4 sm:grid-cols-2">
                        @csrf
                        <input type="hidden" name="_action" value="propose">
                        <x-form.input name="proposed_date" type="date" label="Proposed date" :min="today()->toDateString()" required />
                        <x-form.input name="venue" id="propose-venue" label="Venue" :value="$booking->venue ?? $booking->location" :use-old="$openAction === 'propose'" />
                        <x-form.input name="starts_at" id="propose-starts_at" type="time" label="Start time" hint="Optional" :use-old="$openAction === 'propose'" />
                        <x-form.input name="ends_at" id="propose-ends_at" type="time" label="End time" hint="Optional" :use-old="$openAction === 'propose'" />
                        <div class="sm:col-span-2">
                            <x-form.textarea name="message" label="Message to the requester" rows="3" hint="Explain why, e.g. our team is already booked that day." required />
                        </div>
                        <div class="sm:col-span-2">
                            <x-ui.button icon="envelope">Send proposal</x-ui.button>
                        </div>
                    </form>
                </details>
            @endif

            @if ($actions['schedule'])
                @php($selectedStaff = collect(old('staff_ids', $booking->staff->pluck('id')->all()))->map(fn ($id) => (int) $id)->all())
                <details id="action-schedule" class="{{ $panel }}" @if ($openAction === 'schedule' || session('staff_conflicts')) open @endif>
                    <summary class="{{ $summary }}">
                        {{ $booking->status === \App\Enums\BookingStatus::Scheduled ? 'Update time, venue or staff' : 'Schedule: set time, venue and staff' }}
                        <x-ui.icon name="chevron-down" class="size-4 text-slate-400 transition group-open:rotate-180" />
                    </summary>
                    <form method="POST" action="{{ route('admin.bookings.schedule', $booking) }}" class="grid gap-4 border-t border-slate-100 px-4 py-4 sm:grid-cols-2">
                        @csrf
                        <input type="hidden" name="_action" value="schedule">
                        <p class="text-sm text-slate-600 sm:col-span-2">Date: <strong class="text-ink-950">{{ $booking->scheduled_date?->format('l j F Y') }}</strong>. To change the date, propose an alternative.</p>
                        {{-- The propose form above uses the same field names; ids and old input are kept per form. --}}
                        <x-form.input name="starts_at" id="schedule-starts_at" type="time" label="Start time" :value="$booking->starts_at ? substr($booking->starts_at, 0, 5) : null" :use-old="$openAction !== 'propose'" required />
                        <x-form.input name="ends_at" id="schedule-ends_at" type="time" label="End time" :value="$booking->ends_at ? substr($booking->ends_at, 0, 5) : null" :use-old="$openAction !== 'propose'" required />
                        <div class="sm:col-span-2">
                            <x-form.input name="venue" id="schedule-venue" label="Venue" :value="$booking->venue ?? $booking->location" :use-old="$openAction !== 'propose'" required />
                        </div>
                        <fieldset class="sm:col-span-2">
                            <legend class="text-sm font-medium text-ink-900">Staff <span class="text-red-700" aria-hidden="true">*</span></legend>
                            @if ($activeStaff->isEmpty())
                                <p class="mt-2 text-sm text-slate-600">No active staff yet. <a href="{{ route('admin.staff.create') }}" class="font-medium text-brand-700 underline">Add a staff member</a> first.</p>
                            @else
                                <div class="mt-2 grid gap-2 sm:grid-cols-2">
                                    @foreach ($activeStaff as $member)
                                        <label class="flex items-start gap-3 rounded-lg px-3 py-2 ring-1 ring-slate-200 has-[:checked]:bg-brand-50 has-[:checked]:ring-brand-300">
                                            <input type="checkbox" name="staff_ids[]" value="{{ $member->id }}" @checked(in_array($member->id, $selectedStaff, true)) class="mt-0.5 size-4 rounded border-slate-300 accent-brand-700">
                                            <span class="text-sm">
                                                <span class="font-medium text-ink-950">{{ $member->name }}</span>
                                                @if ($member->job_title)
                                                    <span class="block text-slate-500">{{ $member->job_title }}</span>
                                                @endif
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            @endif
                            @error('staff_ids')<p class="mt-1.5 text-sm font-medium text-red-700">{{ $message }}</p>@enderror
                            @error('staff_ids.*')<p class="mt-1.5 text-sm font-medium text-red-700">{{ $message }}</p>@enderror
                        </fieldset>
                        @if (session('staff_conflicts'))
                            <div class="sm:col-span-2">
                                <x-form.checkbox name="allow_conflicts" label="Assign anyway" description="I understand the selected staff have another activity at an overlapping time." />
                            </div>
                        @endif
                        <div class="sm:col-span-2">
                            <x-ui.button icon="calendar">{{ $booking->status === \App\Enums\BookingStatus::Scheduled ? 'Save changes' : 'Schedule activity' }}</x-ui.button>
                        </div>
                    </form>
                </details>
            @endif

            @if ($actions['complete'])
                <details id="action-complete" class="{{ $panel }}">
                    <summary class="{{ $summary }}">Mark as completed <x-ui.icon name="chevron-down" class="size-4 text-slate-400 transition group-open:rotate-180" /></summary>
                    <div class="border-t border-slate-100 px-4 py-4">
                        @if ($activityDateReached)
                            <form method="POST" action="{{ route('admin.bookings.complete', $booking) }}">
                                @csrf
                                <p class="text-sm text-slate-600">Confirms that the activity took place. The requester receives a thank-you email.</p>
                                <x-ui.button class="mt-3" icon="check-circle">Mark as completed</x-ui.button>
                            </form>
                        @else
                            <p class="text-sm text-slate-600">Available from {{ $booking->scheduled_date->format('l j F Y') }}, the day of the activity.</p>
                        @endif
                    </div>
                </details>
            @endif

            @foreach ([
                'did-not-proceed' => ['Mark as Did Not Proceed', 'Why did the activity not take place?', 'Record outcome', 'danger'],
                'postpone' => ['Postpone', 'Reason for postponing (sent to the requester)', 'Postpone activity', 'secondary'],
                'decline' => ['Decline the request', 'Reason for declining (sent to the requester)', 'Decline request', 'danger'],
                'cancel' => ['Cancel the booking', 'Reason for cancelling (sent to the requester)', 'Cancel booking', 'danger'],
            ] as $action => [$title, $label, $button, $variant])
                @if ($actions[$action])
                    <details id="action-{{ $action }}" class="{{ $panel }}" @if ($openAction === $action) open @endif>
                        <summary class="{{ $summary }}">{{ $title }} <x-ui.icon name="chevron-down" class="size-4 text-slate-400 transition group-open:rotate-180" /></summary>
                        <div class="border-t border-slate-100 px-4 py-4">
                            @if ($action === 'did-not-proceed' && ! $activityDateReached)
                                <p class="text-sm text-slate-600">Available from {{ $booking->scheduled_date->format('l j F Y') }}, the day of the activity.</p>
                            @else
                                <form method="POST" action="{{ route('admin.bookings.change', [$booking, $action]) }}" class="space-y-4">
                                    @csrf
                                    <input type="hidden" name="_action" value="{{ $action }}">
                                    <x-form.textarea name="reason" :id="'reason-'.$action" :label="$label" rows="3" required />
                                    <x-ui.button :variant="$variant">{{ $button }}</x-ui.button>
                                </form>
                            @endif
                        </div>
                    </details>
                @endif
            @endforeach
        </div>
    @endif
</x-ui.card>
