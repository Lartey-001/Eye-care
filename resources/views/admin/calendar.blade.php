<x-layouts.admin title="Calendar">
    <x-ui.page-header :title="$month->format('F Y')" eyebrow="Calendar" description="Confirmed and scheduled screening activities.">
        <x-slot:actions>
            <x-ui.button :href="route('admin.calendar', ['month' => $previousMonth])" variant="secondary" size="sm" aria-label="Previous month">
                <x-ui.icon name="chevron-left" class="size-4" />
            </x-ui.button>
            <x-ui.button :href="route('admin.calendar')" variant="secondary" size="sm">Today</x-ui.button>
            <x-ui.button :href="route('admin.calendar', ['month' => $nextMonth])" variant="secondary" size="sm" aria-label="Next month">
                <x-ui.icon name="chevron-right" class="size-4" />
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mt-4 flex flex-wrap gap-3 text-xs text-slate-600">
        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-brand-600"></span> Scheduled</span>
        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-accent-500"></span> Confirmed, time or staff not set</span>
    </div>

    {{-- Month grid (tablet and larger) --}}
    <div class="mt-6 hidden overflow-hidden rounded-2xl bg-white shadow-card ring-1 ring-slate-200/80 md:block">
        <div class="grid grid-cols-7 border-b border-slate-200 bg-slate-50 text-center text-xs font-semibold tracking-wide text-slate-500 uppercase">
            @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $dayName)
                <div class="py-2.5">{{ $dayName }}</div>
            @endforeach
        </div>
        @foreach ($weeks as $week)
            <div class="grid grid-cols-7 divide-x divide-slate-100 border-b border-slate-100 last:border-b-0">
                @foreach ($week as $day)
                    @php($dayBookings = $bookingsByDate->get($day->toDateString(), collect()))
                    <div @class(['min-h-28 p-2', 'bg-slate-50/70' => ! $day->isSameMonth($month)])>
                        <p @class([
                            'flex size-7 items-center justify-center rounded-full text-sm',
                            'bg-brand-700 font-semibold text-white' => $day->isToday(),
                            'text-slate-500' => ! $day->isToday() && ! $day->isSameMonth($month),
                            'text-ink-900' => ! $day->isToday() && $day->isSameMonth($month),
                        ])>
                            <time datetime="{{ $day->toDateString() }}">{{ $day->day }}</time>
                        </p>
                        <ul role="list" class="mt-1 space-y-1">
                            @foreach ($dayBookings as $booking)
                                @php($scheduled = $booking->status === \App\Enums\BookingStatus::Scheduled)
                                <li>
                                    <a href="{{ route('admin.bookings.show', $booking) }}" @class([
                                        'block truncate rounded-md px-1.5 py-1 text-xs font-medium',
                                        'bg-brand-50 text-brand-800 hover:bg-brand-100' => $scheduled,
                                        'bg-accent-50 text-accent-700 hover:bg-accent-100' => ! $scheduled,
                                    ]) title="{{ $booking->reference }} · {{ $booking->displayName() }}">
                                        @if ($booking->starts_at)
                                            <span class="tabular-nums">{{ substr($booking->starts_at, 0, 5) }}</span>
                                        @endif
                                        {{ $booking->displayName() }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>

    {{-- Agenda list (phones) --}}
    <div class="mt-6 md:hidden">
        @if ($monthBookings->isEmpty())
            <x-ui.card>
                <x-ui.empty-state icon="calendar" title="No activities this month" />
            </x-ui.card>
        @else
            <ul role="list" class="space-y-3">
                @foreach ($monthBookings as $booking)
                    <li>
                        <a href="{{ route('admin.bookings.show', $booking) }}" class="flex gap-4 rounded-2xl bg-white p-4 shadow-card ring-1 ring-slate-200/80">
                            <div class="w-12 shrink-0 text-center">
                                <p class="text-xs font-semibold text-brand-700 uppercase">{{ $booking->scheduled_date->format('D') }}</p>
                                <p class="text-2xl font-semibold text-ink-950">{{ $booking->scheduled_date->format('j') }}</p>
                            </div>
                            <div class="min-w-0">
                                <p class="font-medium text-ink-950">{{ $booking->displayName() }}</p>
                                <p class="text-sm text-slate-600">{{ $booking->timeRange() ?? 'Time not set' }} · {{ $booking->venue ?? $booking->location }}</p>
                                <x-ui.status-badge :status="$booking->status" class="mt-2" />
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    @if ($monthBookings->isEmpty())
        <p class="mt-6 hidden text-center text-sm text-slate-500 md:block">No confirmed or scheduled activities in {{ $month->format('F Y') }}.</p>
    @endif
</x-layouts.admin>
