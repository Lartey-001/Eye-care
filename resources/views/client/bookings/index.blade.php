<x-layouts.client title="My bookings">
    <x-ui.page-header title="My bookings" description="All your screening requests and their current status.">
        <x-slot:actions>
            <x-ui.button :href="route('booking.create')" icon="plus">New request</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card class="mt-8" :padding="$bookings->isEmpty()">
        @if ($bookings->isEmpty())
            <x-ui.empty-state icon="calendar" title="You have no screening requests yet" description="When you request a screening, you can follow its progress here.">
                <x-ui.button :href="route('booking.create')">Request a screening</x-ui.button>
            </x-ui.empty-state>
        @else
            <ul role="list" class="divide-y divide-slate-100">
                @foreach ($bookings as $booking)
                    <li>
                        <a href="{{ route('client.bookings.show', $booking) }}" class="flex flex-col gap-2 px-5 py-4 hover:bg-slate-50 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                            <div class="min-w-0">
                                <p class="font-medium text-ink-950">{{ $booking->service->name }}</p>
                                <p class="text-sm text-slate-600">
                                    <span class="font-mono">{{ $booking->reference }}</span> ·
                                    {{ ($booking->scheduled_date ?? $booking->preferred_date)->format('j M Y') }} · {{ $booking->venue ?? $booking->location }}
                                </p>
                            </div>
                            <div class="flex items-center gap-3 self-start sm:self-auto">
                                @if ($booking->status === \App\Enums\BookingStatus::AwaitingClientResponse)
                                    <span class="text-xs font-semibold text-accent-700">Your answer is needed</span>
                                @endif
                                @if ($booking->isVerified())
                                    <x-ui.status-badge :status="$booking->status" />
                                @else
                                    <x-ui.badge tone="warning">Awaiting email confirmation</x-ui.badge>
                                @endif
                                <x-ui.icon name="chevron-right" class="hidden size-4 text-slate-400 sm:block" />
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
            @if ($bookings->hasPages())
                <div class="border-t border-slate-100 px-5 py-4">{{ $bookings->links() }}</div>
            @endif
        @endif
    </x-ui.card>
</x-layouts.client>
