<x-layouts.admin title="Bookings">
    <x-ui.page-header
        title="Booking requests"
        description="Screening requests whose email address has been confirmed, from guests and client accounts. Open a request to review it and change its status."
    />

    <form method="GET" action="{{ route('admin.bookings.index') }}" class="mt-8 flex flex-col gap-3 rounded-2xl bg-white p-4 shadow-card ring-1 ring-slate-200/80 sm:flex-row sm:items-end">
        <div class="flex-1">
            <label for="q" class="block text-sm font-medium text-ink-900">Search</label>
            <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Reference, name, email, organisation or location" class="form-control mt-2">
        </div>
        <div class="sm:w-56">
            <label for="status" class="block text-sm font-medium text-ink-900">Status</label>
            <select id="status" name="status" class="form-control mt-2">
                <option value="">All statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected($activeStatus === $status)>{{ $status->label() }} ({{ $statusCounts[$status->value] ?? 0 }})</option>
                @endforeach
            </select>
        </div>
        <div class="sm:w-48">
            <label for="source" class="block text-sm font-medium text-ink-900">Submitted by</label>
            <select id="source" name="source" class="form-control mt-2">
                <option value="">Anyone</option>
                <option value="guest" @selected($source === 'guest')>Guests</option>
                <option value="account" @selected($source === 'account')>Client accounts</option>
            </select>
        </div>
        <div class="flex gap-2">
            <x-ui.button icon="clipboard-check">Filter</x-ui.button>
            @if ($search !== '' || $activeStatus || $source)
                <x-ui.button :href="route('admin.bookings.index')" variant="secondary">Clear</x-ui.button>
            @endif
        </div>
    </form>

    <x-ui.card class="mt-6" :padding="false">
        @if ($bookings->isEmpty())
            <x-ui.empty-state
                icon="calendar"
                :title="$search !== '' || $activeStatus || $source ? 'No requests match these filters' : 'No booking requests yet'"
                description="New screening requests appear here once the requester's email address is confirmed."
            />
        @else
            {{-- Table on larger screens --}}
            <div class="hidden overflow-x-auto xl:block">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                        <tr>
                            <th scope="col" class="px-5 py-3">Reference</th>
                            <th scope="col" class="px-5 py-3">Requester</th>
                            <th scope="col" class="px-5 py-3">Service</th>
                            <th scope="col" class="px-5 py-3">Preferred date</th>
                            <th scope="col" class="px-5 py-3">Status</th>
                            <th scope="col" class="px-5 py-3">Received</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($bookings as $booking)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <a href="{{ route('admin.bookings.show', $booking) }}" class="font-mono font-semibold text-brand-700 hover:underline">{{ $booking->reference }}</a>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-medium text-ink-950">{{ $booking->displayName() }}</p>
                                    <p class="text-xs text-slate-500">{{ $booking->user_id ? 'Client account' : 'Guest' }} · {{ $booking->request_type->label() }} · {{ $booking->location }}</p>
                                </td>
                                <td class="px-5 py-4 text-slate-700">{{ $booking->service->name }}</td>
                                <td class="px-5 py-4 whitespace-nowrap text-slate-700">{{ $booking->preferred_date->format('j M Y') }}</td>
                                <td class="px-5 py-4"><x-ui.status-badge :status="$booking->status" /></td>
                                <td class="px-5 py-4 whitespace-nowrap text-slate-500">{{ $booking->created_at->format('j M Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Cards on small screens --}}
            <ul role="list" class="divide-y divide-slate-100 xl:hidden">
                @foreach ($bookings as $booking)
                    <li>
                        <a href="{{ route('admin.bookings.show', $booking) }}" class="block px-5 py-4 hover:bg-slate-50">
                            <div class="flex items-center justify-between gap-3">
                                <span class="font-mono text-sm font-semibold text-brand-700">{{ $booking->reference }}</span>
                                <x-ui.status-badge :status="$booking->status" />
                            </div>
                            <p class="mt-2 font-medium text-ink-950">{{ $booking->displayName() }}</p>
                            <p class="mt-0.5 text-sm text-slate-600">{{ $booking->user_id ? 'Client account' : 'Guest' }} · {{ $booking->service->name }} · {{ $booking->preferred_date->format('j M Y') }}</p>
                        </a>
                    </li>
                @endforeach
            </ul>

            @if ($bookings->hasPages())
                <div class="border-t border-slate-100 px-5 py-4">{{ $bookings->links() }}</div>
            @endif
        @endif
    </x-ui.card>
</x-layouts.admin>
