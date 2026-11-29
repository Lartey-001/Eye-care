{{-- Compact booking list for client and organisation pages. $bookings: collection of verified bookings with service loaded. --}}
@if ($bookings->isEmpty())
    <x-ui.empty-state icon="inbox" title="No bookings yet" :description="$emptyText ?? 'Bookings will appear here.'" />
@else
    <ul role="list" class="divide-y divide-slate-100">
        @foreach ($bookings as $booking)
            <li class="flex flex-col gap-1 px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div class="min-w-0">
                    <a href="{{ route('admin.bookings.show', $booking) }}" class="font-medium text-brand-700 hover:underline">{{ $booking->reference }}</a>
                    <p class="truncate text-sm text-slate-600">{{ $booking->service->name }} · {{ ($booking->scheduled_date ?? $booking->preferred_date)->format('j M Y') }} · {{ $booking->location }}</p>
                </div>
                <x-ui.status-badge :status="$booking->status" />
            </li>
        @endforeach
    </ul>
@endif
