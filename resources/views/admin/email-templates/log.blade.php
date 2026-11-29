<x-layouts.admin title="Emails sent">
    <a href="{{ route('admin.email-templates.index') }}" class="inline-flex min-h-9 items-center gap-1 text-sm font-medium text-slate-600 hover:text-ink-950">
        <x-ui.icon name="chevron-left" class="size-4" /> Emails
    </a>

    <x-ui.page-header class="mt-4" title="Emails sent" description="Every booking email the system sent or tried to send, newest first." />

    @if ($failedCount > 0 && $activeStatus !== 'failed')
        <x-ui.alert type="warning" class="mt-6">
            {{ $failedCount }} {{ \Illuminate\Support\Str::plural('email', $failedCount) }} could not be sent.
            <a href="{{ route('admin.email-log.index', ['status' => 'failed']) }}" class="font-medium underline">Show failed emails</a>
        </x-ui.alert>
    @endif

    <form method="GET" action="{{ route('admin.email-log.index') }}" class="mt-6 flex flex-wrap items-end gap-3">
        <div class="w-full sm:w-72">
            <label for="q" class="block text-sm font-medium text-ink-900">Search</label>
            <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Recipient, subject or reference" class="form-control mt-2 w-full">
        </div>
        <div>
            <label for="status" class="block text-sm font-medium text-ink-900">Result</label>
            <select id="status" name="status" class="form-control mt-2 w-40">
                <option value="">All</option>
                @foreach (\App\Enums\DeliveryStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected($activeStatus === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <x-ui.button size="sm" variant="secondary">Search</x-ui.button>
    </form>

    <x-ui.card class="mt-6" :padding="$logs->isEmpty()">
        @if ($logs->isEmpty())
            <x-ui.empty-state icon="envelope" title="No emails found" description="Booking emails are listed here once they are sent." />
        @else
            <ul role="list" class="divide-y divide-slate-100">
                @foreach ($logs as $log)
                    <li class="flex flex-col gap-1.5 px-5 py-3.5 sm:flex-row sm:items-start sm:justify-between sm:px-6">
                        <div class="min-w-0">
                            <p class="truncate font-medium text-ink-950">{{ $log->subject ?? $log->template_key }}</p>
                            <p class="truncate text-sm text-slate-600">
                                To {{ $log->recipient_email }}
                                @if ($log->booking)
                                    · <a href="{{ route('admin.bookings.show', $log->booking) }}" class="font-medium text-brand-700 hover:underline">{{ $log->booking->reference }}</a>
                                @endif
                            </p>
                            @if ($log->error)
                                <p class="mt-1 text-xs break-words text-red-700">{{ $log->error }}</p>
                            @endif
                        </div>
                        <div class="flex shrink-0 items-center gap-3 sm:flex-col sm:items-end sm:gap-1">
                            <x-ui.badge :tone="$log->status === \App\Enums\DeliveryStatus::Failed ? 'danger' : 'success'">{{ $log->status->label() }}</x-ui.badge>
                            <span class="text-xs text-slate-500">{{ $log->created_at->format('j M Y, H:i') }}</span>
                        </div>
                    </li>
                @endforeach
            </ul>
            @if ($logs->hasPages())
                <div class="border-t border-slate-100 px-5 py-4">{{ $logs->links() }}</div>
            @endif
        @endif
    </x-ui.card>
</x-layouts.admin>
