<x-layouts.client title="Overview">
    <x-ui.page-header
        :title="'Welcome, '.\Illuminate\Support\Str::of($user->name)->before(' ')"
        description="Follow your eye-screening requests and respond to updates from our team."
    >
        <x-slot:actions>
            <x-ui.button :href="route('booking.create')" icon="plus">New request</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mt-8 grid gap-6 lg:grid-cols-3">
        <x-ui.card class="lg:col-span-2" title="Your screening requests" :padding="$bookings->isEmpty()">
            @if ($bookings->isNotEmpty())
                <x-slot:actions>
                    <x-ui.button :href="route('client.bookings.index')" variant="secondary" size="sm">View all</x-ui.button>
                </x-slot:actions>
            @endif
            @if ($bookings->isEmpty())
                <x-ui.empty-state
                    icon="calendar"
                    title="You have no screening requests yet"
                    description="When you request a screening, you can follow its progress here."
                >
                    <x-ui.button :href="route('booking.create')">Request a screening</x-ui.button>
                </x-ui.empty-state>
            @else
                <ul role="list" class="divide-y divide-slate-100">
                    @foreach ($bookings as $booking)
                        <li class="relative flex flex-col gap-2 px-5 py-4 hover:bg-slate-50 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                            <div class="min-w-0">
                                <p class="font-medium text-ink-950"><a href="{{ route('client.bookings.show', $booking) }}" class="after:absolute after:inset-0">{{ $booking->service->name }}</a></p>
                                <p class="text-sm text-slate-600">
                                    <span class="font-mono">{{ $booking->reference }}</span> ·
                                    {{ ($booking->scheduled_date ?? $booking->preferred_date)->format('j M Y') }} · {{ $booking->location }}
                                </p>
                            </div>
                            @if ($booking->isVerified())
                                <x-ui.status-badge :status="$booking->status" class="self-start sm:self-auto" />
                            @else
                                <x-ui.badge tone="warning" class="self-start sm:self-auto">Awaiting email confirmation</x-ui.badge>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>

        <x-ui.card title="Your account">
            <dl class="space-y-4 text-sm">
                <div>
                    <dt class="text-slate-500">Name</dt>
                    <dd class="mt-0.5 font-medium text-ink-950">{{ $user->name }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Email</dt>
                    <dd class="mt-0.5 flex flex-wrap items-center gap-2 font-medium break-all text-ink-950">
                        {{ $user->email }}
                        @if ($user->hasConfirmedEmail())
                            <x-ui.badge tone="success">Verified</x-ui.badge>
                        @endif
                    </dd>
                </div>
            </dl>
        </x-ui.card>
    </div>
</x-layouts.client>
