<x-layouts.admin title="Audit log">
    <x-ui.page-header title="Audit log" description="A permanent record of significant administrative actions: status changes, scheduling, screening figures and staff changes." />

    <form method="GET" action="{{ route('admin.audit.index') }}" class="mt-8 grid gap-3 rounded-2xl bg-white p-4 shadow-card ring-1 ring-slate-200/80 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
        <div class="lg:col-span-2">
            <label for="q" class="block text-sm font-medium text-ink-900">Search description</label>
            <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="e.g. EC-2026-0012" class="form-control mt-2">
        </div>
        <div>
            <label for="action" class="block text-sm font-medium text-ink-900">Action</label>
            <select id="action" name="action" class="form-control mt-2">
                <option value="">All actions</option>
                @foreach ($actions as $action)
                    <option value="{{ $action }}" @selected(($filters['action'] ?? null) === $action)>{{ $action }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="user" class="block text-sm font-medium text-ink-900">Person</label>
            <select id="user" name="user" class="form-control mt-2">
                <option value="">Everyone</option>
                @foreach ($users as $person)
                    <option value="{{ $person->id }}" @selected((string) ($filters['user'] ?? '') === (string) $person->id)>{{ $person->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="from" class="block text-sm font-medium text-ink-900">From</label>
            <input id="from" name="from" type="date" value="{{ $filters['from'] ?? '' }}" class="form-control mt-2">
        </div>
        <div>
            <label for="to" class="block text-sm font-medium text-ink-900">To</label>
            <input id="to" name="to" type="date" value="{{ $filters['to'] ?? '' }}" class="form-control mt-2">
        </div>
        <div class="flex gap-2 sm:col-span-2 lg:col-span-6">
            <x-ui.button size="sm">Filter</x-ui.button>
            @if (array_filter($filters))
                <x-ui.button :href="route('admin.audit.index')" variant="secondary" size="sm">Clear</x-ui.button>
            @endif
        </div>
    </form>

    <x-ui.card class="mt-6" :padding="$logs->isEmpty()">
        @if ($logs->isEmpty())
            <x-ui.empty-state icon="document-text" title="No entries" description="Administrative actions will be recorded here." />
        @else
            <ul role="list" class="divide-y divide-slate-100">
                @foreach ($logs as $log)
                    <li class="px-5 py-4 sm:px-6">
                        <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-ink-950">{{ $log->description ?? $log->action }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    <code class="rounded bg-slate-100 px-1.5 py-0.5">{{ $log->action }}</code>
                                    · {{ $log->user?->name ?? 'System' }}
                                    @if ($log->ip_address) · {{ $log->ip_address }} @endif
                                </p>
                            </div>
                            <time datetime="{{ $log->created_at->toIso8601String() }}" class="shrink-0 text-xs text-slate-500">{{ $log->created_at->format('j M Y, H:i') }}</time>
                        </div>
                        @if ($log->old_values || $log->new_values)
                            <details class="mt-2 text-xs [&_summary::-webkit-details-marker]:hidden">
                                <summary class="cursor-pointer list-none font-medium text-brand-700">Details</summary>
                                <div class="mt-2 grid gap-3 sm:grid-cols-2">
                                    @foreach (['Before' => $log->old_values, 'After' => $log->new_values] as $heading => $values)
                                        <div class="rounded-lg bg-slate-50 p-3 ring-1 ring-slate-200">
                                            <p class="font-semibold text-slate-600">{{ $heading }}</p>
                                            <dl class="mt-1 space-y-0.5">
                                                @forelse ($values ?? [] as $key => $value)
                                                    <div class="flex gap-2"><dt class="text-slate-500">{{ $key }}:</dt><dd class="break-all text-ink-950">{{ is_array($value) ? implode(', ', $value) : (is_bool($value) ? ($value ? 'yes' : 'no') : ($value ?? '—')) }}</dd></div>
                                                @empty
                                                    <p class="text-slate-500">—</p>
                                                @endforelse
                                            </dl>
                                        </div>
                                    @endforeach
                                </div>
                            </details>
                        @endif
                    </li>
                @endforeach
            </ul>
            @if ($logs->hasPages())
                <div class="border-t border-slate-100 px-5 py-4">{{ $logs->links() }}</div>
            @endif
        @endif
    </x-ui.card>
</x-layouts.admin>
