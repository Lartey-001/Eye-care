<x-layouts.admin title="Services">
    <x-ui.page-header title="Services" description="The services shown on the website and offered in the booking form, in display order.">
        <x-slot:actions>
            <x-ui.button :href="route('admin.services.create')" icon="plus">Add service</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card class="mt-8" :padding="$services->isEmpty()">
        @if ($services->isEmpty())
            <x-ui.empty-state icon="clipboard-check" title="No services yet" description="Add the services clients can request.">
                <x-ui.button :href="route('admin.services.create')" icon="plus">Add service</x-ui.button>
            </x-ui.empty-state>
        @else
            <ul role="list" class="divide-y divide-slate-100">
                @foreach ($services as $service)
                    <li class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-medium text-ink-950">{{ $service->name }}</p>
                                @unless ($service->is_active)
                                    <x-ui.badge tone="neutral">Inactive</x-ui.badge>
                                @endunless
                            </div>
                            @if ($service->summary)
                                <p class="text-sm text-slate-600">{{ $service->summary }}</p>
                            @endif
                            <p class="text-xs text-slate-500">
                                {{ $service->bookings_count }} {{ \Illuminate\Support\Str::plural('booking', $service->bookings_count) }}
                                @if ($service->typical_duration_minutes) · about {{ $service->typical_duration_minutes }} min @endif
                                · order {{ $service->sort_order }}
                            </p>
                        </div>
                        <div class="flex shrink-0 gap-2">
                            <x-ui.button :href="route('admin.services.edit', $service)" variant="secondary" size="sm">Edit</x-ui.button>
                            <form method="POST" action="{{ route('admin.services.toggle', $service) }}">
                                @csrf
                                @method('PATCH')
                                <x-ui.button variant="ghost" size="sm">{{ $service->is_active ? 'Deactivate' : 'Reactivate' }}</x-ui.button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>
</x-layouts.admin>
