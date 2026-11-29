@php($editing = $service->exists)

<x-layouts.admin :title="$editing ? 'Edit '.$service->name : 'Add service'">
    <a href="{{ route('admin.services.index') }}" class="inline-flex min-h-9 items-center gap-1 text-sm font-medium text-slate-600 hover:text-ink-950">
        <x-ui.icon name="chevron-left" class="size-4" /> All services
    </a>

    <x-ui.page-header class="mt-4" :title="$editing ? $service->name : 'Add service'" :description="$editing ? $service->bookings_count.' '.\Illuminate\Support\Str::plural('booking', $service->bookings_count).' use this service.' : 'New services are shown on the website and in the booking form straight away.'" />

    <x-ui.card class="mt-8 max-w-3xl">
        <form method="POST" action="{{ $editing ? route('admin.services.update', $service) : route('admin.services.store') }}" class="grid gap-5 sm:grid-cols-2">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif
            <div class="sm:col-span-2">
                <x-form.input name="name" label="Name" :value="$service->name" required />
            </div>
            <div class="sm:col-span-2">
                <x-form.input name="slug" label="Web address" :value="$service->slug" hint="Lower-case words joined by hyphens. Leave blank to create it from the name." />
            </div>
            <div class="sm:col-span-2">
                <x-form.input name="summary" label="Short summary" :value="$service->summary" hint="One sentence, shown on service cards." />
            </div>
            <div class="sm:col-span-2">
                <x-form.textarea name="description" label="Description" rows="5" :value="$service->description" />
            </div>
            <x-form.input name="typical_duration_minutes" type="number" min="5" max="1440" label="Typical duration (minutes)" :value="$service->typical_duration_minutes" />
            <x-form.input name="max_participants" type="number" min="1" label="Maximum participants" :value="$service->max_participants" hint="Optional" />
            <x-form.input name="sort_order" type="number" min="0" max="999" label="Display order" :value="$service->sort_order ?? 0" hint="Lower numbers are shown first." />
            <div class="flex gap-3 sm:col-span-2">
                <x-ui.button>{{ $editing ? 'Save changes' : 'Add service' }}</x-ui.button>
                <x-ui.button :href="route('admin.services.index')" variant="ghost">Cancel</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layouts.admin>
