<x-layouts.admin title="Dashboard">
    <x-ui.page-header
        :eyebrow="now()->format('l j F Y')"
        title="Dashboard"
        description="Overview of screening requests, scheduled activities and clients."
    />

    <div class="mt-8 grid gap-3 min-[360px]:grid-cols-2 sm:gap-4 xl:grid-cols-4">
        <x-ui.stat label="Pending review" :value="number_format($pendingReview)" icon="inbox" :href="route('admin.bookings.index', ['status' => 'pending_review'])" />
        <x-ui.stat label="Awaiting client response" :value="number_format($awaitingClient)" icon="clock" :href="route('admin.bookings.index', ['status' => 'awaiting_client_response'])" />
        <x-ui.stat label="Confirmed" :value="number_format($confirmed)" icon="check-circle" hint="Date agreed; time or staff to set" :href="route('admin.bookings.index', ['status' => 'confirmed'])" />
        <x-ui.stat label="Scheduled" :value="number_format($scheduled)" icon="calendar" :href="route('admin.bookings.index', ['status' => 'scheduled'])" />
        <x-ui.stat label="Completed screenings" :value="number_format($completed)" icon="sparkles" :href="route('admin.bookings.index', ['status' => 'completed'])" />
        <x-ui.stat label="All booking requests" :value="number_format($totalBookings)" icon="clipboard-check" :href="route('admin.bookings.index')" />
        <x-ui.stat label="Registered clients" :value="number_format($clientCount)" icon="users" />
    </div>

    <div class="mt-8 grid gap-6 xl:grid-cols-2">
        <x-ui.card title="Waiting for review" description="Oldest requests first." :padding="$latestPending->isEmpty()">
            <x-slot:actions>
                <x-ui.button :href="route('admin.bookings.index', ['status' => 'pending_review'])" variant="secondary" size="sm">View all</x-ui.button>
            </x-slot:actions>

            @if ($latestPending->isEmpty())
                <x-ui.empty-state icon="check-circle" title="No requests waiting for review" description="New screening requests will appear here for review once they are submitted." />
            @else
                <ul role="list" class="divide-y divide-slate-100">
                    @foreach ($latestPending as $booking)
                        <li>
                            <a href="{{ route('admin.bookings.show', $booking) }}" class="flex flex-col gap-1 px-5 py-4 hover:bg-slate-50 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                                <div class="min-w-0">
                                    <p class="font-medium text-ink-950">{{ $booking->displayName() }}</p>
                                    <p class="text-sm text-slate-600"><span class="font-mono">{{ $booking->reference }}</span> · {{ $booking->service->name }} · {{ $booking->preferred_date->format('j M Y') }}</p>
                                </div>
                                <span class="text-xs text-slate-500">Received {{ $booking->created_at->diffForHumans() }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>

        <x-ui.card title="Next two weeks" description="Confirmed and scheduled activities." :padding="$upcoming->isEmpty()">
            <x-slot:actions>
                <x-ui.button :href="route('admin.calendar')" variant="secondary" size="sm">Calendar</x-ui.button>
            </x-slot:actions>

            @if ($upcoming->isEmpty())
                <x-ui.empty-state icon="calendar" title="Nothing scheduled in the next two weeks" />
            @else
                <ul role="list" class="divide-y divide-slate-100">
                    @foreach ($upcoming as $booking)
                        <li>
                            <a href="{{ route('admin.bookings.show', $booking) }}" class="flex items-center gap-4 px-5 py-3.5 hover:bg-slate-50 sm:px-6">
                                <div class="w-12 shrink-0 text-center">
                                    <p class="text-xs font-semibold text-brand-700 uppercase">{{ $booking->scheduled_date->format('D') }}</p>
                                    <p class="text-lg font-semibold text-ink-950">{{ $booking->scheduled_date->format('j M') }}</p>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-medium text-ink-950">{{ $booking->displayName() }}</p>
                                    <p class="truncate text-sm text-slate-600">{{ $booking->timeRange() ?? 'Time not set' }} · {{ $booking->staff->isEmpty() ? 'No staff assigned' : $booking->staff->pluck('name')->join(', ') }}</p>
                                </div>
                                <x-ui.status-badge :status="$booking->status" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>
    </div>
</x-layouts.admin>
