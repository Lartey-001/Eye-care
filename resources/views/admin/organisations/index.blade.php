<x-layouts.admin title="Organisations">
    <x-ui.page-header title="Organisations" description="Schools, companies, churches and other groups, with their contacts and booking history.">
        <x-slot:actions>
            <x-ui.button :href="route('admin.organisations.create')" icon="plus">Add organisation</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <form method="GET" action="{{ route('admin.organisations.index') }}" class="mt-6 flex flex-wrap items-end gap-3">
        <div class="w-full sm:w-72">
            <label for="q" class="block text-sm font-medium text-ink-900">Search</label>
            <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Name, town or email" class="form-control mt-2 w-full">
        </div>
        <div>
            <label for="type" class="block text-sm font-medium text-ink-900">Type</label>
            <select id="type" name="type" class="form-control mt-2 w-44">
                <option value="">All types</option>
                @foreach ($types as $value => $label)
                    <option value="{{ $value }}" @selected($activeType === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <x-ui.button size="sm" variant="secondary">Search</x-ui.button>
    </form>

    <x-ui.card class="mt-6" :padding="$organisations->isEmpty()">
        @if ($organisations->isEmpty())
            <x-ui.empty-state icon="building-office" title="No organisations found" :description="$search !== '' ? 'Try a different search.' : 'Organisations appear here when clients add them or you add one.'" />
        @else
            <ul role="list" class="divide-y divide-slate-100">
                @foreach ($organisations as $organisation)
                    <li class="flex flex-col gap-2 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <div class="min-w-0">
                            <a href="{{ route('admin.organisations.show', $organisation) }}" class="font-medium text-ink-950 hover:text-brand-700">{{ $organisation->name }}</a>
                            <p class="truncate text-sm text-slate-600">{{ collect([$organisation->type->label(), $organisation->town_city, $organisation->primaryContact?->name])->filter()->join(' · ') }}</p>
                        </div>
                        <p class="shrink-0 text-sm text-slate-500">{{ $organisation->bookings_count }} {{ \Illuminate\Support\Str::plural('booking', $organisation->bookings_count) }} · {{ $organisation->contacts_count }} {{ \Illuminate\Support\Str::plural('contact', $organisation->contacts_count) }}</p>
                    </li>
                @endforeach
            </ul>
            @if ($organisations->hasPages())
                <div class="border-t border-slate-100 px-5 py-4">{{ $organisations->links() }}</div>
            @endif
        @endif
    </x-ui.card>
</x-layouts.admin>
