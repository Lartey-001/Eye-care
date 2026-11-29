<x-layouts.client title="Notifications">
    <x-ui.page-header title="Notifications" description="Updates about your screening requests. We also send these to you by email." />

    <x-ui.card class="mt-8" :padding="$notifications->isEmpty()">
        @if ($notifications->isEmpty())
            <x-ui.empty-state icon="inbox" title="No notifications yet" description="Updates about your requests will appear here." />
        @else
            <ul role="list" class="divide-y divide-slate-100">
                @foreach ($notifications as $notification)
                    @php($isNew = in_array($notification->id, $unreadIds, true))
                    <li @class(['px-5 py-4 sm:px-6', 'bg-brand-50/50' => $isNew])>
                        <div class="flex items-start justify-between gap-4">
                            <div class="min-w-0">
                                <p class="flex flex-wrap items-center gap-2 font-medium text-ink-950">
                                    {{ $notification->data['title'] ?? 'Update' }}
                                    @if ($isNew)
                                        <x-ui.badge tone="brand">New</x-ui.badge>
                                    @endif
                                </p>
                                <p class="mt-1 text-sm text-slate-600">{{ $notification->data['message'] ?? '' }}</p>
                                @if (! empty($notification->data['booking_id']))
                                    <a href="{{ route('client.bookings.show', $notification->data['booking_id']) }}" class="mt-1 inline-block text-sm font-medium text-brand-700 hover:underline">View request {{ $notification->data['reference'] ?? '' }}</a>
                                @endif
                            </div>
                            <time datetime="{{ $notification->created_at->toIso8601String() }}" class="shrink-0 text-xs text-slate-500">{{ $notification->created_at->diffForHumans() }}</time>
                        </div>
                    </li>
                @endforeach
            </ul>
            @if ($notifications->hasPages())
                <div class="border-t border-slate-100 px-5 py-4">{{ $notifications->links() }}</div>
            @endif
        @endif
    </x-ui.card>
</x-layouts.client>
