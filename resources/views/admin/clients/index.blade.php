<x-layouts.admin title="Clients">
    <x-ui.page-header title="Clients" description="People with a client account. Guests who booked without an account appear on the bookings page." />

    <form method="GET" action="{{ route('admin.clients.index') }}" class="mt-6 flex flex-wrap items-end gap-3">
        <div class="w-full sm:w-72">
            <label for="q" class="block text-sm font-medium text-ink-900">Search</label>
            <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Name or email" class="form-control mt-2 w-full">
        </div>
        <div>
            <label for="status" class="block text-sm font-medium text-ink-900">Account</label>
            <select id="status" name="status" class="form-control mt-2 w-40">
                <option value="">All</option>
                <option value="active" @selected($status === 'active')>Active</option>
                <option value="inactive" @selected($status === 'inactive')>Deactivated</option>
            </select>
        </div>
        <x-ui.button size="sm" variant="secondary">Search</x-ui.button>
    </form>

    <x-ui.card class="mt-6" :padding="$clients->isEmpty()">
        @if ($clients->isEmpty())
            <x-ui.empty-state icon="user-group" title="No clients found" :description="$search !== '' ? 'Try a different search.' : 'Client accounts appear here once people register.'" />
        @else
            <ul role="list" class="divide-y divide-slate-100">
                @foreach ($clients as $client)
                    <li class="flex flex-col gap-2 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('admin.clients.show', $client) }}" class="font-medium text-ink-950 hover:text-brand-700">{{ $client->name }}</a>
                                @unless ($client->is_active)
                                    <x-ui.badge tone="danger">Deactivated</x-ui.badge>
                                @endunless
                            </div>
                            <p class="truncate text-sm text-slate-600">{{ collect([$client->email, $client->clientProfile?->phone, $client->clientProfile?->town_city])->filter()->join(' · ') }}</p>
                        </div>
                        <p class="shrink-0 text-sm text-slate-500">{{ $client->bookings_count }} {{ \Illuminate\Support\Str::plural('booking', $client->bookings_count) }} · joined {{ $client->created_at->format('M Y') }}</p>
                    </li>
                @endforeach
            </ul>
            @if ($clients->hasPages())
                <div class="border-t border-slate-100 px-5 py-4">{{ $clients->links() }}</div>
            @endif
        @endif
    </x-ui.card>
</x-layouts.admin>
